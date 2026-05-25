<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdminLogin();

$pdo = getDBConnection();
$userId = (int)($_GET['id'] ?? 0);
$message = '';

$stmt = $pdo->prepare('SELECT * FROM users WHERE user_id = ?');
$stmt->execute([$userId]);
$user = $stmt->fetch();
if (!$user) { header('Location: users.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $blocked = isset($_POST['is_blocked']) ? 1 : 0;
    $stmt = $pdo->prepare('UPDATE users SET full_name=?, email=?, phone=?, is_blocked=? WHERE user_id=?');
    $stmt->execute([$name, $email, $phone, $blocked, $userId]);
    logActivity($pdo, 'ADMIN_EDIT_USER', "Updated user $userId", null, (int)$_SESSION['admin_id']);
    $message = 'User updated.';
    $stmt = $pdo->prepare('SELECT * FROM users WHERE user_id = ?');
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
}

$pageTitle = 'Edit User';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="app-wrapper">
<?php require_once __DIR__ . '/../includes/admin_sidebar.php'; ?>
<main class="main-content">
    <h2 class="mb-4">Edit User #<?= $userId ?></h2>
    <?php if ($message): ?><div class="alert alert-success"><?= sanitize($message) ?></div><?php endif; ?>
    <div class="card-panel col-lg-6">
        <form method="POST">
            <div class="mb-3"><label class="form-label">Full Name</label>
                <input type="text" name="full_name" class="form-control" value="<?= sanitize($user['full_name']) ?>" required></div>
            <div class="mb-3"><label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" value="<?= sanitize($user['email']) ?>" required></div>
            <div class="mb-3"><label class="form-label">Phone</label>
                <input type="text" name="phone" class="form-control" value="<?= sanitize($user['phone'] ?? '') ?>"></div>
            <div class="mb-3 form-check">
                <input type="checkbox" name="is_blocked" class="form-check-input" id="blocked" <?= $user['is_blocked'] ? 'checked' : '' ?>>
                <label class="form-check-label" for="blocked">Block User</label>
            </div>
            <button class="btn btn-primary">Save Changes</button>
            <a href="users.php" class="btn btn-secondary">Back</a>
            <a href="user_view.php?id=<?= $userId ?>" class="btn btn-info">View Profile</a>
        </form>
    </div>
</main></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
