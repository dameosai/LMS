<?php
declare(strict_types=1);

/**
 * DameosAI LMS - Shared Application, Security & Database Helpers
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
        $back = $_SERVER['HTTP_REFERER'] ?? url('auth/login.php');
        redirect($back);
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
// Authentication & Role Authorization
// =========================================================================
function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    static $cached = null;
    if (is_array($cached) && (int) $cached['id'] === (int) $_SESSION['user_id']) {
        return $cached;
    }

    try {
        $stmt = db()->prepare(
            'SELECT id, name, email, role, avatar, phone, bio, status, email_verified_at, last_login_at, created_at FROM users WHERE id = ? LIMIT 1'
        );
        $stmt->execute([(int) $_SESSION['user_id']]);
        $user = $stmt->fetch();
        if (!$user || $user['status'] !== 'active') {
            logout_user();
            return null;
        }
        $cached = $user;
        return $cached;
    } catch (Throwable $e) {
        return null;
    }
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['user_role'] = (string) $user['role'];
    $_SESSION['user_name'] = (string) $user['name'];
    db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([(int) $user['id']]);
}

function logout_user(): void
{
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
    $allowedTables = ['courses', 'categories'];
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

    return ['ok' => true, 'path' => 'uploads/' . $cleanSubdir . '/' . $filename, 'mime' => $mime];
}

// =========================================================================
// Domain Helpers (Notifications, Progress, Settings, Pagination)
// =========================================================================
function notify(PDO $pdo, int $userId, string $title, string $message, string $type = 'info', ?string $link = null): void
{
    $stmt = $pdo->prepare('INSERT INTO notifications (user_id, title, message, type, link) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$userId, $title, $message, $type, $link]);
}

function get_unread_notifications_count(PDO $pdo, int $userId): int
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $stmt->execute([$userId]);
    return (int) $stmt->fetchColumn();
}

function get_course_progress(PDO $pdo, int $studentId, int $courseId): array
{
    $totalStmt = $pdo->prepare('SELECT COUNT(*) FROM lessons WHERE course_id = ?');
    $totalStmt->execute([$courseId]);
    $total = (int) $totalStmt->fetchColumn();

    if ($total === 0) {
        return ['completed' => 0, 'total' => 0, 'percent' => 0];
    }

    $doneStmt = $pdo->prepare(
        'SELECT COUNT(*) FROM lesson_progress lp
         INNER JOIN lessons l ON l.id = lp.lesson_id
         WHERE lp.student_id = ? AND l.course_id = ?'
    );
    $doneStmt->execute([$studentId, $courseId]);
    $completed = (int) $doneStmt->fetchColumn();
    $percent = (int) round(($completed / $total) * 100);

    return ['completed' => $completed, 'total' => $total, 'percent' => min(100, $percent)];
}

function get_setting(PDO $pdo, string $key, string $default = ''): string
{
    $stmt = $pdo->prepare('SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1');
    $stmt->execute([$key]);
    $val = $stmt->fetchColumn();
    return $val === false ? $default : (string) $val;
}

function set_setting(PDO $pdo, string $key, string $value): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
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
