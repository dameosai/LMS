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
        $remember = !empty($_POST['remember']);

        if ($email === '' || $password === '') {
            $error = 'Please enter both your email address and password.';
        } else {
            $pdo = dai_db();
            $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? OR name = ? LIMIT 1');
            $stmt->execute([$email, $email]);
            $user = $stmt->fetch();

            // Fallback: if approved in DameosAI Admin Learning portal, sync into users with bcrypt
            if (!$user) {
                try {
                    $appStmt = $pdo->prepare(
                        'SELECT a.*, p.title AS program_title, p.description AS program_description, p.duration AS program_duration, p.image AS program_image
                         FROM learning_applications a
                         LEFT JOIN learning_programs p ON p.id = a.program_id
                         WHERE a.status = "accepted" AND (a.lms_email = ? OR a.email = ?)
                         LIMIT 1'
                    );
                    $appStmt->execute([$email, $email]);
                    $app = $appStmt->fetch();
                    if ($app && !empty($app['lms_password']) && hash_equals((string) $app['lms_password'], $password)) {
                        $sync = sync_learning_application_to_lms($app, false);
                        if (!empty($sync['ok'])) {
                            $uStmt = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
                            $uStmt->execute([(string) $sync['user_id']]);
                            $user = $uStmt->fetch() ?: null;
                        }
                    }
                } catch (Throwable $e) {
                    lms_log('auth', 'Learning application login fallback error', ['error' => $e->getMessage()]);
                }
            }

            if (!$user) {
                lms_log('auth', 'Login failed - user not found', ['identity' => $email]);
                $error = 'Invalid email or password.';
            } elseif (!empty($user['locked_until']) && $user['locked_until'] > date('Y-m-d H:i:s')) {
                $mins = max(1, (int) ceil((strtotime((string) $user['locked_until']) - time()) / 60));
                $error = "This account is temporarily locked. Please try again in {$mins} minute(s).";
            } elseif (!password_verify($password, (string) $user['password'])) {
                $attempts = (int) ($user['failed_attempts'] ?? 0) + 1;
                if ($attempts >= 5) {
                    $lockUntil = date('Y-m-d H:i:s', time() + 900);
                    $pdo->prepare('UPDATE users SET failed_attempts = ?, locked_until = ? WHERE id = ?')
                        ->execute([$attempts, $lockUntil, (string) $user['id']]);
                    lms_log('auth', 'Account locked due to failed attempts', ['user_id' => (string) $user['id']]);
                    $error = 'Too many failed attempts. Account locked for 15 minutes.';
                } else {
                    $pdo->prepare('UPDATE users SET failed_attempts = ? WHERE id = ?')
                        ->execute([$attempts, (string) $user['id']]);
                    $error = 'Invalid email or password.';
                }
            } elseif (strtolower((string) ($user['status'] ?? 'active')) !== 'active') {
                $error = 'Your account is currently ' . e((string) $user['status']) . '. Please contact the administrator.';
            } else {
                // Reset failed attempts & enforce bcrypt hashing transparently on login
                if (password_needs_bcrypt_rehash((string) $user['password'])) {
                    $pdo->prepare('UPDATE users SET password = ?, failed_attempts = 0, locked_until = NULL WHERE id = ?')
                        ->execute([hash_password_secure($password), (string) $user['id']]);
                } else {
                    $pdo->prepare('UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE id = ?')
                        ->execute([(string) $user['id']]);
                }

                login_user($user, $remember);
                $role = (string) ($_SESSION['user_role'] ?? 'student');
                flash('success', 'Welcome back, ' . $user['name'] . '.');
                redirect(dashboard_url_for_role($role));
            }
        }
    }
}

$pageTitle = 'Sign In';
require dirname(__DIR__) . '/assets/component/auth/auth-header.php';
?>
<h1 class="auth-heading">Welcome back</h1>
<p class="auth-subtitle">Sign in with your DameosAI account</p>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
<?php endif; ?>

<form method="post" action="<?= e(url('auth/login.php')) ?>" data-auth-form>
    <?= csrf_field() ?>
    <div class="form-group">
        <label for="email">Email or username</label>
        <input class="form-control" type="text" id="email" name="email" value="<?= e($email) ?>" autocomplete="username" required autofocus>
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
