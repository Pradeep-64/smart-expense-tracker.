<?php
/**
 * Charts & Visualization — enhanced with filters and insight panels
 */
require_once __DIR__ . '/../includes/auth.php';
requireUserLogin();

$pdo = getDBConnection();
$categories = getCategories($pdo);
$year = (int)($_GET['year'] ?? date('Y'));
$month = (int)($_GET['month'] ?? date('m'));
$userId = currentUserId();
$insights = getAllAnalyticsInsights($pdo, $userId, $year, $month);

$pageTitle = 'Charts & Visualization';
$loadCharts = true;
$bodyDataAttrs = 'data-chart-page="user"';
require_once __DIR__ . '/../includes/header.php';
?>
<link href="<?= BASE_URL ?>/assets/css/analytics.css" rel="stylesheet">
<div class="app-wrapper">
<?php require_once __DIR__ . '/../includes/user_sidebar.php'; ?>
<main class="main-content">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h2 class="mb-0">Financial Charts</h2>
            <p class="text-muted mb-0">Animated charts with live MySQL data</p>
        </div>
        <a href="<?= BASE_URL ?>/user/analytics.php?year=<?= $year ?>&month=<?= $month ?>" class="btn btn-primary btn-sm">
            <i class="bi bi-stars"></i> AI Analytics Dashboard
        </a>
    </div>

    <form class="analytics-filter" method="get" id="chartsFilterForm">
        <div>
            <label class="form-label small">Year</label>
            <input type="number" name="year" class="form-control form-control-sm" value="<?= $year ?>">
        </div>
        <div>
            <label class="form-label small">Month</label>
            <select name="month" class="form-select form-select-sm">
                <?php for ($m = 1; $m <= 12; $m++): ?>
                    <option value="<?= $m ?>" <?= $month === $m ? 'selected' : '' ?>><?= monthName($m) ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Refresh</button>
    </form>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="glass-panel">
                <h5><i class="bi bi-pie-chart"></i> Category-wise Expenses (Pie)</h5>
                <div class="chart-container"><canvas id="pieCategory"></canvas></div>
            </div>
            <?php renderInsightPanel($insights['category'], 'Category Insights'); ?>
        </div>
        <div class="col-lg-6">
            <div class="glass-panel">
                <h5><i class="bi bi-circle"></i> Payment Methods (Doughnut)</h5>
                <div class="chart-container"><canvas id="doughnutPayment"></canvas></div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="glass-panel">
                <h5><i class="bi bi-bar-chart"></i> Monthly Expenses (Bar)</h5>
                <div class="chart-container"><canvas id="barMonthly"></canvas></div>
            </div>
            <?php renderInsightPanel($insights['trend'], 'Trend Insights'); ?>
        </div>
        <div class="col-lg-6">
            <div class="glass-panel">
                <h5><i class="bi bi-bar-chart-line"></i> Best vs Worst Month</h5>
                <div class="chart-container"><canvas id="barCompare"></canvas></div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="glass-panel">
                <h5><i class="bi bi-graph-up"></i> Income vs Expenses (Line)</h5>
                <div class="chart-container"><canvas id="lineIncomeExpense"></canvas></div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="glass-panel">
                <h5><i class="bi bi-graph-down-arrow"></i> Savings Trend (Area)</h5>
                <div class="chart-container"><canvas id="lineSavings"></canvas></div>
            </div>
            <?php renderInsightPanel($insights['prediction'], 'Savings Tips'); ?>
        </div>
    </div>
</main></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
