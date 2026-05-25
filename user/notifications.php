<?php
require_once __DIR__ . '/../includes/auth.php';
requireUserLogin();

$pdo = getDBConnection();
$userId = currentUserId();

if (isset($_GET['read'])) {
    $pdo->prepare('UPDATE notifications SET is_read=1 WHERE notification_id=? AND user_id=?')
        ->execute([(int)$_GET['read'], $userId]);
}
if (isset($_GET['read_all'])) {
    $pdo->prepare('UPDATE notifications SET is_read=1 WHERE user_id=?')->execute([$userId]);
}

$stmt = $pdo->prepare('SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC');
$stmt->execute([$userId]);
$notifications = $stmt->fetchAll();

$pageTitle = 'Notifications';
require_once __DIR__ . '/../includes/header.php';
?>
<div class="app-wrapper">
<?php require_once __DIR__ . '/../includes/user_sidebar.php'; ?>
<main class="main-content">
    <div class="d-flex justify-content-between mb-4">
        <h2>Notifications</h2>
        <a href="?read_all=1" class="btn btn-sm btn-outline-primary">Mark all read</a>
    </div>
    <p class="text-muted small">Triggered by database triggers (budget exceed, large expense alerts)</p>
    <?php foreach ($notifications as $n):
        $badge = 'info';
        switch ($n['notification_type']) {
            case 'budget_alert': $badge = 'danger'; break;
            case 'warning': $badge = 'warning'; break;
            case 'success': $badge = 'success'; break;
        }
    ?>
    <div class="card-panel mb-2 <?= !$n['is_read'] ? 'border-primary' : '' ?>">
        <div class="d-flex justify-content-between">
            <div>
                <span class="badge bg-<?= $badge ?>"><?= sanitize($n['notification_type']) ?></span>
                <strong class="ms-2"><?= sanitize($n['title']) ?></strong>
                <?php if (!$n['is_read']): ?><span class="badge bg-primary">New</span><?php endif; ?>
            </div>
            <small class="text-muted"><?= date('d M Y H:i', strtotime($n['created_at'])) ?></small>
        </div>
        <p class="mb-2 mt-2"><?= sanitize($n['message']) ?></p>
        <?php if (!$n['is_read']): ?><a href="?read=<?= $n['notification_id'] ?>" class="small">Mark as read</a><?php endif; ?>
    </div>
    <?php endforeach; ?>
    <?php if (empty($notifications)): ?><p class="text-muted">No notifications yet.</p><?php endif; ?>
</main></div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
