<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdminLogin();

$pdo = getDBConnection();

// System-wide stats with nested queries and JOINs
$stats = $pdo->query("
    SELECT 
        (SELECT COUNT(*) FROM users) AS total_users,
        (SELECT COUNT(*) FROM users WHERE is_blocked = 0) AS active_users,
        (SELECT COUNT(*) FROM expenses) + (SELECT COUNT(*) FROM income) AS total_transactions,
        (SELECT COALESCE(SUM(amount),0) FROM income) AS total_income,
        (SELECT COALESCE(SUM(amount),0) FROM expenses) AS total_expenses
")->fetch();

// Highest spending user - correlated subquery
$topSpender = $pdo->query("
    SELECT u.full_name, u.email, SUM(e.amount) AS total
    FROM users u
    INNER JOIN expenses e ON u.user_id = e.user_id
    GROUP BY u.user_id, u.full_name, u.email
    ORDER BY total DESC
    LIMIT 1
")->fetch();

// Most active user (most transactions)
$mostActive = $pdo->query("
    SELECT u.full_name, COUNT(*) AS cnt
    FROM users u
    INNER JOIN expenses e ON u.user_id = e.user_id
    GROUP BY u.user_id, u.full_name
    ORDER BY cnt DESC
    LIMIT 1
")->fetch();

// Most used category
$topCategory = $pdo->query("
    SELECT c.category_name, SUM(e.amount) AS total
    FROM expenses e
    INNER JOIN categories c ON e.category_id = c.category_id
    GROUP BY c.category_id
    ORDER BY total DESC
    LIMIT 1
")->fetch();

// Most used payment method
$topPayment = $pdo->query("
    SELECT payment_method, COUNT(*) AS cnt
    FROM expenses
    GROUP BY payment_method
    ORDER BY cnt DESC
    LIMIT 1
")->fetch();

// Recent activity
$logs = $pdo->query("
    SELECT al.*, u.full_name
    FROM activity_logs al
    LEFT JOIN users u ON al.user_id = u.user_id
    ORDER BY al.created_at DESC
    LIMIT 10
")->fetchAll();

$pageTitle = 'Admin Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="app-wrapper">
<?php require_once __DIR__ . '/../includes/admin_sidebar.php'; ?>
<main class="main-content">
    <h2 class="mb-4">System Dashboard</h2>
    <div class="row g-3 mb-4">
        <div class="col-md-4 col-lg-2">
            <div class="stat-card"><span class="text-muted small">Total Users</span>
                <div class="stat-value" data-count="<?= $stats['total_users'] ?>">0</div></div>
        </div>
        <div class="col-md-4 col-lg-2">
            <div class="stat-card"><span class="text-muted small">Active Users</span>
                <div class="stat-value text-success" data-count="<?= $stats['active_users'] ?>">0</div></div>
        </div>
        <div class="col-md-4 col-lg-2">
            <div class="stat-card"><span class="text-muted small">Transactions</span>
                <div class="stat-value" data-count="<?= $stats['total_transactions'] ?>">0</div></div>
        </div>
        <div class="col-md-4 col-lg-3">
            <div class="stat-card income"><span class="text-muted small">System Income</span>
                <div class="stat-value text-success" data-count="<?= $stats['total_income'] ?>" data-prefix="₹" data-decimal="1">₹0</div></div>
        </div>
        <div class="col-md-4 col-lg-3">
            <div class="stat-card expense"><span class="text-muted small">System Expenses</span>
                <div class="stat-value text-danger" data-count="<?= $stats['total_expenses'] ?>" data-prefix="₹" data-decimal="1">₹0</div></div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-6 col-lg-3">
            <div class="card-panel">
                <h6 class="text-muted">Highest Spending User</h6>
                <h5><?= sanitize($topSpender['full_name'] ?? 'N/A') ?></h5>
                <p class="text-danger mb-0"><?= $topSpender ? formatCurrency((float)$topSpender['total']) : '-' ?></p>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="card-panel">
                <h6 class="text-muted">Most Active User</h6>
                <h5><?= sanitize($mostActive['full_name'] ?? 'N/A') ?></h5>
                <p class="mb-0"><?= (int)($mostActive['cnt'] ?? 0) ?> transactions</p>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="card-panel">
                <h6 class="text-muted">Top Category</h6>
                <h5><?= sanitize($topCategory['category_name'] ?? 'N/A') ?></h5>
                <p class="mb-0"><?= $topCategory ? formatCurrency((float)$topCategory['total']) : '-' ?></p>
            </div>
        </div>
        <div class="col-md-6 col-lg-3">
            <div class="card-panel">
                <h6 class="text-muted">Top Payment Method</h6>
                <h5><?= sanitize($topPayment['payment_method'] ?? 'N/A') ?></h5>
                <p class="mb-0"><?= (int)($topPayment['cnt'] ?? 0) ?> uses</p>
            </div>
        </div>
    </div>

    <div class="card-panel">
        <h5>Recent Activity Logs (Trigger + Manual)</h5>
        <table class="table table-sm">
            <thead><tr><th>User</th><th>Action</th><th>Description</th><th>Time</th></tr></thead>
            <tbody>
            <?php foreach ($logs as $log): ?>
                <tr>
                    <td><?= sanitize($log['full_name'] ?? 'System/Admin') ?></td>
                    <td><code><?= sanitize($log['action_type']) ?></code></td>
                    <td><?= sanitize($log['action_description']) ?></td>
                    <td><?= date('d M H:i', strtotime($log['created_at'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <a href="<?= BASE_URL ?>/admin/activity_logs.php" class="btn btn-sm btn-outline-primary">View All Logs</a>
    </div>
</main></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
