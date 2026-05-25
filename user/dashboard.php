<?php
require_once __DIR__ . '/../includes/auth.php';

requireUserLogin();
$pdo = getDBConnection();
$userId = currentUserId();
$stats = getUserDashboardStats($pdo, $userId);
$suggestions = getSmartSuggestions($pdo, $userId);

// Unread notifications count
$nStmt = $pdo->prepare('SELECT COUNT(*) AS c FROM notifications WHERE user_id = ? AND is_read = 0');
$nStmt->execute([$userId]);
$unreadNotif = (int)$nStmt->fetch()['c'];

$pageTitle = 'Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="app-wrapper">
<?php require_once __DIR__ . '/../includes/user_sidebar.php'; ?>
<main class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-0">Financial Dashboard</h2>
            <p class="text-muted mb-0">Overview of your finances — <?= date('F Y') ?></p>
        </div>
        <?php if ($unreadNotif): ?>
        <a href="<?= BASE_URL ?>/user/notifications.php" class="btn btn-warning">
            <i class="bi bi-bell"></i> <?= $unreadNotif ?> Alerts
        </a>
        <?php endif; ?>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-6 col-xl-3">
            <div class="stat-card income">
                <div class="d-flex justify-content-between">
                    <div><span class="text-muted small">Total Income</span>
                        <div class="stat-value text-success" data-count="<?= $stats['total_income'] ?>" data-prefix="₹" data-decimal="1">₹0</div>
                    </div>
                    <div class="icon"><i class="bi bi-arrow-down-circle"></i></div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="stat-card expense">
                <div class="d-flex justify-content-between">
                    <div><span class="text-muted small">Total Expenses</span>
                        <div class="stat-value text-danger" data-count="<?= $stats['total_expenses'] ?>" data-prefix="₹" data-decimal="1">₹0</div>
                    </div>
                    <div class="icon"><i class="bi bi-arrow-up-circle"></i></div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="stat-card balance">
                <div class="d-flex justify-content-between">
                    <div><span class="text-muted small">Remaining Balance</span>
                        <div class="stat-value text-primary" data-count="<?= $stats['balance'] ?>" data-prefix="₹" data-decimal="1">₹0</div>
                    </div>
                    <div class="icon"><i class="bi bi-wallet2"></i></div>
                </div>
            </div>
        </div>
        <div class="col-md-6 col-xl-3">
            <div class="stat-card savings">
                <div class="d-flex justify-content-between">
                    <div><span class="text-muted small">Monthly Savings</span>
                        <div class="stat-value" data-count="<?= $stats['month_savings'] ?>" data-prefix="₹" data-decimal="1">₹0</div>
                    </div>
                    <div class="icon"><i class="bi bi-piggy-bank"></i></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card-panel">
                <h6><i class="bi bi-arrow-up text-danger"></i> Highest Spending Category</h6>
                <h4><?= sanitize($stats['highest_category']['category_name']) ?></h4>
                <p class="text-muted mb-0"><?= formatCurrency((float)$stats['highest_category']['total']) ?></p>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card-panel">
                <h6><i class="bi bi-arrow-down text-success"></i> Lowest Spending Category</h6>
                <h4><?= sanitize($stats['lowest_category']['category_name']) ?></h4>
                <p class="text-muted mb-0"><?= formatCurrency((float)$stats['lowest_category']['total']) ?></p>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card-panel">
                <div class="card-header-custom"><h5 class="mb-0">Recent Transactions</h5>
                    <a href="<?= BASE_URL ?>/user/expenses.php" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead><tr><th>Type</th><th>Label</th><th>Amount</th><th>Date</th></tr></thead>
                        <tbody>
                        <?php foreach ($stats['recent_transactions'] as $t): ?>
                            <tr>
                                <td><span class="badge <?= $t['type'] === 'income' ? 'badge-income' : 'badge-expense' ?>"><?= ucfirst($t['type']) ?></span></td>
                                <td><?= sanitize($t['label']) ?></td>
                                <td class="<?= $t['type'] === 'income' ? 'text-success' : 'text-danger' ?>"><?= formatCurrency((float)$t['amount']) ?></td>
                                <td><?= formatDate($t['tdate']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($stats['recent_transactions'])): ?>
                            <tr><td colspan="4" class="text-center text-muted">No transactions yet</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card-panel">
                <h5 class="mb-3"><i class="bi bi-lightbulb text-warning"></i> Smart Suggestions</h5>
                <?php foreach ($suggestions as $s): ?>
                    <div class="suggestion-box"><?= sanitize($s) ?></div>
                <?php endforeach; ?>
                <a href="<?= BASE_URL ?>/user/analytics.php" class="btn btn-primary btn-sm w-100 mt-2">
                    <i class="bi bi-stars"></i> Open AI Analytics Dashboard
                </a>
            </div>
        </div>
    </div>
</main>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
