<?php
declare(strict_types=1);

if (!defined('DAMEOS_PORTAL')) { define('DAMEOS_PORTAL', 'lms'); } $__liveRoot = '/home/sites/31a/f/ff536b85a5'; require_once (is_file($__liveRoot . '/.env') ? $__liveRoot : dirname(__DIR__, 2)) . '/components/db/config.php';
$user = require_role('teacher');
$pdo = db();
$tid = (string) $user['id'];

$stmt = $pdo->prepare(
    'SELECT c.title, c.status,
            (SELECT COUNT(*) FROM lms_enrollments e WHERE e.course_id = c.id) AS enrollments,
            (SELECT COUNT(*) FROM lms_lessons l WHERE l.course_id = c.id) AS lessons,
            (SELECT COUNT(*) FROM lms_assignments a WHERE a.course_id = c.id) AS assignments,
            (SELECT COALESCE(AVG(qa.percentage), 0) FROM lms_quiz_attempts qa INNER JOIN lms_quizzes q ON q.id = qa.quiz_id WHERE q.course_id = c.id) AS avg_quiz
     FROM lms_courses c WHERE c.teacher_id = ? ORDER BY enrollments DESC, c.title'
);
$stmt->execute([$tid]);
$analytics = $stmt->fetchAll();

$pageTitle = 'Analytics';
$activeNav = 'analytics';
require dirname(__DIR__) . '/assets/component/dashboard/header.php';
?>
<div class="page-header"><div><h1>Course Analytics</h1><p>Performance metrics across your courses.</p></div></div>
<div class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Course</th><th>Enrollments</th><th>Lessons</th><th>Assignments</th><th>Avg Quiz %</th><th>Status</th></tr></thead>
            <tbody>
            <?php if ($analytics === []): ?>
                <tr><td colspan="6" class="text-muted">No courses available for analytics.</td></tr>
            <?php else: foreach ($analytics as $a): ?>
                <tr>
                    <td><strong><?= e($a['title']) ?></strong></td>
                    <td><?= (int) $a['enrollments'] ?></td>
                    <td><?= (int) $a['lessons'] ?></td>
                    <td><?= (int) $a['assignments'] ?></td>
                    <td><?= round((float) $a['avg_quiz'], 1) ?>%</td>
                    <td><?= status_badge((string) $a['status']) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require dirname(__DIR__) . '/assets/component/dashboard/footer.php'; ?>
