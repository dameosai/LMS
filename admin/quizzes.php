<?php
declare(strict_types=1);

if (!defined('DAMEOS_PORTAL')) { define('DAMEOS_PORTAL', 'lms'); } $__liveRoot = '/home/sites/31a/f/ff536b85a5'; require_once (is_file($__liveRoot . '/.env') ? $__liveRoot : dirname(__DIR__, 2)) . '/components/db/config.php';
$user = require_role('admin');
$pdo = db();

$quizzes = $pdo->query(
    'SELECT q.*, c.title AS course_title,
            (SELECT COUNT(*) FROM lms_quiz_questions qq WHERE qq.quiz_id = q.id) AS question_count,
            (SELECT COUNT(*) FROM lms_quiz_attempts qa WHERE qa.quiz_id = q.id) AS attempt_count
     FROM lms_quizzes q
     INNER JOIN lms_courses c ON c.id = q.course_id
     ORDER BY q.created_at DESC'
)->fetchAll();
$uMap = fetch_users_map(array_column($quizzes, 'teacher_id'));
foreach ($quizzes as &$q) {
    $q['teacher_name'] = $uMap[(string) $q['teacher_id']]['name'] ?? '—';
}
unset($q);

$pageTitle = 'Quizzes';
$activeNav = 'quizzes';
require dirname(__DIR__) . '/assets/component/dashboard/header.php';
?>
<div class="page-header"><div><h1>Quizzes</h1><p>Platform-wide overview of quizzes and attempts.</p></div></div>
<div class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Quiz</th><th>Course</th><th>Teacher</th><th>Questions</th><th>Attempts</th><th>Time Limit</th><th>Status</th></tr></thead>
            <tbody>
            <?php if ($quizzes === []): ?>
                <tr><td colspan="7" class="text-muted">No quizzes yet.</td></tr>
            <?php else: foreach ($quizzes as $q): ?>
                <tr>
                    <td><strong><?= e($q['title']) ?></strong></td>
                    <td><?= e($q['course_title']) ?></td>
                    <td><?= e($q['teacher_name']) ?></td>
                    <td><?= (int) $q['question_count'] ?></td>
                    <td><?= (int) $q['attempt_count'] ?></td>
                    <td><?= (int) $q['time_limit_minutes'] ?> min</td>
                    <td><?= status_badge((string) $q['status']) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require dirname(__DIR__) . '/assets/component/dashboard/footer.php'; ?>
