<?php
declare(strict_types=1);

if (!defined('DAMEOS_PORTAL')) { define('DAMEOS_PORTAL', 'lms'); } $__liveRoot = '/home/sites/31a/f/ff536b85a5'; require_once (is_file($__liveRoot . '/.env') ? $__liveRoot : dirname(__DIR__, 2)) . '/components/db/config.php';
$user = require_role('student');
$pdo = db();
$sid = (string) $user['id'];

$stmt = $pdo->prepare(
    'SELECT c.*, cat.name AS category_name
     FROM lms_enrollments e
     INNER JOIN lms_courses c ON c.id = e.course_id
     LEFT JOIN lms_categories cat ON cat.id = c.category_id
     WHERE e.student_id = ?
     ORDER BY e.enrolled_at DESC'
);
$stmt->execute([$sid]);
$courses = $stmt->fetchAll();
$tMap = fetch_users_map(array_column($courses, 'teacher_id'));

foreach ($courses as &$course) {
    $course['teacher_name'] = $tMap[(string) $course['teacher_id']]['name'] ?? '';
    $prog = get_course_progress($pdo, $sid, (int) $course['id']);
    $course['progress_percent'] = $prog['percent'];
}
unset($course);

$pageTitle = 'My Courses';
$activeNav = 'my-courses';
require dirname(__DIR__) . '/assets/component/dashboard/header.php';
?>
<div class="page-header"><div><h1>My Courses</h1><p>All courses you are currently enrolled in.</p></div></div>

<?php if ($courses === []): ?>
    <div class="card empty-state"><h3>No enrolled courses</h3><p>Contact your administrator to enroll in a course.</p></div>
<?php else: ?>
    <div class="grid-3">
        <?php foreach ($courses as $course) { require dirname(__DIR__) . '/assets/component/student/course-card.php'; } ?>
    </div>
<?php endif; ?>
<?php require dirname(__DIR__) . '/assets/component/dashboard/footer.php'; ?>
