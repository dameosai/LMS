<?php
declare(strict_types=1);

/**
 * DameosAI LMS - Production Configuration & Shared Database Bootstrap
 *
 * Uses the single shared DameosAI .env file (hosting or parent htdocs),
 * connects to the shared DameosAI MySQL database (`DAI_DB_*`), and
 * stores LMS-specific tables under the `lms_` prefix so existing DameosAI
 * tables (`users`, `user_sessions`, `learning_applications`, etc.) remain intact.
 */

if (defined('LMS_CONFIG_LOADED')) {
    return;
}
define('LMS_CONFIG_LOADED', true);
define('LMS_ROOT', dirname(__DIR__));

date_default_timezone_set('Asia/Karachi');
@header_remove('X-Powered-By');
@header_remove('Server');

// =========================================================================
// Environment Loading (Shared DameosAI .env)
// =========================================================================
$runtimeEnv = getenv();
if (is_array($runtimeEnv)) {
    foreach ($runtimeEnv as $name => $value) {
        if (is_string($name) && !array_key_exists($name, $_ENV)) {
            $_ENV[$name] = (string) $value;
        }
    }
}
foreach ($_SERVER as $name => $value) {
    if (is_string($name) && (str_starts_with($name, 'SMTP_') || str_starts_with($name, 'DAI_DB_')) && !array_key_exists($name, $_ENV)) {
        $_ENV[$name] = (string) $value;
    }
}

function lms_load_env(string $path): void
{
    if (!is_file($path) || !is_readable($path)) {
        return;
    }
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }
    foreach ($lines as $line) {
        $line = (string) preg_replace('/^\xEF\xBB\xBF/', '', $line);
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value);
        if ($value !== '' && (
            (str_starts_with($value, '"') && str_ends_with($value, '"')) ||
            (str_starts_with($value, "'") && str_ends_with($value, "'"))
        )) {
            $value = substr($value, 1, -1);
        }
        if ($key !== '' && !array_key_exists($key, $_ENV)) {
            $_ENV[$key] = $value;
            putenv("{$key}={$value}");
        }
    }
}

function env(string $key, ?string $default = null): ?string
{
    if (array_key_exists($key, $_ENV)) {
        return (string) $_ENV[$key];
    }
    $val = getenv($key);
    return $val === false ? $default : (string) $val;
}

$prodEnvPath = '/home/sites/31a/f/ff536b85a5/.env';
$envCandidates = array_filter([
    trim((string) ($_ENV['DAMEOSAI_ENV_PATH'] ?? '')),
    $prodEnvPath,
    dirname(LMS_ROOT) . DIRECTORY_SEPARATOR . '.env',
    LMS_ROOT . DIRECTORY_SEPARATOR . '.env',
], static fn(string $p): bool => $p !== '');

foreach ($envCandidates as $candidate) {
    if (is_file($candidate) && is_readable($candidate)) {
        lms_load_env($candidate);
        define('LMS_ENV_PATH', $candidate);
        break;
    }
}
if (!defined('LMS_ENV_PATH')) {
    define('LMS_ENV_PATH', '');
}

define('APP_NAME', env('LMS_APP_NAME', env('APP_NAME', 'DameosAI LMS')));
define('APP_ENV', env('APP_ENV', 'production'));
define('APP_DEBUG', filter_var(env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN));
define('AUTO_MIGRATE', filter_var(env('LMS_AUTO_MIGRATE', 'true'), FILTER_VALIDATE_BOOLEAN));

// All LMS uploads live outside public web root in /home/sites/31a/f/ff536b85a5/uploads/lms
$uploadDir = rtrim(trim((string) env('LMS_UPLOAD_DIR', '/home/sites/31a/f/ff536b85a5/uploads/lms')), '/\\');
define('UPLOAD_ROOT', $uploadDir);
$lmsUploadFolders = [
    'logo',
    'profile-images',
    'course-thumbnails',
    'course-content/videos',
    'course-content/documents',
    'course-content/presentations',
    'course-content/resources',
    'assignments/attachments',
    'assignments/submissions',
    'quizzes/attachments',
    'certificates',
    'temporary',
];
if (is_dir(dirname(UPLOAD_ROOT)) && is_writable(dirname(UPLOAD_ROOT))) {
    foreach ($lmsUploadFolders as $sub) {
        $dirPath = UPLOAD_ROOT . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $sub);
        if (!is_dir($dirPath)) {
            @mkdir($dirPath, 0750, true);
        }
    }
}

