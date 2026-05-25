<?php
/**
 * Database connection configuration
 * Update credentials for your XAMPP MySQL setup
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'smart_expense_tracker');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

function getDBConnection(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            http_response_code(500);
            $msg = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
            $help = '<p>Import <strong>database/schema.sql</strong> and <strong>database/dummy_data.sql</strong> in phpMyAdmin, then run <strong>database/install.php</strong>.</p>';
            die(
                '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Database Error</title>'
                . '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">'
                . '</head><body class="p-5"><div class="container col-md-8">'
                . '<div class="alert alert-danger"><h4>Database Connection Failed</h4>'
                . '<p>' . $msg . '</p>' . $help . '</div></div></body></html>'
            );
        }
    }
    return $pdo;
}

/**
 * Quick check if database is reachable (optional health checks).
 */
function isDatabaseAvailable(): bool
{
    try {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        new PDO($dsn, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        return true;
    } catch (Throwable $e) {
        return false;
    }
}
