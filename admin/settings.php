<?php
declare(strict_types=1);

if (!defined('DAMEOS_PORTAL')) { define('DAMEOS_PORTAL', 'lms'); } $__liveRoot = '/home/sites/31a/f/ff536b85a5'; require_once (is_file($__liveRoot . '/.env') ? $__liveRoot : dirname(__DIR__, 2)) . '/components/db/config.php';
$user = require_role('admin');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string) ($_POST['action'] ?? 'settings');

    if ($action === 'settings') {
        set_setting($pdo, 'site_name', trim((string) ($_POST['site_name'] ?? APP_NAME)));
        set_setting($pdo, 'support_email', trim((string) ($_POST['support_email'] ?? '')));
        set_setting($pdo, 'certificate_signature', trim((string) ($_POST['certificate_signature'] ?? '')));
        lms_log('admin', 'Updated general settings', ['user_id' => (string) $user['id']]);
        flash('success', 'System settings saved.');
    } elseif ($action === 'branding') {
        $uploads = [
            'logo_light' => ['key' => 'site_logo_light', 'exts' => ['png', 'jpg', 'jpeg', 'webp', 'svg'], 'mimes' => ['image/png', 'image/jpeg', 'image/webp', 'image/svg+xml']],
            'logo_dark'  => ['key' => 'site_logo_dark',  'exts' => ['png', 'jpg', 'jpeg', 'webp', 'svg'], 'mimes' => ['image/png', 'image/jpeg', 'image/webp', 'image/svg+xml']],
            'favicon'    => ['key' => 'site_favicon',    'exts' => ['ico', 'png', 'svg', 'webp'],         'mimes' => ['image/x-icon', 'image/vnd.microsoft.icon', 'image/png', 'image/svg+xml', 'image/webp']],
        ];
        $saved = 0;
        foreach ($uploads as $field => $cfg) {
            if (isset($_FILES[$field]) && ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $up = handle_upload($_FILES[$field], 'logo', $cfg['exts'], $cfg['mimes'], 2097152);
                if (!$up['ok']) {
                    flash('danger', ucfirst(str_replace('_', ' ', $field)) . ': ' . (string) $up['error']);
                    redirect('admin/settings');
                }
                set_setting($pdo, $cfg['key'], (string) $up['path']);
                $saved++;
            }
        }
        lms_log('admin', 'Updated branding assets', ['user_id' => (string) $user['id'], 'files_saved' => $saved]);
        flash($saved > 0 ? 'success' : 'info', $saved > 0 ? "Branding updated ({$saved} file(s) saved)." : 'No new files selected.');
    } elseif ($action === 'password') {
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $stmt = auth_db()->prepare('SELECT password FROM users WHERE id = ?');
        $stmt->execute([(string) $user['id']]);
        $hash = (string) $stmt->fetchColumn();

        if (!password_verify($current, $hash)) {
            flash('danger', 'Current password is incorrect.');
        } elseif (strlen($new) < 8) {
            flash('danger', 'New password must be at least 8 characters.');
        } else {
            auth_db()->prepare('UPDATE users SET password = ? WHERE id = ?')
                ->execute([hash_password_secure($new), (string) $user['id']]);
            lms_log('admin', 'Changed admin password', ['user_id' => (string) $user['id']]);
            flash('success', 'Password updated.');
        }
    }
    redirect('admin/settings');
}

$siteName = get_setting($pdo, 'site_name', APP_NAME);
$supportEmail = get_setting($pdo, 'support_email', (string) env('SMTP_USER_SUPPORT', ''));
$signature = get_setting($pdo, 'certificate_signature', 'DameosAI Academic Director');
$branding = get_branding();

$pageTitle = 'Settings';
$activeNav = 'settings';
require dirname(__DIR__) . '/assets/component/dashboard/header.php';
?>
<div class="page-header"><div><h1>Settings</h1><p>Configure branding logos, favicon, LMS preferences, and administrator security.</p></div></div>

<div class="card">
    <h2 class="card-title" style="margin-bottom:14px">Branding &amp; Logos</h2>
    <form method="post" enctype="multipart/form-data" class="form-grid">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="branding">
        <div class="form-group">
            <label for="logo_light">Light Mode Logo</label>
            <input class="form-control" type="file" id="logo_light" name="logo_light" accept=".png,.jpg,.jpeg,.webp,.svg">
            <?php if ($branding['logo_light'] !== ''): ?>
                <div style="margin-top:8px;padding:8px;border:1px solid var(--border);border-radius:8px;display:inline-block;background:#fff">
                    <img src="<?= e(media_url($branding['logo_light'])) ?>" alt="Light Logo" style="height:36px;width:auto">
                </div>
            <?php endif; ?>
        </div>
        <div class="form-group">
            <label for="logo_dark">Dark Mode Logo</label>
            <input class="form-control" type="file" id="logo_dark" name="logo_dark" accept=".png,.jpg,.jpeg,.webp,.svg">
            <?php if ($branding['logo_dark'] !== ''): ?>
                <div style="margin-top:8px;padding:8px;border:1px solid var(--border);border-radius:8px;display:inline-block;background:#0F172A">
                    <img src="<?= e(media_url($branding['logo_dark'])) ?>" alt="Dark Logo" style="height:36px;width:auto">
                </div>
            <?php endif; ?>
        </div>
        <div class="form-group">
            <label for="favicon">Favicon</label>
            <input class="form-control" type="file" id="favicon" name="favicon" accept=".ico,.png,.svg,.webp">
            <?php if ($branding['favicon'] !== ''): ?>
                <div style="margin-top:8px;display:flex;align-items:center;gap:8px">
                    <img src="<?= e(media_url($branding['favicon'])) ?>" alt="Favicon" style="height:28px;width:28px;object-fit:contain">
                    <span class="text-muted" style="font-size:12px">Active favicon</span>
                </div>
            <?php endif; ?>
        </div>
        <div class="form-group full">
            <div class="form-hint" style="margin-bottom:10px">Files are stored securely inside <code>/home/sites/31a/f/ff536b85a5/uploads/lms/logo/</code>.</div>
            <button type="submit" class="btn btn-primary">Upload Branding Assets</button>
        </div>
    </form>
</div>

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
