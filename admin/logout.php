<?php
require_once __DIR__ . '/../config/bootstrap.php';

if (!empty($_SESSION['admin_id'])) {
    $pdo = getDBConnection();
    logActivity($pdo, 'ADMIN_LOGOUT', 'Admin logged out', null, (int)$_SESSION['admin_id']);
}
session_destroy();
header('Location: ' . BASE_URL . '/admin/login.php');
exit;
