<?php
declare(strict_types=1);

if (!defined('DAMEOS_PORTAL')) { define('DAMEOS_PORTAL', 'lms'); } $__liveRoot = '/home/sites/31a/f/ff536b85a5'; require_once (is_file($__liveRoot . '/.env') ? $__liveRoot : dirname(__DIR__, 2)) . '/components/db/config.php';
$user = require_role('student');
$pdo = db();
$sid = (string) $user['id'];

$qStmt = $pdo->prepare(
    'SELECT qa.*, q.title AS quiz_title, c.title AS course_title
     FROM lms_quiz_attempts qa
     INNER JOIN lms_quizzes q ON q.id = qa.quiz_id
     INNER JOIN lms_courses c ON c.id = q.course_id
     WHERE qa.student_id = ?
     ORDER BY qa.submitted_at DESC'
);
$qStmt->execute([$sid]);
$attempts = $qStmt->fetchAll();

$aStmt = $pdo->prepare(
    'SELECT s.*, a.title AS assignment_title, a.max_marks, c.title AS course_title
     FROM lms_assignment_submissions s
     INNER JOIN lms_assignments a ON a.id = s.assignment_id
     INNER JOIN lms_courses c ON c.id = a.course_id
     WHERE s.student_id = ?
     ORDER BY s.submitted_at DESC'
);
$aStmt->execute([$sid]);
$submissions = $aStmt->fetchAll();

$pageTitle = 'Results';
$activeNav = 'results';
require dirname(__DIR__) . '/assets/component/dashboard/header.php';
?>
<div class="page-header"><div><h1>Results</h1><p>Review your quiz scores and assignment grades.</p></div></div>

<div class="card">
    <div class="card-header"><h2 class="card-title">Quiz Results</h2></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Quiz</th><th>Course</th><th>Score</th><th>Percentage</th><th>Status</th><th>Date</th></tr></thead>
            <tbody>
            <?php if ($attempts === []): ?>
                <tr><td colspan="6" class="text-muted">No quiz attempts yet.</td></tr>
            <?php else: foreach ($attempts as $at): ?>
                <tr>
                    <td><strong><?= e($at['quiz_title']) ?></strong></td>
                    <td><?= e($at['course_title']) ?></td>
                    <td><?= e($at['obtained_marks'] . ' / ' . $at['total_marks']) ?></td>
                    <td><?= e($at['percentage']) ?>%</td>
                    <td><?= status_badge((int) $at['passed'] === 1 ? 'passed' : 'failed') ?></td>
                    <td><?= e(format_datetime($at['submitted_at'])) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header"><h2 class="card-title">Assignment Grades</h2></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Assignment</th><th>Course</th><th>Marks</th><th>Feedback</th><th>Status</th></tr></thead>
            <tbody>
            <?php if ($submissions === []): ?>
                <tr><td colspan="5" class="text-muted">No assignment submissions yet.</td></tr>
            <?php else: foreach ($submissions as $sub): ?>
                <tr>
                    <td><strong><?= e($sub['assignment_title']) ?></strong></td>
                    <td><?= e($sub['course_title']) ?></td>
                    <td><?= $sub['marks_obtained'] !== null ? e($sub['marks_obtained'] . ' / ' . $sub['max_marks']) : 'Pending' ?></td>
                    <td><?= e($sub['feedback'] ?: '—') ?></td>
                    <td><?= status_badge((string) $sub['status']) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require dirname(__DIR__) . '/assets/component/dashboard/footer.php'; ?>