define('LMS_JWT_COOKIE', env('LMS_JWT_COOKIE', 'dameosai_lms_jwt'));
define('DAMEOSAI_JWT_COOKIE', 'dameosai_jwt');
define('JWT_SECRET', (string) env('JWT_SECRET', ''));
define('JWT_EXPIRATION', max(300, (int) env('JWT_EXPIRATION', '86400')));

// Centralized role-based logging outside public directory (`lms_auth.log`, `lms_admin.log`, `lms_teacher.log`, `lms_student.log`)
$centralLogDir = rtrim(trim((string) env('DAMEOSAI_LOG_DIR', '/home/sites/31a/f/ff536b85a5/logs')), '/\\');
if (!is_dir($centralLogDir)) {
    @mkdir($centralLogDir, 0750, true);
}
define('LMS_LOG_DIR', $centralLogDir);

$scriptPathForLog = strtolower((string) (parse_url((string) ($_SERVER['SCRIPT_NAME'] ?? ''), PHP_URL_PATH) ?: ''));
$lmsLogChannel = str_contains($scriptPathForLog, '/auth/') ? 'auth'
    : (str_contains($scriptPathForLog, '/admin/') ? 'admin'
    : (str_contains($scriptPathForLog, '/teacher/') ? 'teacher'
    : (str_contains($scriptPathForLog, '/student/') ? 'student' : 'system')));
define('LMS_LOG_FILE', LMS_LOG_DIR . DIRECTORY_SEPARATOR . "lms_{$lmsLogChannel}.log");

if (is_dir(LMS_LOG_DIR) && is_writable(LMS_LOG_DIR)) {
    ini_set('error_log', LMS_LOG_FILE);
}

function lms_log(string $channel, string $message, array $context = []): void
{
    $allowed = ['auth', 'admin', 'teacher', 'student', 'system'];
    $safeChannel = in_array($channel, $allowed, true) ? $channel : 'system';
    if (!is_dir(LMS_LOG_DIR) || !is_writable(LMS_LOG_DIR)) {
        error_log("[lms_{$safeChannel}] {$message}");
        return;
    }
    $ip = (string) ($_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? 'cli');
    $ctx = $context !== [] ? ' ' . json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : '';
    $line = sprintf("[%s] [%s] [ip:%s] %s%s\n", date('Y-m-d H:i:s'), $safeChannel, $ip, $message, $ctx);
    @file_put_contents(LMS_LOG_DIR . DIRECTORY_SEPARATOR . "lms_{$safeChannel}.log", $line, FILE_APPEND | LOCK_EX);
}

// Detect base URL from LMS_SITE_URL (with fallback to LMS_APP_URL / request host)
$configuredBase = rtrim((string) env('LMS_SITE_URL', env('LMS_APP_URL', '')), '/');
define('LMS_SITE_URL', $configuredBase !== '' ? $configuredBase : 'https://lms.dameosai.com');
if ($configuredBase !== '') {
    define('APP_URL', $configuredBase);
    define('APP_BASE_PATH', rtrim((string) (parse_url($configuredBase, PHP_URL_PATH) ?? ''), '/'));
} else {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');
    $scheme = $isHttps ? 'https' : 'http';
    $host = (string) ($_SERVER['HTTP_HOST'] ?? parse_url(LMS_SITE_URL, PHP_URL_HOST) ?? '');
    $scriptDir = str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '')));
    $basePath = rtrim((string) preg_replace('#/(auth|admin|teacher|student)(/.*)?$#', '', $scriptDir), '/');
    define('APP_BASE_PATH', $basePath);
    define('APP_URL', "{$scheme}://{$host}{$basePath}");
}

error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');

// =========================================================================
// Security Headers & Session Initialization
// =========================================================================
$isSecureConn = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');
define('IS_SECURE_CONN', $isSecureConn);

if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    if (IS_SECURE_CONN) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_name(env('LMS_SESSION_NAME', 'dameosai_lms_session'));
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => APP_BASE_PATH !== '' ? APP_BASE_PATH . '/' : '/',
        'domain' => '',
        'secure' => IS_SECURE_CONN,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// =========================================================================
