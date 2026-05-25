<?php
require_once __DIR__ . '/../config/bootstrap.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . '/user/dashboard.php');
    exit;
}

$error = '';
if (!empty($_GET['timeout'])) $error = 'Session expired. Please login again.';
if (!empty($_GET['blocked'])) $error = 'Your account has been blocked. Contact admin.';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email && $password) {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare('SELECT user_id, full_name, password_hash, is_blocked FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            if ($user['is_blocked']) {
                $error = 'Account is blocked.';
            } else {
                regenerateSession();
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['role'] = ROLE_USER;
                $_SESSION['is_blocked'] = 0;
                $_SESSION['last_activity'] = time();
                logActivity($pdo, 'USER_LOGIN', 'User logged in', $user['user_id']);
                header('Location: ' . BASE_URL . '/user/dashboard.php');
                exit;
            }
        } else {
            $error = 'Invalid email or password.';
        }
    } else {
        $error = 'Please fill all fields.';
    }
}

$pageTitle = 'User Login';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="login-page">
    <div class="login-card">
        <div class="text-center mb-4">
            <i class="bi bi-wallet2 text-primary fs-1"></i>
            <h3 class="mt-2">User Login</h3>
            <p class="text-muted small">Smart Expense Tracker</p>
        </div>
        <?php if ($error): ?><div class="alert alert-danger"><?= sanitize($error) ?></div><?php endif; ?>
        <form method="POST">
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" required value="<?= sanitize($_POST['email'] ?? '') ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">Login</button>
        </form>
        <p class="text-center mt-3 mb-0">No account? <a href="<?= BASE_URL ?>/user/register.php">Register</a></p>
        <p class="text-center mt-2"><a href="<?= BASE_URL ?>/index.php">← Home</a></p>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
