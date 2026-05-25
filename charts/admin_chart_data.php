<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/auth.php';

requireAdminLogin();
$pdo = getDBConnection();

// Top 5 spenders - RIGHT JOIN to include users with no expenses
$stmt = $pdo->query("
    SELECT u.full_name, COALESCE(SUM(e.amount), 0) AS total
    FROM users u
    LEFT JOIN expenses e ON u.user_id = e.user_id
    GROUP BY u.user_id, u.full_name
    HAVING total > 0
    ORDER BY total DESC
    LIMIT 5
");
$spenders = $stmt->fetchAll();

// System-wide category usage
$stmt = $pdo->query("
    SELECT c.category_name, SUM(e.amount) AS total
    FROM expenses e
    INNER JOIN categories c ON e.category_id = c.category_id
    GROUP BY c.category_id, c.category_name
    ORDER BY total DESC
");
$cats = $stmt->fetchAll();

echo json_encode([
    'top_spenders' => [
        'labels' => array_column($spenders, 'full_name'),
        'values' => array_map('floatval', array_column($spenders, 'total')),
    ],
    'categories' => [
        'labels' => array_column($cats, 'category_name'),
        'values' => array_map('floatval', array_column($cats, 'total')),
    ],
]);
