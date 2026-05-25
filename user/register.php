<?php
require_once __DIR__ . '/../config/bootstrap.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (!$name || !$email || !$password) {
        $error = 'All required fields must be filled.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        $pdo = getDBConnection();
        $check = $pdo->prepare('SELECT user_id FROM users WHERE email = ?');
        $check->execute([$email]);
        if ($check->fetch()) {
            $error = 'Email already registered.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO users (full_name, email, password_hash, phone) VALUES (?, ?, ?, ?)');
            $stmt->execute([$name, $email, $hash, $phone ?: null]);
            $uid = (int)$pdo->lastInsertId();
            logActivity($pdo, 'USER_REGISTER', 'New user registered', $uid);
            $success = 'Registration successful! <a href="login.php">Login now</a>';
        }
    }
}

$pageTitle = 'Register';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="login-page">
    <div class="login-card">
        <h3 class="text-center mb-4">Create Account</h3>
        <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
        <?php if (!$success): ?>
        <form method="POST">
            <div class="mb-3"><label class="form-label">Full Name</label>
                <input type="text" name="full_name" class="form-control" required></div>
            <div class="mb-3"><label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" required></div>
            <div class="mb-3"><label class="form-label">Phone</label>
                <input type="text" name="phone" class="form-control"></div>
            <div class="mb-3"><label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required minlength="6"></div>
            <div class="mb-3"><label class="form-label">Confirm Password</label>
                <input type="password" name="confirm_password" class="form-control" required></div>
            <button type="submit" class="btn btn-primary w-100">Register</button>
        </form>
        <?php endif; ?>
        <p class="text-center mt-3"><a href="login.php">Already have account? Login</a></p>
    </div>
</div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
