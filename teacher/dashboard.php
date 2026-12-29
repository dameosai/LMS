<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/db/config.php';
$user = require_role('teacher');
$pdo = db();
$tid = (int) $user['id'];

$stmt = $pdo->prepare('SELECT COUNT(*) FROM courses WHERE teacher_id = ?');
$stmt->execute([$tid]);
$myCoursesCount = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COUNT(DISTINCT e.student_id) FROM enrollments e INNER JOIN courses c ON c.id = e.course_id WHERE c.teacher_id = ?');
$stmt->execute([$tid]);
$studentCount = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM assignment_submissions s INNER JOIN assignments a ON a.id = s.assignment_id WHERE a.teacher_id = ? AND s.status IN ('submitted','under_review')");
$stmt->execute([$tid]);
$pendingSubs = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT COUNT(*) FROM assignments WHERE teacher_id = ?');
$stmt->execute([$tid]);
$totalAssignments = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM quizzes WHERE teacher_id = ? AND status = 'published'");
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
            (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id) AS student_count,
            (SELECT COUNT(*) FROM lessons l WHERE l.course_id = c.id) AS lesson_count
     FROM courses c LEFT JOIN categories cat ON cat.id = c.category_id
     WHERE c.teacher_id = ? ORDER BY c.created_at DESC LIMIT 6'
);
$cStmt->execute([$tid]);
$courses = $cStmt->fetchAll();

$sStmt = $pdo->prepare(
    'SELECT s.*, u.name AS student_name, a.title AS assignment_title, a.max_marks, c.title AS course_title
     FROM assignment_submissions s
     INNER JOIN users u ON u.id = s.student_id
     INNER JOIN assignments a ON a.id = s.assignment_id
     INNER JOIN courses c ON c.id = a.course_id
     WHERE a.teacher_id = ? ORDER BY s.submitted_at DESC LIMIT 8'
);
$sStmt->execute([$tid]);
$submissions = $sStmt->fetchAll();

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
