<?php
require_once __DIR__ . '/../includes/auth.php';
requireUserLogin();

$pdo = getDBConnection();
$userId = currentUserId();
$reportType = $_GET['type'] ?? 'monthly';
$year = (int)($_GET['year'] ?? date('Y'));
$month = (int)($_GET['month'] ?? date('m'));

// Date ranges for different report types
$dateFilter = '';
$params = [$userId];

switch ($reportType) {
    case 'daily':
        $day = $_GET['day'] ?? date('Y-m-d');
        $dateFilter = ' AND expense_date = ?';
        $params[] = $day;
        $label = 'Daily Report — ' . formatDate($day);
        break;
    case 'weekly':
        $dateFilter = ' AND expense_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)';
        $label = 'Weekly Report (Last 7 Days)';
        break;
    case 'yearly':
        $dateFilter = ' AND YEAR(expense_date) = ?';
        $params[] = $year;
        $label = "Yearly Report — $year";
        break;
    default:
        $dateFilter = ' AND YEAR(expense_date) = ? AND MONTH(expense_date) = ?';
        $params[] = $year;
        $params[] = $month;
        $label = 'Monthly Report — ' . monthName($month) . " $year";
}

// Use stored procedure for monthly
$summary = ['income' => 0, 'expenses' => 0, 'savings' => 0];
if ($reportType === 'monthly') {
    $pdo->prepare('CALL sp_calculate_savings(?, ?, ?, @inc, @exp, @sav)')->execute([$userId, $year, $month]);
    $summary = $pdo->query('SELECT @inc AS income, @exp AS expenses, @sav AS savings')->fetch();
}

$stmt = $pdo->prepare("
    SELECT c.category_name, e.amount, e.payment_method, e.expense_date, e.description
    FROM expenses e
    INNER JOIN categories c ON e.category_id = c.category_id
    WHERE e.user_id = ? $dateFilter
    ORDER BY e.expense_date DESC
");
$stmt->execute($params);
$expenses = $stmt->fetchAll();

// Category breakdown via procedure for monthly
$analysis = [];
if ($reportType === 'monthly') {
    $stmt = $pdo->prepare('CALL sp_expense_analysis(?, ?, ?)');
    $stmt->execute([$userId, $year, $month]);
    $analysis = $stmt->fetchAll();
    $stmt->closeCursor();
}

$pageTitle = 'Reports';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="app-wrapper">
<?php require_once __DIR__ . '/../includes/user_sidebar.php'; ?>
<main class="main-content">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <h2 class="mb-0">Financial Reports</h2>
        <div class="no-print d-flex gap-2">
            <a href="<?= BASE_URL ?>/reports/export_csv.php?type=expense&year=<?= $year ?>&month=<?= $month ?>" class="btn btn-success btn-sm"><i class="bi bi-file-earmark-excel"></i> Excel</a>
            <a href="<?= BASE_URL ?>/reports/export_pdf.php?year=<?= $year ?>&month=<?= $month ?>" target="_blank" class="btn btn-danger btn-sm"><i class="bi bi-file-pdf"></i> PDF</a>
            <button onclick="window.print()" class="btn btn-secondary btn-sm"><i class="bi bi-printer"></i> Print</button>
        </div>
    </div>

    <form method="GET" class="filter-bar row g-2 mb-4">
        <div class="col-md-3">
            <select name="type" class="form-select">
                <option value="daily" <?= $reportType==='daily'?'selected':'' ?>>Daily</option>
                <option value="weekly" <?= $reportType==='weekly'?'selected':'' ?>>Weekly</option>
                <option value="monthly" <?= $reportType==='monthly'?'selected':'' ?>>Monthly</option>
                <option value="yearly" <?= $reportType==='yearly'?'selected':'' ?>>Yearly</option>
            </select>
        </div>
        <div class="col-md-2"><input type="number" name="year" class="form-control" value="<?= $year ?>"></div>
        <div class="col-md-2"><input type="number" name="month" class="form-control" value="<?= $month ?>" min="1" max="12"></div>
        <div class="col-md-2"><input type="date" name="day" class="form-control" value="<?= $_GET['day'] ?? date('Y-m-d') ?>"></div>
        <div class="col-md-2"><button class="btn btn-primary w-100">Generate</button></div>
    </form>

    <h4><?= sanitize($label) ?></h4>

    <?php if ($reportType === 'monthly'): ?>
    <div class="row g-3 mb-4">
        <div class="col-md-4"><div class="stat-card income"><span class="text-muted small">Income</span><div class="stat-value text-success"><?= formatCurrency((float)$summary['income']) ?></div></div></div>
        <div class="col-md-4"><div class="stat-card expense"><span class="text-muted small">Expenses</span><div class="stat-value text-danger"><?= formatCurrency((float)$summary['expenses']) ?></div></div></div>
        <div class="col-md-4"><div class="stat-card savings"><span class="text-muted small">Savings</span><div class="stat-value"><?= formatCurrency((float)$summary['savings']) ?></div></div></div>
    </div>
    <?php endif; ?>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card-panel">
                <h5>Expense Details</h5>
                <table class="table table-sm">
                    <thead><tr><th>Category</th><th>Amount</th><th>Payment</th><th>Date</th></tr></thead>
                    <tbody>
                    <?php foreach ($expenses as $e): ?>
                        <tr>
                            <td><?= sanitize($e['category_name']) ?></td>
                            <td><?= formatCurrency((float)$e['amount']) ?></td>
                            <td><?= sanitize($e['payment_method']) ?></td>
                            <td><?= formatDate($e['expense_date']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php if (!empty($analysis)): ?>
        <div class="col-lg-5">
            <div class="card-panel">
                <h5>Category Breakdown (sp_expense_analysis)</h5>
                <table class="table table-sm">
                    <thead><tr><th>Category</th><th>Total</th><th>%</th></tr></thead>
                    <tbody>
                    <?php foreach ($analysis as $a): ?>
                        <tr><td><?= sanitize($a['category_name']) ?></td><td><?= formatCurrency((float)$a['total']) ?></td><td><?= $a['pct'] ?>%</td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>
    </div>
</main></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
