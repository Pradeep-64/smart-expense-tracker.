<?php
require_once __DIR__ . '/../includes/auth.php';
requireUserLogin();

$pdo = getDBConnection();
$userId = currentUserId();
$message = '';

$stmt = $pdo->prepare('SELECT * FROM users WHERE user_id = ?');
$stmt->execute([$userId]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'profile';
    if ($action === 'profile') {
        $name = trim($_POST['full_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $pdo->prepare('UPDATE users SET full_name=?, phone=? WHERE user_id=?')->execute([$name, $phone, $userId]);
        $_SESSION['user_name'] = $name;
        $message = 'Profile updated.';
    } elseif ($action === 'password') {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        if (password_verify($current, $user['password_hash']) && strlen($new) >= 6) {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $pdo->prepare('UPDATE users SET password_hash=? WHERE user_id=?')->execute([$hash, $userId]);
            $message = 'Password changed successfully.';
        } else {
            $message = 'Invalid current password or new password too short.';
        }
    }
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
}

// Financial summary from view
$stmt = $pdo->prepare('SELECT * FROM user_financial_summary WHERE user_id = ?');
$stmt->execute([$userId]);
$summary = $stmt->fetch();

$pageTitle = 'Profile';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="app-wrapper">
<?php require_once __DIR__ . '/../includes/user_sidebar.php'; ?>
<main class="main-content">
    <h2 class="mb-4">My Profile</h2>
    <?php if ($message): ?><div class="alert alert-info"><?= sanitize($message) ?></div><?php endif; ?>
    <div class="row g-3">
        <div class="col-md-4">
            <div class="card-panel text-center">
                <div class="avatar mx-auto mb-3" style="width:80px;height:80px;font-size:2rem"><?= strtoupper(substr($user['full_name'],0,1)) ?></div>
                <h4><?= sanitize($user['full_name']) ?></h4>
                <p class="text-muted"><?= sanitize($user['email']) ?></p>
                <hr>
                <p class="small mb-1">Total Income: <strong class="text-success"><?= formatCurrency((float)$summary['total_income']) ?></strong></p>
                <p class="small mb-1">Total Expenses: <strong class="text-danger"><?= formatCurrency((float)$summary['total_expenses']) ?></strong></p>
                <p class="small">Balance: <strong><?= formatCurrency((float)$summary['balance']) ?></strong></p>
            </div>
        </div>
        <div class="col-md-8">
            <div class="card-panel mb-3">
                <h5>Edit Profile</h5>
                <form method="POST">
                    <input type="hidden" name="action" value="profile">
                    <div class="mb-2"><label class="form-label">Full Name</label>
                        <input type="text" name="full_name" class="form-control" value="<?= sanitize($user['full_name']) ?>" required></div>
                    <div class="mb-2"><label class="form-label">Phone</label>
                        <input type="text" name="phone" class="form-control" value="<?= sanitize($user['phone'] ?? '') ?>"></div>
                    <div class="mb-2"><label class="form-label">Email</label>
                        <input type="email" class="form-control" value="<?= sanitize($user['email']) ?>" disabled></div>
                    <button class="btn btn-primary">Save Profile</button>
                </form>
            </div>
            <div class="card-panel">
                <h5>Change Password</h5>
                <form method="POST">
                    <input type="hidden" name="action" value="password">
                    <div class="mb-2"><input type="password" name="current_password" class="form-control" placeholder="Current Password" required></div>
                    <div class="mb-2"><input type="password" name="new_password" class="form-control" placeholder="New Password (min 6)" required minlength="6"></div>
                    <button class="btn btn-warning">Change Password</button>
                </form>
            </div>
        </div>
    </div>
</main></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
