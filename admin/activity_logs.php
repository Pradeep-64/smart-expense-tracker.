<?php
require_once __DIR__ . '/../includes/auth.php';
requireAdminLogin();

$pdo = getDBConnection();

$filters = [
    'date_from' => $_GET['date_from'] ?? '',
    'date_to' => $_GET['date_to'] ?? '',
    'action' => $_GET['action'] ?? '',
];
$params = [];
$sql = "SELECT al.*, u.full_name, a.username AS admin_name
        FROM activity_logs al
        LEFT JOIN users u ON al.user_id = u.user_id
        LEFT JOIN admin a ON al.admin_id = a.admin_id
        WHERE 1=1";

if ($filters['date_from']) { $sql .= ' AND DATE(al.created_at) >= ?'; $params[] = $filters['date_from']; }
if ($filters['date_to']) { $sql .= ' AND DATE(al.created_at) <= ?'; $params[] = $filters['date_to']; }
if ($filters['action']) { $sql .= ' AND al.action_type LIKE ?'; $params[] = '%' . $filters['action'] . '%'; }
$sql .= ' ORDER BY al.created_at DESC LIMIT 200';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

$pageTitle = 'Activity Logs';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="app-wrapper">
<?php require_once __DIR__ . '/../includes/admin_sidebar.php'; ?>
<main class="main-content">
    <h2 class="mb-4">Activity Logs</h2>
    <p class="text-muted">Populated by triggers (expense/income insert) and application events</p>

    <form method="GET" class="filter-bar row g-2 mb-3">
        <div class="col-md-3"><input type="date" name="date_from" class="form-control form-control-sm" value="<?= sanitize($filters['date_from']) ?>"></div>
        <div class="col-md-3"><input type="date" name="date_to" class="form-control form-control-sm" value="<?= sanitize($filters['date_to']) ?>"></div>
        <div class="col-md-3"><input type="text" name="action" class="form-control form-control-sm" placeholder="Action type" value="<?= sanitize($filters['action']) ?>"></div>
        <div class="col-md-2"><button class="btn btn-primary btn-sm w-100">Filter</button></div>
    </form>

    <div class="card-panel table-responsive">
        <table class="table table-sm table-hover">
            <thead><tr><th>ID</th><th>User</th><th>Admin</th><th>Action</th><th>Description</th><th>IP</th><th>Time</th></tr></thead>
            <tbody>
            <?php foreach ($logs as $log): ?>
                <tr>
                    <td><?= $log['log_id'] ?></td>
                    <td><?= sanitize($log['full_name'] ?? '-') ?></td>
                    <td><?= sanitize($log['admin_name'] ?? '-') ?></td>
                    <td><code><?= sanitize($log['action_type']) ?></code></td>
                    <td><?= sanitize($log['action_description']) ?></td>
                    <td><?= sanitize($log['ip_address'] ?? '-') ?></td>
                    <td><?= date('d M Y H:i', strtotime($log['created_at'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
