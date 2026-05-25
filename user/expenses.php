<?php
require_once __DIR__ . '/../includes/auth.php';
requireUserLogin();

$pdo = getDBConnection();
$userId = currentUserId();
$categories = getCategories($pdo);
$message = '';
$editRow = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $catId = (int)($_POST['category_id'] ?? 0);
    $amount = (float)($_POST['amount'] ?? 0);
    $payment = $_POST['payment_method'] ?? '';
    $date = $_POST['expense_date'] ?? '';
    $desc = trim($_POST['description'] ?? '');

    if ($catId && $amount > 0 && $date && in_array($payment, PAYMENT_METHODS)) {
        if ($action === 'add') {
            $stmt = $pdo->prepare('INSERT INTO expenses (user_id, category_id, amount, payment_method, expense_date, description) VALUES (?,?,?,?,?,?)');
            $stmt->execute([$userId, $catId, $amount, $payment, $date, $desc]);
            $message = 'Expense added. Budget alerts may trigger automatically.';
        } elseif ($action === 'edit') {
            $id = (int)$_POST['expense_id'];
            $stmt = $pdo->prepare('UPDATE expenses SET category_id=?, amount=?, payment_method=?, expense_date=?, description=? WHERE expense_id=? AND user_id=?');
            $stmt->execute([$catId, $amount, $payment, $date, $desc, $id, $userId]);
            $message = 'Expense updated.';
        }
    }
}

if (isset($_GET['delete'])) {
    $pdo->prepare('DELETE FROM expenses WHERE expense_id=? AND user_id=?')->execute([(int)$_GET['delete'], $userId]);
    $message = 'Expense deleted.';
}

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM expenses WHERE expense_id=? AND user_id=?');
    $stmt->execute([(int)$_GET['edit'], $userId]);
    $editRow = $stmt->fetch();
}

$filters = [
    'date_from' => $_GET['date_from'] ?? '',
    'date_to' => $_GET['date_to'] ?? '',
    'month' => $_GET['month'] ?? '',
    'year' => $_GET['year'] ?? '',
    'category_id' => $_GET['category_id'] ?? '',
    'payment_method' => $_GET['payment_method'] ?? '',
    'amount_min' => $_GET['amount_min'] ?? '',
    'amount_max' => $_GET['amount_max'] ?? '',
];
$params = [$userId];
$sql = 'SELECT e.*, c.category_name FROM expenses e INNER JOIN categories c ON e.category_id = c.category_id WHERE e.user_id = ?';
$sql .= buildDateFilter('e.expense_date', $filters, $params);
if ($filters['category_id']) { $sql .= ' AND e.category_id = ?'; $params[] = (int)$filters['category_id']; }
if ($filters['payment_method']) { $sql .= ' AND e.payment_method = ?'; $params[] = $filters['payment_method']; }
if ($filters['amount_min'] !== '') { $sql .= ' AND e.amount >= ?'; $params[] = (float)$filters['amount_min']; }
if ($filters['amount_max'] !== '') { $sql .= ' AND e.amount <= ?'; $params[] = (float)$filters['amount_max']; }
$sql .= ' ORDER BY e.expense_date DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$records = $stmt->fetchAll();

$pageTitle = 'Expense Management';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="app-wrapper">
<?php require_once __DIR__ . '/../includes/user_sidebar.php'; ?>
<main class="main-content">
    <h2 class="mb-4">Expense Management</h2>
    <?php if ($message): ?><div class="alert alert-success"><?= sanitize($message) ?></div><?php endif; ?>
    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card-panel">
                <h5><?= $editRow ? 'Edit Expense' : 'Add Expense' ?></h5>
                <form method="POST">
                    <input type="hidden" name="action" value="<?= $editRow ? 'edit' : 'add' ?>">
                    <?php if ($editRow): ?><input type="hidden" name="expense_id" value="<?= $editRow['expense_id'] ?>"><?php endif; ?>
                    <div class="mb-2"><label class="form-label">Category</label>
                        <select name="category_id" class="form-select" required>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= $c['category_id'] ?>" <?= ($editRow['category_id'] ?? '') == $c['category_id'] ? 'selected' : '' ?>><?= sanitize($c['category_name']) ?></option>
                            <?php endforeach; ?>
                        </select></div>
                    <div class="mb-2"><label class="form-label">Amount</label>
                        <input type="number" step="0.01" name="amount" class="form-control" required value="<?= $editRow['amount'] ?? '' ?>"></div>
                    <div class="mb-2"><label class="form-label">Payment Method</label>
                        <select name="payment_method" class="form-select" required>
                            <?php foreach (PAYMENT_METHODS as $pm): ?>
                                <option <?= ($editRow['payment_method'] ?? '') === $pm ? 'selected' : '' ?>><?= $pm ?></option>
                            <?php endforeach; ?>
                        </select></div>
                    <div class="mb-2"><label class="form-label">Date</label>
                        <input type="date" name="expense_date" class="form-control" required value="<?= $editRow['expense_date'] ?? date('Y-m-d') ?>"></div>
                    <div class="mb-2"><label class="form-label">Description</label>
                        <textarea name="description" class="form-control" rows="2"><?= sanitize($editRow['description'] ?? '') ?></textarea></div>
                    <button type="submit" class="btn btn-danger w-100"><?= $editRow ? 'Update' : 'Add Expense' ?></button>
                    <?php if ($editRow): ?><a href="expenses.php" class="btn btn-secondary w-100 mt-2">Cancel</a><?php endif; ?>
                </form>
            </div>
        </div>
        <div class="col-lg-8">
            <form method="GET" class="filter-bar row g-2">
                <div class="col-md-2"><input type="date" name="date_from" class="form-control form-control-sm" value="<?= sanitize($filters['date_from']) ?>"></div>
                <div class="col-md-2"><select name="category_id" class="form-select form-select-sm"><option value="">Category</option>
                    <?php foreach ($categories as $c): ?><option value="<?= $c['category_id'] ?>" <?= $filters['category_id']==$c['category_id']?'selected':'' ?>><?= sanitize($c['category_name']) ?></option><?php endforeach; ?>
                </select></div>
                <div class="col-md-2"><select name="payment_method" class="form-select form-select-sm"><option value="">Payment</option>
                    <?php foreach (PAYMENT_METHODS as $pm): ?><option <?= $filters['payment_method']===$pm?'selected':'' ?>><?= $pm ?></option><?php endforeach; ?>
                </select></div>
                <div class="col-md-2"><input type="number" name="month" class="form-control form-control-sm" placeholder="Month" value="<?= sanitize($filters['month']) ?>"></div>
                <div class="col-md-2"><input type="number" name="year" class="form-control form-control-sm" placeholder="Year" value="<?= sanitize($filters['year']) ?>"></div>
                <div class="col-md-2"><button class="btn btn-primary btn-sm w-100">Filter</button></div>
            </form>
            <div class="card-panel table-responsive">
                <table class="table table-hover">
                    <thead><tr><th>Category</th><th>Amount</th><th>Payment</th><th>Date</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($records as $r): ?>
                        <tr>
                            <td><span class="badge bg-secondary"><?= sanitize($r['category_name']) ?></span></td>
                            <td class="text-danger fw-bold"><?= formatCurrency((float)$r['amount']) ?></td>
                            <td><?= sanitize($r['payment_method']) ?></td>
                            <td><?= formatDate($r['expense_date']) ?></td>
                            <td>
                                <a href="?edit=<?= $r['expense_id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                                <a href="?delete=<?= $r['expense_id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Delete?')"><i class="bi bi-trash"></i></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
