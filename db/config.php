<?php
declare(strict_types=1);

/**
 * DameosAI LMS - Core Configuration & Database Bootstrap
 */

if (defined('LMS_CONFIG_LOADED')) {
    return;
}
define('LMS_CONFIG_LOADED', true);
define('LMS_ROOT', dirname(__DIR__));

// =========================================================================
// Environment Loading
// =========================================================================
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

lms_load_env(LMS_ROOT . DIRECTORY_SEPARATOR . '.env');

define('APP_NAME', env('APP_NAME', 'DameosAI LMS'));
define('APP_ENV', env('APP_ENV', 'production'));
define('APP_DEBUG', filter_var(env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN));
define('AUTO_MIGRATE', filter_var(env('AUTO_MIGRATE', 'true'), FILTER_VALIDATE_BOOLEAN));
define('UPLOAD_ROOT', LMS_ROOT . DIRECTORY_SEPARATOR . 'uploads');

// Detect base URL so links work both in XAMPP (/lms) and production root domain
$envUrl = rtrim((string) env('APP_URL', ''), '/');
if ($envUrl !== '') {
    define('APP_URL', $envUrl);
    $parsedPath = parse_url($envUrl, PHP_URL_PATH);
    define('APP_BASE_PATH', rtrim((string) ($parsedPath ?? ''), '/'));
} else {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $scheme = $isHttps ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    $basePath = preg_replace('#/(auth|admin|teacher|student)(/.*)?$#', '', $scriptDir);
    $basePath = rtrim((string) $basePath, '/');
    define('APP_BASE_PATH', $basePath);
    define('APP_URL', "{$scheme}://{$host}{$basePath}");
}

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');

// =========================================================================
// Security Headers & Session Initialization
// =========================================================================
if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
}

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_name(env('SESSION_NAME', 'dameosai_lms_session'));
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => APP_BASE_PATH !== '' ? APP_BASE_PATH . '/' : '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// =========================================================================
// Database Connection (PDO)
// =========================================================================
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = env('DB_HOST', '127.0.0.1');
    $port = env('DB_PORT', '3306');
    $name = env('DB_NAME', 'dameosai_lms');
    $user = env('DB_USER', 'root');
    $pass = env('DB_PASS', '');
    $charset = env('DB_CHARSET', 'utf8mb4');

    $dsn = "mysql:host={$host};port={$port};dbname={$name};charset={$charset}";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
        $pdo = new PDO($dsn, $user, $pass, $options);
    } catch (PDOException $e) {
        // Attempt database creation in local auto-migrate mode if DB does not exist (1049)
        if (AUTO_MIGRATE && (int) $e->getCode() === 1049) {
            $serverPdo = new PDO("mysql:host={$host};port={$port};charset={$charset}", $user, $pass, $options);
            $safeName = preg_replace('/[^a-zA-Z0-9_]/', '', (string) $name);
            $serverPdo->exec("CREATE DATABASE IF NOT EXISTS `{$safeName}` CHARACTER SET {$charset} COLLATE {$charset}_unicode_ci");
            $pdo = new PDO($dsn, $user, $pass, $options);
        } else {
            error_log('LMS DB Connection Error: ' . $e->getMessage());
            http_response_code(500);
            $detail = APP_DEBUG ? '<p>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>' : '';
            exit('<!doctype html><html lang="en"><head><meta charset="utf-8"><title>Database Error</title></head><body style="font-family:Inter,system-ui,sans-serif;padding:48px;color:#0F172A;background:#F8FAFC"><h1>Database connection unavailable</h1><p>Please check your <code>.env</code> database configuration and ensure MySQL is running.</p>' . $detail . '</body></html>');
        }
    }

    if (AUTO_MIGRATE) {
        lms_ensure_schema($pdo);
    }

    return $pdo;
}

