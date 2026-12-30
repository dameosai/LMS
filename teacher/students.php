<?php
declare(strict_types=1);

if (!defined('DAMEOS_PORTAL')) { define('DAMEOS_PORTAL', 'lms'); } $__liveRoot = '/home/sites/31a/f/ff536b85a5'; require_once (is_file($__liveRoot . '/.env') ? $__liveRoot : dirname(__DIR__, 2)) . '/components/db/config.php';
$user = require_role('teacher');
$pdo = db();
$tid = (string) $user['id'];

$stmt = $pdo->prepare(
    'SELECT e.student_id AS id, c.id AS course_id, c.title AS course_title, e.enrolled_at, e.status
     FROM lms_enrollments e
     INNER JOIN lms_courses c ON c.id = e.course_id
     WHERE c.teacher_id = ?
     ORDER BY e.enrolled_at DESC'
);
$stmt->execute([$tid]);
$rows = $stmt->fetchAll();
$uMap = fetch_users_map(array_column($rows, 'id'));
foreach ($rows as &$r) {
    $u = $uMap[(string) $r['id']] ?? null;
    $r['name'] = $u['name'] ?? 'Unknown';
    $r['email'] = $u['email'] ?? '—';
}
unset($r);

$pageTitle = 'Students';
$activeNav = 'students';
require dirname(__DIR__) . '/assets/component/dashboard/header.php';
?>
<div class="page-header"><div><h1>Enrolled Students</h1><p>Track learners enrolled in your courses and their lesson progress.</p></div></div>
<div class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Student</th><th>Email</th><th>Course</th><th>Progress</th><th>Enrolled</th><th>Status</th></tr></thead>
            <tbody>
            <?php if ($rows === []): ?>
                <tr><td colspan="6" class="text-muted">No students enrolled in your courses yet.</td></tr>
            <?php else: foreach ($rows as $r):
                $prog = get_course_progress($pdo, (string) $r['id'], (int) $r['course_id']);
            ?>
                <tr>
                    <td><strong><?= e($r['name']) ?></strong></td>
                    <td><?= e($r['email']) ?></td>
                    <td><?= e($r['course_title']) ?></td>
                    <td style="min-width:150px">
                        <div class="progress"><div class="progress-bar" style="width:<?= $prog['percent'] ?>%"></div></div>
                        <span class="text-muted" style="font-size:12px"><?= $prog['completed'] ?> / <?= $prog['total'] ?> (<?= $prog['percent'] ?>%)</span>
                    </td>
                    <td><?= e(format_date($r['enrolled_at'])) ?></td>
                    <td><?= status_badge((string) $r['status']) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require dirname(__DIR__) . '/assets/component/dashboard/footer.php'; ?>
