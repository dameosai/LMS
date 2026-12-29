<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/db/config.php';
$user = require_role('admin');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $title = trim((string) ($_POST['title'] ?? ''));
    $message = trim((string) ($_POST['message'] ?? ''));
    $audience = (string) ($_POST['audience'] ?? 'all');
    $type = in_array($_POST['type'] ?? '', ['info', 'success', 'warning', 'danger'], true) ? $_POST['type'] : 'info';

    if ($title === '' || $message === '') {
        flash('danger', 'Title and message are required.');
    } else {
        $sql = match ($audience) {
            'students' => "SELECT u.id FROM users u LEFT JOIN lms_user_roles r ON r.user_id = u.id WHERE u.status = 'active' AND u.role <> 'admin' AND COALESCE(r.lms_role, 'student') = 'student'",
            'teachers' => "SELECT u.id FROM users u INNER JOIN lms_user_roles r ON r.user_id = u.id WHERE u.status = 'active' AND r.lms_role = 'teacher'",
            default => "SELECT id FROM users WHERE status = 'active'",
        };
        $targets = $pdo->query($sql)->fetchAll(PDO::FETCH_COLUMN);
        foreach ($targets as $uid) {
            notify($pdo, (string) $uid, $title, $message, $type);
        }
        flash('success', 'Notification sent to ' . count($targets) . ' user(s).');
    }
    redirect('admin/notifications.php');
}

$notifications = $pdo->query(
    "SELECT n.*, u.name AS user_name, IF(u.role = 'admin', 'admin', COALESCE(r.lms_role, 'student')) AS user_role
     FROM lms_notifications n
     INNER JOIN users u ON u.id = n.user_id
     LEFT JOIN lms_user_roles r ON r.user_id = u.id
     ORDER BY n.created_at DESC
     LIMIT 30"
)->fetchAll();

$pageTitle = 'Notifications';
$activeNav = 'notifications';
require dirname(__DIR__) . '/assets/component/dashboard/header.php';
?>
<div class="page-header"><div><h1>Notifications</h1><p>Broadcast announcements to students and teachers.</p></div></div>

<div class="card">
    <h2 class="card-title" style="margin-bottom:14px">Send Announcement</h2>
    <form method="post" class="form-grid">
        <?= csrf_field() ?>
        <div class="form-group"><label>Title</label><input class="form-control" type="text" name="title" required></div>
        <div class="form-group">
            <label>Audience</label>
            <select class="form-control" name="audience">
                <option value="all">All active users</option>
                <option value="students">Students only</option>
                <option value="teachers">Teachers only</option>
            </select>
        </div>
        <div class="form-group">
            <label>Type</label>
            <select class="form-control" name="type">
                <option value="info">Info</option>
                <option value="success">Success</option>
                <option value="warning">Warning</option>
            </select>
        </div>
        <div class="form-group full"><label>Message</label><textarea class="form-control" name="message" required></textarea></div>
        <div class="form-group full"><button type="submit" class="btn btn-primary">Send Notification</button></div>
    </form>
</div>

<div class="card">
    <div class="card-header"><h2 class="card-title">Recent Notifications</h2></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Recipient</th><th>Title</th><th>Message</th><th>Type</th><th>Sent</th></tr></thead>
            <tbody>
            <?php if ($notifications === []): ?>
                <tr><td colspan="5" class="text-muted">No notifications sent yet.</td></tr>
            <?php else: foreach ($notifications as $n): ?>
                <tr>
                    <td><?= e($n['user_name']) ?> <span class="text-muted">(<?= e($n['user_role']) ?>)</span></td>
                    <td><strong><?= e($n['title']) ?></strong></td>
                    <td><?= e($n['message']) ?></td>
                    <td><?= status_badge((string) $n['type']) ?></td>
                    <td><?= e(format_datetime($n['created_at'])) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require dirname(__DIR__) . '/assets/component/dashboard/footer.php'; ?>
