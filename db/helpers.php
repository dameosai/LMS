<?php
declare(strict_types=1);

/**
 * DameosAI LMS - Shared Application, Security, Hex JWT & PHPMailer Helpers
 */

// =========================================================================
// Output Escaping & URLs
// =========================================================================
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    $base = APP_BASE_PATH;
    if ($clean === '') {
        return $base !== '' ? $base . '/' : '/';
    }
    return ($base !== '' ? $base : '') . '/' . $clean;
}

function redirect(string $path): never
{
    $target = str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')
        ? $path
        : url($path);
    header('Location: ' . $target);
    exit;
}

// =========================================================================
// Password Hashing (Mandatory Bcrypt per LMS policy)
// =========================================================================
function hash_password_secure(string $password): string
{
    return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
}

function password_needs_bcrypt_rehash(string $hash): bool
{
    return password_needs_rehash($hash, PASSWORD_BCRYPT, ['cost' => 12]);
}

// =========================================================================
// CSRF Protection
// =========================================================================
function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['_csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool
{
    $submitted = (string) ($_POST['_csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $expected = (string) ($_SESSION['_csrf_token'] ?? '');
    return $expected !== '' && $submitted !== '' && hash_equals($expected, $submitted);
}

function require_csrf(): void
{
    if (!verify_csrf()) {
        flash('danger', 'Your session token expired. Please try again.');
        redirect($_SERVER['HTTP_REFERER'] ?? url('auth/login.php'));
    }
}

// =========================================================================
// Flash Messages
// =========================================================================
function flash(string $type, string $message): void
{
    $_SESSION['_flashes'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $flashes = $_SESSION['_flashes'] ?? [];
    unset($_SESSION['_flashes']);
    return is_array($flashes) ? $flashes : [];
}

// =========================================================================
// Hexadecimal JWT Helpers (shared JWT_SECRET with DameosAI)
// =========================================================================
function base64url_encode(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function base64url_decode(string $data): string
{
    $decoded = base64_decode(strtr($data, '-_', '+/'), true);
    return $decoded === false ? '' : $decoded;
}

function jwt_to_hex(string $jwt): string
{
    return bin2hex($jwt);
}

function hex_to_jwt(string $hex): ?string
{
    $clean = trim($hex);
    if ($clean === '' || (strlen($clean) % 2) !== 0 || !ctype_xdigit($clean)) {
        return null;
    }
    $raw = hex2bin($clean);
    return $raw === false ? null : $raw;
}

function generate_jwt_hex(array $payload): string
{
    if (JWT_SECRET === '') {
        throw new RuntimeException('JWT_SECRET is not configured in the shared .env file.');
    }
    $header = base64url_encode((string) json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
    $body = base64url_encode((string) json_encode($payload));
    $sig = base64url_encode(hash_hmac('sha256', "{$header}.{$body}", JWT_SECRET, true));
    return jwt_to_hex("{$header}.{$body}.{$sig}");
}

function verify_jwt_hex(?string $token): ?array
{
    if (!$token || JWT_SECRET === '') {
        return null;
    }

    // Accept hex-encoded JWT (primary) or standard dot-separated JWT (SSO compatibility)
    $jwt = str_contains($token, '.') ? $token : hex_to_jwt($token);
    if ($jwt === null || substr_count($jwt, '.') !== 2) {
        return null;
    }

    [$header, $payload, $signature] = explode('.', $jwt, 3);
    $headerJson = json_decode(base64url_decode($header), true);
    if (!is_array($headerJson) || ($headerJson['alg'] ?? '') !== 'HS256') {
        return null;
    }

    $expected = base64url_encode(hash_hmac('sha256', "{$header}.{$payload}", JWT_SECRET, true));
    if (!hash_equals($expected, $signature)) {
        return null;
    }

    $decoded = json_decode(base64url_decode($payload), true);
    if (!is_array($decoded) || empty($decoded['id'])) {
        return null;
    }
    if (!isset($decoded['exp']) || !is_numeric($decoded['exp']) || (int) $decoded['exp'] < time()) {
        return null;
    }
    return $decoded;
}

function set_jwt_hex_cookie(string $hexJwt, int $expiresAt): void
{
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }
    setcookie(LMS_JWT_COOKIE, $hexJwt, [
        'expires' => $expiresAt,
        'path' => '/',
        'domain' => '',
        'secure' => IS_SECURE_CONN,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function clear_jwt_cookie(): void
{
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }
    $opts = [
        'expires' => time() - 3600,
        'path' => '/',
        'domain' => '',
        'secure' => IS_SECURE_CONN,
        'httponly' => true,
        'samesite' => 'Lax',
    ];
    setcookie(LMS_JWT_COOKIE, '', $opts);
    setcookie(DAMEOSAI_JWT_COOKIE, '', $opts);
    setcookie('dameosai_jwt_token', '', $opts);
}

function client_ip_address(): string
{
    $ip = (string) ($_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '');
    return substr(trim($ip), 0, 45);
}

// =========================================================================
// Shared DameosAI Authentication & LMS Role Resolution (Dual DB Safe)
// =========================================================================
function fetch_users_map(array $userIds): array
{
    $ids = array_values(array_unique(array_filter(array_map('strval', $userIds), static fn(string $id): bool => $id !== '')));
    if ($ids === []) {
        return [];
    }
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = dai_db()->prepare(
        "SELECT id, name, first_name, last_name, email, phone, role AS site_role, platform, status, profile_image AS avatar, company_name, created_at
         FROM users WHERE id IN ({$placeholders})"
    );
    $stmt->execute($ids);
    $map = [];
    foreach ($stmt->fetchAll() as $row) {
        $map[(string) $row['id']] = $row;
    }
    return $map;
}

function fetch_lms_roles_map(): array
{
    $rows = db()->query('SELECT user_id, lms_role, platform, bio FROM lms_user_roles')->fetchAll();
    $map = [];
    foreach ($rows as $row) {
        $map[(string) $row['user_id']] = $row;
    }
    return $map;
}

function resolve_lms_role(PDO $lmsPdo, array $userRow): string
{
    $siteRole = strtolower(trim((string) ($userRow['role'] ?? $userRow['site_role'] ?? 'user')));
    if (in_array($siteRole, ['admin', 'teacher', 'student'], true)) {
        return $siteRole;
    }
    $stmt = $lmsPdo->prepare('SELECT lms_role FROM lms_user_roles WHERE user_id = ? LIMIT 1');
    $stmt->execute([(string) $userRow['id']]);
    $mapped = $stmt->fetchColumn();
    if (in_array($mapped, ['admin', 'teacher', 'student'], true)) {
        return (string) $mapped;
    }
    return 'student';
}

function load_user_by_id(PDO $lmsPdo, string $userId): ?array
{
    $stmt = dai_db()->prepare(
        'SELECT id, name, first_name, last_name, email, phone,
                role AS site_role, platform, status, profile_image AS avatar,
                company_name, created_at
         FROM users WHERE id = ? LIMIT 1'
    );
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    if (!$user || strtolower((string) ($user['status'] ?? 'active')) !== 'active') {
        return null;
    }

    $rStmt = $lmsPdo->prepare('SELECT lms_role, platform, bio FROM lms_user_roles WHERE user_id = ? LIMIT 1');
    $rStmt->execute([$userId]);
    $roleRow = $rStmt->fetch() ?: ['lms_role' => null, 'platform' => null, 'bio' => null];

    $siteRole = strtolower(trim((string) $user['site_role']));
    $user['lms_role'] = $roleRow['lms_role'];
    $user['bio'] = $roleRow['bio'];
    $user['role'] = in_array($siteRole, ['admin', 'teacher', 'student'], true)
        ? $siteRole
        : (in_array($roleRow['lms_role'] ?? '', ['admin', 'teacher', 'student'], true) ? $roleRow['lms_role'] : 'student');
    $user['platform'] = $user['role'] === 'admin'
        ? 'all'
        : ((string) ($user['platform'] ?: ($roleRow['platform'] ?: 'lms')));
    return $user;
}

function current_user(): ?array
{
    static $cached = null;
    static $loaded = false;
    if ($loaded) {
        return $cached;
    }
    $loaded = true;

    try {
        $daiPdo = dai_db();
        $lmsPdo = db();
        $userId = (string) ($_SESSION['user_id'] ?? '');

        if ($userId === '') {
            $cookieToken = $_COOKIE[LMS_JWT_COOKIE]
                ?? $_COOKIE[DAMEOSAI_JWT_COOKIE]
                ?? $_COOKIE['dameosai_jwt_token']
                ?? null;
            if (is_string($cookieToken) && $cookieToken !== '') {
                $decoded = verify_jwt_hex($cookieToken);
                if ($decoded && !empty($decoded['session_token'])) {
                    $sess = $daiPdo->prepare('SELECT id FROM user_sessions WHERE session_token = ? AND user_id = ? LIMIT 1');
                    $sess->execute([(string) $decoded['session_token'], (string) $decoded['id']]);
                    if ($sess->fetch()) {
                        $daiPdo->prepare('UPDATE user_sessions SET last_active = CURRENT_TIMESTAMP WHERE session_token = ?')
                            ->execute([(string) $decoded['session_token']]);
                        $userId = (string) $decoded['id'];
                        $_SESSION['user_id'] = $userId;
                        $_SESSION['session_token'] = (string) $decoded['session_token'];
                    } else {
                        clear_jwt_cookie();
                    }
                } elseif ($decoded === null) {
                    clear_jwt_cookie();
                }
            }
        }

        if ($userId === '') {
            return null;
        }

        $user = load_user_by_id($lmsPdo, $userId);
        if (!$user) {
            logout_user();
            return null;
        }

        $_SESSION['user_role'] = (string) $user['role'];
        $_SESSION['user_name'] = (string) $user['name'];
        $cached = $user;
        return $cached;
    } catch (Throwable $e) {
        lms_log('auth', 'current_user error', ['error' => $e->getMessage()]);
        return null;
    }
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function login_user(array $user, bool $remember = false): void
{
    $daiPdo = dai_db();
    $lmsPdo = db();
    session_regenerate_id(true);
    $uid = (string) $user['id'];
    $lmsRole = resolve_lms_role($lmsPdo, $user);

    $_SESSION['user_id'] = $uid;
    $_SESSION['user_role'] = $lmsRole;
    $_SESSION['user_name'] = (string) $user['name'];

    $sessionToken = bin2hex(random_bytes(32));
    $_SESSION['session_token'] = $sessionToken;

    $ip = client_ip_address();
    $ua = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
    try {
        $daiPdo->prepare(
            'INSERT INTO user_sessions (user_id, session_token, ip_address, user_agent, device_info) VALUES (?, ?, ?, ?, ?)'
        )->execute([$uid, $sessionToken, $ip, $ua, 'DameosAI LMS']);
    } catch (Throwable $e) {
        lms_log('auth', 'session record insert failed', ['error' => $e->getMessage()]);
    }

    if (JWT_SECRET !== '') {
        $ttl = $remember ? max(JWT_EXPIRATION, 604800) : JWT_EXPIRATION;
        $exp = time() + $ttl;
        $hexJwt = generate_jwt_hex([
            'id' => $uid,
            'email' => (string) ($user['email'] ?? ''),
            'name' => (string) ($user['name'] ?? ''),
            'role' => $lmsRole,
            'session_token' => $sessionToken,
            'iat' => time(),
            'exp' => $exp,
        ]);
        set_jwt_hex_cookie($hexJwt, $exp);
    }
    lms_log('auth', 'User login succeeded', ['user_id' => $uid, 'role' => $lmsRole]);
}

function logout_user(): void
{
    try {
        $daiPdo = dai_db();
        $sessionToken = (string) ($_SESSION['session_token'] ?? '');
        if ($sessionToken === '') {
            $cookieToken = $_COOKIE[LMS_JWT_COOKIE] ?? $_COOKIE[DAMEOSAI_JWT_COOKIE] ?? $_COOKIE['dameosai_jwt_token'] ?? null;
            if (is_string($cookieToken)) {
                $decoded = verify_jwt_hex($cookieToken);
                if ($decoded && !empty($decoded['session_token'])) {
                    $sessionToken = (string) $decoded['session_token'];
                }
            }
        }
        if ($sessionToken !== '') {
            $daiPdo->prepare('DELETE FROM user_sessions WHERE session_token = ?')->execute([$sessionToken]);
        }
        if (!empty($_SESSION['user_id'])) {
            lms_log('auth', 'User logout', ['user_id' => (string) $_SESSION['user_id']]);
        }
    } catch (Throwable $e) {
        lms_log('auth', 'logout revocation failed', ['error' => $e->getMessage()]);
    }

    clear_jwt_cookie();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool) $params['secure'],
            (bool) $params['httponly']
        );
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

function dashboard_url_for_role(string $role): string
{
    return match ($role) {
        'admin' => url('admin/dashboard.php'),
        'teacher' => url('teacher/dashboard.php'),
        default => url('student/dashboard.php'),
    };
}

function require_auth(): array
{
    $user = current_user();
    if ($user === null) {
        flash('warning', 'Please sign in to continue.');
        redirect('auth/login.php');
    }
    return $user;
}

function require_role(array|string $roles): array
{
    $user = require_auth();
    $allowed = is_array($roles) ? $roles : [$roles];
    if (!in_array($user['role'], $allowed, true)) {
        http_response_code(403);
        flash('danger', 'You do not have permission to access that page.');
        redirect(dashboard_url_for_role((string) $user['role']));
    }
    return $user;
}

function generate_user_id(PDO $pdo): string
{
    do {
        $id = 'DAI' . strtoupper(bin2hex(random_bytes(5)));
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE id = ?');
        $stmt->execute([$id]);
    } while ((int) $stmt->fetchColumn() > 0);
    return $id;
}

// =========================================================================
// SMTP Email Sender (Reuses DameosAI PHPMailer & shared .env SMTP_*)
// =========================================================================
function lms_send_email(
    string $to,
    string $subject,
    string $htmlBody,
    ?string $fromEmail = null,
    string $fromName = 'DameosAI LMS',
    array $attachments = []
): bool {
    $candidates = array_filter([
        trim((string) env('PHPMAILER_PATH', '')),
        dirname(LMS_ROOT) . '/dameosai/db/PHPMailer/src',
        dirname(LMS_ROOT) . '/public_html/db/PHPMailer/src',
        LMS_ROOT . '/db/PHPMailer/src',
    ], static fn(string $p): bool => $p !== '');

    $mailerDir = '';
    foreach ($candidates as $dir) {
        if (is_file($dir . '/PHPMailer.php') && is_file($dir . '/SMTP.php') && is_file($dir . '/Exception.php')) {
            $mailerDir = $dir;
            break;
        }
    }

    if ($mailerDir === '') {
        error_log('LMS Mail Error: PHPMailer library not found.');
        return false;
    }

    require_once $mailerDir . '/Exception.php';
    require_once $mailerDir . '/PHPMailer.php';
    require_once $mailerDir . '/SMTP.php';

    $smtpHost = trim((string) env('SMTP_HOST', ''));
    $smtpPort = (int) env('SMTP_PORT', '587');
    $smtpSecure = strtolower(trim((string) env('SMTP_SECURE', 'tls')));
    $smtpUser = trim((string) env('SMTP_USER', ''));
    $smtpPass = (string) env('SMTP_PASS', '');

    if (strcasecmp($smtpHost, 'smtp.gmail.com') === 0) {
        $smtpPass = (string) preg_replace('/\s+/', '', $smtpPass);
    }

    if ($smtpHost === '' || $smtpUser === '' || $smtpPass === '') {
        error_log('LMS Mail Error: SMTP_HOST, SMTP_USER, or SMTP_PASS missing in shared .env.');
        return false;
    }

    $sender = trim((string) ($fromEmail ?: env('SMTP_USER_LEARNING', env('SMTP_USER_NO_REPLY', $smtpUser))));
    if (!filter_var($sender, FILTER_VALIDATE_EMAIL)) {
        $sender = $smtpUser;
    }

    try {
        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $smtpHost;
        $mail->SMTPAuth = true;
        $mail->Username = $smtpUser;
        $mail->Password = $smtpPass;
        $mail->SMTPSecure = in_array($smtpSecure, ['tls', 'starttls'], true)
            ? \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS
            : \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port = $smtpPort;
        $mail->CharSet = 'UTF-8';
        $mail->SMTPDebug = 0;

        $mail->setFrom($sender, $fromName);
        $mail->Sender = $smtpUser;
        $mail->addAddress($to);
        $mail->addReplyTo($sender, $fromName);

        foreach ($attachments as $filePath) {
            if (is_file($filePath)) {
                $mail->addAttachment($filePath);
            }
        }

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $htmlBody;
        $mail->AltBody = strip_tags($htmlBody);

        return $mail->send();
    } catch (Throwable $e) {
        error_log('LMS Mail Error: ' . $e->getMessage());
        return false;
    }
}

/**
 * Send authentication-related emails strictly from the NO-REPLY mailbox.
 */
function lms_send_auth_email(string $to, string $subject, string $htmlBody): bool
{
    $noReply = trim((string) env('SMTP_USER_NO_REPLY', ''));
    return lms_send_email($to, $subject, $htmlBody, $noReply !== '' ? $noReply : null, 'DameosAI Security');
}

/**
 * Send all LMS notifications/updates strictly from the LEARN mailbox.
 */
function lms_send_notification_email(string $to, string $subject, string $htmlBody, array $attachments = []): bool
{
    $learn = trim((string) env('SMTP_USER_LEARNING', ''));
    return lms_send_email($to, $subject, $htmlBody, $learn !== '' ? $learn : null, 'DameosAI Learning', $attachments);
}

// =========================================================================
// DameosAI Admin Learning Portal Sync (reads `learning_programs` / `learning_applications` from `dai_db()`)
// =========================================================================
function fetch_dai_learning_programs(): array
{
    try {
        return dai_db()->query('SELECT * FROM learning_programs ORDER BY created_at DESC')->fetchAll();
    } catch (Throwable $e) {
        lms_log('system', 'Failed to fetch learning_programs from DameosAI DB', ['error' => $e->getMessage()]);
        return [];
    }
}

function fetch_dai_learning_applications(?string $status = null): array
{
    try {
        $sql = 'SELECT a.*, p.title AS program_title, p.description AS program_description, p.duration AS program_duration, p.image AS program_image
                FROM learning_applications a
                LEFT JOIN learning_programs p ON p.id = a.program_id';
        $params = [];
        if ($status !== null && $status !== '') {
            $sql .= ' WHERE a.status = ?';
            $params[] = $status;
        }
        $sql .= ' ORDER BY a.created_at DESC';
        $stmt = dai_db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        lms_log('system', 'Failed to fetch learning_applications from DameosAI DB', ['error' => $e->getMessage()]);
        return [];
    }
}

function sync_learning_application_to_lms(array $app, bool $sendEmail = false): array
{
    $daiPdo = dai_db();
    $lmsPdo = db();

    $email = strtolower(trim((string) ($app['lms_email'] ?: $app['email'] ?? '')));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Invalid email on learning application.'];
    }

    $name = trim((string) ($app['name'] ?? ''));
    $firstName = trim((string) ($app['first_name'] ?? ''));
    $lastName = trim((string) ($app['last_name'] ?? ''));
    if ($name === '') {
        $name = trim("{$firstName} {$lastName}") ?: $email;
    }
    if ($firstName === '') {
        $parts = preg_split('/\s+/', $name, 2) ?: [$name];
        $firstName = $parts[0];
        $lastName = $lastName !== '' ? $lastName : ($parts[1] ?? '');
    }

    $rawPass = (string) ($app['lms_password'] ?? '');
    if ($rawPass === '') {
        $rawPass = bin2hex(random_bytes(8));
    }
    $bcryptHash = hash_password_secure($rawPass);

    $existing = $daiPdo->prepare('SELECT id, password, role FROM users WHERE email = ? LIMIT 1');
    $existing->execute([$email]);
    $userRow = $existing->fetch();

    if ($userRow) {
        $userId = (string) $userRow['id'];
        // Always ensure non-empty password is bcrypt encrypted
        if (password_needs_bcrypt_rehash((string) $userRow['password'])) {
            $daiPdo->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([$bcryptHash, $userId]);
        }
        $existingRole = strtolower((string) ($userRow['role'] ?? 'user'));
        $newRole = $existingRole === 'admin' ? 'admin' : ($existingRole === 'teacher' ? 'teacher' : 'student');
        $newPlatform = $newRole === 'admin' ? 'all' : 'lms';
        $daiPdo->prepare(
            'UPDATE users SET role = ?, platform = ?,
             name = COALESCE(NULLIF(name, ""), ?), first_name = COALESCE(NULLIF(first_name, ""), ?),
             last_name = COALESCE(NULLIF(last_name, ""), ?), phone = COALESCE(NULLIF(phone, ""), ?),
             profile_image = COALESCE(NULLIF(profile_image, ""), ?) WHERE id = ?'
        )->execute([$newRole, $newPlatform, $name, $firstName, $lastName, $app['mobile'] ?? null, $app['profile_image'] ?? null, $userId]);
    } else {
        $userId = generate_user_id($daiPdo);
        $daiPdo->prepare(
            'INSERT INTO users (id, name, first_name, last_name, email, phone, password, role, platform, status, profile_image)
             VALUES (?, ?, ?, ?, ?, ?, ?, "student", "lms", "active", ?)'
        )->execute([$userId, $name, $firstName, $lastName, $email, $app['mobile'] ?? null, $bcryptHash, $app['profile_image'] ?? null]);
    }

    // Ensure student role + platform=lms exists in LMS DB
    $lmsPdo->prepare(
        'INSERT INTO lms_user_roles (user_id, lms_role, platform) VALUES (?, "student", "lms")
         ON DUPLICATE KEY UPDATE lms_role = IF(lms_role = "teacher", "teacher", "student"), platform = IF(lms_role = "admin", "all", "lms")'
    )->execute([$userId]);

    // Ensure matching course exists in LMS DB if program_title present
    $courseTitle = trim((string) ($app['program_title'] ?? ''));
    if ($courseTitle !== '') {
        $cStmt = $lmsPdo->prepare('SELECT id FROM lms_courses WHERE title = ? LIMIT 1');
        $cStmt->execute([$courseTitle]);
        $courseId = (int) $cStmt->fetchColumn();
        if ($courseId === 0) {
            $adminRow = $daiPdo->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1")->fetchColumn();
            $teacherId = $adminRow ? (string) $adminRow : $userId;
            $slug = unique_slug($lmsPdo, 'lms_courses', $courseTitle);
            $lmsPdo->prepare(
                'INSERT INTO lms_courses (teacher_id, title, slug, description, duration, thumbnail, status)
                 VALUES (?, ?, ?, ?, ?, ?, "published")'
            )->execute([$teacherId, $courseTitle, $slug, (string) ($app['program_description'] ?? ''), (string) ($app['program_duration'] ?? ''), $app['program_image'] ?? null]);
            $courseId = (int) $lmsPdo->lastInsertId();
        }
        $lmsPdo->prepare('INSERT IGNORE INTO lms_enrollments (course_id, student_id) VALUES (?, ?)')->execute([$courseId, $userId]);
        notify($lmsPdo, $userId, 'Course Enrolled', 'You have been enrolled in "' . $courseTitle . '".', 'success', 'student/my-courses.php');
    }

    if ($sendEmail) {
        $body = '<div style="font-family:Inter,Arial,sans-serif;max-width:560px;margin:0 auto;padding:24px;border:1px solid #E2E8F0;border-radius:12px;">'
            . '<h2 style="color:#2563EB;margin-top:0">Welcome to DameosAI LMS</h2>'
            . '<p>Hello ' . e($name) . ',</p>'
            . '<p>Your learning account is ready' . ($courseTitle !== '' ? ' and you are enrolled in <strong>' . e($courseTitle) . '</strong>' : '') . '.</p>'
            . '<p><a href="' . e(LMS_SITE_URL) . '" style="background:#2563EB;color:#fff;padding:10px 20px;border-radius:8px;text-decoration:none;font-weight:600">Open LMS</a></p>'
            . '<p style="color:#64748B;font-size:12px">DameosAI Learning Team</p></div>';
        lms_send_notification_email($email, 'Your DameosAI LMS Account is Ready', $body);
    }

    lms_log('admin', 'Synced learning application to LMS', ['app_id' => $app['id'] ?? null, 'user_id' => $userId, 'email' => $email]);
    return ['ok' => true, 'user_id' => $userId];
}

// =========================================================================
// Formatting, Slugs & Badges
// =========================================================================
function format_date(?string $date, string $format = 'M j, Y'): string
{
    if (!$date) {
        return '—';
    }
    $ts = strtotime($date);
    return $ts === false ? '—' : date($format, $ts);
}

function format_datetime(?string $date): string
{
    return format_date($date, 'M j, Y g:i A');
}

function slugify(string $text): string
{
    $slug = strtolower(trim($text));
    $slug = (string) preg_replace('/[^a-z0-9]+/', '-', $slug);
    $slug = trim($slug, '-');
    return $slug !== '' ? $slug : 'item-' . bin2hex(random_bytes(3));
}

function unique_slug(PDO $pdo, string $table, string $text, ?int $excludeId = null): string
{
    $allowedTables = ['lms_courses', 'lms_categories'];
    if (!in_array($table, $allowedTables, true)) {
        throw new InvalidArgumentException('Invalid table for slug generation.');
    }

    $base = slugify($text);
    $slug = $base;
    $counter = 1;

    while (true) {
        if ($excludeId !== null) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$table} WHERE slug = ? AND id <> ?");
            $stmt->execute([$slug, $excludeId]);
        } else {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM {$table} WHERE slug = ?");
            $stmt->execute([$slug]);
        }
        if ((int) $stmt->fetchColumn() === 0) {
            return $slug;
        }
        $counter++;
        $slug = "{$base}-{$counter}";
    }
}

function status_badge(string $status): string
{
    $key = strtolower(trim($status));
    $label = ucwords(str_replace('_', ' ', $key));
    $variant = match ($key) {
        'active', 'published', 'completed', 'reviewed', 'passed', 'verified' => 'success',
        'draft', 'pending', 'under_review', 'submitted' => 'info',
        'late', 'warning', 'inactive' => 'warning',
        'suspended', 'archived', 'failed', 'dropped', 'overdue' => 'danger',
        default => 'neutral',
    };
    return '<span class="badge badge-' . $variant . '">' . e($label) . '</span>';
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $out = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        if ($part !== '') {
            $out .= strtoupper(substr($part, 0, 1));
        }
    }
    return $out !== '' ? $out : 'U';
}

// =========================================================================
// Secure File Upload Helper
// =========================================================================
function media_url(?string $path): string
{
    $raw = str_replace('\\', '/', trim((string) ($path ?? '')));
    if ($raw === '') {
        return '';
    }
    if (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://')) {
        return $raw;
    }
    $rel = ltrim((string) preg_replace('#^uploads/#', '', $raw), '/');
    return url('?file=' . rawurlencode($rel));
}

function get_branding(): array
{
    static $branding = null;
    if (is_array($branding)) {
        return $branding;
    }
    $branding = ['logo_light' => '', 'logo_dark' => '', 'favicon' => ''];
    try {
        $pdo = db();
        $branding['logo_light'] = get_setting($pdo, 'site_logo_light', '');
        $branding['logo_dark'] = get_setting($pdo, 'site_logo_dark', '');
        $branding['favicon'] = get_setting($pdo, 'site_favicon', '');
    } catch (Throwable $e) {
        // DB unavailable; keep empty defaults
    }
    return $branding;
}

function render_brand_logo(string $variant = 'light', int $height = 36): string
{
    $b = get_branding();
    $path = $variant === 'dark'
        ? ($b['logo_dark'] ?: $b['logo_light'])
        : ($b['logo_light'] ?: $b['logo_dark']);

    if ($path !== '') {
        return '<img src="' . e(media_url($path)) . '" alt="' . e(APP_NAME) . '" style="height:' . $height . 'px;width:auto;max-width:190px;object-fit:contain">';
    }

    $fallback = $variant === 'dark' ? 'assets/logo/logo-white.png' : 'assets/logo/logo.png';
    $absFallback = LMS_ROOT . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $fallback);
    if (is_file($absFallback) && filesize($absFallback) > 0) {
        return '<img src="' . e(url($fallback)) . '" alt="' . e(APP_NAME) . '" style="height:' . $height . 'px;width:auto;max-width:190px;object-fit:contain">';
    }

    return '<span class="brand-mark">D</span>';
}

function handle_upload(
    array $file,
    string $subdir,
    array $allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'doc', 'docx', 'ppt', 'pptx', 'txt', 'zip'],
    array $allowedMimes = [],
    int $maxBytes = 10485760
): array {
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['ok' => false, 'error' => 'Invalid upload parameters.'];
    }
    if ((int) $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'empty' => true, 'error' => 'No file uploaded.'];
    }
    if ((int) $file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'File upload failed with error code ' . (int) $file['error'] . '.'];
    }
    if ((int) $file['size'] > $maxBytes) {
        return ['ok' => false, 'error' => 'File exceeds maximum allowed size (' . round($maxBytes / 1048576, 1) . ' MB).'];
    }

    $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
    if ($ext === '' || !in_array($ext, $allowedExts, true)) {
        return ['ok' => false, 'error' => 'File type .' . e($ext) . ' is not allowed.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) $finfo->file((string) $file['tmp_name']);
    if ($allowedMimes !== [] && !in_array($mime, $allowedMimes, true)) {
        return ['ok' => false, 'error' => 'Detected file MIME type (' . $mime . ') is not permitted.'];
    }

    $cleanSubdir = trim(str_replace(['..', '\\'], ['', '/'], $subdir), '/');
    $targetDir = UPLOAD_ROOT . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $cleanSubdir);
    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
        return ['ok' => false, 'error' => 'Upload directory could not be prepared.'];
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $ext;
    $destPath = $targetDir . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file((string) $file['tmp_name'], $destPath)) {
        return ['ok' => false, 'error' => 'Could not save uploaded file.'];
    }

    return ['ok' => true, 'path' => $cleanSubdir . '/' . $filename, 'mime' => $mime];
}

