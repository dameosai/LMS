<?php
declare(strict_types=1);

if (!defined('DAMEOS_PORTAL')) { define('DAMEOS_PORTAL', 'lms'); } $__liveRoot = '/home/sites/31a/f/ff536b85a5'; require_once (is_file($__liveRoot . '/.env') ? $__liveRoot : dirname(__DIR__, 2)) . '/components/db/config.php';
$user = require_role('student');
$pdo = db();
$sid = (string) $user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'mark_all_read') {
    require_csrf();
    $pdo->prepare('UPDATE lms_notifications SET is_read = 1 WHERE user_id = ?')->execute([$sid]);
    flash('success', 'All notifications marked as read.');
    redirect('student/notifications.php');
}

$stmt = $pdo->prepare('SELECT * FROM lms_notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50');
$stmt->execute([$sid]);
$notifications = $stmt->fetchAll();

$pageTitle = 'Notifications';
$activeNav = 'notifications';
require dirname(__DIR__) . '/assets/component/dashboard/header.php';
?>
<div class="page-header">
    <div><h1>Notifications</h1><p>Updates on courses, grades, and announcements.</p></div>
    <?php if ($notifications !== []): ?>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="mark_all_read">
        <button type="submit" class="btn btn-secondary btn-sm">Mark all read</button>
    </form>
    <?php endif; ?>
</div>

<div class="card">
    <?php if ($notifications === []): ?>
        <div class="empty-state"><h3>No notifications</h3><p>You are all caught up.</p></div>
    <?php else: foreach ($notifications as $n): ?>
        <div class="lesson-item<?= (int) $n['is_read'] === 0 ? ' active' : '' ?>" style="flex-direction:column;align-items:flex-start">
            <div style="display:flex;width:100%;justify-content:space-between;gap:10px;align-items:center">
                <strong><?= e($n['title']) ?></strong>
                <?= status_badge((string) $n['type']) ?>
            </div>
            <div><?= e($n['message']) ?></div>
            <div class="text-muted" style="font-size:12px"><?= e(format_datetime($n['created_at'])) ?></div>
        </div>
    <?php endforeach; endif; ?>
</div>
<?php require dirname(__DIR__) . '/assets/component/dashboard/footer.php'; ?>
