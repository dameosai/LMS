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
            $pdo = dai_db();
            $stmt = $pdo->prepare('SELECT id, name, email FROM users WHERE email = ? AND status = "active" LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user) {
                $rawToken = bin2hex(random_bytes(32));
                $hashedToken = hash('sha256', $rawToken);
                $expires = date('Y-m-d H:i:s', time() + 3600);

                $pdo->prepare('DELETE FROM password_resets WHERE email = ?')->execute([$email]);
                $pdo->prepare('INSERT INTO password_resets (email, token, expires_at) VALUES (?, ?, ?)')
                    ->execute([$email, $hashedToken, $expires]);

                $resetUrl = APP_URL . '/auth/reset-password.php?token=' . urlencode($rawToken);
                $body = '<div style="font-family:Inter,Arial,sans-serif;max-width:560px;margin:0 auto;padding:24px;border:1px solid #E2E8F0;border-radius:12px;">'
                    . '<h2 style="color:#2563EB;margin-top:0">DameosAI LMS</h2>'
                    . '<p>Hello ' . e((string) $user['name']) . ',</p>'
                    . '<p>Click the button below to reset your password. This link expires in 1 hour.</p>'
                    . '<p style="margin:24px 0"><a href="' . e($resetUrl) . '" style="background:#2563EB;color:#fff;padding:12px 22px;border-radius:8px;text-decoration:none;font-weight:600">Reset Password</a></p>'
                    . '<p style="color:#64748B;font-size:12px">If you did not request this, you can safely ignore this email.</p>'
                    . '</div>';

                lms_send_auth_email($email, 'Reset Your Password - DameosAI LMS', $body);
                lms_log('auth', 'Password reset email dispatched', ['email' => $email]);
            }

            $message = 'If an active account matches that email, a password reset link has been sent.';
        }
    }
}

$pageTitle = 'Forgot Password';
require dirname(__DIR__) . '/assets/component/auth/auth-header.php';
?>
<h1 class="auth-heading">Forgot password</h1>
<p class="auth-subtitle">Enter your email address to receive a password reset link.</p>

<?php if ($error !== ''): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
<?php if ($message !== ''): ?><div class="alert alert-success" role="status"><?= e($message) ?></div><?php endif; ?>

<form method="post" action="<?= e(url('auth/forgot-password.php')) ?>" data-auth-form>
    <?= csrf_field() ?>
    <div class="form-group">
        <label for="email">Email address</label>
        <input class="form-control" type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="email" required autofocus>
    </div>
    <button type="submit" class="btn-primary" data-loading-text="Sending...">Send Reset Link</button>
</form>

<div class="auth-links">
    <a href="<?= e(url('auth/login.php')) ?>">Back to sign in</a>
</div>
<?php require dirname(__DIR__) . '/assets/component/auth/auth-footer.php'; ?>
