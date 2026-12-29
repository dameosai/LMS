<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/db/config.php';
$user = require_role('admin');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string) ($_POST['action'] ?? 'settings');

    if ($action === 'settings') {
        set_setting($pdo, 'site_name', trim((string) ($_POST['site_name'] ?? APP_NAME)));
        set_setting($pdo, 'support_email', trim((string) ($_POST['support_email'] ?? '')));
        set_setting($pdo, 'certificate_signature', trim((string) ($_POST['certificate_signature'] ?? '')));
        flash('success', 'System settings saved.');
    } elseif ($action === 'password') {
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?');
        $stmt->execute([(int) $user['id']]);
        $hash = (string) $stmt->fetchColumn();

        if (!password_verify($current, $hash)) {
            flash('danger', 'Current password is incorrect.');
        } elseif (strlen($new) < 8) {
            flash('danger', 'New password must be at least 8 characters.');
        } else {
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($new, PASSWORD_DEFAULT), (int) $user['id']]);
            flash('success', 'Password updated.');
        }
    }
    redirect('admin/settings.php');
}

$siteName = get_setting($pdo, 'site_name', APP_NAME);
$supportEmail = get_setting($pdo, 'support_email', 'support@dameosai.com');
$signature = get_setting($pdo, 'certificate_signature', 'DameosAI Academic Director');

$pageTitle = 'Settings';
$activeNav = 'settings';
require dirname(__DIR__) . '/assets/component/dashboard/header.php';
?>
<div class="page-header"><div><h1>Settings</h1><p>Configure general LMS preferences and administrator security.</p></div></div>

<div class="grid-2">
    <div class="card">
        <h2 class="card-title" style="margin-bottom:14px">General Settings</h2>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="settings">
            <div class="form-group"><label>Site Name</label><input class="form-control" type="text" name="site_name" value="<?= e($siteName) ?>" required></div>
            <div class="form-group"><label>Support Email</label><input class="form-control" type="email" name="support_email" value="<?= e($supportEmail) ?>"></div>
            <div class="form-group"><label>Certificate Signature Title</label><input class="form-control" type="text" name="certificate_signature" value="<?= e($signature) ?>"></div>
            <button type="submit" class="btn btn-primary">Save Settings</button>
        </form>
    </div>

    <div class="card">
        <h2 class="card-title" style="margin-bottom:14px">Change Password</h2>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="password">
            <div class="form-group"><label>Current Password</label><input class="form-control" type="password" name="current_password" required></div>
            <div class="form-group"><label>New Password</label><input class="form-control" type="password" name="new_password" minlength="8" required></div>
            <button type="submit" class="btn btn-secondary">Update Password</button>
        </form>
    </div>
</div>
<?php require dirname(__DIR__) . '/assets/component/dashboard/footer.php'; ?>
