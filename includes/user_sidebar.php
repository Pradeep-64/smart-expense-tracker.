<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$userName = $_SESSION['user_name'] ?? 'User';
?>
<div class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <i class="bi bi-wallet2"></i>
        <span>Expense Tracker</span>
    </div>
    <div class="sidebar-user">
        <div class="avatar"><?= strtoupper(substr($userName, 0, 1)) ?></div>
        <div>
            <strong><?= sanitize($userName) ?></strong>
            <small class="text-muted">User Panel</small>
        </div>
    </div>
    <nav class="sidebar-nav">
        <a href="<?= BASE_URL ?>/user/dashboard.php" class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a>
        <a href="<?= BASE_URL ?>/user/income.php" class="<?= $currentPage === 'income.php' ? 'active' : '' ?>">
            <i class="bi bi-cash-stack"></i> Income
        </a>
        <a href="<?= BASE_URL ?>/user/expenses.php" class="<?= $currentPage === 'expenses.php' ? 'active' : '' ?>">
            <i class="bi bi-cart3"></i> Expenses
        </a>
        <a href="<?= BASE_URL ?>/user/budgets.php" class="<?= $currentPage === 'budgets.php' ? 'active' : '' ?>">
            <i class="bi bi-piggy-bank"></i> Budgets
        </a>
        <a href="<?= BASE_URL ?>/user/analytics.php" class="<?= $currentPage === 'analytics.php' ? 'active' : '' ?>">
            <i class="bi bi-stars"></i> AI Analytics
            <span class="nav-badge">NEW</span>
        </a>
        <a href="<?= BASE_URL ?>/user/reports.php" class="<?= $currentPage === 'reports.php' ? 'active' : '' ?>">
            <i class="bi bi-file-earmark-bar-graph"></i> Reports
        </a>
        <a href="<?= BASE_URL ?>/user/charts.php" class="<?= $currentPage === 'charts.php' ? 'active' : '' ?>">
            <i class="bi bi-pie-chart"></i> Charts
        </a>
        <a href="<?= BASE_URL ?>/user/notifications.php" class="<?= $currentPage === 'notifications.php' ? 'active' : '' ?>">
            <i class="bi bi-bell"></i> Notifications
        </a>
        <a href="<?= BASE_URL ?>/user/profile.php" class="<?= $currentPage === 'profile.php' ? 'active' : '' ?>">
            <i class="bi bi-person"></i> Profile
        </a>
    </nav>
    <div class="sidebar-footer">
        <button type="button" class="btn btn-sm btn-outline-secondary w-100 mb-2" id="themeToggle">
            <i class="bi bi-moon-stars"></i> Toggle Theme
        </button>
        <a href="<?= BASE_URL ?>/user/logout.php" class="btn btn-danger btn-sm w-100">
            <i class="bi bi-box-arrow-right"></i> Logout
        </a>
    </div>
</div>
<button class="sidebar-toggle d-lg-none" id="sidebarToggle"><i class="bi bi-list"></i></button>
