<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/db/config.php';

if (is_logged_in()) {
    redirect(dashboard_url_for_role((string) ($_SESSION['user_role'] ?? 'student')));
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Invalid request token. Please refresh and try again.';
    } else {
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        if ($email === '' || $password === '') {
            $error = 'Please enter both your email address and password.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            $stmt = db()->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user || !password_verify($password, (string) $user['password_hash'])) {
                $error = 'Invalid email or password.';
            } elseif ($user['status'] !== 'active') {
                $error = 'Your account is currently ' . e((string) $user['status']) . '. Please contact the administrator.';
            } else {
                login_user($user);
                flash('success', 'Welcome back, ' . $user['name'] . '.');
                redirect(dashboard_url_for_role((string) $user['role']));
            }
        }
    }
}

$pageTitle = 'Sign In';
require dirname(__DIR__) . '/assets/component/auth/auth-header.php';
?>
<h1 class="auth-heading">Welcome back</h1>
<p class="auth-subtitle">Sign in to your <?= e(APP_NAME) ?> account</p>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<form method="post" action="<?= e(url('auth/login.php')) ?>" data-auth-form>
    <?= csrf_field() ?>
    <div class="form-group">
        <label for="email">Email address</label>
        <input class="form-control" type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="email" required autofocus>
    </div>
    <div class="form-group">
        <label for="password">Password</label>
        <div class="password-wrap">
            <input class="form-control" type="password" id="password" name="password" autocomplete="current-password" required>
            <button type="button" class="password-toggle" data-toggle-password="password">Show</button>
        </div>
    </div>
    <div class="auth-row">
        <label class="checkbox-label">
            <input type="checkbox" name="remember" value="1"> Remember me
        </label>
        <a href="<?= e(url('auth/forgot-password.php')) ?>">Forgot password?</a>
    </div>
    <button type="submit" class="btn-primary" data-loading-text="Signing in...">Sign In</button>
</form>

<div class="auth-links">
    Need an account or assistance? Contact your LMS administrator.
</div>
<?php require dirname(__DIR__) . '/assets/component/auth/auth-footer.php'; ?>
