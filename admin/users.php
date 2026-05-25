<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdminLogin();

$pdo = getDBConnection();
$message = '';

if (isset($_GET['delete'])) {
    $uid = (int)$_GET['delete'];
    $pdo->prepare('DELETE FROM users WHERE user_id = ?')->execute([$uid]);
    logActivity($pdo, 'ADMIN_DELETE_USER', "Deleted user ID $uid", null, (int)$_SESSION['admin_id']);
    $message = 'User deleted (cascade removes related data).';
}

if (isset($_GET['toggle_block'])) {
    $uid = (int)$_GET['toggle_block'];
    $pdo->prepare('UPDATE users SET is_blocked = NOT is_blocked WHERE user_id = ?')->execute([$uid]);
    $message = 'User block status updated.';
}

$search = trim($_GET['search'] ?? '');
$filter = $_GET['filter'] ?? '';
$params = [];
$sql = 'SELECT u.*, vfs.total_income, vfs.total_expenses, vfs.balance
        FROM users u
        LEFT JOIN user_financial_summary vfs ON u.user_id = vfs.user_id
        WHERE 1=1';

if ($search) {
    $sql .= ' AND (u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
    $params = array_merge($params, ["%$search%", "%$search%", "%$search%"]);
}
if ($filter === 'blocked') {
    $sql .= ' AND u.is_blocked = 1';
} elseif ($filter === 'active') {
    $sql .= ' AND u.is_blocked = 0';
}
$sql .= ' ORDER BY u.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

$pageTitle = 'User Management';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="app-wrapper">
<?php require_once __DIR__ . '/../includes/admin_sidebar.php'; ?>
<main class="main-content">
    <h2 class="mb-4">User Management</h2>
    <?php if ($message): ?><div class="alert alert-success"><?= sanitize($message) ?></div><?php endif; ?>

    <form method="GET" class="filter-bar row g-2 mb-4">
        <div class="col-md-5"><input type="text" name="search" class="form-control" placeholder="Search name, email, phone..." value="<?= sanitize($search) ?>"></div>
        <div class="col-md-3">
            <select name="filter" class="form-select">
                <option value="">All Users</option>
                <option value="active" <?= $filter==='active'?'selected':'' ?>>Active Only</option>
                <option value="blocked" <?= $filter==='blocked'?'selected':'' ?>>Blocked Only</option>
            </select>
        </div>
        <div class="col-md-2"><button class="btn btn-primary w-100">Search</button></div>
    </form>

    <div class="card-panel table-responsive">
        <table class="table table-hover">
            <thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Income</th><th>Expenses</th><th>Balance</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><?= $u['user_id'] ?></td>
                    <td><?= sanitize($u['full_name']) ?></td>
                    <td><?= sanitize($u['email']) ?></td>
                    <td class="text-success"><?= formatCurrency((float)($u['total_income'] ?? 0)) ?></td>
                    <td class="text-danger"><?= formatCurrency((float)($u['total_expenses'] ?? 0)) ?></td>
                    <td><?= formatCurrency((float)($u['balance'] ?? 0)) ?></td>
                    <td><?= $u['is_blocked'] ? '<span class="badge bg-danger">Blocked</span>' : '<span class="badge bg-success">Active</span>' ?></td>
                    <td>
                        <a href="user_view.php?id=<?= $u['user_id'] ?>" class="btn btn-sm btn-info" title="View"><i class="bi bi-eye"></i></a>
                        <a href="user_edit.php?id=<?= $u['user_id'] ?>" class="btn btn-sm btn-warning"><i class="bi bi-pencil"></i></a>
                        <a href="?toggle_block=<?= $u['user_id'] ?>" class="btn btn-sm btn-secondary"><i class="bi bi-slash-circle"></i></a>
                        <a href="?delete=<?= $u['user_id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete user and ALL data?')"><i class="bi bi-trash"></i></a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