// =========================================================================
// Domain Helpers (Notifications, Progress, Settings, Pagination)
// =========================================================================
function notify(PDO $pdo, string $userId, string $title, string $message, string $type = 'info', ?string $link = null): void
{
    $stmt = $pdo->prepare('INSERT INTO lms_notifications (user_id, title, message, type, link) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$userId, $title, $message, $type, $link]);
}

function get_unread_notifications_count(PDO $pdo, string $userId): int
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM lms_notifications WHERE user_id = ? AND is_read = 0');
    $stmt->execute([$userId]);
    return (int) $stmt->fetchColumn();
}

function get_course_progress(PDO $pdo, string $studentId, int $courseId): array
{
    $totalStmt = $pdo->prepare('SELECT COUNT(*) FROM lms_lessons WHERE course_id = ?');
    $totalStmt->execute([$courseId]);
    $total = (int) $totalStmt->fetchColumn();

    if ($total === 0) {
        return ['completed' => 0, 'total' => 0, 'percent' => 0];
    }

    $doneStmt = $pdo->prepare(
        'SELECT COUNT(*) FROM lms_lesson_progress lp
         INNER JOIN lms_lessons l ON l.id = lp.lesson_id
         WHERE lp.student_id = ? AND l.course_id = ?'
    );
    $doneStmt->execute([$studentId, $courseId]);
    $completed = (int) $doneStmt->fetchColumn();
    $percent = (int) round(($completed / $total) * 100);

    return ['completed' => $completed, 'total' => $total, 'percent' => min(100, $percent)];
}

function get_setting(PDO $pdo, string $key, string $default = ''): string
{
    $stmt = $pdo->prepare('SELECT setting_value FROM lms_settings WHERE setting_key = ? LIMIT 1');
    $stmt->execute([$key]);
    $val = $stmt->fetchColumn();
    return $val === false ? $default : (string) $val;
}

function set_setting(PDO $pdo, string $key, string $value): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO lms_settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );
    $stmt->execute([$key, $value]);
}

function paginate(int $total, int $perPage = 15, int $currentPage = 1): array
{
    $pages = max(1, (int) ceil($total / max(1, $perPage)));
    $page = max(1, min($currentPage, $pages));
    return [
        'total' => $total,
        'per_page' => $perPage,
        'page' => $page,
        'pages' => $pages,
        'offset' => ($page - 1) * $perPage,
    ];
}
