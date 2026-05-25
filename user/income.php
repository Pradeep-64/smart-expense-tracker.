<?php
require_once __DIR__ . '/../includes/auth.php';
requireUserLogin();

$pdo = getDBConnection();
$userId = currentUserId();
$message = '';
$editRow = null;

// CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add' || $action === 'edit') {
        $source = trim($_POST['income_source'] ?? '');
        $amount = (float)($_POST['amount'] ?? 0);
        $date = $_POST['income_date'] ?? '';
        $desc = trim($_POST['description'] ?? '');
        if ($source && $amount > 0 && $date) {
            if ($action === 'add') {
                $stmt = $pdo->prepare('INSERT INTO income (user_id, income_source, amount, income_date, description) VALUES (?, ?, ?, ?, ?)');
                $stmt->execute([$userId, $source, $amount, $date, $desc]);
                $message = 'Income added successfully.';
            } else {
                $id = (int)$_POST['income_id'];
                $stmt = $pdo->prepare('UPDATE income SET income_source=?, amount=?, income_date=?, description=? WHERE income_id=? AND user_id=?');
                $stmt->execute([$source, $amount, $date, $desc, $id, $userId]);
                $message = 'Income updated.';
            }
        }
    }
}

if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare('DELETE FROM income WHERE income_id=? AND user_id=?');
    $stmt->execute([(int)$_GET['delete'], $userId]);
    $message = 'Income deleted.';
}

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM income WHERE income_id=? AND user_id=?');
    $stmt->execute([(int)$_GET['edit'], $userId]);
    $editRow = $stmt->fetch();
}

// Filters
$filters = [
    'date_from' => $_GET['date_from'] ?? '',
    'date_to' => $_GET['date_to'] ?? '',
    'month' => $_GET['month'] ?? '',
    'year' => $_GET['year'] ?? '',
    'amount_min' => $_GET['amount_min'] ?? '',
    'amount_max' => $_GET['amount_max'] ?? '',
];
$params = [$userId];
$sql = 'SELECT * FROM income WHERE user_id = ?';
$sql .= buildDateFilter('income_date', $filters, $params);
if ($filters['amount_min'] !== '') { $sql .= ' AND amount >= ?'; $params[] = (float)$filters['amount_min']; }
if ($filters['amount_max'] !== '') { $sql .= ' AND amount <= ?'; $params[] = (float)$filters['amount_max']; }
$sql .= ' ORDER BY income_date DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$records = $stmt->fetchAll();

$totalStmt = $pdo->prepare('SELECT COALESCE(SUM(amount),0) AS t FROM income WHERE user_id=?');
$totalStmt->execute([$userId]);
$total = (float)$totalStmt->fetch()['t'];

$pageTitle = 'Income Management';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="app-wrapper">
<?php require_once __DIR__ . '/../includes/user_sidebar.php'; ?>
<main class="main-content">
    <h2 class="mb-4">Income Management</h2>
    <?php if ($message): ?><div class="alert alert-success alert-dismissible"><?= sanitize($message) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif; ?>

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card-panel">
                <h5><?= $editRow ? 'Edit Income' : 'Add Income' ?></h5>
                <form method="POST">
                    <input type="hidden" name="action" value="<?= $editRow ? 'edit' : 'add' ?>">
                    <?php if ($editRow): ?><input type="hidden" name="income_id" value="<?= $editRow['income_id'] ?>"><?php endif; ?>
                    <div class="mb-2"><label class="form-label">Income Source</label>
                        <input type="text" name="income_source" class="form-control" required value="<?= sanitize($editRow['income_source'] ?? '') ?>"></div>
                    <div class="mb-2"><label class="form-label">Amount (₹)</label>
                        <input type="number" step="0.01" name="amount" class="form-control" required value="<?= $editRow['amount'] ?? '' ?>"></div>
                    <div class="mb-2"><label class="form-label">Date</label>
                        <input type="date" name="income_date" class="form-control" required value="<?= $editRow['income_date'] ?? date('Y-m-d') ?>"></div>
                    <div class="mb-2"><label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="2"><?= sanitize($editRow['description'] ?? '') ?></textarea></div>
                    <button type="submit" class="btn btn-success w-100"><?= $editRow ? 'Update' : 'Add Income' ?></button>
                    <?php if ($editRow): ?><a href="income.php" class="btn btn-secondary w-100 mt-2">Cancel</a><?php endif; ?>
                </form>
            </div>
            <div class="stat-card income mt-3">
                <span class="text-muted small">Total Income (All Time)</span>
                <div class="stat-value text-success"><?= formatCurrency($total) ?></div>
            </div>
        </div>
        <div class="col-lg-8">
            <form method="GET" class="filter-bar row g-2">
                <div class="col-md-2"><input type="date" name="date_from" class="form-control form-control-sm" value="<?= sanitize($filters['date_from']) ?>" placeholder="From"></div>
                <div class="col-md-2"><input type="date" name="date_to" class="form-control form-control-sm" value="<?= sanitize($filters['date_to']) ?>"></div>
                <div class="col-md-2"><select name="month" class="form-select form-select-sm"><option value="">Month</option>
                    <?php for ($m=1;$m<=12;$m++): ?><option value="<?= $m ?>" <?= $filters['month']==$m?'selected':'' ?>><?= monthName($m) ?></option><?php endfor; ?>
                </select></div>
                <div class="col-md-2"><input type="number" name="year" class="form-control form-control-sm" placeholder="Year" value="<?= sanitize($filters['year']) ?>"></div>
                <div class="col-md-2"><input type="number" name="amount_min" class="form-control form-control-sm" placeholder="Min ₹" value="<?= sanitize($filters['amount_min']) ?>"></div>
                <div class="col-md-2"><button class="btn btn-primary btn-sm w-100">Filter</button></div>
            </form>
            <div class="card-panel">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead><tr><th>Source</th><th>Amount</th><th>Date</th><th>Description</th><th>Actions</th></tr></thead>
                        <tbody>
                        <?php foreach ($records as $r): ?>
                            <tr>
                                <td><?= sanitize($r['income_source']) ?></td>
                                <td class="text-success fw-bold"><?= formatCurrency((float)$r['amount']) ?></td>
                                <td><?= formatDate($r['income_date']) ?></td>
                                <td><?= sanitize($r['description'] ?? '-') ?></td>
                                <td>
                                    <a href="?edit=<?= $r['income_id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                                    <a href="?delete=<?= $r['income_id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete?')"><i class="bi bi-trash"></i></a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</main></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
