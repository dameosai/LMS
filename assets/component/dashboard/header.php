<?php
declare(strict_types=1);
/** @var string $pageTitle */
/** @var array $user */
/** @var string $activeNav */
$pageTitle = $pageTitle ?? 'Dashboard';
$user = $user ?? current_user() ?? ['id' => 0, 'name' => 'User', 'role' => 'student', 'avatar' => null];
$activeNav = $activeNav ?? '';
$branding = get_branding();
$faviconUrl = $branding['favicon'] !== '' ? media_url($branding['favicon']) : '';
$unreadCount = 0;
if (!empty($user['id'])) {
    try {
        $unreadCount = get_unread_notifications_count(db(), (string) $user['id']);
    } catch (Throwable $e) {
        $unreadCount = 0;
    }
}
$notifHref = $user['role'] === 'admin' ? 'admin/notifications.php' : ($user['role'] === 'student' ? 'student/notifications.php' : 'teacher/dashboard.php');
$profileHref = $user['role'] === 'admin' ? 'admin/settings.php' : ($user['role'] === 'teacher' ? 'teacher/profile.php' : 'student/profile.php');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> · <?= e(APP_NAME) ?></title>
    <?php if ($faviconUrl !== ''): ?><link rel="icon" href="<?= e($faviconUrl) ?>"><?php endif; ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body>
<div class="app-shell">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <div class="main-area">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="menu-toggle" data-sidebar-toggle aria-label="Toggle menu" aria-expanded="false">☰</button>
                <h2 class="topbar-title"><?= e($pageTitle) ?></h2>
            </div>
            <div class="topbar-right">
                <a class="icon-btn" href="<?= e(url($notifHref)) ?>" aria-label="Notifications">
                    🔔
                    <?php if ($unreadCount > 0): ?>
                        <span class="notif-dot"><?= $unreadCount > 99 ? '99+' : $unreadCount ?></span>
                    <?php endif; ?>
                </a>
                <div class="dropdown">
                    <button type="button" class="btn btn-secondary btn-sm" data-dropdown-toggle style="display:inline-flex;align-items:center;gap:8px;">
                        <?= dameos_render_avatar($user, ['size' => 28, 'font_size' => 11, 'alt' => (string) ($user['name'] ?? 'User')]) ?>
                        <span><?= e($user['name']) ?></span>
                    </button>
                    <div class="dropdown-menu">
                        <a class="dropdown-item" href="<?= e(url($profileHref)) ?>"><?= $user['role'] === 'admin' ? 'Settings' : 'Profile' ?></a>
                        <a class="dropdown-item danger" href="<?= e(url('auth/logout.php')) ?>">Logout</a>
                    </div>
                </div>
            </div>
        </header>
        <main class="content-wrap">
            <?php foreach (get_flashes() as $f): ?>
                <div class="alert alert-<?= e($f['type']) ?>" role="alert"><?= e($f['message']) ?></div>
            <?php endforeach; ?>
