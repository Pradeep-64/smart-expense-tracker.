<?php
/**
 * Export reports as CSV (opens in Excel)
 */
require_once __DIR__ . '/../includes/auth.php';

$isAdmin = !empty($_SESSION['admin_id']);
$userId = $isAdmin ? (int)($_GET['user_id'] ?? 0) : (int)($_SESSION['user_id'] ?? 0);

if ($isAdmin) {
    requireAdminLogin();
} else {
    requireUserLogin();
    $userId = currentUserId();
}

if (!$userId) {
    die('Invalid user');
}

$type = $_GET['type'] ?? 'monthly';
$year = (int)($_GET['year'] ?? date('Y'));
$month = (int)($_GET['month'] ?? date('m'));

$pdo = getDBConnection();
$filename = "expense_report_{$type}_{$year}_{$month}.csv";

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$out = fopen('php://output', 'w');
fputcsv($out, ['Smart Expense Tracker - Financial Report']);
fputcsv($out, ['Report Type', $type, 'Year', $year, 'Month', $month]);
fputcsv($out, []);

if ($type === 'income') {
    fputcsv($out, ['Income Source', 'Amount', 'Date', 'Description']);
    $stmt = $pdo->prepare("SELECT income_source, amount, income_date, description FROM income WHERE user_id = ? AND YEAR(income_date)=? AND MONTH(income_date)=?");
    $stmt->execute([$userId, $year, $month]);
    while ($row = $stmt->fetch()) {
        fputcsv($out, [$row['income_source'], $row['amount'], $row['income_date'], $row['description']]);
    }
} else {
    fputcsv($out, ['Category', 'Amount', 'Payment', 'Date', 'Description']);
    $stmt = $pdo->prepare("
        SELECT c.category_name, e.amount, e.payment_method, e.expense_date, e.description
        FROM expenses e
        INNER JOIN categories c ON e.category_id = c.category_id
        WHERE e.user_id = ? AND YEAR(e.expense_date)=? AND MONTH(e.expense_date)=?
    ");
    $stmt->execute([$userId, $year, $month]);
    while ($row = $stmt->fetch()) {
        fputcsv($out, [$row['category_name'], $row['amount'], $row['payment_method'], $row['expense_date'], $row['description']]);
    }
}

// Summary row using stored procedure
$pdo->prepare('CALL sp_calculate_savings(?, ?, ?, @inc, @exp, @sav)')->execute([$userId, $year, $month]);
$summary = $pdo->query('SELECT @inc AS income, @exp AS expenses, @sav AS savings')->fetch();

fputcsv($out, []);
fputcsv($out, ['Summary', 'Income', $summary['income'] ?? 0, 'Expenses', $summary['expenses'] ?? 0, 'Savings', $summary['savings'] ?? 0]);

fclose($out);
exit;