// Dual Database Connections (both share DB_PORT from shared .env)
//   - dai_db(): DameosAI main database (`DAI_DB_*`) for users/sessions/resets
//   - db():     Dedicated LMS database (`LMS_DB_*`) for all `lms_*` tables
// =========================================================================
function lms_connect_pdo(string $prefix, string $label): PDO
{
    $host = trim((string) env("{$prefix}_HOST", ''));
    $port = trim((string) env("{$prefix}_PORT", env('DB_PORT', '3306')));
    $name = trim((string) env("{$prefix}_NAME", ''));
    $user = trim((string) env("{$prefix}_USER", ''));
    $pass = (string) env("{$prefix}_PASS", '');

    if ($host === '' || $name === '' || $user === '') {
        lms_log('system', "Missing {$prefix}_HOST, {$prefix}_NAME, or {$prefix}_USER in shared .env.");
        http_response_code(500);
        exit('<!doctype html><html lang="en"><head><meta charset="utf-8"><title>Configuration Error</title></head><body style="font-family:Inter,system-ui,sans-serif;padding:48px;color:#0F172A;background:#F8FAFC"><h1>Database configuration missing</h1><p>Ensure the shared DameosAI <code>.env</code> defines <code>' . htmlspecialchars($prefix, ENT_QUOTES, 'UTF-8') . '_HOST</code>, <code>' . htmlspecialchars($prefix, ENT_QUOTES, 'UTF-8') . '_NAME</code>, and <code>' . htmlspecialchars($prefix, ENT_QUOTES, 'UTF-8') . '_USER</code>.</p></body></html>');
    }

    $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
        return new PDO($dsn, $user, $pass, $options);
    } catch (PDOException $e) {
        lms_log('system', "{$label} DB connection error", ['error' => $e->getMessage()]);
        http_response_code(500);
        $detail = APP_DEBUG ? '<p>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>' : '';
        exit('<!doctype html><html lang="en"><head><meta charset="utf-8"><title>Database Error</title></head><body style="font-family:Inter,system-ui,sans-serif;padding:48px;color:#0F172A;background:#F8FAFC"><h1>Database connection unavailable</h1><p>Unable to connect to the ' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . ' database. Please check MySQL status and credentials.</p>' . $detail . '</body></html>');
    }
}

function lms_ensure_dai_users_schema(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;
    try {
        $cols = $pdo->query("SELECT COLUMN_NAME, COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME IN ('role', 'platform')")->fetchAll(PDO::FETCH_KEY_PAIR);
        if (isset($cols['role']) && (!str_contains(strtolower((string) $cols['role']), 'teacher') || !str_contains(strtolower((string) $cols['role']), 'student'))) {
            $pdo->exec("ALTER TABLE users MODIFY COLUMN role ENUM('admin','user','teacher','student') NOT NULL DEFAULT 'user'");
        }
        if (!isset($cols['platform'])) {
            $pdo->exec("ALTER TABLE users ADD COLUMN platform VARCHAR(30) NOT NULL DEFAULT 'all' AFTER role");
            $pdo->exec("UPDATE users SET platform = 'all' WHERE role = 'admin'");
            $pdo->exec("UPDATE users SET platform = 'lms' WHERE role IN ('teacher','student')");
            $pdo->exec("UPDATE users SET platform = 'dameosai' WHERE role = 'user'");
        }
    } catch (Throwable $e) {
        lms_log('system', 'DameosAI users role/platform schema check failed', ['error' => $e->getMessage()]);
    }
}

function dai_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $pdo = lms_connect_pdo('DAI_DB', 'DameosAI');
    if (AUTO_MIGRATE) {
        lms_ensure_dai_users_schema($pdo);
    }
    return $pdo;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $pdo = lms_connect_pdo('LMS_DB', 'DameosAI LMS');
    if (AUTO_MIGRATE) {
        lms_ensure_schema($pdo);
    }
    return $pdo;
}

