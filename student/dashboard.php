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

$completedLessons = 0;
$completedCourses = 0;
foreach ($courses as &$course) {
    $course['teacher_name'] = $tMap[(string) $course['teacher_id']]['name'] ?? '';
    $prog = get_course_progress($pdo, $sid, (int) $course['id']);
    $course['progress_percent'] = $prog['percent'];
    $completedLessons += $prog['completed'];
    if ($prog['total'] > 0 && $prog['percent'] >= 100) {
        $completedCourses++;
    }
}
unset($course);

$pendingStmt = $pdo->prepare(
    'SELECT COUNT(*) FROM lms_assignments a
     INNER JOIN lms_enrollments e ON e.course_id = a.course_id AND e.student_id = ?
     LEFT JOIN lms_assignment_submissions s ON s.assignment_id = a.id AND s.student_id = ?
     WHERE a.status = "published" AND s.id IS NULL'
);
$pendingStmt->execute([$sid, $sid]);
$pendingAssignments = (int) $pendingStmt->fetchColumn();

$certStmt = $pdo->prepare('SELECT COUNT(*) FROM lms_certificates WHERE student_id = ?');
$certStmt->execute([$sid]);
$earnedCerts = (int) $certStmt->fetchColumn();

$cards = [
    ['label' => 'Enrolled Courses', 'value' => count($courses)],
    ['label' => 'Completed Lessons', 'value' => $completedLessons],
    ['label' => 'Pending Assignments', 'value' => $pendingAssignments],
    ['label' => 'Completed Courses', 'value' => $completedCourses],
    ['label' => 'Earned Certificates', 'value' => $earnedCerts],
];

$taskStmt = $pdo->prepare(
    'SELECT a.title, a.due_date, c.title AS course_title, s.status AS sub_status
     FROM lms_assignments a
     INNER JOIN lms_enrollments e ON e.course_id = a.course_id AND e.student_id = ?
     INNER JOIN lms_courses c ON c.id = a.course_id
     LEFT JOIN lms_assignment_submissions s ON s.assignment_id = a.id AND s.student_id = ?
     WHERE a.status = "published"
     ORDER BY a.due_date IS NULL, a.due_date ASC LIMIT 6'
);
$taskStmt->execute([$sid, $sid]);
$tasks = $taskStmt->fetchAll();

$pageTitle = 'Student Dashboard';
$activeNav = 'dashboard';
require dirname(__DIR__) . '/assets/component/dashboard/header.php';
?>
<div class="page-header">
    <div><h1>Welcome back, <?= e($user['name']) ?></h1><p>Pick up where you left off and stay ahead of upcoming deadlines.</p></div>
    <a class="btn btn-primary btn-sm" href="<?= e(url('student/learning.php')) ?>">Continue Learning</a>
</div>

<?php require dirname(__DIR__) . '/assets/component/admin/dashboard-cards.php'; ?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Continue Learning</h2>
        <a class="btn btn-secondary btn-sm" href="<?= e(url('student/my-courses.php')) ?>">All courses</a>
    </div>
    <?php if ($courses === []): ?>
        <div class="empty-state"><h3>No enrolled courses yet</h3><p>Courses assigned to your account will appear here.</p></div>
    <?php else: ?>
        <div class="grid-3">
            <?php foreach (array_slice($courses, 0, 3) as $course) { require dirname(__DIR__) . '/assets/component/student/course-card.php'; } ?>
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Upcoming Assignments</h2>
        <a class="btn btn-secondary btn-sm" href="<?= e(url('student/assignments.php')) ?>">View all</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Assignment</th><th>Course</th><th>Due Date</th><th>Status</th></tr></thead>
            <tbody>
            <?php if ($tasks === []): ?>
                <tr><td colspan="4" class="text-muted">No assignments due right now.</td></tr>
            <?php else: foreach ($tasks as $t): ?>
                <tr>
                    <td><strong><?= e($t['title']) ?></strong></td>
                    <td><?= e($t['course_title']) ?></td>
                    <td><?= e(format_datetime($t['due_date'])) ?></td>
                    <td><?= status_badge((string) ($t['sub_status'] ?? 'pending')) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require dirname(__DIR__) . '/assets/component/dashboard/footer.php'; ?>
