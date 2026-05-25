<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$adminName = $_SESSION['admin_name'] ?? 'Admin';
?>
<div class="sidebar sidebar-admin" id="sidebar">
    <div class="sidebar-brand">
        <i class="bi bi-shield-lock"></i>
        <span>Admin Console</span>
    </div>
    <div class="sidebar-user">
        <div class="avatar bg-danger"><?= strtoupper(substr($adminName, 0, 1)) ?></div>
        <div>
            <strong><?= sanitize($adminName) ?></strong>
            <small class="text-muted">Administrator</small>
        </div>
    </div>
    <nav class="sidebar-nav">
        <a href="<?= BASE_URL ?>/admin/dashboard.php" class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
            <i class="bi bi-grid"></i> Dashboard
        </a>
        <a href="<?= BASE_URL ?>/admin/users.php" class="<?= in_array($currentPage, ['users.php','user_view.php','user_edit.php']) ? 'active' : '' ?>">
            <i class="bi bi-people"></i> User Management
        </a>
        <a href="<?= BASE_URL ?>/admin/financial_monitor.php" class="<?= $currentPage === 'financial_monitor.php' ? 'active' : '' ?>">
            <i class="bi bi-currency-rupee"></i> Financial Monitor
        </a>
        <a href="<?= BASE_URL ?>/admin/analytics.php" class="<?= $currentPage === 'analytics.php' ? 'active' : '' ?>">
            <i class="bi bi-bar-chart-line"></i> System Analytics
        </a>
        <a href="<?= BASE_URL ?>/admin/charts.php" class="<?= $currentPage === 'charts.php' ? 'active' : '' ?>">
            <i class="bi bi-graph-up"></i> Charts
        </a>
        <a href="<?= BASE_URL ?>/admin/activity_logs.php" class="<?= $currentPage === 'activity_logs.php' ? 'active' : '' ?>">
            <i class="bi bi-journal-text"></i> Activity Logs
        </a>
    </nav>
    <div class="sidebar-footer">
        <button type="button" class="btn btn-sm btn-outline-light w-100 mb-2" id="themeToggle">
            <i class="bi bi-moon-stars"></i> Theme
        </button>
        <a href="<?= BASE_URL ?>/admin/logout.php" class="btn btn-outline-light btn-sm w-100">
            <i class="bi bi-box-arrow-right"></i> Logout
        </a>
    </div>
</div>
<button class="sidebar-toggle d-lg-none" id="sidebarToggle"><i class="bi bi-list"></i></button>
