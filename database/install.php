<?php
/**
 * One-time setup: create/update admin & demo user passwords
 * Visit: http://localhost/smart-expense-tracker/database/install.php
 * DELETE this file after running in production!
 */
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../includes/admin_auth.php';

$messages = [];
try {
    $pdo = getDBConnection();

    $adminHash = password_hash('Admin@123', PASSWORD_DEFAULT);
    $userHash = password_hash('password123', PASSWORD_DEFAULT);

    $admin = fetchAdminByUsername($pdo, 'admin');
    if ($admin) {
        rehashAdminPassword($pdo, (int)$admin['admin_id'], 'Admin@123');
        $messages[] = 'Admin password reset. Username: admin | Password: Admin@123';
    } else {
        $pdo->prepare('INSERT INTO admin (username, email, password_hash, full_name) VALUES (?, ?, ?, ?)')
            ->execute(['admin', 'admin@expensetracker.com', $adminHash, 'System Administrator']);
        $messages[] = 'Admin account created. Username: admin | Password: Admin@123';
    }

    $test = authenticateAdmin($pdo, 'admin', 'Admin@123');
    if (!$test['ok']) {
        throw new RuntimeException('Admin login test failed: ' . ($test['error'] ?? ''));
    }

    $stmt = $pdo->prepare('UPDATE users SET password_hash = ?');
    $stmt->execute([$userHash]);
    $messages[] = 'All demo user passwords set to: password123';

    $messages[] = 'Setup complete! You can now login at admin/login.php';
    $messages[] = 'Delete database/install.php for security when done.';
} catch (Exception $e) {
    $messages[] = 'Error: ' . $e->getMessage() . ' — Import database/schema.sql and dummy_data.sql first.';
}
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><title>Install</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head><body class="p-5">
<div class="container col-md-6">
    <h2>Smart Expense Tracker - Install</h2>
    <ul class="list-group mt-3">
        <?php foreach ($messages as $m): ?>
            <li class="list-group-item"><?= htmlspecialchars($m) ?></li>
        <?php endforeach; ?>
    </ul>
    <a href="<?= BASE_URL ?>/admin/login.php" class="btn btn-danger mt-3 me-2">Admin Login</a>
    <a href="<?= BASE_URL ?>/index.php" class="btn btn-primary mt-3">Home</a>
</div>
</body></html>