// =========================================================================
// Schema Bootstrap (runs once when tables are missing)
// =========================================================================
function lms_ensure_schema(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    $exists = $pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn();
    if ($exists !== false) {
        return;
    }

    $statements = [
        "CREATE TABLE IF NOT EXISTS users (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            email VARCHAR(190) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            role ENUM('admin','teacher','student') NOT NULL DEFAULT 'student',
            avatar VARCHAR(255) NULL,
            phone VARCHAR(40) NULL,
            bio TEXT NULL,
            status ENUM('active','inactive','suspended') NOT NULL DEFAULT 'active',
            email_verified_at DATETIME NULL,
            verify_token VARCHAR(128) NULL,
            reset_token VARCHAR(128) NULL,
            reset_expires_at DATETIME NULL,
            remember_token VARCHAR(128) NULL,
            last_login_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS categories (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            slug VARCHAR(140) NOT NULL UNIQUE,
            description TEXT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS courses (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            category_id INT UNSIGNED NULL,
            teacher_id INT UNSIGNED NOT NULL,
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
            CONSTRAINT fk_courses_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
            CONSTRAINT fk_courses_teacher FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS course_sections (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            course_id INT UNSIGNED NOT NULL,
            title VARCHAR(180) NOT NULL,
            description TEXT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_sections_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS lessons (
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
            CONSTRAINT fk_lessons_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
            CONSTRAINT fk_lessons_section FOREIGN KEY (section_id) REFERENCES course_sections(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS enrollments (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            course_id INT UNSIGNED NOT NULL,
            student_id INT UNSIGNED NOT NULL,
            enrolled_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            completed_at DATETIME NULL,
            status ENUM('active','completed','dropped') NOT NULL DEFAULT 'active',
            UNIQUE KEY uq_enrollment (course_id, student_id),
            CONSTRAINT fk_enrollments_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
            CONSTRAINT fk_enrollments_student FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS lesson_progress (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            enrollment_id INT UNSIGNED NOT NULL,
            lesson_id INT UNSIGNED NOT NULL,
            student_id INT UNSIGNED NOT NULL,
            completed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_lesson_progress (student_id, lesson_id),
            CONSTRAINT fk_progress_enrollment FOREIGN KEY (enrollment_id) REFERENCES enrollments(id) ON DELETE CASCADE,
            CONSTRAINT fk_progress_lesson FOREIGN KEY (lesson_id) REFERENCES lessons(id) ON DELETE CASCADE,
            CONSTRAINT fk_progress_student FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS assignments (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            course_id INT UNSIGNED NOT NULL,
            section_id INT UNSIGNED NULL,
            lesson_id INT UNSIGNED NULL,
            teacher_id INT UNSIGNED NOT NULL,
            title VARCHAR(180) NOT NULL,
            instructions TEXT NULL,
            attachment_path VARCHAR(255) NULL,
            due_date DATETIME NULL,
            max_marks DECIMAL(6,2) NOT NULL DEFAULT 100.00,
            status ENUM('draft','published') NOT NULL DEFAULT 'published',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_assignments_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
            CONSTRAINT fk_assignments_section FOREIGN KEY (section_id) REFERENCES course_sections(id) ON DELETE SET NULL,
            CONSTRAINT fk_assignments_lesson FOREIGN KEY (lesson_id) REFERENCES lessons(id) ON DELETE SET NULL,
            CONSTRAINT fk_assignments_teacher FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS assignment_submissions (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            assignment_id INT UNSIGNED NOT NULL,
            student_id INT UNSIGNED NOT NULL,
            submission_text TEXT NULL,
            file_path VARCHAR(255) NULL,
            submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            status ENUM('pending','submitted','under_review','reviewed','late') NOT NULL DEFAULT 'submitted',
            marks_obtained DECIMAL(6,2) NULL,
            feedback TEXT NULL,
            reviewed_by INT UNSIGNED NULL,
            reviewed_at DATETIME NULL,
            UNIQUE KEY uq_assignment_submission (assignment_id, student_id),
            CONSTRAINT fk_submissions_assignment FOREIGN KEY (assignment_id) REFERENCES assignments(id) ON DELETE CASCADE,
            CONSTRAINT fk_submissions_student FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
            CONSTRAINT fk_submissions_reviewer FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS quizzes (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            course_id INT UNSIGNED NOT NULL,
            section_id INT UNSIGNED NULL,
            teacher_id INT UNSIGNED NOT NULL,
            title VARCHAR(180) NOT NULL,
            instructions TEXT NULL,
            time_limit_minutes INT UNSIGNED NOT NULL DEFAULT 30,
            passing_percentage DECIMAL(5,2) NOT NULL DEFAULT 60.00,
            total_marks DECIMAL(6,2) NOT NULL DEFAULT 0.00,
            status ENUM('draft','published') NOT NULL DEFAULT 'draft',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_quizzes_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
            CONSTRAINT fk_quizzes_section FOREIGN KEY (section_id) REFERENCES course_sections(id) ON DELETE SET NULL,
            CONSTRAINT fk_quizzes_teacher FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS quiz_questions (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            quiz_id INT UNSIGNED NOT NULL,
            question_text TEXT NOT NULL,
            question_type ENUM('mcq','true_false','short_answer') NOT NULL DEFAULT 'mcq',
            options_json TEXT NULL,
            correct_answer TEXT NOT NULL,
            marks DECIMAL(6,2) NOT NULL DEFAULT 1.00,
            sort_order INT NOT NULL DEFAULT 0,
            CONSTRAINT fk_questions_quiz FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS quiz_attempts (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            quiz_id INT UNSIGNED NOT NULL,
            student_id INT UNSIGNED NOT NULL,
            answers_json LONGTEXT NULL,
            obtained_marks DECIMAL(6,2) NOT NULL DEFAULT 0.00,
            total_marks DECIMAL(6,2) NOT NULL DEFAULT 0.00,
            percentage DECIMAL(5,2) NOT NULL DEFAULT 0.00,
            passed TINYINT(1) NOT NULL DEFAULT 0,
            started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            submitted_at DATETIME NULL,
            CONSTRAINT fk_attempts_quiz FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE,
            CONSTRAINT fk_attempts_student FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS certificates (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            certificate_code VARCHAR(64) NOT NULL UNIQUE,
            student_id INT UNSIGNED NOT NULL,
            course_id INT UNSIGNED NOT NULL,
            issued_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            issued_by INT UNSIGNED NULL,
            UNIQUE KEY uq_certificate (student_id, course_id),
            CONSTRAINT fk_certificates_student FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
            CONSTRAINT fk_certificates_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
            CONSTRAINT fk_certificates_issuer FOREIGN KEY (issued_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS notifications (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            title VARCHAR(180) NOT NULL,
            message TEXT NOT NULL,
            type ENUM('info','success','warning','danger') NOT NULL DEFAULT 'info',
            link VARCHAR(255) NULL,
            is_read TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

        "CREATE TABLE IF NOT EXISTS settings (
            setting_key VARCHAR(100) PRIMARY KEY,
            setting_value TEXT NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ];

    foreach ($statements as $sql) {
        $pdo->exec($sql);
    }

    // Default settings
    $defaults = [
        'site_name' => APP_NAME,
        'support_email' => 'support@dameosai.com',
        'certificate_signature' => 'DameosAI Academic Director',
        'allow_self_verification' => '0',
    ];
    $stmt = $pdo->prepare('INSERT IGNORE INTO settings (setting_key, setting_value) VALUES (?, ?)');
    foreach ($defaults as $k => $v) {
        $stmt->execute([$k, $v]);
    }

    // Optional initial admin seed strictly from .env (never hardcoded passwords)
    $seedEmail = trim((string) env('SEED_ADMIN_EMAIL', ''));
    $seedPass = (string) env('SEED_ADMIN_PASSWORD', '');
    $seedName = trim((string) env('SEED_ADMIN_NAME', 'Administrator'));
    if ($seedEmail !== '' && $seedPass !== '') {
        $hash = password_hash($seedPass, PASSWORD_DEFAULT);
        $pdo->prepare(
            'INSERT IGNORE INTO users (name, email, password_hash, role, status, email_verified_at) VALUES (?, ?, ?, ?, ?, NOW())'
        )->execute([$seedName, strtolower($seedEmail), $hash, 'admin', 'active']);
    }
}

require_once __DIR__ . '/helpers.php';
