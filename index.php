<?php
/**
 * Smart Expense Tracker — Homepage
 */
require_once __DIR__ . '/config/bootstrap.php';
$pageTitle = 'Home';
require_once __DIR__ . '/includes/header.php';
?>
<div class="landing-hero d-flex align-items-center">
    <div class="container py-5">
        <div class="row align-items-center">
            <div class="col-lg-7 text-center text-lg-start mb-5 mb-lg-0">
                <h1 class="display-4 fw-bold mb-3">Smart Expense Tracker</h1>
                <p class="lead mb-4 opacity-90">
                    Multi-User Financial Analytics &amp; Admin Monitoring System.
                    Professional expense management with advanced SQL analytics, charts, and real-time insights.
                </p>
                <div class="d-flex flex-wrap gap-2 justify-content-center justify-content-lg-start">
                    <span class="badge bg-light text-dark px-3 py-2">PHP + MySQL</span>
                    <span class="badge bg-light text-dark px-3 py-2">Chart.js</span>
                    <span class="badge bg-light text-dark px-3 py-2">Stored Procedures</span>
                    <span class="badge bg-light text-dark px-3 py-2">SQL Views</span>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="row g-3">
                    <div class="col-12">
                        <a href="<?= BASE_URL ?>/user/login.php" class="text-decoration-none">
                            <div class="landing-card p-4 text-white">
                                <i class="bi bi-person-circle fs-1 mb-2 d-block"></i>
                                <h4>User Panel</h4>
                                <p class="mb-0 small opacity-75">Track income, expenses, budgets &amp; analytics</p>
                            </div>
                        </a>
                    </div>
                    <div class="col-12">
                        <a href="<?= BASE_URL ?>/admin/login.php" class="text-decoration-none">
                            <div class="landing-card p-4 text-white">
                                <i class="bi bi-shield-lock fs-1 mb-2 d-block"></i>
                                <h4>Admin Panel</h4>
                                <p class="mb-0 small opacity-75">Monitor users, finances &amp; system activity</p>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <div class="row mt-5 pt-4 border-top border-light border-opacity-25">
            <div class="col-md-3 col-6 text-center mb-3">
                <h3 class="fw-bold">8+</h3><small>Database Tables</small>
            </div>
            <div class="col-md-3 col-6 text-center mb-3">
                <h3 class="fw-bold">4</h3><small>SQL Views</small>
            </div>
            <div class="col-md-3 col-6 text-center mb-3">
                <h3 class="fw-bold">4</h3><small>Stored Procedures</small>
            </div>
            <div class="col-md-3 col-6 text-center mb-3">
                <h3 class="fw-bold">3</h3><small>Triggers</small>
            </div>
        </div>
        <?php if (!isDatabaseAvailable()): ?>
        <div class="alert alert-warning mt-4 text-dark">
            <strong>Database not connected.</strong>
            Import <code>database/schema.sql</code> in phpMyAdmin, then open
            <a href="<?= BASE_URL ?>/database/install.php" class="alert-link">database/install.php</a>.
        </div>
        <?php endif; ?>
    </div>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
