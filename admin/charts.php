<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdminLogin();

$pageTitle = 'Admin Charts';
$loadCharts = true;
$bodyDataAttrs = 'data-chart-page="admin"';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="app-wrapper">
<?php require_once __DIR__ . '/../includes/admin_sidebar.php'; ?>
<main class="main-content">
    <h2 class="mb-4">System Charts</h2>
    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card-panel">
                <h5>Top Spenders (Bar Chart)</h5>
                <div class="chart-container"><canvas id="adminUserChart"></canvas></div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card-panel">
                <h5>System Category Distribution (Pie)</h5>
                <div class="chart-container"><canvas id="adminCategoryChart"></canvas></div>
            </div>
        </div>
    </div>
</main></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
