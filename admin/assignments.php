<?php
declare(strict_types=1);

if (!defined('DAMEOS_PORTAL')) { define('DAMEOS_PORTAL', 'lms'); } $__liveRoot = '/home/sites/31a/f/ff536b85a5'; require_once (is_file($__liveRoot . '/.env') ? $__liveRoot : dirname(__DIR__, 2)) . '/components/db/config.php';
$user = require_role('admin');
$pdo = db();

$assignments = $pdo->query(
    'SELECT a.*, c.title AS course_title,
            (SELECT COUNT(*) FROM lms_assignment_submissions s WHERE s.assignment_id = a.id) AS submission_count
     FROM lms_assignments a
     INNER JOIN lms_courses c ON c.id = a.course_id
     ORDER BY a.created_at DESC'
)->fetchAll();
$uMap = fetch_users_map(array_column($assignments, 'teacher_id'));
foreach ($assignments as &$a) {
    $a['teacher_name'] = $uMap[(string) $a['teacher_id']]['name'] ?? '—';
}
unset($a);

$pageTitle = 'Assignments';
$activeNav = 'assignments';
require dirname(__DIR__) . '/assets/component/dashboard/header.php';
?>
<div class="page-header"><div><h1>Assignments</h1><p>All assignments created by instructors.</p></div></div>
<div class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Assignment</th><th>Course</th><th>Teacher</th><th>Due Date</th><th>Submissions</th><th>Status</th></tr></thead>
            <tbody>
            <?php if ($assignments === []): ?>
                <tr><td colspan="6" class="text-muted">No assignments yet.</td></tr>
            <?php else: foreach ($assignments as $a): ?>
                <tr>
                    <td><strong><?= e($a['title']) ?></strong></td>
                    <td><?= e($a['course_title']) ?></td>
                    <td><?= e($a['teacher_name']) ?></td>
                    <td><?= e(format_datetime($a['due_date'])) ?></td>
                    <td><?= (int) $a['submission_count'] ?></td>
                    <td><?= status_badge((string) $a['status']) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require dirname(__DIR__) . '/assets/component/dashboard/footer.php'; ?>
