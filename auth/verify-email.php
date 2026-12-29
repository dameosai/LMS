<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/db/config.php';

$token = trim((string) ($_GET['token'] ?? ''));
$verified = false;
$message = 'Please open the activation link sent to your email.';

if ($token !== '') {
    $pdo = dai_db();
    $stmt = $pdo->prepare('SELECT id FROM users WHERE activation_token = ? LIMIT 1');
    $stmt->execute([$token]);
    $uid = $stmt->fetchColumn();

    if ($uid) {
        $pdo->prepare('UPDATE users SET status = "active", activation_token = NULL WHERE id = ?')
            ->execute([(string) $uid]);
        $verified = true;
        $message = 'Your DameosAI account has been activated successfully.';
    } else {
        $message = 'This activation link is invalid or has already been used.';
    }
}

$pageTitle = 'Verify Email';
require dirname(__DIR__) . '/assets/component/auth/auth-header.php';
?>
<h1 class="auth-heading">Email verification</h1>
<p class="auth-subtitle"><?= e(APP_NAME) ?> account activation</p>

<div class="alert alert-<?= $verified ? 'success' : 'info' ?>" role="status"><?= e($message) ?></div>

<div class="auth-links">
    <a href="<?= e(url('auth/login.php')) ?>">Go to sign in</a>
</div>
<?php require dirname(__DIR__) . '/assets/component/auth/auth-footer.php'; ?>
