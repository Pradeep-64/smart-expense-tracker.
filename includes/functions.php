<?php
/**
 * Reusable helper functions - SQL analytics, formatting, logging
 */

require_once __DIR__ . '/../config/database.php';

function sanitize($value): string
{
    return htmlspecialchars(trim((string)$value), ENT_QUOTES, 'UTF-8');
}

function formatCurrency(float $amount): string
{
    return '₹' . number_format($amount, 2);
}

function formatDate(?string $date): string
{
    if (!$date) return '-';
    return date('d M Y', strtotime($date));
}

function getClientIP(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function logActivity(PDO $pdo, string $actionType, string $description, ?int $userId = null, ?int $adminId = null): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO activity_logs (user_id, admin_id, action_type, action_description, ip_address)
         VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->execute([$userId, $adminId, $actionType, $description, getClientIP()]);
}

function getCategories(PDO $pdo): array
{
    return $pdo->query('SELECT category_id, category_name FROM categories ORDER BY category_name')->fetchAll();
}

/** Dashboard stats for a user - uses INNER/LEFT JOIN and aggregates */
function getUserDashboardStats(PDO $pdo, int $userId): array
{
    $year = (int)date('Y');
    $month = (int)date('m');

    $stmt = $pdo->prepare("
        SELECT 
            COALESCE((SELECT SUM(amount) FROM income WHERE user_id = ?), 0) AS total_income,
            COALESCE((SELECT SUM(amount) FROM expenses WHERE user_id = ?), 0) AS total_expenses,
            COALESCE((SELECT SUM(amount) FROM income WHERE user_id = ? AND YEAR(income_date)=? AND MONTH(income_date)=?), 0) AS month_income,
            COALESCE((SELECT SUM(amount) FROM expenses WHERE user_id = ? AND YEAR(expense_date)=? AND MONTH(expense_date)=?), 0) AS month_expenses
    ");
    $stmt->execute([$userId, $userId, $userId, $year, $month, $userId, $year, $month]);
    $row = $stmt->fetch();

    $totalIncome = (float)$row['total_income'];
    $totalExpenses = (float)$row['total_expenses'];
    $monthIncome = (float)$row['month_income'];
    $monthExpenses = (float)$row['month_expenses'];
    $monthSavings = $monthIncome - $monthExpenses;

    // Highest/lowest category (correlated subquery style via JOIN)
    $catStmt = $pdo->prepare("
        SELECT c.category_name, SUM(e.amount) AS total
        FROM expenses e
        INNER JOIN categories c ON e.category_id = c.category_id
        WHERE e.user_id = ?
        GROUP BY c.category_id, c.category_name
        ORDER BY total DESC
    ");
    $catStmt->execute([$userId]);
    $categories = $catStmt->fetchAll();

    $highest = $categories[0] ?? ['category_name' => 'N/A', 'total' => 0];
    $lowest = !empty($categories) ? end($categories) : ['category_name' => 'N/A', 'total' => 0];

    // Recent transactions (UNION of income & expenses)
    $recentStmt = $pdo->prepare("
        (SELECT 'income' AS type, income_source AS label, amount, income_date AS tdate, description
         FROM income WHERE user_id = ?)
        UNION ALL
        (SELECT 'expense' AS type, c.category_name AS label, e.amount, e.expense_date AS tdate, e.description
         FROM expenses e INNER JOIN categories c ON e.category_id = c.category_id WHERE e.user_id = ?)
        ORDER BY tdate DESC LIMIT 8
    ");
    $recentStmt->execute([$userId, $userId]);

    return [
        'total_income' => $totalIncome,
        'total_expenses' => $totalExpenses,
        'balance' => $totalIncome - $totalExpenses,
        'month_savings' => $monthSavings,
        'highest_category' => $highest,
        'lowest_category' => $lowest,
        'recent_transactions' => $recentStmt->fetchAll(),
    ];
}

/** Smart suggestions from SQL analysis */
function getSmartSuggestions(PDO $pdo, int $userId): array
{
    $suggestions = [];
    $year = (int)date('Y');
    $month = (int)date('m');
    $prevMonth = $month === 1 ? 12 : $month - 1;
    $prevYear = $month === 1 ? $year - 1 : $year;

    // Category dominating expenses this month
    $stmt = $pdo->prepare("
        SELECT c.category_name, SUM(e.amount) AS total,
        ROUND(SUM(e.amount)*100.0/NULLIF((SELECT SUM(amount) FROM expenses 
            WHERE user_id=? AND YEAR(expense_date)=? AND MONTH(expense_date)=?),0),1) AS pct
        FROM expenses e
        INNER JOIN categories c ON e.category_id = c.category_id
        WHERE e.user_id=? AND YEAR(e.expense_date)=? AND MONTH(e.expense_date)=?
        GROUP BY c.category_id, c.category_name
        HAVING total > 0
        ORDER BY total DESC LIMIT 1
    ");
    $stmt->execute([$userId, $year, $month, $userId, $year, $month]);
    $top = $stmt->fetch();
    if ($top && $top['pct'] >= 30) {
        $suggestions[] = "{$top['category_name']} category dominates your expenses ({$top['pct']}% of spending).";
    }

    // Month-over-month category change
    $stmt = $pdo->prepare("
        SELECT c.category_name,
            COALESCE(SUM(CASE WHEN MONTH(e.expense_date)=? AND YEAR(e.expense_date)=? THEN e.amount END),0) AS cur,
            COALESCE(SUM(CASE WHEN MONTH(e.expense_date)=? AND YEAR(e.expense_date)=? THEN e.amount END),0) AS prev
        FROM expenses e
        INNER JOIN categories c ON e.category_id = c.category_id
        WHERE e.user_id = ?
        GROUP BY c.category_id, c.category_name
        HAVING prev > 0 AND cur > prev
    ");
    $stmt->execute([$month, $year, $prevMonth, $prevYear, $userId]);
    foreach ($stmt->fetchAll() as $row) {
        $growth = round((($row['cur'] - $row['prev']) / $row['prev']) * 100, 1);
        if ($growth >= 15) {
            $suggestions[] = "{$row['category_name']} expenses increased by {$growth}% compared to last month.";
        }
    }

    // Shopping overspend warning
    $stmt = $pdo->prepare("
        SELECT SUM(e.amount) AS total FROM expenses e
        INNER JOIN categories c ON e.category_id = c.category_id
        WHERE e.user_id=? AND c.category_name='Shopping'
        AND YEAR(e.expense_date)=? AND MONTH(e.expense_date)=?
    ");
    $stmt->execute([$userId, $year, $month]);
    $shop = (float)($stmt->fetch()['total'] ?? 0);
    if ($shop > 5000) {
        $suggestions[] = "You spent too much on shopping this month (" . formatCurrency($shop) . ").";
    }

    // Savings comparison
    $stmt = $pdo->prepare("
        SELECT 
            (SELECT COALESCE(SUM(amount),0) FROM income WHERE user_id=? AND YEAR(income_date)=? AND MONTH(income_date)=?)
            - (SELECT COALESCE(SUM(amount),0) FROM expenses WHERE user_id=? AND YEAR(expense_date)=? AND MONTH(expense_date)=?) AS cur_save,
            (SELECT COALESCE(SUM(amount),0) FROM income WHERE user_id=? AND YEAR(income_date)=? AND MONTH(income_date)=?)
            - (SELECT COALESCE(SUM(amount),0) FROM expenses WHERE user_id=? AND YEAR(expense_date)=? AND MONTH(expense_date)=?) AS prev_save
    ");
    $stmt->execute([$userId, $year, $month, $userId, $year, $month, $userId, $prevYear, $prevMonth, $userId, $prevYear, $prevMonth]);
    $save = $stmt->fetch();
    if ($save && $save['cur_save'] > $save['prev_save']) {
        $suggestions[] = "You saved more this month compared to last month. Great job!";
    } elseif ($save && $save['cur_save'] < 0) {
        $suggestions[] = "Expenses exceeded income this month. Consider reducing discretionary spending.";
    }

    // Income growth
    $stmt = $pdo->prepare("
        SELECT 
            (SELECT COALESCE(SUM(amount),0) FROM income WHERE user_id=? AND YEAR(income_date)=? AND MONTH(income_date)=?) AS cur_inc,
            (SELECT COALESCE(SUM(amount),0) FROM income WHERE user_id=? AND YEAR(income_date)=? AND MONTH(income_date)=?) AS prev_inc
    ");
    $stmt->execute([$userId, $year, $month, $userId, $prevYear, $prevMonth]);
    $inc = $stmt->fetch();
    if ($inc && $inc['prev_inc'] > 0) {
        $g = round((($inc['cur_inc'] - $inc['prev_inc']) / $inc['prev_inc']) * 100, 1);
        if ($g >= 10) {
            $suggestions[] = "Income increased by {$g}% compared to last month.";
        } elseif ($g <= -10) {
            $suggestions[] = "Income decreased by " . abs($g) . "% compared to last month.";
        }
    }

    if (empty($suggestions)) {
        $suggestions[] = "Your finances look balanced. Keep tracking expenses regularly.";
    }

    return $suggestions;
}

/** Comparison analytics */
function getComparisonAnalytics(PDO $pdo, int $userId): array
{
    // Best/worst spending month using GROUP BY + HAVING
    $stmt = $pdo->prepare("
        SELECT expense_year, expense_month, total_expenses
        FROM monthly_expense_summary
        WHERE user_id = ?
        ORDER BY total_expenses ASC
    ");
    $stmt->execute([$userId]);
    $months = $stmt->fetchAll();

    $best = $months[0] ?? null;
    $worst = !empty($months) ? $months[count($months) - 1] : null;

    // Expense growth (nested query)
    $stmt = $pdo->prepare("
        SELECT 
            (SELECT COALESCE(SUM(amount),0) FROM expenses WHERE user_id=? 
                AND YEAR(expense_date)=YEAR(CURDATE()) AND MONTH(expense_date)=MONTH(CURDATE())) AS cur_exp,
            (SELECT COALESCE(SUM(amount),0) FROM expenses WHERE user_id=? 
                AND expense_date >= DATE_SUB(CURDATE(), INTERVAL 1 MONTH) 
                AND expense_date < DATE_FORMAT(CURDATE(),'%Y-%m-01')) AS prev_exp,
            (SELECT COALESCE(SUM(amount),0) FROM income WHERE user_id=? 
                AND YEAR(income_date)=YEAR(CURDATE()) AND MONTH(income_date)=MONTH(CURDATE())) AS cur_inc
    ");
    $stmt->execute([$userId, $userId, $userId]);
    $growth = $stmt->fetch();

    $expGrowth = 0;
    if ($growth['prev_exp'] > 0) {
        $expGrowth = round((($growth['cur_exp'] - $growth['prev_exp']) / $growth['prev_exp']) * 100, 1);
    }

    $savingsPct = 0;
    if ($growth['cur_inc'] > 0) {
        $savingsPct = round((($growth['cur_inc'] - $growth['cur_exp']) / $growth['cur_inc']) * 100, 1);
    }

    // Category extremes from view
    $stmt = $pdo->prepare("SELECT * FROM category_analysis WHERE user_id = ? ORDER BY total_spent DESC");
    $stmt->execute([$userId]);
    $cats = $stmt->fetchAll();

    return [
        'best_month' => $best,
        'worst_month' => $worst,
        'highest_category' => $cats[0] ?? null,
        'lowest_category' => !empty($cats) ? $cats[count($cats) - 1] : null,
        'expense_growth_pct' => $expGrowth,
        'savings_pct' => $savingsPct,
        'monthly_comparison' => $months,
    ];
}

/** Build filter WHERE clause for expenses/income */
function buildDateFilter(string $field, array $filters, array &$params): string
{
    $sql = '';
    if (!empty($filters['date_from'])) {
        $sql .= " AND $field >= ?";
        $params[] = $filters['date_from'];
    }
    if (!empty($filters['date_to'])) {
        $sql .= " AND $field <= ?";
        $params[] = $filters['date_to'];
    }
    if (!empty($filters['month'])) {
        $sql .= " AND MONTH($field) = ?";
        $params[] = (int)$filters['month'];
    }
    if (!empty($filters['year'])) {
        $sql .= " AND YEAR($field) = ?";
        $params[] = (int)$filters['year'];
    }
    return $sql;
}

function monthName(int $m): string
{
    return date('F', mktime(0, 0, 0, $m, 1));
}

// Advanced analytics engine (extends existing getSmartSuggestions)
require_once __DIR__ . '/analytics_engine.php';
require_once __DIR__ . '/insight_panel.php';
