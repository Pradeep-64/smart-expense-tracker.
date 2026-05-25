<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdminLogin();

$pdo = getDBConnection();

// System monthly trends - GROUP BY + HAVING
$monthly = $pdo->query("
    SELECT YEAR(expense_date) AS y, MONTH(expense_date) AS m,
           SUM(amount) AS total_expenses,
           COUNT(*) AS cnt
    FROM expenses
    GROUP BY YEAR(expense_date), MONTH(expense_date)
    HAVING total_expenses > 0
    ORDER BY y DESC, m DESC
    LIMIT 12
")->fetchAll();

// Category distribution system-wide
$categories = $pdo->query("
    SELECT c.category_name, SUM(e.amount) AS total, COUNT(*) AS cnt,
           ROUND(SUM(e.amount)*100.0/(SELECT SUM(amount) FROM expenses),2) AS pct
    FROM expenses e
    INNER JOIN categories c ON e.category_id = c.category_id
    GROUP BY c.category_id, c.category_name
    ORDER BY total DESC
")->fetchAll();

// Nested query: users spending above average
$aboveAvg = $pdo->query("
    SELECT u.user_id, u.full_name, u.email, SUM(e.amount) AS user_total
    FROM users u
    INNER JOIN expenses e ON u.user_id = e.user_id
    GROUP BY u.user_id, u.full_name, u.email
    HAVING user_total > (
        SELECT AVG(user_sum) FROM (
            SELECT SUM(amount) AS user_sum FROM expenses GROUP BY user_id
        ) avg_table
    )
    ORDER BY user_total DESC
")->fetchAll();

$pageTitle = 'System Analytics';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="app-wrapper">
<?php require_once __DIR__ . '/../includes/admin_sidebar.php'; ?>
<main class="main-content">
    <h2 class="mb-4">System Analytics</h2>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card-panel">
                <h5>Monthly System Expenses (GROUP BY + HAVING)</h5>
                <table class="table table-sm">
                    <thead><tr><th>Month</th><th>Total</th><th>Count</th></tr></thead>
                    <tbody>
                    <?php foreach ($monthly as $m): ?>
                        <tr>
                            <td><?= monthName((int)$m['m']) ?> <?= $m['y'] ?></td>
                            <td><?= formatCurrency((float)$m['total_expenses']) ?></td>
                            <td><?= $m['cnt'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card-panel">
                <h5>System Category Distribution</h5>
                <table class="table table-sm">
                    <thead><tr><th>Category</th><th>Total</th><th>%</th></tr></thead>
                    <tbody>
                    <?php foreach ($categories as $c): ?>
                        <tr>
                            <td><?= sanitize($c['category_name']) ?></td>
                            <td><?= formatCurrency((float)$c['total']) ?></td>
                            <td><?= $c['pct'] ?>%</td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card-panel mt-3">
        <h5>Users Above Average Spending (Nested Subquery)</h5>
        <table class="table">
            <thead><tr><th>User</th><th>Email</th><th>Total Expenses</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($aboveAvg as $u): ?>
                <tr>
                    <td><?= sanitize($u['full_name']) ?></td>
                    <td><?= sanitize($u['email']) ?></td>
                    <td class="text-danger"><?= formatCurrency((float)$u['user_total']) ?></td>
                    <td><a href="user_view.php?id=<?= $u['user_id'] ?? '' ?>">View</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
