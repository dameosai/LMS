<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/db/config.php';

if (is_logged_in()) {
    redirect(dashboard_url_for_role((string) ($_SESSION['user_role'] ?? 'student')));
}

$message = '';
$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Invalid request token. Please try again.';
    } else {
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            $stmt = db()->prepare('SELECT id, name, email FROM users WHERE email = ? AND status = "active" LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user) {
                $token = bin2hex(random_bytes(32));
                $expires = date('Y-m-d H:i:s', time() + 3600);
                db()->prepare('UPDATE users SET reset_token = ?, reset_expires_at = ? WHERE id = ?')
                    ->execute([hash('sha256', $token), $expires, (int) $user['id']]);
                notify(
                    db(),
                    (int) $user['id'],
                    'Password Reset Requested',
                    'A password reset was requested for your account.',
                    'warning',
                    'auth/reset-password.php'
                );
            }

            // Always show generic response to prevent account enumeration
            $message = 'If an active account matches that email, password reset instructions have been prepared.';
        }
    }
}

$pageTitle = 'Forgot Password';
require dirname(__DIR__) . '/assets/component/auth/auth-header.php';
?>
<h1 class="auth-heading">Forgot password</h1>
<p class="auth-subtitle">Enter your email address to request a password reset link.</p>

<?php if ($error !== ''): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
<?php if ($message !== ''): ?><div class="alert alert-success" role="status"><?= e($message) ?></div><?php endif; ?>

<form method="post" action="<?= e(url('auth/forgot-password.php')) ?>" data-auth-form>
    <?= csrf_field() ?>
    <div class="form-group">
        <label for="email">Email address</label>
        <input class="form-control" type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="email" required autofocus>
    </div>
    <button type="submit" class="btn-primary" data-loading-text="Submitting...">Send Reset Request</button>
</form>

<div class="auth-links">
    <a href="<?= e(url('auth/login.php')) ?>">Back to sign in</a>
</div>
<?php require dirname(__DIR__) . '/assets/component/auth/auth-footer.php'; ?>
