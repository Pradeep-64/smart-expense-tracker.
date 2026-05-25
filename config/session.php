<?php
/**
 * Secure session management with timeout
 */

require_once __DIR__ . '/constants.php';

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    session_start();
}

function checkSessionTimeout(): void
{
    if (isset($_SESSION['last_activity'])) {
        if (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT) {
            session_unset();
            session_destroy();
            header('Location: ' . getLoginRedirect());
            exit;
        }
    }
    $_SESSION['last_activity'] = time();
}

function getLoginRedirect(): string
{
    if (isset($_SESSION['role']) && $_SESSION['role'] === ROLE_ADMIN) {
        return BASE_URL . '/admin/login.php?timeout=1';
    }
    return BASE_URL . '/user/login.php?timeout=1';
}

function regenerateSession(): void
{
    session_regenerate_id(true);
}
