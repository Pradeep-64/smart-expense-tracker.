<?php
/**
 * Advanced analytics JSON API — supports month/year/category filters for live charts.
 */
header('Content-Type: application/json');
require_once __DIR__ . '/../config/bootstrap.php';

checkSessionTimeout();
$userId = null;
if (!empty($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === ROLE_USER) {
    $userId = (int)$_SESSION['user_id'];
} elseif (!empty($_SESSION['admin_id']) && !empty($_GET['user_id'])) {
    $userId = (int)$_GET['user_id'];
} else {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$year = (int)($_GET['year'] ?? date('Y'));
$month = (int)($_GET['month'] ?? date('m'));
$categoryId = !empty($_GET['category_id']) ? (int)$_GET['category_id'] : null;

$pdo = getDBConnection();
$kpis = getAdvancedKpis($pdo, $userId, $year, $month);
$categories = getCategoryAnalysisData($pdo, $userId, $year, $month);
$budgets = getBudgetVsActual($pdo, $userId, $year, $month);
$weekend = getWeekdayWeekendData($pdo, $userId, $year, $month);
$predictions = getSavingsPredictions($pdo, $userId, $year, $month);
$trendSeries = getMonthlyTrendSeries($pdo, $userId, 12);
$insights = getAllAnalyticsInsights($pdo, $userId, $year, $month);

// Optional category filter on expense distribution
$catFilterSql = '';
$params = [$userId, $year, $month];
if ($categoryId) {
    $catFilterSql = ' AND e.category_id = ?';
    $params[] = $categoryId;
}

$stmt = $pdo->prepare("
    SELECT c.category_name, SUM(e.amount) AS total
    FROM expenses e INNER JOIN categories c ON e.category_id = c.category_id
    WHERE e.user_id = ? AND YEAR(e.expense_date) = ? AND MONTH(e.expense_date) = ? $catFilterSql
    GROUP BY c.category_id, c.category_name ORDER BY total DESC
");
$stmt->execute($params);
$catChart = $stmt->fetchAll();

// Area chart: income vs expense trend (yearly comparison)
$stmt = $pdo->prepare("
    SELECT YEAR(expense_date) AS y, MONTH(expense_date) AS m, SUM(amount) AS exp
    FROM expenses WHERE user_id = ? AND YEAR(expense_date) = ?
    GROUP BY YEAR(expense_date), MONTH(expense_date) ORDER BY m
");
$stmt->execute([$userId, $year]);
$yearExp = $stmt->fetchAll();

$stmt = $pdo->prepare("
    SELECT MONTH(income_date) AS m, SUM(amount) AS inc FROM income
    WHERE user_id = ? AND YEAR(income_date) = ? GROUP BY MONTH(income_date)
");
$stmt->execute([$userId, $year]);
$incByMonth = [];
foreach ($stmt->fetchAll() as $r) {
    $incByMonth[(int)$r['m']] = (float)$r['inc'];
}

$monthLabels = [];
$expSeries = [];
$incSeries = [];
$savSeries = [];
for ($m = 1; $m <= 12; $m++) {
    $monthLabels[] = date('M', mktime(0, 0, 0, $m, 1));
    $exp = 0;
    foreach ($yearExp as $row) {
        if ((int)$row['m'] === $m) {
            $exp = (float)$row['exp'];
            break;
        }
    }
    $inc = $incByMonth[$m] ?? 0;
    $expSeries[] = $exp;
    $incSeries[] = $inc;
    $savSeries[] = $inc - $exp;
}

// Budget comparison chart data
$budgetLabels = [];
$budgetPlanned = [];
$budgetSpent = [];
foreach ($budgets as $b) {
    $budgetLabels[] = $b['category_name'] ?: 'Monthly Total';
    $budgetPlanned[] = (float)$b['budget_amount'];
    $budgetSpent[] = (float)$b['spent_amount'];
}

// Heatmap-style: spending by day of week
$dayLabels = [];
$dayValues = [];
foreach ($weekend['by_day'] as $d) {
    $dayLabels[] = $d['day_name'];
    $dayValues[] = (float)$d['total'];
}

echo json_encode([
    'filters' => ['year' => $year, 'month' => $month, 'category_id' => $categoryId],
    'kpis' => $kpis,
    'insights' => $insights,
    'charts' => [
        'category_pie' => [
            'labels' => array_column($catChart, 'category_name') ?: ['No Data'],
            'values' => array_map('floatval', array_column($catChart, 'total')) ?: [0],
        ],
        'category_doughnut' => [
            'labels' => array_column($categories, 'category_name'),
            'values' => array_map('floatval', array_column($categories, 'current_amt')),
        ],
        'monthly_bar' => [
            'labels' => array_column($trendSeries, 'label'),
            'expenses' => array_map('floatval', array_column($trendSeries, 'expenses')),
            'income' => array_map('floatval', array_column($trendSeries, 'income')),
        ],
        'trend_area' => [
            'labels' => $monthLabels,
            'income' => $incSeries,
            'expenses' => $expSeries,
            'savings' => $savSeries,
        ],
        'budget_compare' => [
            'labels' => $budgetLabels,
            'budget' => $budgetPlanned,
            'spent' => $budgetSpent,
        ],
        'weekend_bar' => [
            'labels' => ['Weekday', 'Weekend'],
            'values' => [$weekend['weekday_total'], $weekend['weekend_total']],
        ],
        'day_heatmap' => [
            'labels' => $dayLabels,
            'values' => $dayValues,
        ],
    ],
    'predictions' => $predictions,
    'categories' => $categories,
]);
