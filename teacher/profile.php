<?php
declare(strict_types=1);

if (!defined('DAMEOS_PORTAL')) { define('DAMEOS_PORTAL', 'lms'); } $__liveRoot = '/home/sites/31a/f/ff536b85a5'; require_once (is_file($__liveRoot . '/.env') ? $__liveRoot : dirname(__DIR__, 2)) . '/components/db/config.php';
$user = require_role('teacher');
$pdo  = db();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (function_exists('dameos_post_exceeded_limit') && dameos_post_exceeded_limit()) {
        flash('danger', 'The selected image exceeds the server upload size limit. Please choose a smaller image.');
        redirect('teacher/profile');
    }
    require_csrf();
    $action = (string) ($_POST['action'] ?? 'profile');

    if ($action === 'profile') {
        $avatarFile = $_FILES['avatar_image'] ?? ($_FILES['avatar'] ?? null);
        $res        = dameos_profile_update((string) $user['id'], $_POST, is_array($avatarFile) ? $avatarFile : null);
        if ($res['ok']) {
            if (empty($_POST['upload_avatar'])) {
                $bio = trim((string) ($_POST['bio'] ?? ''));
                try {
                    $pdo->prepare(
                        'INSERT INTO lms_user_roles (user_id, lms_role, bio) VALUES (?, ?, ?)
                         ON DUPLICATE KEY UPDATE bio = VALUES(bio)'
                    )->execute([(string) $user['id'], (string) $user['role'], $bio !== '' ? $bio : null]);
                } catch (Throwable $e) {
                    // Non-fatal
                }
            }
            flash('success', $res['success']);
        } else {
            flash('danger', $res['error']);
        }
    } elseif ($action === 'password') {
        $current = (string) ($_POST['current_password'] ?? '');
        $new     = (string) ($_POST['new_password'] ?? '');
        $stmt    = auth_db()->prepare('SELECT password FROM users WHERE id = ?');
        $stmt->execute([(string) $user['id']]);
        if (!password_verify($current, (string) $stmt->fetchColumn())) {
            flash('danger', 'Current password is incorrect.');
        } elseif (strlen($new) < 8) {
            flash('danger', 'New password must be at least 8 characters.');
        } else {
            $hash = function_exists('dameos_password_hash') ? dameos_password_hash($new) : hash_password_secure($new);
            auth_db()->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([$hash, (string) $user['id']]);
            flash('success', 'Password changed.');
        }
    }
    redirect('teacher/profile');
}

$freshProfile = dameos_profile_load_user((string) $user['id']) ?? $user;
$freshProfile['bio']  = $user['bio'] ?? '';
$freshProfile['role'] = $user['role'] ?? ($freshProfile['role'] ?? 'teacher');
$user = array_merge($user, $freshProfile);

$pageTitle = 'Profile';
$activeNav = 'profile';
require dirname(__DIR__) . '/assets/component/dashboard/header.php';

echo dameos_render_profile_card($freshProfile, [
    'csrf_token' => csrf_token(),
    'csrf_name'  => '_csrf',
    'action'     => '',
    'show_bio'   => true,
    'bio_value'  => (string) ($user['bio'] ?? ''),
    'role_label' => (string) ($user['role'] ?? 'teacher'),
    'eyebrow'    => 'Instructor Portal',
    'heading'    => 'My Profile',
    'subtitle'   => 'Manage your personal details and profile photo (synchronized across all Dameosai portals).',
]);
?>
<div class="card" style="margin-top:24px;border-radius:20px;padding:26px;">
    <h2 class="card-title" style="margin-bottom:14px">Change Password</h2>
    <form method="post" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px;align-items:end;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="password">
        <div class="form-group" style="margin:0"><label>Current Password</label><input class="form-control" type="password" name="current_password" required></div>
        <div class="form-group" style="margin:0"><label>New Password</label><input class="form-control" type="password" name="new_password" minlength="8" required></div>
        <div><button type="submit" class="btn btn-secondary">Update Password</button></div>
    </form>
</div>
<?php require dirname(__DIR__) . '/assets/component/dashboard/footer.php'; ?>
