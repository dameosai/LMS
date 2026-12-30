<?php
declare(strict_types=1);

if (!defined('DAMEOS_PORTAL')) { define('DAMEOS_PORTAL', 'lms'); } $__liveRoot = '/home/sites/31a/f/ff536b85a5'; require_once (is_file($__liveRoot . '/.env') ? $__liveRoot : dirname(__DIR__, 1)) . '/components/db/config.php';

// Secure media streamer for private UPLOAD_ROOT (/home/sites/31a/f/ff536b85a5/uploads/lms)
if (isset($_GET['file']) && is_string($_GET['file'])) {
    $raw = str_replace('\\', '/', trim($_GET['file']));
    $rel = ltrim((string) preg_replace('#^uploads/#', '', $raw), '/');
    if ($rel === '' || str_contains($rel, '..') || str_contains($rel, "\0")) {
        http_response_code(400);
        exit('Invalid file path.');
    }

    // Branding assets (logos & favicon) are public; all other uploads require authentication
    $isBranding = str_starts_with($rel, 'logo/');
    if (!$isBranding && !is_logged_in()) {
        http_response_code(403);
        exit('Authentication required.');
    }

    $baseReal = realpath(UPLOAD_ROOT);
    $fileReal = realpath(UPLOAD_ROOT . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel));
    if ($baseReal === false || $fileReal === false || !str_starts_with($fileReal, $baseReal . DIRECTORY_SEPARATOR) || !is_file($fileReal)) {
        http_response_code(404);
        exit('File not found.');
    }

    $ext = strtolower(pathinfo($fileReal, PATHINFO_EXTENSION));
    $blocked = ['php', 'phtml', 'phar', 'cgi', 'pl', 'py', 'sh', 'exe', 'htaccess'];
    if (in_array($ext, $blocked, true)) {
        http_response_code(403);
        exit('Forbidden.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = (string) ($finfo->file($fileReal) ?: 'application/octet-stream');
    header('X-Content-Type-Options: nosniff');
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . (string) filesize($fileReal));
    if ($isBranding) {
        header('Cache-Control: public, max-age=86400');
    } else {
        header('Cache-Control: private, max-age=3600');
    }
    readfile($fileReal);
    exit;
}

if (is_logged_in()) {
    redirect(dashboard_url_for_role((string) ($_SESSION['user_role'] ?? 'student')));
}

redirect('auth/login');
