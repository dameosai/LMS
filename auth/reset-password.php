<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/db/config.php';

$token = trim((string) ($_GET['token'] ?? $_POST['token'] ?? ''));
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Invalid request token. Please try again.';
    } else {
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirmation'] ?? '');

        if ($token === '') {
            $error = 'Missing or invalid password reset token.';
        } elseif (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters long.';
        } elseif ($password !== $confirm) {
            $error = 'Passwords do not match.';
        } else {
            $hashed = hash('sha256', $token);
            $stmt = db()->prepare(
                'SELECT id FROM users WHERE reset_token = ? AND reset_expires_at >= NOW() AND status = "active" LIMIT 1'
            );
            $stmt->execute([$hashed]);
            $user = $stmt->fetch();

            if (!$user) {
                $error = 'This reset link is invalid or has expired.';
            } else {
                db()->prepare(
                    'UPDATE users SET password_hash = ?, reset_token = NULL, reset_expires_at = NULL WHERE id = ?'
                )->execute([password_hash($password, PASSWORD_DEFAULT), (int) $user['id']]);
                flash('success', 'Your password has been updated. Please sign in.');
                redirect('auth/login.php');
            }
        }
    }
}

$pageTitle = 'Reset Password';
require dirname(__DIR__) . '/assets/component/auth/auth-header.php';
?>
<h1 class="auth-heading">Reset password</h1>
<p class="auth-subtitle">Choose a strong new password for your account.</p>

<?php if ($error !== ''): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
<?php if ($success !== ''): ?><div class="alert alert-success" role="status"><?= e($success) ?></div><?php endif; ?>

<form method="post" action="<?= e(url('auth/reset-password.php')) ?>" data-auth-form>
    <?= csrf_field() ?>
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <div class="form-group">
        <label for="password">New password</label>
        <div class="password-wrap">
            <input class="form-control" type="password" id="password" name="password" minlength="8" required>
            <button type="button" class="password-toggle" data-toggle-password="password">Show</button>
        </div>
    </div>
    <div class="form-group">
        <label for="password_confirmation">Confirm password</label>
        <div class="password-wrap">
            <input class="form-control" type="password" id="password_confirmation" name="password_confirmation" minlength="8" required>
            <button type="button" class="password-toggle" data-toggle-password="password_confirmation">Show</button>
        </div>
    </div>
    <button type="submit" class="btn-primary" data-loading-text="Updating...">Reset Password</button>
</form>

<div class="auth-links">
    <a href="<?= e(url('auth/login.php')) ?>">Back to sign in</a>
</div>
<?php require dirname(__DIR__) . '/assets/component/auth/auth-footer.php'; ?>
