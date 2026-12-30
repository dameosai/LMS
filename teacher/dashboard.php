<?php
declare(strict_types=1);

if (!defined('DAMEOS_PORTAL')) { define('DAMEOS_PORTAL', 'lms'); } $__liveRoot = '/home/sites/31a/f/ff536b85a5'; require_once (is_file($__liveRoot . '/.env') ? $__liveRoot : dirname(__DIR__, 2)) . '/components/db/config.php';
$user = require_role('teacher');
$pdo = db();
$tid = (string) $user['id'];

$stmt = $pdo->prepare('SELECT COUNT(*) FROM lms_courses WHERE teacher_id = ?');
$stmt->execute([$tid]);
$myCoursesCount = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COUNT(DISTINCT e.student_id) FROM lms_enrollments e INNER JOIN lms_courses c ON c.id = e.course_id WHERE c.teacher_id = ?');
$stmt->execute([$tid]);
$studentCount = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM lms_assignment_submissions s INNER JOIN lms_assignments a ON a.id = s.assignment_id WHERE a.teacher_id = ? AND s.status IN ('submitted','under_review')");
$stmt->execute([$tid]);
$pendingSubs = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COUNT(*) FROM lms_assignments WHERE teacher_id = ?');
$stmt->execute([$tid]);
$totalAssignments = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM lms_quizzes WHERE teacher_id = ? AND status = 'published'");
$stmt->execute([$tid]);
$activeQuizzes = (int) $stmt->fetchColumn();

$cards = [
    ['label' => 'My Courses', 'value' => $myCoursesCount],
    ['label' => 'Total Students', 'value' => $studentCount],
    ['label' => 'Pending Submissions', 'value' => $pendingSubs],
    ['label' => 'Total Assignments', 'value' => $totalAssignments],
    ['label' => 'Active Quizzes', 'value' => $activeQuizzes],
];

$cStmt = $pdo->prepare(
    'SELECT c.*, cat.name AS category_name,
            (SELECT COUNT(*) FROM lms_enrollments e WHERE e.course_id = c.id) AS student_count,
            (SELECT COUNT(*) FROM lms_lessons l WHERE l.course_id = c.id) AS lesson_count
     FROM lms_courses c LEFT JOIN lms_categories cat ON cat.id = c.category_id
     WHERE c.teacher_id = ? ORDER BY c.created_at DESC LIMIT 6'
);
$cStmt->execute([$tid]);
$courses = $cStmt->fetchAll();

$sStmt = $pdo->prepare(
    'SELECT s.*, a.title AS assignment_title, a.max_marks, c.title AS course_title
     FROM lms_assignment_submissions s
     INNER JOIN lms_assignments a ON a.id = s.assignment_id
     INNER JOIN lms_courses c ON c.id = a.course_id
     WHERE a.teacher_id = ? ORDER BY s.submitted_at DESC LIMIT 8'
);
$sStmt->execute([$tid]);
$submissions = $sStmt->fetchAll();
$uMap = fetch_users_map(array_column($submissions, 'student_id'));
foreach ($submissions as &$sub) {
    $sub['student_name'] = $uMap[(string) $sub['student_id']]['name'] ?? 'Unknown';
}
unset($sub);

$pageTitle = 'Teacher Dashboard';
$activeNav = 'dashboard';
require dirname(__DIR__) . '/assets/component/dashboard/header.php';
?>
<div class="page-header">
    <div><h1>Welcome, <?= e($user['name']) ?></h1><p>Manage your courses, review student submissions, and track progress.</p></div>
    <a class="btn btn-primary btn-sm" href="<?= e(url('teacher/create-course.php')) ?>">Create Course</a>
</div>

<?php require dirname(__DIR__) . '/assets/component/admin/dashboard-cards.php'; ?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">My Courses</h2>
        <a class="btn btn-secondary btn-sm" href="<?= e(url('teacher/courses.php')) ?>">View all</a>
    </div>
    <?php if ($courses === []): ?>
        <div class="empty-state"><h3>No courses yet</h3><p>Create your first course to start teaching.</p></div>
    <?php else: ?>
        <div class="grid-3">
            <?php foreach ($courses as $course) { require dirname(__DIR__) . '/assets/component/teacher/course-card.php'; } ?>
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Recent Submissions</h2>
        <a class="btn btn-secondary btn-sm" href="<?= e(url('teacher/submissions.php')) ?>">Review all</a>
    </div>
    <?php require dirname(__DIR__) . '/assets/component/teacher/submission-table.php'; ?>
</div>
<?php require dirname(__DIR__) . '/assets/component/dashboard/footer.php'; ?>
