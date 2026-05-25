<?php
/**
 * Role-based authentication guards
 */

require_once __DIR__ . '/../config/bootstrap.php';

function requireUserLogin(): void
{
    checkSessionTimeout();
    if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== ROLE_USER) {
        header('Location: ' . BASE_URL . '/user/login.php');
        exit;
    }
    if (!empty($_SESSION['is_blocked'])) {
        session_destroy();
        header('Location: ' . BASE_URL . '/user/login.php?blocked=1');
        exit;
    }
}

function requireAdminLogin(): void
{
    checkSessionTimeout();
    if (empty($_SESSION['admin_id']) || ($_SESSION['role'] ?? '') !== ROLE_ADMIN) {
        header('Location: ' . BASE_URL . '/admin/login.php');
        exit;
    }
}

function isAdmin(): bool
{
    return ($_SESSION['role'] ?? '') === ROLE_ADMIN;
}

function currentUserId(): int
{
    return (int)($_SESSION['user_id'] ?? 0);
}
