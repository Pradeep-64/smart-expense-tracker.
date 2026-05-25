<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdminLogin();

$userId = (int)($_GET['id'] ?? 0);
$pageTitle = 'User Charts';
$loadCharts = true;
$bodyDataAttrs = 'data-chart-page="user" data-user-id="' . $userId . '"';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="app-wrapper">
<?php require_once __DIR__ . '/../includes/admin_sidebar.php'; ?>
<main class="main-content">
    <div class="d-flex justify-content-between mb-4">
        <h2>User Financial Charts #<?= $userId ?></h2>
        <a href="user_view.php?id=<?= $userId ?>" class="btn btn-secondary btn-sm">Back to Profile</a>
    </div>
    <div class="row g-3">
        <div class="col-lg-6"><div class="card-panel"><h5>Category Expenses</h5><div class="chart-container"><canvas id="pieCategory"></canvas></div></div></div>
        <div class="col-lg-6"><div class="card-panel"><h5>Payment Methods</h5><div class="chart-container"><canvas id="doughnutPayment"></canvas></div></div></div>
        <div class="col-lg-6"><div class="card-panel"><h5>Monthly Expenses</h5><div class="chart-container"><canvas id="barMonthly"></canvas></div></div></div>
        <div class="col-lg-6"><div class="card-panel"><h5>Income vs Expenses</h5><div class="chart-container"><canvas id="lineIncomeExpense"></canvas></div></div></div>
        <div class="col-lg-6"><div class="card-panel"><h5>Best vs Worst Month</h5><div class="chart-container"><canvas id="barCompare"></canvas></div></div></div>
        <div class="col-lg-6"><div class="card-panel"><h5>Savings Trend</h5><div class="chart-container"><canvas id="lineSavings"></canvas></div></div></div>
    </div>
</main></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
