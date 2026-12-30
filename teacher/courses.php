<?php
declare(strict_types=1);

if (!defined('DAMEOS_PORTAL')) { define('DAMEOS_PORTAL', 'lms'); } $__liveRoot = '/home/sites/31a/f/ff536b85a5'; require_once (is_file($__liveRoot . '/.env') ? $__liveRoot : dirname(__DIR__, 2)) . '/components/db/config.php';
$user = require_role('teacher');
$pdo = db();

$stmt = $pdo->prepare(
    'SELECT c.*, cat.name AS category_name,
            (SELECT COUNT(*) FROM lms_enrollments e WHERE e.course_id = c.id) AS student_count,
            (SELECT COUNT(*) FROM lms_lessons l WHERE l.course_id = c.id) AS lesson_count
     FROM lms_courses c LEFT JOIN lms_categories cat ON cat.id = c.category_id
     WHERE c.teacher_id = ? ORDER BY c.created_at DESC'
);
$stmt->execute([(string) $user['id']]);
$courses = $stmt->fetchAll();

$pageTitle = 'My Courses';
$activeNav = 'courses';
require dirname(__DIR__) . '/assets/component/dashboard/header.php';
?>
<div class="page-header">
    <div><h1>My Courses</h1><p>Manage your authored courses, sections, and lessons.</p></div>
    <a class="btn btn-primary btn-sm" href="<?= e(url('teacher/create-course.php')) ?>">Create Course</a>
</div>

<?php if ($courses === []): ?>
    <div class="card empty-state"><h3>No courses created yet</h3><p>Click "Create Course" to build your first course.</p></div>
<?php else: ?>
    <div class="grid-3">
        <?php foreach ($courses as $course) { require dirname(__DIR__) . '/assets/component/teacher/course-card.php'; } ?>
    </div>
<?php endif; ?>
<?php require dirname(__DIR__) . '/assets/component/dashboard/footer.php'; ?>
