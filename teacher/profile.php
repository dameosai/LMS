<?php
declare(strict_types=1);

if (!defined('DAMEOS_PORTAL')) { define('DAMEOS_PORTAL', 'lms'); } $__liveRoot = '/home/sites/31a/f/ff536b85a5'; require_once (is_file($__liveRoot . '/.env') ? $__liveRoot : dirname(__DIR__, 2)) . '/components/db/config.php';
$user = require_role('teacher');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string) ($_POST['action'] ?? 'profile');

    if ($action === 'profile') {
        $name = trim((string) ($_POST['name'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $bio = trim((string) ($_POST['bio'] ?? ''));
        $avatarPath = $user['avatar'];

        if (isset($_FILES['avatar']) && ($_FILES['avatar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = handle_upload($_FILES['avatar'], 'profile-images', ['jpg', 'jpeg', 'png', 'webp'], ['image/jpeg', 'image/png', 'image/webp'], 2097152);
            if ($up['ok']) {
                $avatarPath = $up['path'];
            } else {
                flash('danger', (string) $up['error']);
                redirect('teacher/profile.php');
            }
        }

        if ($name === '') {
            flash('danger', 'Name is required.');
        } else {
            $parts = preg_split('/\s+/', $name, 2) ?: [$name];
            auth_db()->prepare('UPDATE users SET name = ?, first_name = ?, last_name = ?, phone = ?, profile_image = ? WHERE id = ?')
                ->execute([$name, $parts[0], $parts[1] ?? '', $phone !== '' ? $phone : null, $avatarPath, (string) $user['id']]);
            $pdo->prepare(
                'INSERT INTO lms_user_roles (user_id, lms_role, bio) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE bio = VALUES(bio)'
            )->execute([(string) $user['id'], (string) $user['role'], $bio !== '' ? $bio : null]);
            $_SESSION['user_name'] = $name;
            flash('success', 'Profile updated.');
        }
    } elseif ($action === 'password') {
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $stmt = auth_db()->prepare('SELECT password FROM users WHERE id = ?');
        $stmt->execute([(string) $user['id']]);
        if (!password_verify($current, (string) $stmt->fetchColumn())) {
            flash('danger', 'Current password is incorrect.');
        } elseif (strlen($new) < 8) {
            flash('danger', 'New password must be at least 8 characters.');
        } else {
            auth_db()->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([hash_password_secure($new), (string) $user['id']]);
            flash('success', 'Password changed.');
        }
    }
    redirect('teacher/profile.php');
}

$pageTitle = 'Profile';
$activeNav = 'profile';
require dirname(__DIR__) . '/assets/component/dashboard/header.php';
?>
<div class="page-header"><div><h1>My Profile</h1><p>Update your personal details and account password.</p></div></div>
<div class="grid-2">
    <div class="card">
        <h2 class="card-title" style="margin-bottom:14px">Profile Details</h2>
        <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="profile">
            <div class="form-group"><label>Full Name</label><input class="form-control" type="text" name="name" value="<?= e($user['name']) ?>" required></div>
            <div class="form-group"><label>Email</label><input class="form-control" type="email" value="<?= e($user['email']) ?>" disabled></div>
            <div class="form-group"><label>Phone</label><input class="form-control" type="text" name="phone" value="<?= e($user['phone'] ?? '') ?>"></div>
            <div class="form-group"><label>Bio</label><textarea class="form-control" name="bio"><?= e($user['bio'] ?? '') ?></textarea></div>
            <div class="form-group"><label>Profile Photo</label><input class="form-control" type="file" name="avatar" accept="image/*"></div>
            <button type="submit" class="btn btn-primary">Save Changes</button>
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
