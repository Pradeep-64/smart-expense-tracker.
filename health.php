<?php
/**
 * Setup health check — open in browser to verify PHP and database.
 * Example: http://localhost/smart-expense-tracker/health.php
 */
require_once __DIR__ . '/config/bootstrap.php';

$checks = [];

$checks['php_version'] = [
    'ok' => version_compare(PHP_VERSION, '8.0.0', '>='),
    'message' => 'PHP ' . PHP_VERSION . (version_compare(PHP_VERSION, '8.0.0', '>=') ? ' (OK)' : ' — requires PHP 8.0+'),
];

$checks['pdo_mysql'] = [
    'ok' => extension_loaded('pdo_mysql'),
    'message' => extension_loaded('pdo_mysql') ? 'PDO MySQL extension loaded' : 'pdo_mysql extension missing',
];

$checks['base_url'] = [
    'ok' => true,
    'message' => 'BASE_URL = "' . BASE_URL . '"',
];

$checks['database'] = [
    'ok' => isDatabaseAvailable(),
    'message' => isDatabaseAvailable()
        ? 'Database "' . DB_NAME . '" connected'
        : 'Cannot connect to database — import database/schema.sql',
];

if ($checks['database']['ok']) {
    try {
        $pdo = getDBConnection();
        $tables = ['admin', 'users', 'income', 'expenses', 'categories', 'budgets', 'notifications', 'activity_logs'];
        $missing = [];
        foreach ($tables as $t) {
            $stmt = $pdo->query("SHOW TABLES LIKE " . $pdo->quote($t));
            if (!$stmt->fetch()) {
                $missing[] = $t;
            }
        }
        $checks['tables'] = [
            'ok' => empty($missing),
            'message' => empty($missing)
                ? 'All 8 tables exist'
                : 'Missing tables: ' . implode(', ', $missing),
        ];
    } catch (Throwable $e) {
        $checks['tables'] = ['ok' => false, 'message' => $e->getMessage()];
    }
}

$allOk = true;
foreach ($checks as $c) {
    if (!$c['ok']) {
        $allOk = false;
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Health Check — <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-5">
<div class="container col-md-6">
    <h2>System Health Check</h2>
    <p class="text-muted">Smart Expense Tracker</p>
    <ul class="list-group mb-4">
        <?php foreach ($checks as $name => $c): ?>
            <li class="list-group-item d-flex justify-content-between align-items-center">
                <span><?= htmlspecialchars($c['message']) ?></span>
                <span class="badge bg-<?= $c['ok'] ? 'success' : 'danger' ?>"><?= $c['ok'] ? 'OK' : 'FAIL' ?></span>
            </li>
        <?php endforeach; ?>
    </ul>
    <?php if ($allOk): ?>
        <div class="alert alert-success">All checks passed. <a href="<?= BASE_URL ?>/index.php">Open homepage</a></div>
    <?php else: ?>
        <div class="alert alert-warning">Fix issues above, then refresh. See README.md for setup steps.</div>
    <?php endif; ?>
    <a href="<?= BASE_URL ?>/index.php" class="btn btn-primary">Home</a>
</div>
</body>
</html>
