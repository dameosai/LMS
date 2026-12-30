<?php
declare(strict_types=1);

if (!defined('DAMEOS_PORTAL')) { define('DAMEOS_PORTAL', 'lms'); } $__liveRoot = '/home/sites/31a/f/ff536b85a5'; require_once (is_file($__liveRoot . '/.env') ? $__liveRoot : dirname(__DIR__, 2)) . '/components/db/config.php';
$user = require_role('teacher');
$pdo = db();
$tid = (string) $user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'grade') {
    require_csrf();
    $subId = (int) ($_POST['submission_id'] ?? 0);
    $marks = (float) ($_POST['marks_obtained'] ?? 0);
    $feedback = trim((string) ($_POST['feedback'] ?? ''));

    $stmt = $pdo->prepare(
        'SELECT s.id, s.student_id, a.title, a.max_marks FROM lms_assignment_submissions s
         INNER JOIN lms_assignments a ON a.id = s.assignment_id
         WHERE s.id = ? AND a.teacher_id = ? LIMIT 1'
    );
    $stmt->execute([$subId, $tid]);
    $row = $stmt->fetch();

    if ($row) {
        $bounded = max(0, min((float) $row['max_marks'], $marks));
        $pdo->prepare(
            'UPDATE lms_assignment_submissions SET marks_obtained = ?, feedback = ?, status = "reviewed", reviewed_by = ?, reviewed_at = NOW() WHERE id = ?'
        )->execute([$bounded, $feedback, $tid, $subId]);
        notify($pdo, (string) $row['student_id'], 'Assignment Reviewed', 'Your submission for "' . $row['title'] . '" has been graded.', 'success', 'student/results.php');
        flash('success', 'Submission graded and student notified.');
    }
    redirect('teacher/submissions.php');
}

$stmt = $pdo->prepare(
    'SELECT s.*, a.title AS assignment_title, a.max_marks, c.title AS course_title
     FROM lms_assignment_submissions s
     INNER JOIN lms_assignments a ON a.id = s.assignment_id
     INNER JOIN lms_courses c ON c.id = a.course_id
     WHERE a.teacher_id = ?
     ORDER BY s.submitted_at DESC'
);
$stmt->execute([$tid]);
$submissions = $stmt->fetchAll();
$uMap = fetch_users_map(array_column($submissions, 'student_id'));
foreach ($submissions as &$sub) {
    $u = $uMap[(string) $sub['student_id']] ?? null;
    $sub['student_name'] = $u['name'] ?? 'Unknown';
    $sub['student_email'] = $u['email'] ?? '—';
}
unset($sub);

$pageTitle = 'Submissions';
$activeNav = 'submissions';
require dirname(__DIR__) . '/assets/component/dashboard/header.php';
?>
<div class="page-header"><div><h1>Submissions</h1><p>Grade student assignments and share constructive feedback.</p></div></div>

<?php if ($submissions === []): ?>
    <div class="card empty-state"><h3>No submissions yet</h3><p>Student assignment submissions will appear here.</p></div>
<?php else: foreach ($submissions as $sub): ?>
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title"><?= e($sub['assignment_title']) ?> · <?= e($sub['student_name']) ?></h2>
                <div class="text-muted" style="font-size:12.5px"><?= e($sub['course_title']) ?> · Submitted <?= e(format_datetime($sub['submitted_at'])) ?></div>
            </div>
            <?= status_badge((string) $sub['status']) ?>
        </div>
        <?php if (!empty($sub['submission_text'])): ?>
            <p><?= nl2br(e($sub['submission_text'])) ?></p>
        <?php endif; ?>
        <?php if (!empty($sub['file_path'])): ?>
            <p><a class="btn btn-secondary btn-sm" href="<?= e(media_url((string) $sub['file_path'])) ?>" target="_blank" rel="noopener">Download Submission</a></p>
        <?php endif; ?>
        <form method="post" class="form-grid" style="margin-top:12px">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="grade">
            <input type="hidden" name="submission_id" value="<?= (int) $sub['id'] ?>">
            <div class="form-group">
                <label>Marks (out of <?= e($sub['max_marks']) ?>)</label>
                <input class="form-control" type="number" step="0.5" min="0" max="<?= e($sub['max_marks']) ?>" name="marks_obtained" value="<?= e($sub['marks_obtained'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label>Feedback</label>
                <input class="form-control" type="text" name="feedback" value="<?= e($sub['feedback'] ?? '') ?>" placeholder="Optional feedback">
            </div>
            <div class="form-group full"><button type="submit" class="btn btn-primary btn-sm">Save Grade</button></div>
        </form>
    </div>
<?php endforeach; endif; ?>
<?php require dirname(__DIR__) . '/assets/component/dashboard/footer.php'; ?>
