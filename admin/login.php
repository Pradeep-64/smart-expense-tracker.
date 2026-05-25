<?php
/**
 * Admin Login — handler uses includes/admin_auth.php (password_verify only)
 */
require_once __DIR__ . '/../includes/admin_auth.php';

if (!empty($_SESSION['admin_id']) && ($_SESSION['role'] ?? '') === ROLE_ADMIN) {
    header('Location: ' . BASE_URL . '/admin/dashboard.php');
    exit;
}

$error = '';
if (!empty($_GET['timeout'])) {
    $error = 'Session expired. Please login again.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $pdo = getDBConnection();
    $result = authenticateAdmin($pdo, $username, $password);

    if ($result['ok'] && !empty($result['admin'])) {
        loginAdminSession($result['admin']);
        completeAdminLogin($pdo, $result['admin']);
        header('Location: ' . BASE_URL . '/admin/dashboard.php');
        exit;
    }

    $error = $result['error'] ?: 'Invalid Admin Credentials';
}

$pageTitle = 'Admin Login';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="login-page">
    <div class="login-card">
        <div class="text-center mb-4">
            <i class="bi bi-shield-lock text-danger fs-1"></i>
            <h3 class="mt-2">Admin Login</h3>
            <p class="text-muted small">System Monitoring Console</p>
        </div>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= sanitize($error) ?></div>
        <?php endif; ?>
        <form method="POST" action="<?= BASE_URL ?>/admin/login.php" autocomplete="off">
            <div class="mb-3">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" required
                       value="<?= sanitize($_POST['username'] ?? 'admin') ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required placeholder="Admin@123">
            </div>
            <button type="submit" class="btn btn-danger w-100">Admin Login</button>
        </form>
        <p class="text-center mt-3 small text-muted mb-1">Default: <strong>admin</strong> / <strong>Admin@123</strong></p>
        <p class="text-center small">
            <a href="<?= BASE_URL ?>/database/fix_admin_password.php">Reset admin password</a>
        </p>
        <p class="text-center mt-2"><a href="<?= BASE_URL ?>/index.php">← Home</a></p>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