// =========================================================================
// LMS Schema Bootstrap (ONLY `lms_*` tables; never alters DameosAI tables)
// User IDs are VARCHAR(20) to match DameosAI `users.id`.
// =========================================================================
function lms_ensure_schema(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    $exists = $pdo->query("SHOW TABLES LIKE 'lms_courses'")->fetchColumn();
    if ($exists !== false) {
        try {
            $hasPlatform = $pdo->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'lms_user_roles' AND COLUMN_NAME = 'platform'")->fetchColumn();
            if (!(int) $hasPlatform) {
                $pdo->exec("ALTER TABLE lms_user_roles ADD COLUMN platform VARCHAR(30) NOT NULL DEFAULT 'lms' AFTER lms_role");
                $pdo->exec("UPDATE lms_user_roles SET platform = 'all' WHERE lms_role = 'admin'");
            }
        } catch (Throwable $e) {
            lms_log('system', 'lms_user_roles platform migration check failed', ['error' => $e->getMessage()]);
        }
        return;
    }

    $statements = [
        "CREATE TABLE IF NOT EXISTS lms_user_roles (
            user_id VARCHAR(20) NOT NULL PRIMARY KEY,
            lms_role ENUM('admin','teacher','student') NOT NULL DEFAULT 'student',
            platform VARCHAR(30) NOT NULL DEFAULT 'lms',
            bio TEXT NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS lms_categories (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            slug VARCHAR(140) NOT NULL UNIQUE,
            description TEXT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS lms_courses (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            category_id INT UNSIGNED NULL,
            teacher_id VARCHAR(20) NOT NULL,
            title VARCHAR(180) NOT NULL,
            slug VARCHAR(200) NOT NULL UNIQUE,
            description TEXT NULL,
            objectives TEXT NULL,
            thumbnail VARCHAR(255) NULL,
            level ENUM('beginner','intermediate','advanced') NOT NULL DEFAULT 'beginner',
            duration VARCHAR(60) NULL,
            status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_lms_courses_teacher (teacher_id),
            CONSTRAINT fk_lms_courses_cat FOREIGN KEY (category_id) REFERENCES lms_categories(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS lms_course_sections (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            course_id INT UNSIGNED NOT NULL,
            title VARCHAR(180) NOT NULL,
            description TEXT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_lms_sections_course FOREIGN KEY (course_id) REFERENCES lms_courses(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS lms_lessons (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            course_id INT UNSIGNED NOT NULL,
            section_id INT UNSIGNED NOT NULL,
            title VARCHAR(180) NOT NULL,
            description TEXT NULL,
            content_type ENUM('video','document','presentation','text','link') NOT NULL DEFAULT 'text',
            content_url VARCHAR(500) NULL,
            file_path VARCHAR(255) NULL,
            duration VARCHAR(40) NULL,
            sort_order INT NOT NULL DEFAULT 0,
            is_preview TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_lms_lessons_course FOREIGN KEY (course_id) REFERENCES lms_courses(id) ON DELETE CASCADE,
            CONSTRAINT fk_lms_lessons_section FOREIGN KEY (section_id) REFERENCES lms_course_sections(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS lms_enrollments (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            course_id INT UNSIGNED NOT NULL,
            student_id VARCHAR(20) NOT NULL,
            enrolled_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            completed_at DATETIME NULL,
            status ENUM('active','completed','dropped') NOT NULL DEFAULT 'active',
            UNIQUE KEY uq_lms_enrollment (course_id, student_id),
            INDEX idx_lms_enroll_student (student_id),
            CONSTRAINT fk_lms_enroll_course FOREIGN KEY (course_id) REFERENCES lms_courses(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS lms_lesson_progress (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            enrollment_id INT UNSIGNED NOT NULL,
            lesson_id INT UNSIGNED NOT NULL,
            student_id VARCHAR(20) NOT NULL,
            completed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_lms_lesson_progress (student_id, lesson_id),
            CONSTRAINT fk_lms_prog_enroll FOREIGN KEY (enrollment_id) REFERENCES lms_enrollments(id) ON DELETE CASCADE,
            CONSTRAINT fk_lms_prog_lesson FOREIGN KEY (lesson_id) REFERENCES lms_lessons(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS lms_assignments (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            course_id INT UNSIGNED NOT NULL,
            section_id INT UNSIGNED NULL,
            lesson_id INT UNSIGNED NULL,
            teacher_id VARCHAR(20) NOT NULL,
            title VARCHAR(180) NOT NULL,
            instructions TEXT NULL,
            attachment_path VARCHAR(255) NULL,
            due_date DATETIME NULL,
            max_marks DECIMAL(6,2) NOT NULL DEFAULT 100.00,
            status ENUM('draft','published') NOT NULL DEFAULT 'published',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_lms_assign_teacher (teacher_id),
            CONSTRAINT fk_lms_assign_course FOREIGN KEY (course_id) REFERENCES lms_courses(id) ON DELETE CASCADE,
            CONSTRAINT fk_lms_assign_section FOREIGN KEY (section_id) REFERENCES lms_course_sections(id) ON DELETE SET NULL,
            CONSTRAINT fk_lms_assign_lesson FOREIGN KEY (lesson_id) REFERENCES lms_lessons(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS lms_assignment_submissions (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            assignment_id INT UNSIGNED NOT NULL,
            student_id VARCHAR(20) NOT NULL,
            submission_text TEXT NULL,
            file_path VARCHAR(255) NULL,
            submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            status ENUM('pending','submitted','under_review','reviewed','late') NOT NULL DEFAULT 'submitted',
            marks_obtained DECIMAL(6,2) NULL,
            feedback TEXT NULL,
            reviewed_by VARCHAR(20) NULL,
            reviewed_at DATETIME NULL,
            UNIQUE KEY uq_lms_submission (assignment_id, student_id),
            INDEX idx_lms_sub_student (student_id),
            CONSTRAINT fk_lms_sub_assign FOREIGN KEY (assignment_id) REFERENCES lms_assignments(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS lms_quizzes (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            course_id INT UNSIGNED NOT NULL,
            section_id INT UNSIGNED NULL,
            teacher_id VARCHAR(20) NOT NULL,
            title VARCHAR(180) NOT NULL,
            instructions TEXT NULL,
            time_limit_minutes INT UNSIGNED NOT NULL DEFAULT 30,
            passing_percentage DECIMAL(5,2) NOT NULL DEFAULT 60.00,
            total_marks DECIMAL(6,2) NOT NULL DEFAULT 0.00,
            status ENUM('draft','published') NOT NULL DEFAULT 'draft',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_lms_quiz_teacher (teacher_id),
            CONSTRAINT fk_lms_quiz_course FOREIGN KEY (course_id) REFERENCES lms_courses(id) ON DELETE CASCADE,
            CONSTRAINT fk_lms_quiz_section FOREIGN KEY (section_id) REFERENCES lms_course_sections(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS lms_quiz_questions (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            quiz_id INT UNSIGNED NOT NULL,
            question_text TEXT NOT NULL,
            question_type ENUM('mcq','true_false','short_answer') NOT NULL DEFAULT 'mcq',
            options_json TEXT NULL,
            correct_answer TEXT NOT NULL,
            marks DECIMAL(6,2) NOT NULL DEFAULT 1.00,
            sort_order INT NOT NULL DEFAULT 0,
            CONSTRAINT fk_lms_q_quiz FOREIGN KEY (quiz_id) REFERENCES lms_quizzes(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS lms_quiz_attempts (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            quiz_id INT UNSIGNED NOT NULL,
            student_id VARCHAR(20) NOT NULL,
            answers_json LONGTEXT NULL,
            obtained_marks DECIMAL(6,2) NOT NULL DEFAULT 0.00,
            total_marks DECIMAL(6,2) NOT NULL DEFAULT 0.00,
            percentage DECIMAL(5,2) NOT NULL DEFAULT 0.00,
            passed TINYINT(1) NOT NULL DEFAULT 0,
            started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            submitted_at DATETIME NULL,
            INDEX idx_lms_att_student (student_id),
            CONSTRAINT fk_lms_att_quiz FOREIGN KEY (quiz_id) REFERENCES lms_quizzes(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS lms_certificates (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            certificate_code VARCHAR(64) NOT NULL UNIQUE,
            student_id VARCHAR(20) NOT NULL,
            course_id INT UNSIGNED NOT NULL,
            issued_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            issued_by VARCHAR(20) NULL,
            UNIQUE KEY uq_lms_cert (student_id, course_id),
            CONSTRAINT fk_lms_cert_course FOREIGN KEY (course_id) REFERENCES lms_courses(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS lms_notifications (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id VARCHAR(20) NOT NULL,
            title VARCHAR(180) NOT NULL,
            message TEXT NOT NULL,
            type ENUM('info','success','warning','danger') NOT NULL DEFAULT 'info',
            link VARCHAR(255) NULL,
            is_read TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_lms_notif_user (user_id, is_read)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS lms_settings (
            setting_key VARCHAR(100) PRIMARY KEY,
            setting_value TEXT NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ];

    foreach ($statements as $sql) {
        $pdo->exec($sql);
    }

    $defaults = [
        'site_name' => APP_NAME,
        'support_email' => (string) env('SMTP_USER_SUPPORT', ''),
        'certificate_signature' => 'DameosAI Academic Director',
        'site_logo_light' => '',
        'site_logo_dark' => '',
        'site_favicon' => '',
    ];
    $stmt = $pdo->prepare('INSERT IGNORE INTO lms_settings (setting_key, setting_value) VALUES (?, ?)');
    foreach ($defaults as $k => $v) {
        $stmt->execute([$k, $v]);
    }
}

require_once __DIR__ . '/helpers.php';
