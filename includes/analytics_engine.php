<?php
/**
 * Advanced Analytics & AI-like Recommendation Engine
 * Rule-based insights from SQL aggregates — extends existing analytics.
 */

/** Category alias map for natural-language insights */
function analyticsCategoryKey(string $name): string
{
    $map = [
        'Food' => 'food',
        'Travel' => 'transportation',
        'Rent' => 'housing',
        'Shopping' => 'shopping',
        'Bills' => 'bills',
        'Entertainment' => 'entertainment',
        'Education' => 'education',
        'Medical' => 'health',
        'Others' => 'others',
    ];
    return $map[$name] ?? 'others';
}

/**
 * Advanced KPI summary for selected month/year (uses GROUP BY + nested queries).
 */
function getAdvancedKpis(PDO $pdo, int $userId, int $year, int $month): array
{
    $prevMonth = $month === 1 ? 12 : $month - 1;
    $prevYear = $month === 1 ? $year - 1 : $year;

    // Try stored procedure; fallback to inline SQL if not installed
    try {
        $stmt = $pdo->prepare('CALL sp_monthly_analytics(?, ?, ?)');
        $stmt->execute([$userId, $year, $month]);
        $monthly = $stmt->fetch() ?: [];
        $stmt->closeCursor();
    } catch (PDOException $e) {
        $stmt = $pdo->prepare("
            SELECT COALESCE(SUM(amount),0) AS total_income FROM income
            WHERE user_id=? AND YEAR(income_date)=? AND MONTH(income_date)=?
        ");
        $stmt->execute([$userId, $year, $month]);
        $inc = (float)$stmt->fetch()['total_income'];
        $stmt = $pdo->prepare("
            SELECT COALESCE(SUM(amount),0) AS total_expenses, COUNT(*) AS transaction_count FROM expenses
            WHERE user_id=? AND YEAR(expense_date)=? AND MONTH(expense_date)=?
        ");
        $stmt->execute([$userId, $year, $month]);
        $expRow = $stmt->fetch();
        $monthly = [
            'total_income' => $inc,
            'total_expenses' => (float)$expRow['total_expenses'],
            'total_savings' => $inc - (float)$expRow['total_expenses'],
            'transaction_count' => (int)$expRow['transaction_count'],
        ];
    }

    $totalExpenses = (float)($monthly['total_expenses'] ?? 0);
    $totalSavings = (float)($monthly['total_savings'] ?? 0);

    // Expense growth vs last month
    try {
        $stmt = $pdo->prepare('CALL sp_expense_comparison(?, ?, ?)');
        $stmt->execute([$userId, $year, $month]);
        $cmp = $stmt->fetch();
        $stmt->closeCursor();
    } catch (PDOException $e) {
        $stmt = $pdo->prepare("
            SELECT
                COALESCE(SUM(CASE WHEN YEAR(expense_date)=? AND MONTH(expense_date)=? THEN amount END),0) AS current_month,
                COALESCE(SUM(CASE WHEN YEAR(expense_date)=? AND MONTH(expense_date)=? THEN amount END),0) AS previous_month
            FROM expenses WHERE user_id=?
        ");
        $stmt->execute([$year, $month, $prevYear, $prevMonth, $userId]);
        $cmp = $stmt->fetch();
    }

    $curExp = (float)($cmp['current_month'] ?? $totalExpenses);
    $prevExp = (float)($cmp['previous_month'] ?? 0);
    $expenseGrowth = $prevExp > 0 ? round((($curExp - $prevExp) / $prevExp) * 100, 1) : 0;

    // Highest / lowest category this month
    $stmt = $pdo->prepare("
        SELECT c.category_name, SUM(e.amount) AS total
        FROM expenses e INNER JOIN categories c ON e.category_id = c.category_id
        WHERE e.user_id=? AND YEAR(e.expense_date)=? AND MONTH(e.expense_date)=?
        GROUP BY c.category_id, c.category_name
        ORDER BY total DESC
    ");
    $stmt->execute([$userId, $year, $month]);
    $cats = $stmt->fetchAll();
    $highest = $cats[0] ?? ['category_name' => 'N/A', 'total' => 0];
    $lowest = !empty($cats) ? $cats[count($cats) - 1] : ['category_name' => 'N/A', 'total' => 0];

    // Budget usage (overall)
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(amount),0) AS budget_total FROM budgets
        WHERE user_id=? AND budget_year=? AND budget_month=? AND category_id IS NULL
    ");
    $stmt->execute([$userId, $year, $month]);
    $budgetTotal = (float)$stmt->fetch()['budget_total'];
    $budgetUsagePct = $budgetTotal > 0 ? round(($totalExpenses / $budgetTotal) * 100, 1) : 0;

    return [
        'total_expenses' => $totalExpenses,
        'total_savings' => $totalSavings,
        'total_income' => (float)($monthly['total_income'] ?? 0),
        'transaction_count' => (int)($monthly['transaction_count'] ?? 0),
        'expense_growth_pct' => $expenseGrowth,
        'highest_category' => $highest,
        'lowest_category' => $lowest,
        'budget_total' => $budgetTotal,
        'budget_usage_pct' => min(100, $budgetUsagePct),
        'year' => $year,
        'month' => $month,
    ];
}

/** Category breakdown with MoM change — HAVING + ORDER BY */
function getCategoryAnalysisData(PDO $pdo, int $userId, int $year, int $month): array
{
    $prevMonth = $month === 1 ? 12 : $month - 1;
    $prevYear = $month === 1 ? $year - 1 : $year;

    $stmt = $pdo->prepare("
        SELECT c.category_name,
            COALESCE(SUM(CASE WHEN YEAR(e.expense_date)=? AND MONTH(e.expense_date)=? THEN e.amount END),0) AS current_amt,
            COALESCE(SUM(CASE WHEN YEAR(e.expense_date)=? AND MONTH(e.expense_date)=? THEN e.amount END),0) AS prev_amt,
            COUNT(CASE WHEN YEAR(e.expense_date)=? AND MONTH(e.expense_date)=? THEN 1 END) AS frequency
        FROM categories c
        LEFT JOIN expenses e ON c.category_id = e.category_id AND e.user_id = ?
        GROUP BY c.category_id, c.category_name
        HAVING current_amt > 0 OR prev_amt > 0
        ORDER BY current_amt DESC
    ");
    $stmt->execute([$year, $month, $prevYear, $prevMonth, $year, $month, $userId]);
    $rows = $stmt->fetchAll();

    $total = array_sum(array_column($rows, 'current_amt'));
    foreach ($rows as &$r) {
        $r['pct'] = $total > 0 ? round(($r['current_amt'] / $total) * 100, 1) : 0;
        $r['mom_change'] = $r['prev_amt'] > 0
            ? round((($r['current_amt'] - $r['prev_amt']) / $r['prev_amt']) * 100, 1) : 0;
    }
    return $rows;
}

/** Budget vs actual rows */
function getBudgetVsActual(PDO $pdo, int $userId, int $year, int $month): array
{
    try {
        $stmt = $pdo->prepare('CALL sp_budget_tracking(?, ?, ?)');
        $stmt->execute([$userId, $year, $month]);
        $rows = $stmt->fetchAll();
        $stmt->closeCursor();
        return $rows;
    } catch (PDOException $e) {
        $stmt = $pdo->prepare("
            SELECT b.category_id, c.category_name, b.amount AS budget_amount,
                COALESCE((SELECT SUM(e.amount) FROM expenses e WHERE e.user_id=b.user_id
                    AND (b.category_id IS NULL OR e.category_id=b.category_id)
                    AND YEAR(e.expense_date)=? AND MONTH(e.expense_date)=?), 0) AS spent_amount
            FROM budgets b LEFT JOIN categories c ON b.category_id = c.category_id
            WHERE b.user_id=? AND b.budget_year=? AND b.budget_month=?
        ");
        $stmt->execute([$year, $month, $userId, $year, $month]);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) {
            $r['utilization_pct'] = $r['budget_amount'] > 0
                ? round(($r['spent_amount'] / $r['budget_amount']) * 100, 1) : 0;
        }
        return $rows;
    }
}

/** Weekday vs weekend + day-wise spending */
function getWeekdayWeekendData(PDO $pdo, int $userId, int $year, int $month): array
{
    try {
        $stmt = $pdo->prepare('CALL sp_weekday_weekend_analysis(?, ?, ?)');
        $stmt->execute([$userId, $year, $month]);
        $summary = $stmt->fetch() ?: [];
        $stmt->nextRowset();
        $byDay = $stmt->fetchAll();
        $stmt->closeCursor();
    } catch (PDOException $e) {
        $stmt = $pdo->prepare("
            SELECT
                SUM(CASE WHEN DAYOFWEEK(expense_date) IN (1,7) THEN amount ELSE 0 END) AS weekend_total,
                SUM(CASE WHEN DAYOFWEEK(expense_date) NOT IN (1,7) THEN amount ELSE 0 END) AS weekday_total
            FROM expenses WHERE user_id=? AND YEAR(expense_date)=? AND MONTH(expense_date)=?
        ");
        $stmt->execute([$userId, $year, $month]);
        $summary = $stmt->fetch() ?: [];
        $stmt = $pdo->prepare("
            SELECT DAYNAME(expense_date) AS day_name, DAYOFWEEK(expense_date) AS dow,
                   SUM(amount) AS total FROM expenses
            WHERE user_id=? AND YEAR(expense_date)=? AND MONTH(expense_date)=?
            GROUP BY DAYOFWEEK(expense_date), DAYNAME(expense_date) ORDER BY dow
        ");
        $stmt->execute([$userId, $year, $month]);
        $byDay = $stmt->fetchAll();
    }

    $weekend = (float)($summary['weekend_total'] ?? 0);
    $weekday = (float)($summary['weekday_total'] ?? 0);
    $total = $weekend + $weekday;
    $weekendPct = $total > 0 ? round(($weekend / $total) * 100, 1) : 0;

    return [
        'weekend_total' => $weekend,
        'weekday_total' => $weekday,
        'weekend_pct' => $weekendPct,
        'by_day' => $byDay,
    ];
}

/** Savings prediction — top categories with 20% reduction scenario */
function getSavingsPredictions(PDO $pdo, int $userId, int $year, int $month): array
{
    $categories = getCategoryAnalysisData($pdo, $userId, $year, $month);
    $predictions = [];
    foreach (array_slice($categories, 0, 3) as $cat) {
        if ($cat['current_amt'] <= 0) continue;
        $save20 = round($cat['current_amt'] * 0.2, 2);
        $predictions[] = [
            'category' => $cat['category_name'],
            'current' => (float)$cat['current_amt'],
            'monthly_save_20pct' => $save20,
            'yearly_save_20pct' => round($save20 * 12, 2),
        ];
    }
    $totalMonthly = array_sum(array_column($predictions, 'monthly_save_20pct'));
    return [
        'items' => $predictions,
        'total_monthly_potential' => $totalMonthly,
        'total_yearly_potential' => round($totalMonthly * 12, 2),
    ];
}

/** Monthly trend for last N months */
function getMonthlyTrendSeries(PDO $pdo, int $userId, int $months = 6): array
{
    $stmt = $pdo->prepare("
        SELECT YEAR(expense_date) AS y, MONTH(expense_date) AS m,
               SUM(amount) AS expenses,
               COUNT(*) AS txn_count
        FROM expenses
        WHERE user_id = ? AND expense_date >= DATE_SUB(CURDATE(), INTERVAL ? MONTH)
        GROUP BY YEAR(expense_date), MONTH(expense_date)
        ORDER BY y, m
    ");
    $stmt->execute([$userId, $months]);
    $expRows = $stmt->fetchAll();

    $stmt = $pdo->prepare("
        SELECT YEAR(income_date) AS y, MONTH(income_date) AS m, SUM(amount) AS income
        FROM income
        WHERE user_id = ? AND income_date >= DATE_SUB(CURDATE(), INTERVAL ? MONTH)
        GROUP BY YEAR(income_date), MONTH(income_date)
    ");
    $stmt->execute([$userId, $months]);
    $incMap = [];
    foreach ($stmt->fetchAll() as $r) {
        $incMap[$r['y'] . '-' . $r['m']] = (float)$r['income'];
    }

    $series = [];
    foreach ($expRows as $r) {
        $key = $r['y'] . '-' . $r['m'];
        $inc = $incMap[$key] ?? 0;
        $exp = (float)$r['expenses'];
        $series[] = [
            'label' => monthName((int)$r['m']) . ' ' . $r['y'],
            'expenses' => $exp,
            'income' => $inc,
            'savings' => $inc - $exp,
            'year' => (int)$r['y'],
            'month' => (int)$r['m'],
        ];
    }
    return $series;
}

// ============================================================
// RULE-BASED RECOMMENDATION ENGINE
// ============================================================

/**
 * Generate insights for a specific analytics section.
 * @return array<int, array{type: string, icon: string, message: string}>
 */
function generateSectionInsights(string $section, array $context): array
{
    $insights = [];
    $add = function (string $type, string $icon, string $msg) use (&$insights) {
        $insights[] = ['type' => $type, 'icon' => $icon, 'message' => $msg];
    };

    switch ($section) {
        case 'overview':
            $kpis = $context['kpis'] ?? [];
            if (($kpis['total_savings'] ?? 0) > 0) {
                $add('success', 'bi-piggy-bank', 'You are maintaining healthy savings this period.');
            }
            if (($kpis['expense_growth_pct'] ?? 0) > 15) {
                $add('warning', 'bi-graph-up-arrow', 'Expenses increased by ' . $kpis['expense_growth_pct'] . '% compared to last month.');
            } elseif (($kpis['expense_growth_pct'] ?? 0) < -5) {
                $add('success', 'bi-graph-down-arrow', 'Expenses decreased by ' . abs($kpis['expense_growth_pct']) . '% — your spending pattern is becoming more stable.');
            }
            if (($kpis['budget_usage_pct'] ?? 0) >= 80 && ($kpis['budget_total'] ?? 0) > 0) {
                $add('danger', 'bi-exclamation-triangle', 'Monthly budget usage is at ' . $kpis['budget_usage_pct'] . '% — plan remaining spends carefully.');
            }
            if (!empty($kpis['highest_category']['category_name']) && $kpis['highest_category']['category_name'] !== 'N/A') {
                $add('info', 'bi-bar-chart', 'Highest spending category: ' . $kpis['highest_category']['category_name'] . ' (' . formatCurrency((float)$kpis['highest_category']['total']) . ').');
            }
            break;

        case 'category':
            foreach ($context['categories'] ?? [] as $cat) {
                $name = $cat['category_name'];
                $pct = (float)($cat['pct'] ?? 0);
                $mom = (float)($cat['mom_change'] ?? 0);
                $key = analyticsCategoryKey($name);

                if ($key === 'food' && $pct > 40) {
                    $add('warning', 'bi-cup-hot', 'Reduce food delivery expenses — Food is ' . $pct . '% of total spending.');
                }
                if ($key === 'transportation' && $mom >= 20) {
                    $add('warning', 'bi-car-front', 'Transportation costs are unusually high (+' . $mom . '% vs last month).');
                }
                if ($key === 'entertainment' && $mom >= 25) {
                    $add('danger', 'bi-film', 'Entertainment spending increased drastically (+' . $mom . '%).');
                }
                if ($key === 'shopping' && $mom >= 15) {
                    $add('warning', 'bi-bag', 'Shopping expenses exceeded your average spending pattern (+' . $mom . '%).');
                }
                if ($key === 'bills' && $pct > 0 && $pct < 25 && $mom <= 10) {
                    $add('success', 'bi-receipt', 'Bills and utilities are properly managed.');
                }
                if ($key === 'health' && $pct > 0 && $mom < 30) {
                    $add('info', 'bi-heart-pulse', 'Health spending is within a reasonable range.');
                }
                if (($cat['frequency'] ?? 0) >= 10 && $pct > 20) {
                    $add('info', 'bi-arrow-repeat', $name . ' has high spending frequency (' . $cat['frequency'] . ' transactions).');
                }
            }
            break;

        case 'trend':
            $growth = $context['expense_growth_pct'] ?? 0;
            if ($growth > 0) {
                $add('warning', 'bi-calendar-month', 'Expenses increased by ' . $growth . '% compared to last month.');
            } else {
                $add('success', 'bi-calendar-check', 'Savings improved this month — spending is under control.');
            }
            $series = $context['trend_series'] ?? [];
            if (count($series) >= 3) {
                $last3 = array_slice($series, -3);
                $vals = array_column($last3, 'expenses');
                $range = max($vals) - min($vals);
                $avg = array_sum($vals) / count($vals);
                if ($avg > 0 && ($range / $avg) < 0.15) {
                    $add('success', 'bi-activity', 'Your spending pattern is becoming more stable over recent months.');
                }
            }
            break;

        case 'budget':
            foreach ($context['budgets'] ?? [] as $b) {
                $label = $b['category_name'] ?: 'Monthly';
                $util = (float)($b['utilization_pct'] ?? 0);
                $spent = (float)($b['spent_amount'] ?? 0);
                $budget = (float)($b['budget_amount'] ?? 0);
                if ($util >= 100) {
                    $add('danger', 'bi-x-circle', $label . ' budget exceeded (' . formatCurrency($spent) . ' / ' . formatCurrency($budget) . ').');
                } elseif ($util >= 80) {
                    $add('warning', 'bi-exclamation-circle', $label . ' budget crossed 80% (' . $util . '% used).');
                } elseif ($util > 0 && $util < 60) {
                    $add('success', 'bi-check-circle', $label . ' spending is under control (' . $util . '% of budget).');
                }
            }
            break;

        case 'weekend':
            $ww = $context['weekend'] ?? [];
            $pct = (float)($ww['weekend_pct'] ?? 0);
            if ($pct >= 55) {
                $add('warning', 'bi-calendar-week', 'Weekend spending is ' . $pct . '% higher than weekday share of monthly spend.');
            } else {
                $add('success', 'bi-calendar-day', 'Weekday spending is well managed.');
            }
            foreach ($ww['by_day'] ?? [] as $d) {
                if (in_array((int)($d['dow'] ?? 0), [7], true) && ($d['total'] ?? 0) > 0) {
                    $add('info', 'bi-shop', 'Most shopping tends to occur on Saturdays.');
                    break;
                }
            }
            break;

        case 'prediction':
            foreach ($context['predictions']['items'] ?? [] as $p) {
                $add('info', 'bi-lightbulb', 'If you reduce ' . $p['category'] . ' expenses by 20%, you can save '
                    . formatCurrency($p['monthly_save_20pct']) . '/month (' . formatCurrency($p['yearly_save_20pct']) . '/year).');
            }
            if (($context['predictions']['total_monthly_potential'] ?? 0) > 0) {
                $add('success', 'bi-graph-up', 'Combined 20% cuts on top categories could save '
                    . formatCurrency($context['predictions']['total_monthly_potential']) . '/month.');
            }
            break;
    }

    if (empty($insights)) {
        $add('info', 'bi-info-circle', 'No critical alerts for this section — keep tracking your expenses.');
    }

    return $insights;
}

/** Master: all insights grouped by section for dashboard */
function getAllAnalyticsInsights(PDO $pdo, int $userId, int $year, int $month): array
{
    $kpis = getAdvancedKpis($pdo, $userId, $year, $month);
    $categories = getCategoryAnalysisData($pdo, $userId, $year, $month);
    $budgets = getBudgetVsActual($pdo, $userId, $year, $month);
    $weekend = getWeekdayWeekendData($pdo, $userId, $year, $month);
    $predictions = getSavingsPredictions($pdo, $userId, $year, $month);
    $trendSeries = getMonthlyTrendSeries($pdo, $userId, 6);

    return [
        'overview' => generateSectionInsights('overview', ['kpis' => $kpis]),
        'category' => generateSectionInsights('category', ['categories' => $categories]),
        'trend' => generateSectionInsights('trend', [
            'expense_growth_pct' => $kpis['expense_growth_pct'],
            'trend_series' => $trendSeries,
        ]),
        'budget' => generateSectionInsights('budget', ['budgets' => $budgets]),
        'weekend' => generateSectionInsights('weekend', ['weekend' => $weekend]),
        'prediction' => generateSectionInsights('prediction', ['predictions' => $predictions]),
    ];
}
