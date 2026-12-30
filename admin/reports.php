<?php
declare(strict_types=1);

if (!defined('DAMEOS_PORTAL')) { define('DAMEOS_PORTAL', 'lms'); } $__liveRoot = '/home/sites/31a/f/ff536b85a5'; require_once (is_file($__liveRoot . '/.env') ? $__liveRoot : dirname(__DIR__, 2)) . '/components/db/config.php';
$user = require_role('admin');
$pdo = db();

$cards = [
    ['label' => 'Active Enrollments', 'value' => (int) $pdo->query("SELECT COUNT(*) FROM lms_enrollments WHERE status = 'active'")->fetchColumn()],
    ['label' => 'Completed Enrollments', 'value' => (int) $pdo->query("SELECT COUNT(*) FROM lms_enrollments WHERE status = 'completed'")->fetchColumn()],
    ['label' => 'Published Courses', 'value' => (int) $pdo->query("SELECT COUNT(*) FROM lms_courses WHERE status = 'published'")->fetchColumn()],
    ['label' => 'Certificates Issued', 'value' => (int) $pdo->query('SELECT COUNT(*) FROM lms_certificates')->fetchColumn()],
    ['label' => 'Avg Quiz Score', 'value' => round((float) $pdo->query('SELECT COALESCE(AVG(percentage),0) FROM lms_quiz_attempts')->fetchColumn(), 1) . '%'],
    ['label' => 'Reviewed Submissions', 'value' => (int) $pdo->query("SELECT COUNT(*) FROM lms_assignment_submissions WHERE status = 'reviewed'")->fetchColumn()],
];

$courseReport = $pdo->query(
    'SELECT c.title, c.teacher_id, c.status,
            (SELECT COUNT(*) FROM lms_enrollments e WHERE e.course_id = c.id) AS enrollments,
            (SELECT COUNT(*) FROM lms_lessons l WHERE l.course_id = c.id) AS lessons,
            (SELECT COUNT(*) FROM lms_certificates cert WHERE cert.course_id = c.id) AS certificates
     FROM lms_courses c
     ORDER BY enrollments DESC, c.title'
)->fetchAll();
$uMap = fetch_users_map(array_column($courseReport, 'teacher_id'));
foreach ($courseReport as &$r) {
    $r['teacher_name'] = $uMap[(string) $r['teacher_id']]['name'] ?? '—';
}
unset($r);

$pageTitle = 'Reports';
$activeNav = 'reports';
require dirname(__DIR__) . '/assets/component/dashboard/header.php';
?>
<div class="page-header">
    <div><h1>Reports & Analytics</h1><p>Enrollment, completion, and assessment performance metrics.</p></div>
    <button type="button" class="btn btn-secondary btn-sm no-print" onclick="window.print()">Print Report</button>
</div>

<?php require dirname(__DIR__) . '/assets/component/admin/dashboard-cards.php'; ?>

<div class="card">
    <div class="card-header"><h2 class="card-title">Course Performance Summary</h2></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Course</th><th>Teacher</th><th>Enrollments</th><th>Lessons</th><th>Certificates</th><th>Status</th></tr></thead>
            <tbody>
            <?php if ($courseReport === []): ?>
                <tr><td colspan="6" class="text-muted">No course data available.</td></tr>
            <?php else: foreach ($courseReport as $r): ?>
                <tr>
                    <td><strong><?= e($r['title']) ?></strong></td>
                    <td><?= e($r['teacher_name'] ?? '—') ?></td>
                    <td><?= (int) $r['enrollments'] ?></td>
                    <td><?= (int) $r['lessons'] ?></td>
                    <td><?= (int) $r['certificates'] ?></td>
                    <td><?= status_badge((string) $r['status']) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require dirname(__DIR__) . '/assets/component/dashboard/footer.php'; ?>
