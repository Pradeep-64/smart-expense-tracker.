<?php
require_once __DIR__ . '/../includes/auth.php';
requireUserLogin();

$pdo = getDBConnection();
$userId = currentUserId();
$categories = getCategories($pdo);
$message = '';
$year = (int)($_GET['year'] ?? date('Y'));
$month = (int)($_GET['month'] ?? date('m'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $amount = (float)($_POST['amount'] ?? 0);
    $catId = $_POST['category_id'] !== '' ? (int)$_POST['category_id'] : null;
    $bMonth = (int)$_POST['budget_month'];
    $bYear = (int)$_POST['budget_year'];
    if ($amount > 0) {
        $stmt = $pdo->prepare('INSERT INTO budgets (user_id, category_id, budget_month, budget_year, amount) VALUES (?,?,?,?,?)
            ON DUPLICATE KEY UPDATE amount = VALUES(amount)');
        $stmt->execute([$userId, $catId, $bMonth, $bYear, $amount]);
        $message = 'Budget saved successfully.';
    }
}

if (isset($_GET['delete'])) {
    $pdo->prepare('DELETE FROM budgets WHERE budget_id=? AND user_id=?')->execute([(int)$_GET['delete'], $userId]);
    $message = 'Budget removed.';
}

// Budget tracking with LEFT JOIN
$stmt = $pdo->prepare("
    SELECT b.*, c.category_name,
        COALESCE((SELECT SUM(amount) FROM expenses e 
            WHERE e.user_id = b.user_id 
            AND (b.category_id IS NULL OR e.category_id = b.category_id)
            AND MONTH(e.expense_date) = b.budget_month
            AND YEAR(e.expense_date) = b.budget_year), 0) AS spent
    FROM budgets b
    LEFT JOIN categories c ON b.category_id = c.category_id
    WHERE b.user_id = ? AND b.budget_month = ? AND b.budget_year = ?
    ORDER BY b.category_id IS NULL DESC, c.category_name
");
$stmt->execute([$userId, $month, $year]);
$budgets = $stmt->fetchAll();

$pageTitle = 'Budget Management';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="app-wrapper">
<?php require_once __DIR__ . '/../includes/user_sidebar.php'; ?>
<main class="main-content">
    <h2 class="mb-4">Budget Management</h2>
    <?php if ($message): ?><div class="alert alert-success"><?= sanitize($message) ?></div><?php endif; ?>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card-panel">
                <h5>Set Budget</h5>
                <form method="POST">
                    <div class="mb-2"><label class="form-label">Type</label>
                        <select name="category_id" class="form-select">
                            <option value="">Monthly Total Budget</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= $c['category_id'] ?>"><?= sanitize($c['category_name']) ?> (Category)</option>
                            <?php endforeach; ?>
                        </select></div>
                    <div class="row mb-2">
                        <div class="col-6"><label class="form-label">Month</label>
                            <select name="budget_month" class="form-select">
                                <?php for ($m=1;$m<=12;$m++): ?><option value="<?= $m ?>" <?= $month==$m?'selected':'' ?>><?= monthName($m) ?></option><?php endfor; ?>
                            </select></div>
                        <div class="col-6"><label class="form-label">Year</label>
                            <input type="number" name="budget_year" class="form-control" value="<?= $year ?>"></div>
                    </div>
                    <div class="mb-2"><label class="form-label">Budget Amount (₹)</label>
                        <input type="number" step="0.01" name="amount" class="form-control" required></div>
                    <button type="submit" class="btn btn-primary w-100">Save Budget</button>
                </form>
            </div>
        </div>
        <div class="col-md-8">
            <form method="GET" class="filter-bar d-flex gap-2 mb-3">
                <select name="month" class="form-select form-select-sm" style="max-width:150px">
                    <?php for ($m=1;$m<=12;$m++): ?><option value="<?= $m ?>" <?= $month==$m?'selected':'' ?>><?= monthName($m) ?></option><?php endfor; ?>
                </select>
                <input type="number" name="year" class="form-control form-control-sm" style="max-width:100px" value="<?= $year ?>">
                <button class="btn btn-sm btn-primary">View</button>
            </form>
            <?php foreach ($budgets as $b):
                $spent = (float)$b['spent'];
                $limit = (float)$b['amount'];
                $remaining = $limit - $spent;
                $pct = $limit > 0 ? min(100, round(($spent / $limit) * 100)) : 0;
                $exceeded = $spent > $limit;
            ?>
            <div class="card-panel mb-2 <?= $exceeded ? 'border-danger' : '' ?>">
                <div class="d-flex justify-content-between">
                    <strong><?= $b['category_name'] ? sanitize($b['category_name']) : 'Monthly Total' ?></strong>
                    <a href="?delete=<?= $b['budget_id'] ?>&month=<?= $month ?>&year=<?= $year ?>" class="text-danger small" onclick="return confirm('Delete?')">Remove</a>
                </div>
                <div class="progress mt-2" style="height:8px">
                    <div class="progress-bar <?= $exceeded ? 'bg-danger' : 'bg-primary' ?>" style="width:<?= $pct ?>%"></div>
                </div>
                <div class="d-flex justify-content-between mt-2 small">
                    <span>Spent: <?= formatCurrency($spent) ?> / <?= formatCurrency($limit) ?></span>
                    <span class="<?= $remaining < 0 ? 'text-danger fw-bold' : 'text-success' ?>">
                        <?= $exceeded ? '⚠ Exceeded by ' . formatCurrency(abs($remaining)) : 'Remaining: ' . formatCurrency($remaining) ?>
                    </span>
                </div>
            </div>
            <?php endforeach; ?>
            <?php if (empty($budgets)): ?><p class="text-muted">No budgets set for this period.</p><?php endif; ?>
        </div>
    </div>
</main></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
