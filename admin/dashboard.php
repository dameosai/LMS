<?php
declare(strict_types=1);

if (!defined('DAMEOS_PORTAL')) { define('DAMEOS_PORTAL', 'lms'); } $__liveRoot = '/home/sites/31a/f/ff536b85a5'; require_once (is_file($__liveRoot . '/.env') ? $__liveRoot : dirname(__DIR__, 2)) . '/components/db/config.php';
$user = require_role('admin');
$pdo = db();

$daiUsers = auth_db()->query("SELECT id, role FROM users")->fetchAll();
$lmsRoles = fetch_lms_roles_map();
$totalStudents = 0;
$totalTeachers = 0;
foreach ($daiUsers as $du) {
    $uRole = strtolower((string) $du['role']);
    if ($uRole === 'admin') {
        continue;
    }
    $r = in_array($uRole, ['teacher', 'student'], true) ? $uRole : ($lmsRoles[(string) $du['id']]['lms_role'] ?? '');
    if ($r === 'teacher') {
        $totalTeachers++;
    } elseif ($r === 'student') {
        $totalStudents++;
    }
}

$cards = [
    ['label' => 'Total Students', 'value' => $totalStudents],
    ['label' => 'Total Teachers', 'value' => $totalTeachers],
    ['label' => 'Total Courses', 'value' => (int) $pdo->query('SELECT COUNT(*) FROM lms_courses')->fetchColumn()],
    ['label' => 'Total Lessons', 'value' => (int) $pdo->query('SELECT COUNT(*) FROM lms_lessons')->fetchColumn()],
    ['label' => 'Active Assignments', 'value' => (int) $pdo->query("SELECT COUNT(*) FROM lms_assignments WHERE status = 'published'")->fetchColumn()],
    ['label' => 'Quiz Attempts', 'value' => (int) $pdo->query('SELECT COUNT(*) FROM lms_quiz_attempts')->fetchColumn()],
];

$courses = $pdo->query(
    'SELECT c.*, cat.name AS category_name,
            (SELECT COUNT(*) FROM lms_enrollments e WHERE e.course_id = c.id) AS student_count
     FROM lms_courses c
     LEFT JOIN lms_categories cat ON cat.id = c.category_id
     ORDER BY c.created_at DESC
     LIMIT 8'
)->fetchAll();

$submissions = $pdo->query(
    'SELECT s.student_id, s.submitted_at, s.status, a.title AS assignment_title, c.title AS course_title
     FROM lms_assignment_submissions s
     INNER JOIN lms_assignments a ON a.id = s.assignment_id
     INNER JOIN lms_courses c ON c.id = a.course_id
     ORDER BY s.submitted_at DESC
     LIMIT 8'
)->fetchAll();

$uMap = fetch_users_map(array_merge(array_column($courses, 'teacher_id'), array_column($submissions, 'student_id')));
foreach ($courses as &$c) {
    $c['teacher_name'] = $uMap[(string) $c['teacher_id']]['name'] ?? '—';
}
unset($c);
foreach ($submissions as &$sub) {
    $sub['student_name'] = $uMap[(string) $sub['student_id']]['name'] ?? 'Unknown';
}
unset($sub);

$pageTitle = 'Admin Dashboard';
$activeNav = 'dashboard';
require dirname(__DIR__) . '/assets/component/dashboard/header.php';
?>
<div class="page-header">
    <div>
        <h1>Admin Dashboard</h1>
        <p>System overview across users, courses, assessments, and submissions.</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-primary btn-sm" href="<?= e(url('admin/courses.php')) ?>">Manage Courses</a>
        <a class="btn btn-secondary btn-sm" href="<?= e(url('admin/reports.php')) ?>">View Reports</a>
    </div>
</div>

<?php require dirname(__DIR__) . '/assets/component/admin/dashboard-cards.php'; ?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Recent Courses</h2>
        <a class="btn btn-secondary btn-sm" href="<?= e(url('admin/courses.php')) ?>">View all</a>
    </div>
    <?php require dirname(__DIR__) . '/assets/component/admin/course-table.php'; ?>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Recent Submissions</h2>
        <a class="btn btn-secondary btn-sm" href="<?= e(url('admin/submissions.php')) ?>">View all</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Student</th><th>Assignment</th><th>Course</th><th>Submitted</th><th>Status</th></tr>
            </thead>
            <tbody>
            <?php if ($submissions === []): ?>
                <tr><td colspan="5" class="text-muted">No submissions recorded yet.</td></tr>
            <?php else: foreach ($submissions as $sub): ?>
                <tr>
                    <td><strong><?= e($sub['student_name']) ?></strong></td>
                    <td><?= e($sub['assignment_title']) ?></td>
                    <td><?= e($sub['course_title']) ?></td>
                    <td><?= e(format_datetime($sub['submitted_at'])) ?></td>
                    <td><?= status_badge((string) $sub['status']) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require dirname(__DIR__) . '/assets/component/dashboard/footer.php'; ?>
