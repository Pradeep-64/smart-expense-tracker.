<?php
/**
 * Admin view of any user's complete financial data
 */
require_once __DIR__ . '/../includes/auth.php';
requireAdminLogin();

$pdo = getDBConnection();
$userId = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare('SELECT * FROM user_financial_summary WHERE user_id = ?');
$stmt->execute([$userId]);
$summary = $stmt->fetch();
if (!$summary) { header('Location: users.php'); exit; }

// Stored procedure for full summary
$stmt = $pdo->prepare('CALL sp_user_financial_summary(?)');
$stmt->execute([$userId]);
$stmt->closeCursor();

$income = $pdo->prepare('SELECT * FROM income WHERE user_id=? ORDER BY income_date DESC LIMIT 10');
$income->execute([$userId]);

$expenses = $pdo->prepare('
    SELECT e.*, c.category_name FROM expenses e
    INNER JOIN categories c ON e.category_id = c.category_id
    WHERE e.user_id=? ORDER BY e.expense_date DESC LIMIT 10');
$expenses->execute([$userId]);

$budgets = $pdo->prepare('
    SELECT b.*, c.category_name FROM budgets b
    LEFT JOIN categories c ON b.category_id = c.category_id
    WHERE b.user_id=? ORDER BY b.budget_year DESC, b.budget_month DESC LIMIT 8');
$budgets->execute([$userId]);

$categoryAnalysis = $pdo->prepare('SELECT * FROM category_analysis WHERE user_id=? ORDER BY total_spent DESC');
$categoryAnalysis->execute([$userId]);

$suggestions = getSmartSuggestions($pdo, $userId);
$comparison = getComparisonAnalytics($pdo, $userId);

$pageTitle = 'User Profile - ' . $summary['full_name'];
require_once __DIR__ . '/../includes/header.php';
?>
<div class="app-wrapper">
<?php require_once __DIR__ . '/../includes/admin_sidebar.php'; ?>
<main class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h2><?= sanitize($summary['full_name']) ?></h2>
            <p class="text-muted mb-0"><?= sanitize($summary['email']) ?> — Full Financial Monitor</p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= BASE_URL ?>/reports/export_pdf.php?user_id=<?= $userId ?>" target="_blank" class="btn btn-danger btn-sm">Export PDF</a>
            <a href="<?= BASE_URL ?>/reports/export_csv.php?user_id=<?= $userId ?>" class="btn btn-success btn-sm">Export Excel</a>
            <a href="user_edit.php?id=<?= $userId ?>" class="btn btn-warning btn-sm">Edit User</a>
            <a href="users.php" class="btn btn-secondary btn-sm">Back</a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="stat-card income"><span class="text-muted small">Income</span>
            <div class="stat-value text-success"><?= formatCurrency((float)$summary['total_income']) ?></div></div></div>
        <div class="col-md-3"><div class="stat-card expense"><span class="text-muted small">Expenses</span>
            <div class="stat-value text-danger"><?= formatCurrency((float)$summary['total_expenses']) ?></div></div></div>
        <div class="col-md-3"><div class="stat-card balance"><span class="text-muted small">Balance</span>
            <div class="stat-value"><?= formatCurrency((float)$summary['balance']) ?></div></div></div>
        <div class="col-md-3"><div class="stat-card"><span class="text-muted small">Transactions</span>
            <div class="stat-value"><?= (int)$summary['expense_count'] ?></div></div></div>
    </div>

    <ul class="nav nav-tabs mb-3" role="tablist">
        <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#income-tab">Income</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#expense-tab">Expenses</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#budget-tab">Budgets</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#analytics-tab">Analytics</button></li>
        <li class="nav-item"><a class="nav-link" href="user_charts.php?id=<?= $userId ?>">Charts</a></li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="income-tab">
            <div class="card-panel table-responsive">
                <table class="table table-sm"><thead><tr><th>Source</th><th>Amount</th><th>Date</th></tr></thead>
                <tbody><?php while ($r = $income->fetch()): ?>
                    <tr><td><?= sanitize($r['income_source']) ?></td><td><?= formatCurrency((float)$r['amount']) ?></td><td><?= formatDate($r['income_date']) ?></td></tr>
                <?php endwhile; ?></tbody></table>
            </div>
        </div>
        <div class="tab-pane fade" id="expense-tab">
            <div class="card-panel table-responsive">
                <table class="table table-sm"><thead><tr><th>Category</th><th>Amount</th><th>Payment</th><th>Date</th></tr></thead>
                <tbody><?php while ($r = $expenses->fetch()): ?>
                    <tr><td><?= sanitize($r['category_name']) ?></td><td><?= formatCurrency((float)$r['amount']) ?></td><td><?= sanitize($r['payment_method']) ?></td><td><?= formatDate($r['expense_date']) ?></td></tr>
                <?php endwhile; ?></tbody></table>
            </div>
        </div>
        <div class="tab-pane fade" id="budget-tab">
            <div class="card-panel">
                <?php while ($b = $budgets->fetch()): ?>
                    <p><?= $b['category_name'] ? sanitize($b['category_name']) : 'Monthly' ?> — <?= monthName((int)$b['budget_month']) ?> <?= $b['budget_year'] ?>: <?= formatCurrency((float)$b['amount']) ?></p>
                <?php endwhile; ?>
            </div>
        </div>
        <div class="tab-pane fade" id="analytics-tab">
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="card-panel">
                        <h5>Category Analysis</h5>
                        <table class="table table-sm">
                        <?php while ($c = $categoryAnalysis->fetch()): ?>
                            <tr><td><?= sanitize($c['category_name']) ?></td><td><?= formatCurrency((float)$c['total_spent']) ?></td><td><?= $c['percentage_of_total'] ?>%</td></tr>
                        <?php endwhile; ?>
                        </table>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card-panel">
                        <h5>Smart Suggestions</h5>
                        <?php foreach ($suggestions as $s): ?><div class="suggestion-box"><?= sanitize($s) ?></div><?php endforeach; ?>
                        <hr>
                        <p><strong>Expense Growth:</strong> <?= $comparison['expense_growth_pct'] ?>%</p>
                        <p><strong>Savings Rate:</strong> <?= $comparison['savings_pct'] ?>%</p>
                    </div>
                </div>
            </div>
            <div class="mt-3">
                <a href="<?= BASE_URL ?>/charts/user_chart_data.php?user_id=<?= $userId ?>" target="_blank" class="btn btn-outline-primary btn-sm">View Chart JSON API</a>
            </div>
        </div>
    </div>
</main></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
