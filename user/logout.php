<?php
require_once __DIR__ . '/../config/bootstrap.php';

if (!empty($_SESSION['user_id'])) {
    $pdo = getDBConnection();
    logActivity($pdo, 'USER_LOGOUT', 'User logged out', (int)$_SESSION['user_id']);
}
session_destroy();
header('Location: ' . BASE_URL . '/user/login.php');
exit;
