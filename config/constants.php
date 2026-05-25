<?php
/**
 * Application constants
 */

define('APP_NAME', 'Smart Expense Tracker');
define('APP_VERSION', '1.0.0');

define('SESSION_TIMEOUT', 3600); // 1 hour in seconds

define('PAYMENT_METHODS', ['Cash', 'UPI', 'Debit Card', 'Credit Card', 'Net Banking']);

define('ROLE_ADMIN', 'admin');
define('ROLE_USER', 'user');

/**
 * Auto-detect project base URL from the request (works in any htdocs subfolder).
 */
function detectBaseUrl(): string
{
    if (php_sapi_name() === 'cli') {
        return '/smart-expense-tracker';
    }

    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $dir = dirname($script);
    $nested = ['user', 'admin', 'charts', 'reports', 'database', 'config', 'includes'];

    while ($dir !== '/' && $dir !== '' && $dir !== '.') {
        $base = basename($dir);
        if (!in_array($base, $nested, true)) {
            break;
        }
        $dir = dirname($dir);
    }

    if ($dir === '/' || $dir === '' || $dir === '.') {
        return '';
    }

    return rtrim($dir, '/');
}

if (!defined('BASE_URL')) {
    define('BASE_URL', detectBaseUrl());
}
