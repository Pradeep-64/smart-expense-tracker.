<?php
/**
 * Print-friendly PDF report (use browser Print > Save as PDF)
 */
require_once __DIR__ . '/../includes/auth.php';

$isAdmin = !empty($_SESSION['admin_id']);
$userId = $isAdmin ? (int)($_GET['user_id'] ?? 0) : (int)($_SESSION['user_id'] ?? 0);

if ($isAdmin) requireAdminLogin();
else { requireUserLogin(); $userId = currentUserId(); }

$year = (int)($_GET['year'] ?? date('Y'));
$month = (int)($_GET['month'] ?? date('m'));
$pdo = getDBConnection();

$stmt = $pdo->prepare("SELECT full_name, email FROM users WHERE user_id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

$stmt = $pdo->prepare('CALL sp_expense_analysis(?, ?, ?)');
$stmt->execute([$userId, $year, $month]);
$analysis = $stmt->fetchAll();
$stmt->closeCursor();

$pdo->prepare('CALL sp_calculate_savings(?, ?, ?, @inc, @exp, @sav)')->execute([$userId, $year, $month]);
$summary = $pdo->query("SELECT @inc AS income, @exp AS expenses, @sav AS savings")->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Financial Report - <?= monthName($month) ?> <?= $year ?></title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; color: #333; }
        h1 { color: #2563eb; border-bottom: 2px solid #2563eb; padding-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background: #f1f5f9; }
        .summary { background: #eff6ff; padding: 15px; border-radius: 8px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
    <button class="no-print" onclick="window.print()" style="padding:10px 20px;background:#2563eb;color:#fff;border:none;border-radius:6px;cursor:pointer;">Print / Save as PDF</button>
    <h1><?= APP_NAME ?> - Monthly Report</h1>
    <p><strong>User:</strong> <?= sanitize($user['full_name'] ?? '') ?> (<?= sanitize($user['email'] ?? '') ?>)</p>
    <p><strong>Period:</strong> <?= monthName($month) ?> <?= $year ?></p>
    <div class="summary">
        <p><strong>Total Income:</strong> <?= formatCurrency((float)($summary['income'] ?? 0)) ?></p>
        <p><strong>Total Expenses:</strong> <?= formatCurrency((float)($summary['expenses'] ?? 0)) ?></p>
        <p><strong>Savings:</strong> <?= formatCurrency((float)($summary['savings'] ?? 0)) ?></p>
    </div>
    <h2>Category Analysis</h2>
    <table>
        <thead><tr><th>Category</th><th>Amount</th><th>Transactions</th><th>% of Total</th></tr></thead>
        <tbody>
        <?php foreach ($analysis as $row): ?>
            <tr>
                <td><?= sanitize($row['category_name']) ?></td>
                <td><?= formatCurrency((float)$row['total']) ?></td>
                <td><?= (int)$row['cnt'] ?></td>
                <td><?= $row['pct'] ?>%</td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <p style="font-size:12px;color:#666;">Generated on <?= date('d M Y H:i') ?> | DBMS Smart Expense Tracker</p>
</body>
</html>
