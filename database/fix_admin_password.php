<?php
/**
 * Reset admin password to Admin@123 (bcrypt via password_hash)
 * http://localhost/smart-expense-tracker/database/fix_admin_password.php
 */
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../includes/admin_auth.php';

$ok = false;
$msg = '';
$debug = '';

try {
    $pdo = getDBConnection();
    $plain = 'Admin@123';
    $hash = password_hash($plain, PASSWORD_DEFAULT);

    if (!password_verify($plain, $hash)) {
        throw new RuntimeException('Server could not generate a valid password hash.');
    }

    $admin = fetchAdminByUsername($pdo, 'admin');
    if ($admin) {
        $pdo->prepare('UPDATE admin SET password_hash = ?, email = ?, full_name = ? WHERE admin_id = ?')
            ->execute([$hash, 'admin@expensetracker.com', 'System Administrator', $admin['admin_id']]);
    } else {
        $pdo->prepare('INSERT INTO admin (username, email, password_hash, full_name) VALUES (?,?,?,?)')
            ->execute(['admin', 'admin@expensetracker.com', $hash, 'System Administrator']);
    }

    // Confirm login path works
    $test = authenticateAdmin($pdo, 'admin', $plain);
    $ok = $test['ok'];
    $msg = $ok
        ? 'Success! Admin password is now Admin@123. Login with username: admin'
        : 'Hash saved but authenticateAdmin test failed: ' . ($test['error'] ?? 'unknown');
} catch (Throwable $e) {
    $msg = 'Error: ' . $e->getMessage();
}

if ($ok && isset($pdo)) {
    $row = fetchAdminByUsername($pdo, 'admin');
    $debug = 'password_verify test: ' . (password_verify('Admin@123', trim($row['password_hash'] ?? '')) ? 'PASS' : 'FAIL');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Fix Admin Password</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-5">
<div class="container col-md-6">
    <h2>Fix Admin Password</h2>
    <div class="alert alert-<?= $ok ? 'success' : 'danger' ?>"><?= htmlspecialchars($msg) ?></div>
    <?php if ($debug): ?><p class="small text-muted"><?= htmlspecialchars($debug) ?></p><?php endif; ?>
    <a href="<?= BASE_URL ?>/admin/login.php" class="btn btn-danger">Admin Login</a>
</div>
</body>
</html>
