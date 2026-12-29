<?php
declare(strict_types=1);

require_once __DIR__ . '/db/config.php';

if (is_logged_in()) {
    redirect(dashboard_url_for_role((string) ($_SESSION['user_role'] ?? 'student')));
}

redirect('auth/login.php');
