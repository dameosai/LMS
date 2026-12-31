<?php
declare(strict_types=1);

if (!defined('DAMEOS_PORTAL')) { define('DAMEOS_PORTAL', 'lms'); } $__liveRoot = '/home/sites/31a/f/ff536b85a5'; require_once (is_file($__liveRoot . '/.env') ? $__liveRoot : dirname(__DIR__, 2)) . '/components/db/config.php';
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
        $sendEmail = !empty($_POST['send_email']);
        $daiUsers = auth_db()->query("SELECT id, name, email, role FROM users WHERE status = 'active'")->fetchAll();
        $lmsRoles = fetch_lms_roles_map();
        $targets = [];
        foreach ($daiUsers as $du) {
            $role = strtolower((string) $du['role']) === 'admin' ? 'admin' : ($lmsRoles[(string) $du['id']]['lms_role'] ?? 'student');
            if ($audience === 'all' || ($audience === 'students' && $role === 'student') || ($audience === 'teachers' && $role === 'teacher')) {
                $targets[] = $du;
            }
        }
        foreach ($targets as $du) {
            notify($pdo, (string) $du['id'], $title, $message, $type);
            if ($sendEmail && !empty($du['email'])) {
                $body = '<div style="font-family:Inter,Arial,sans-serif;max-width:560px;margin:0 auto;padding:24px;border:1px solid #E2E8F0;border-radius:12px;">'
                    . '<h2 style="color:#2563EB;margin-top:0">' . e($title) . '</h2>'
                    . '<p>Hello ' . e((string) $du['name']) . ',</p>'
                    . '<p>' . nl2br(e($message)) . '</p>'
                    . '<p style="color:#64748B;font-size:12px">DameosAI Learning Team</p></div>';
                lms_send_notification_email((string) $du['email'], $title, $body);
            }
        }
        lms_log('admin', 'Sent broadcast notification', ['count' => count($targets), 'email' => $sendEmail, 'audience' => $audience]);
        flash('success', 'Notification sent to ' . count($targets) . ' user(s).');
    }
    redirect('admin/notifications.php');
}

$notifications = $pdo->query(
    'SELECT n.* FROM lms_notifications n ORDER BY n.created_at DESC LIMIT 30'
)->fetchAll();
$uMap = fetch_users_map(array_column($notifications, 'user_id'));
$lmsRoles = fetch_lms_roles_map();
foreach ($notifications as &$n) {
    $u = $uMap[(string) $n['user_id']] ?? null;
    $n['user_name'] = $u['name'] ?? 'Unknown';
    $n['user_role'] = $u ? (strtolower((string) $u['site_role']) === 'admin' ? 'admin' : ($lmsRoles[(string) $n['user_id']]['lms_role'] ?? 'student')) : '—';
}
unset($n);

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
        <div class="form-group full">
            <label style="display:inline-flex;align-items:center;gap:8px;font-weight:400">
                <input type="checkbox" name="send_email" value="1"> Also send email via Learning mailbox (<code>SMTP_USER_LEARNING</code>)
            </label>
        </div>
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
