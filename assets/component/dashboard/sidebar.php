<?php
declare(strict_types=1);
/** @var array $user */
/** @var string $activeNav */
$user = $user ?? current_user() ?? ['name' => 'User', 'role' => 'student', 'avatar' => null];
$activeNav = $activeNav ?? '';
$role = (string) ($user['role'] ?? 'student');

$navGroups = match ($role) {
    'admin' => [
        'Overview' => [
            ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => 'admin/dashboard.php'],
        ],
        'Management' => [
            ['key' => 'students', 'label' => 'Students', 'href' => 'admin/students.php'],
            ['key' => 'teachers', 'label' => 'Teachers', 'href' => 'admin/teachers.php'],
        ],
        'Learning' => [
            ['key' => 'courses', 'label' => 'Courses', 'href' => 'admin/courses.php'],
            ['key' => 'categories', 'label' => 'Categories', 'href' => 'admin/categories.php'],
            ['key' => 'lessons', 'label' => 'Lessons', 'href' => 'admin/lessons.php'],
        ],
        'Assessments' => [
            ['key' => 'assignments', 'label' => 'Assignments', 'href' => 'admin/assignments.php'],
            ['key' => 'quizzes', 'label' => 'Quizzes', 'href' => 'admin/quizzes.php'],
            ['key' => 'submissions', 'label' => 'Submissions', 'href' => 'admin/submissions.php'],
        ],
        'System' => [
            ['key' => 'certificates', 'label' => 'Certificates', 'href' => 'admin/certificates.php'],
            ['key' => 'notifications', 'label' => 'Notifications', 'href' => 'admin/notifications.php'],
            ['key' => 'reports', 'label' => 'Reports', 'href' => 'admin/reports.php'],
            ['key' => 'settings', 'label' => 'Settings', 'href' => 'admin/settings.php'],
        ],
    ],
    'teacher' => [
        'Overview' => [
            ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => 'teacher/dashboard.php'],
        ],
        'My Teaching' => [
            ['key' => 'courses', 'label' => 'My Courses', 'href' => 'teacher/courses.php'],
            ['key' => 'create-course', 'label' => 'Create Course', 'href' => 'teacher/create-course.php'],
            ['key' => 'sections', 'label' => 'Course Sections', 'href' => 'teacher/sections.php'],
            ['key' => 'lessons', 'label' => 'Lessons', 'href' => 'teacher/lessons.php'],
        ],
        'Assessments' => [
            ['key' => 'assignments', 'label' => 'Assignments', 'href' => 'teacher/assignments.php'],
            ['key' => 'submissions', 'label' => 'Submissions', 'href' => 'teacher/submissions.php'],
            ['key' => 'quizzes', 'label' => 'Quizzes', 'href' => 'teacher/quizzes.php'],
        ],
        'People & Analytics' => [
            ['key' => 'students', 'label' => 'Students', 'href' => 'teacher/students.php'],
            ['key' => 'analytics', 'label' => 'Analytics', 'href' => 'teacher/analytics.php'],
            ['key' => 'profile', 'label' => 'Profile', 'href' => 'teacher/profile.php'],
        ],
    ],
    default => [
        'Overview' => [
            ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => 'student/dashboard.php'],
        ],
        'Learning' => [
            ['key' => 'my-courses', 'label' => 'My Courses', 'href' => 'student/my-courses.php'],
            ['key' => 'learning', 'label' => 'Continue Learning', 'href' => 'student/learning.php'],
        ],
        'Assessments' => [
            ['key' => 'assignments', 'label' => 'Assignments', 'href' => 'student/assignments.php'],
            ['key' => 'quizzes', 'label' => 'Quizzes', 'href' => 'student/quizzes.php'],
            ['key' => 'results', 'label' => 'Results', 'href' => 'student/results.php'],
        ],
        'Account' => [
            ['key' => 'certificates', 'label' => 'Certificates', 'href' => 'student/certificates.php'],
            ['key' => 'notifications', 'label' => 'Notifications', 'href' => 'student/notifications.php'],
            ['key' => 'profile', 'label' => 'Profile', 'href' => 'student/profile.php'],
        ],
    ],
};
?>
<aside class="sidebar" data-sidebar aria-label="Sidebar navigation">
    <a class="sidebar-brand" href="<?= e(dashboard_url_for_role($role)) ?>">
        <span class="brand-mark">D</span>
        <span><?= e(APP_NAME) ?></span>
    </a>
    <nav class="sidebar-nav">
        <?php foreach ($navGroups as $groupLabel => $items): ?>
            <div class="nav-group">
                <div class="nav-group-label"><?= e($groupLabel) ?></div>
                <?php foreach ($items as $item): ?>
                    <a class="nav-link<?= $activeNav === $item['key'] ? ' active' : '' ?>" href="<?= e(url($item['href'])) ?>">
                        <span><?= e($item['label']) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
        <div class="nav-group">
            <a class="nav-link" href="<?= e(url('auth/logout.php')) ?>">
                <span>Logout</span>
            </a>
        </div>
    </nav>
    <div class="sidebar-footer">
        <span class="avatar">
            <?php if (!empty($user['avatar'])): ?>
                <img src="<?= e(url((string) $user['avatar'])) ?>" alt="<?= e($user['name']) ?>">
            <?php else: ?>
                <?= e(initials((string) $user['name'])) ?>
            <?php endif; ?>
        </span>
        <div class="sidebar-user-meta">
            <div class="sidebar-user-name"><?= e($user['name']) ?></div>
            <div class="sidebar-user-role"><?= e($role) ?></div>
        </div>
    </div>
</aside>
<div class="sidebar-backdrop" data-sidebar-backdrop></div>
