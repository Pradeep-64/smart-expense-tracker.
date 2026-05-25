<?php
/**
 * JSON API for user Chart.js - INNER JOIN, GROUP BY, nested queries
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/bootstrap.php';

checkSessionTimeout();
$userId = null;

if (!empty($_SESSION['user_id']) && $_SESSION['role'] === ROLE_USER) {
    $userId = (int)$_SESSION['user_id'];
} elseif (!empty($_SESSION['admin_id']) && !empty($_GET['user_id'])) {
    $userId = (int)$_GET['user_id'];
} else {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$pdo = getDBConnection();
$year = (int)($_GET['year'] ?? date('Y'));
$month = (int)($_GET['month'] ?? 0); // 0 = full year for classic charts

// Category pie (filtered year/month)
$dateSql = ' AND YEAR(e.expense_date) = ?';
$dateParams = [$userId, $year];
if ($month > 0) {
    $dateSql .= ' AND MONTH(e.expense_date) = ?';
    $dateParams[] = $month;
}
$stmt = $pdo->prepare("
    SELECT c.category_name, SUM(e.amount) AS total
    FROM expenses e
    INNER JOIN categories c ON e.category_id = c.category_id
    WHERE e.user_id = ? $dateSql
    GROUP BY c.category_id, c.category_name
    ORDER BY total DESC
");
$stmt->execute($dateParams);
$catRows = $stmt->fetchAll();

// Monthly expenses (last 6 months) - LEFT JOIN months pattern
$stmt = $pdo->prepare("
    SELECT DATE_FORMAT(expense_date, '%b %Y') AS lbl,
           SUM(amount) AS total
    FROM expenses
    WHERE user_id = ? AND expense_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY YEAR(expense_date), MONTH(expense_date)
    ORDER BY MIN(expense_date)
");
$stmt->execute([$userId]);
$monthRows = $stmt->fetchAll();

// Income vs expense trend
$stmt = $pdo->prepare("
    SELECT m.lbl,
        COALESCE(i.inc, 0) AS income,
        COALESCE(x.exp, 0) AS expenses
    FROM (
        SELECT DISTINCT DATE_FORMAT(d, '%b %Y') AS lbl, YEAR(d) AS y, MONTH(d) AS mn
        FROM (
            SELECT income_date AS d FROM income WHERE user_id = ?
            UNION
            SELECT expense_date FROM expenses WHERE user_id = ?
        ) dates
        WHERE d >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    ) m
    LEFT JOIN (
        SELECT YEAR(income_date) y, MONTH(income_date) mn, SUM(amount) inc
        FROM income WHERE user_id = ? GROUP BY y, mn
    ) i ON m.y = i.y AND m.mn = i.mn
    LEFT JOIN (
        SELECT YEAR(expense_date) y, MONTH(expense_date) mn, SUM(amount) exp
        FROM expenses WHERE user_id = ? GROUP BY y, mn
    ) x ON m.y = x.y AND m.mn = x.mn
    ORDER BY m.y, m.mn
");
$stmt->execute([$userId, $userId, $userId, $userId]);
$trendRows = $stmt->fetchAll();

// Best vs worst month (comparison chart)
$stmt = $pdo->prepare("
    SELECT expense_year, expense_month, total_expenses
    FROM monthly_expense_summary
    WHERE user_id = ?
    ORDER BY total_expenses ASC
    LIMIT 1
");
$stmt->execute([$userId]);
$best = $stmt->fetch();

$stmt = $pdo->prepare("
    SELECT expense_year, expense_month, total_expenses
    FROM monthly_expense_summary
    WHERE user_id = ?
    ORDER BY total_expenses DESC
    LIMIT 1
");
$stmt->execute([$userId]);
$worst = $stmt->fetch();

// Savings trend from view
$stmt = $pdo->prepare("
    SELECT yr, mn, monthly_savings
    FROM savings_analysis
    WHERE user_id = ? AND monthly_savings IS NOT NULL
    ORDER BY yr, mn
    LIMIT 12
");
$stmt->execute([$userId]);
$savingsRows = $stmt->fetchAll();

// Payment methods
$stmt = $pdo->prepare("
    SELECT payment_method, COUNT(*) AS cnt, SUM(amount) AS total
    FROM expenses WHERE user_id = ?
    GROUP BY payment_method ORDER BY total DESC
");
$stmt->execute([$userId]);
$payRows = $stmt->fetchAll();

$monthNames = ['', 'Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];

echo json_encode([
    'category' => [
        'labels' => array_column($catRows, 'category_name') ?: ['No Data'],
        'values' => array_map('floatval', array_column($catRows, 'total')) ?: [0],
    ],
    'monthly' => [
        'labels' => array_column($monthRows, 'lbl') ?: ['N/A'],
        'expenses' => array_map('floatval', array_column($monthRows, 'total')) ?: [0],
    ],
    'trend' => [
        'labels' => array_column($trendRows, 'lbl') ?: ['N/A'],
        'income' => array_map('floatval', array_column($trendRows, 'income')) ?: [0],
        'expenses' => array_map('floatval', array_column($trendRows, 'expenses')) ?: [0],
    ],
    'compare' => [
        'labels' => [
            $best ? $monthNames[(int)$best['expense_month']] . ' ' . $best['expense_year'] . ' (Best)' : 'Best',
            $worst ? $monthNames[(int)$worst['expense_month']] . ' ' . $worst['expense_year'] . ' (Worst)' : 'Worst',
        ],
        'values' => [
            (float)($best['total_expenses'] ?? 0),
            (float)($worst['total_expenses'] ?? 0),
        ],
    ],
    'savings' => [
        'labels' => array_map(fn($r) => $monthNames[(int)$r['mn']] . ' ' . $r['yr'], $savingsRows) ?: ['N/A'],
        'values' => array_map('floatval', array_column($savingsRows, 'monthly_savings')) ?: [0],
    ],
    'payment' => [
        'labels' => array_column($payRows, 'payment_method') ?: ['N/A'],
        'values' => array_map('floatval', array_column($payRows, 'total')) ?: [0],
    ],
]);
