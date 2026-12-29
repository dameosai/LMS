<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/db/config.php';

$token = trim((string) ($_GET['token'] ?? ''));
$verified = false;
$message = 'Please open the verification link provided by your administrator or email.';

if ($token !== '') {
    $hashed = hash('sha256', $token);
    $stmt = db()->prepare('SELECT id FROM users WHERE verify_token = ? LIMIT 1');
    $stmt->execute([$hashed]);
    $user = $stmt->fetch();

    if ($user) {
        db()->prepare('UPDATE users SET email_verified_at = NOW(), verify_token = NULL WHERE id = ?')
            ->execute([(int) $user['id']]);
        $verified = true;
        $message = 'Your email address has been verified successfully.';
    } else {
        $message = 'This verification link is invalid or has already been used.';
    }
}

$pageTitle = 'Verify Email';
require dirname(__DIR__) . '/assets/component/auth/auth-header.php';
?>
<h1 class="auth-heading">Email verification</h1>
<p class="auth-subtitle"><?= e(APP_NAME) ?> account verification</p>

<div class="alert alert-<?= $verified ? 'success' : 'info' ?>" role="status"><?= e($message) ?></div>

<div class="auth-links">
    <a href="<?= e(url('auth/login.php')) ?>">Go to sign in</a>
</div>
<?php require dirname(__DIR__) . '/assets/component/auth/auth-footer.php'; ?>
