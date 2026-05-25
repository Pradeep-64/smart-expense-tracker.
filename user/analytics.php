<?php
/**
 * Advanced Analytics Dashboard — intelligent insights & animated charts
 */
require_once __DIR__ . '/../includes/auth.php';
requireUserLogin();

$pdo = getDBConnection();
$userId = currentUserId();
$year = (int)($_GET['year'] ?? date('Y'));
$month = (int)($_GET['month'] ?? date('m'));
$categories = getCategories($pdo);

$kpis = getAdvancedKpis($pdo, $userId, $year, $month);
$categoryData = getCategoryAnalysisData($pdo, $userId, $year, $month);
$budgets = getBudgetVsActual($pdo, $userId, $year, $month);
$weekend = getWeekdayWeekendData($pdo, $userId, $year, $month);
$predictions = getSavingsPredictions($pdo, $userId, $year, $month);
$insights = getAllAnalyticsInsights($pdo, $userId, $year, $month);
$comparison = getComparisonAnalytics($pdo, $userId);

$pageTitle = 'Advanced Analytics';
$loadAdvancedAnalytics = true;
$loadCharts = true;
$bodyClass = 'analytics-page';
$bodyDataAttrs = 'data-advanced-analytics="1"';
require_once __DIR__ . '/../includes/header.php';
?>
<link href="<?= BASE_URL ?>/assets/css/analytics.css" rel="stylesheet">
<div class="app-wrapper">
<?php require_once __DIR__ . '/../includes/user_sidebar.php'; ?>
<main class="main-content analytics-page">
    <div class="analytics-hero">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
            <div>
                <h2 class="mb-1"><i class="bi bi-stars me-2"></i>Intelligent Finance Analytics</h2>
                <p class="mb-0 opacity-90">AI-powered insights, predictions &amp; real-time visualizations</p>
            </div>
            <a href="<?= BASE_URL ?>/user/charts.php?year=<?= $year ?>&month=<?= $month ?>" class="btn btn-light btn-sm">
                <i class="bi bi-pie-chart"></i> Classic Charts
            </a>
        </div>
    </div>

    <form id="analyticsFilterForm" class="analytics-filter no-print" method="get">
        <div>
            <label class="form-label small">Month</label>
            <select name="month" class="form-select form-select-sm">
                <?php for ($m = 1; $m <= 12; $m++): ?>
                    <option value="<?= $m ?>" <?= $month === $m ? 'selected' : '' ?>><?= monthName($m) ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div>
            <label class="form-label small">Year</label>
            <input type="number" name="year" class="form-control form-control-sm" value="<?= $year ?>" min="2020" max="2030">
        </div>
        <div>
            <label class="form-label small">Category Filter</label>
            <select name="category_id" class="form-select form-select-sm">
                <option value="">All Categories</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= $c['category_id'] ?>" <?= (int)($_GET['category_id'] ?? 0) === (int)$c['category_id'] ? 'selected' : '' ?>>
                        <?= sanitize($c['category_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-funnel"></i> Apply</button>
    </form>

    <!-- KPI Cards -->
    <section class="mb-4">
        <h5 class="mb-3"><i class="bi bi-grid-1x2 text-primary"></i> Key Performance Indicators</h5>
        <div class="kpi-grid">
            <div class="kpi-card kpi-card-light gradient-expense">
                <div class="kpi-icon"><i class="bi bi-credit-card"></i></div>
                <div class="kpi-label">Total Expenses</div>
                <div class="kpi-value text-danger" id="kpiExpenses" data-count="<?= $kpis['total_expenses'] ?>" data-prefix="₹" data-decimal="1"><?= formatCurrency($kpis['total_expenses']) ?></div>
            </div>
            <div class="kpi-card kpi-card-light gradient-savings">
                <div class="kpi-icon"><i class="bi bi-piggy-bank"></i></div>
                <div class="kpi-label">Total Savings</div>
                <div class="kpi-value text-success" id="kpiSavings" data-count="<?= $kpis['total_savings'] ?>" data-prefix="₹" data-decimal="1"><?= formatCurrency($kpis['total_savings']) ?></div>
            </div>
            <div class="kpi-card kpi-card-light gradient-category">
                <div class="kpi-icon"><i class="bi bi-arrow-up-circle"></i></div>
                <div class="kpi-label">Highest Category</div>
                <div class="kpi-value fs-6" id="kpiHighestCat"><?= sanitize($kpis['highest_category']['category_name']) ?> — <?= formatCurrency((float)$kpis['highest_category']['total']) ?></div>
            </div>
            <div class="kpi-card kpi-card-light gradient-category">
                <div class="kpi-icon"><i class="bi bi-arrow-down-circle"></i></div>
                <div class="kpi-label">Lowest Category</div>
                <div class="kpi-value fs-6" id="kpiLowestCat"><?= sanitize($kpis['lowest_category']['category_name']) ?> — <?= formatCurrency((float)$kpis['lowest_category']['total']) ?></div>
            </div>
            <div class="kpi-card kpi-card-light gradient-budget">
                <div class="kpi-icon"><i class="bi bi-speedometer"></i></div>
                <div class="kpi-label">Budget Usage</div>
                <div class="kpi-value" id="kpiBudget" data-count="<?= $kpis['budget_usage_pct'] ?>" data-suffix="%"><?= $kpis['budget_usage_pct'] ?>%</div>
            </div>
            <div class="kpi-card kpi-card-light gradient-growth">
                <div class="kpi-icon"><i class="bi bi-graph-up-arrow"></i></div>
                <div class="kpi-label">Monthly Expense Growth</div>
                <div class="kpi-value <?= $kpis['expense_growth_pct'] > 0 ? 'text-danger' : 'text-success' ?>" id="kpiGrowth" data-count="<?= abs($kpis['expense_growth_pct']) ?>" data-suffix="%"><?= $kpis['expense_growth_pct'] ?>%</div>
                <div class="kpi-trend <?= $kpis['expense_growth_pct'] > 0 ? 'up' : 'down' ?>">vs last month</div>
            </div>
        </div>
        <?php renderInsightPanel($insights['overview'], 'Overview Insights', 'insightsOverview'); ?>
    </section>

    <!-- Expense distribution -->
    <section class="mb-4">
        <h5 class="mb-3"><i class="bi bi-pie-chart text-primary"></i> Expense Distribution</h5>
        <div class="mb-2">
            <?php foreach (array_slice($categoryData, 0, 6) as $cat): ?>
                <span class="dist-pill"><?= sanitize($cat['category_name']) ?> <?= $cat['pct'] ?>%</span>
            <?php endforeach; ?>
        </div>
        <div class="row g-3">
            <div class="col-lg-6">
                <div class="glass-panel position-relative">
                    <div class="chart-loading"><div class="spinner-analytics"></div></div>
                    <h5><i class="bi bi-pie-chart-fill"></i> Category Pie</h5>
                    <div class="chart-container-lg"><canvas id="chartCategoryPie"></canvas></div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="glass-panel position-relative">
                    <div class="chart-loading"><div class="spinner-analytics"></div></div>
                    <h5><i class="bi bi-circle"></i> Category Doughnut</h5>
                    <div class="chart-container-lg"><canvas id="chartCategoryDoughnut"></canvas></div>
                </div>
            </div>
        </div>
        <?php renderInsightPanel($insights['category'], 'Category Intelligence', 'insightsCategory'); ?>
    </section>

    <!-- Monthly trends -->
    <section class="mb-4">
        <h5 class="mb-3"><i class="bi bi-graph-up text-primary"></i> Monthly Trend Analysis</h5>
        <div class="row g-3">
            <div class="col-lg-6">
                <div class="glass-panel position-relative">
                    <div class="chart-loading"><div class="spinner-analytics"></div></div>
                    <h5><i class="bi bi-bar-chart"></i> Income vs Expenses</h5>
                    <div class="chart-container-lg"><canvas id="chartMonthlyBar"></canvas></div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="glass-panel position-relative">
                    <div class="chart-loading"><div class="spinner-analytics"></div></div>
                    <h5><i class="bi bi-layers"></i> Savings &amp; Trend Area</h5>
                    <div class="chart-container-lg"><canvas id="chartTrendArea"></canvas></div>
                </div>
            </div>
        </div>
        <?php renderInsightPanel($insights['trend'], 'Trend Insights', 'insightsTrend'); ?>
    </section>

    <!-- Budget vs actual -->
    <section class="mb-4">
        <h5 class="mb-3"><i class="bi bi-sliders text-primary"></i> Budget vs Actual</h5>
        <div class="row g-3">
            <div class="col-lg-5">
                <?php foreach ($budgets as $b):
                    $util = (float)($b['utilization_pct'] ?? 0);
                    $barClass = $util >= 100 ? 'bg-danger' : ($util >= 80 ? 'bg-warning' : 'bg-primary');
                ?>
                <div class="budget-track">
                    <div class="budget-track-label">
                        <span><?= sanitize($b['category_name'] ?: 'Monthly Total') ?></span>
                        <span><?= $util ?>%</span>
                    </div>
                    <div class="progress">
                        <div class="progress-bar <?= $barClass ?>" style="width:<?= min(100, $util) ?>%"></div>
                    </div>
                    <small class="text-muted"><?= formatCurrency((float)$b['spent_amount']) ?> / <?= formatCurrency((float)$b['budget_amount']) ?></small>
                </div>
                <?php endforeach; ?>
                <?php if (empty($budgets)): ?><p class="text-muted">No budgets set for this period. <a href="<?= BASE_URL ?>/user/budgets.php">Set budgets</a></p><?php endif; ?>
            </div>
            <div class="col-lg-7">
                <div class="glass-panel position-relative">
                    <div class="chart-loading"><div class="spinner-analytics"></div></div>
                    <h5><i class="bi bi-bar-chart-steps"></i> Budget Comparison</h5>
                    <div class="chart-container-lg"><canvas id="chartBudgetCompare"></canvas></div>
                </div>
            </div>
        </div>
        <?php renderInsightPanel($insights['budget'], 'Budget Alerts', 'insightsBudget'); ?>
    </section>

    <!-- Weekend analysis -->
    <section class="mb-4">
        <h5 class="mb-3"><i class="bi bi-calendar-week text-primary"></i> Weekday vs Weekend</h5>
        <div class="row g-3">
            <div class="col-md-4">
                <div class="glass-panel text-center">
                    <h6 class="text-muted">Weekday Spend</h6>
                    <h3 class="text-primary"><?= formatCurrency($weekend['weekday_total']) ?></h3>
                </div>
            </div>
            <div class="col-md-4">
                <div class="glass-panel text-center">
                    <h6 class="text-muted">Weekend Spend</h6>
                    <h3 class="text-warning"><?= formatCurrency($weekend['weekend_total']) ?></h3>
                </div>
            </div>
            <div class="col-md-4">
                <div class="glass-panel text-center">
                    <h6 class="text-muted">Weekend Share</h6>
                    <h3><?= $weekend['weekend_pct'] ?>%</h3>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="glass-panel position-relative">
                    <h5><i class="bi bi-calendar2-range"></i> Weekend Comparison</h5>
                    <div class="chart-container-md"><canvas id="chartWeekend"></canvas></div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="glass-panel position-relative">
                    <h5><i class="bi bi-grid-3x3"></i> Day-wise Heatmap</h5>
                    <div class="chart-container-md"><canvas id="chartDayHeat"></canvas></div>
                </div>
            </div>
        </div>
        <?php renderInsightPanel($insights['weekend'], 'Weekend Behavior', 'insightsWeekend'); ?>
    </section>

    <!-- Savings prediction -->
    <section class="mb-4">
        <h5 class="mb-3"><i class="bi bi-magic text-primary"></i> Savings Prediction Engine</h5>
        <div class="row g-3">
            <div class="col-lg-5">
                <div class="glass-panel">
                    <h6>Potential if top categories cut by 20%</h6>
                    <h2 class="text-success"><?= formatCurrency($predictions['total_monthly_potential']) ?>/mo</h2>
                    <p class="text-muted"><?= formatCurrency($predictions['total_yearly_potential']) ?> per year</p>
                    <div id="predictionList">
                        <?php foreach ($predictions['items'] as $p): ?>
                        <div class="prediction-card">
                            <strong><?= sanitize($p['category']) ?></strong>
                            <p class="mb-0 small">Save <?= formatCurrency($p['monthly_save_20pct']) ?>/month</p>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="glass-panel">
                    <h6>Category-wise table (SQL GROUP BY)</h6>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead><tr><th>Category</th><th>Spent</th><th>%</th><th>MoM</th><th>Freq</th></tr></thead>
                            <tbody>
                            <?php foreach ($categoryData as $row): ?>
                                <tr>
                                    <td><?= sanitize($row['category_name']) ?></td>
                                    <td><?= formatCurrency((float)$row['current_amt']) ?></td>
                                    <td><?= $row['pct'] ?>%</td>
                                    <td class="<?= $row['mom_change'] > 0 ? 'text-danger' : 'text-success' ?>"><?= $row['mom_change'] ?>%</td>
                                    <td><?= (int)$row['frequency'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <?php renderInsightPanel($insights['prediction'], 'Savings Recommendations', 'insightsPrediction'); ?>
    </section>

    <!-- Legacy comparison summary (preserved) -->
    <section class="glass-panel">
        <h5><i class="bi bi-clock-history"></i> Historical Comparison</h5>
        <div class="row text-center">
            <div class="col-md-4">
                <h6 class="text-muted">Best Month</h6>
                <?php if ($comparison['best_month']): ?>
                    <p class="mb-0"><?= monthName((int)$comparison['best_month']['expense_month']) ?> <?= $comparison['best_month']['expense_year'] ?></p>
                    <strong class="text-success"><?= formatCurrency((float)$comparison['best_month']['total_expenses']) ?></strong>
                <?php else: ?>—<?php endif; ?>
            </div>
            <div class="col-md-4">
                <h6 class="text-muted">Worst Month</h6>
                <?php if ($comparison['worst_month']): ?>
                    <p class="mb-0"><?= monthName((int)$comparison['worst_month']['expense_month']) ?> <?= $comparison['worst_month']['expense_year'] ?></p>
                    <strong class="text-danger"><?= formatCurrency((float)$comparison['worst_month']['total_expenses']) ?></strong>
                <?php else: ?>—<?php endif; ?>
            </div>
            <div class="col-md-4">
                <h6 class="text-muted">Savings Rate</h6>
                <strong><?= $comparison['savings_pct'] ?>%</strong>
            </div>
        </div>
    </section>
</main>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
