<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdminLogin();

$pdo = getDBConnection();

// All users financial summary via VIEW
$users = $pdo->query('SELECT * FROM user_financial_summary ORDER BY total_expenses DESC')->fetchAll();

// RIGHT JOIN example - users without any financial activity
$inactive = $pdo->query("
    SELECT u.user_id, u.full_name, u.email
    FROM users u
    RIGHT JOIN (
        SELECT DISTINCT user_id FROM income
        UNION
        SELECT DISTINCT user_id FROM expenses
    ) active ON u.user_id = active.user_id
    WHERE active.user_id IS NULL
")->fetchAll();

$pageTitle = 'Financial Monitor';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="app-wrapper">
<?php require_once __DIR__ . '/../includes/admin_sidebar.php'; ?>
<main class="main-content">
    <h2 class="mb-4">Financial Monitoring</h2>
    <p class="text-muted">Data from SQL View: <code>user_financial_summary</code></p>

    <div class="card-panel table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>User</th><th>Email</th><th>Total Income</th><th>Total Expenses</th>
                    <th>Balance</th><th>Transactions</th><th>Member Since</th><th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= sanitize($u['full_name']) ?></td>
                    <td><?= sanitize($u['email']) ?></td>
                    <td class="text-success"><?= formatCurrency((float)$u['total_income']) ?></td>
                    <td class="text-danger"><?= formatCurrency((float)$u['total_expenses']) ?></td>
                    <td class="<?= $u['balance'] >= 0 ? 'text-success' : 'text-danger' ?>"><?= formatCurrency((float)$u['balance']) ?></td>
                    <td><?= (int)$u['expense_count'] ?></td>
                    <td><?= formatDate($u['member_since']) ?></td>
                    <td><a href="user_view.php?id=<?= $u['user_id'] ?>" class="btn btn-sm btn-primary">Monitor</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if (!empty($inactive)): ?>
    <div class="card-panel mt-4">
        <h5>Users With No Transactions (RIGHT JOIN)</h5>
        <ul>
        <?php foreach ($inactive as $u): ?>
            <li><?= sanitize($u['full_name']) ?> — <?= sanitize($u['email']) ?></li>
        <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>
</main></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
