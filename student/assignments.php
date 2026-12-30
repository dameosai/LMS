<?php
declare(strict_types=1);

if (!defined('DAMEOS_PORTAL')) { define('DAMEOS_PORTAL', 'lms'); } $__liveRoot = '/home/sites/31a/f/ff536b85a5'; require_once (is_file($__liveRoot . '/.env') ? $__liveRoot : dirname(__DIR__, 2)) . '/components/db/config.php';
$user = require_role('student');
$pdo = db();
$sid = (string) $user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit') {
    require_csrf();
    $assignmentId = (int) ($_POST['assignment_id'] ?? 0);
    $text = trim((string) ($_POST['submission_text'] ?? ''));

    $check = $pdo->prepare(
        'SELECT a.id, a.due_date, a.teacher_id, a.title FROM lms_assignments a
         INNER JOIN lms_enrollments e ON e.course_id = a.course_id AND e.student_id = ?
         WHERE a.id = ? AND a.status = "published" LIMIT 1'
    );
    $check->execute([$sid, $assignmentId]);
    $assignment = $check->fetch();

    if (!$assignment) {
        flash('danger', 'Assignment not found or access denied.');
        redirect('student/assignments.php');
    }

    $filePath = null;
    if (isset($_FILES['submission_file']) && ($_FILES['submission_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $up = handle_upload($_FILES['submission_file'], 'assignments/submissions');
        if (!$up['ok']) {
            flash('danger', (string) $up['error']);
            redirect('student/assignments.php');
        }
        $filePath = $up['path'];
    }

    if ($text === '' && $filePath === null) {
        flash('danger', 'Please provide written notes or upload a file.');
    } else {
        $isLate = $assignment['due_date'] && strtotime((string) $assignment['due_date']) < time();
        $status = $isLate ? 'late' : 'submitted';

        $pdo->prepare(
            'INSERT INTO lms_assignment_submissions (assignment_id, student_id, submission_text, file_path, submitted_at, status)
             VALUES (?, ?, ?, ?, NOW(), ?)
             ON DUPLICATE KEY UPDATE submission_text = VALUES(submission_text), file_path = COALESCE(VALUES(file_path), file_path), submitted_at = NOW(), status = VALUES(status)'
        )->execute([$assignmentId, $sid, $text, $filePath, $status]);

        notify($pdo, (string) $assignment['teacher_id'], 'New Submission', $user['name'] . ' submitted "' . $assignment['title'] . '".', 'info', 'teacher/submissions.php');
        flash('success', 'Assignment submitted.');
    }
    redirect('student/assignments.php');
}

$stmt = $pdo->prepare(
    'SELECT a.*, c.title AS course_title,
            s.submission_text, s.file_path AS sub_file, s.submitted_at, s.status AS sub_status, s.marks_obtained, s.feedback
     FROM lms_assignments a
     INNER JOIN lms_enrollments e ON e.course_id = a.course_id AND e.student_id = ?
     INNER JOIN lms_courses c ON c.id = a.course_id
     LEFT JOIN lms_assignment_submissions s ON s.assignment_id = a.id AND s.student_id = ?
     WHERE a.status = "published"
     ORDER BY a.due_date IS NULL, a.due_date ASC'
);
$stmt->execute([$sid, $sid]);
$assignments = $stmt->fetchAll();

$pageTitle = 'Assignments';
$activeNav = 'assignments';
require dirname(__DIR__) . '/assets/component/dashboard/header.php';
?>
<div class="page-header"><div><h1>Assignments</h1><p>View instructions, upload your work, and check grades.</p></div></div>

<?php if ($assignments === []): ?>
    <div class="card empty-state"><h3>No assignments available</h3><p>Assignments from your enrolled courses will appear here.</p></div>
<?php else: foreach ($assignments as $a): ?>
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title"><?= e($a['title']) ?></h2>
                <div class="text-muted" style="font-size:12.5px"><?= e($a['course_title']) ?> · Due: <?= e(format_datetime($a['due_date'])) ?> · Max: <?= e($a['max_marks']) ?> marks</div>
            </div>
            <?= status_badge((string) ($a['sub_status'] ?? 'pending')) ?>
        </div>
        <p><?= nl2br(e((string) ($a['instructions'] ?? ''))) ?></p>
        <?php if (!empty($a['attachment_path'])): ?>
            <p><a class="btn btn-secondary btn-sm" href="<?= e(media_url((string) $a['attachment_path'])) ?>" target="_blank" rel="noopener">Download Instructions File</a></p>
        <?php endif; ?>

        <?php if ($a['marks_obtained'] !== null): ?>
            <div class="alert alert-success">
                <span><strong>Grade:</strong> <?= e($a['marks_obtained'] . ' / ' . $a['max_marks']) ?><?= !empty($a['feedback']) ? ' — ' . e($a['feedback']) : '' ?></span>
            </div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="submit">
            <input type="hidden" name="assignment_id" value="<?= (int) $a['id'] ?>">
            <div class="form-group">
                <label>Submission Notes</label>
                <textarea class="form-control" name="submission_text" placeholder="Write your answer or summary..."><?= e($a['submission_text'] ?? '') ?></textarea>
            </div>
            <div class="form-group">
                <label>Upload File (optional)</label>
                <input class="form-control" type="file" name="submission_file">
            </div>
            <button type="submit" class="btn btn-primary btn-sm"><?= $a['submitted_at'] ? 'Resubmit Work' : 'Submit Assignment' ?></button>
        </form>
    </div>
<?php endforeach; endif; ?>
<?php require dirname(__DIR__) . '/assets/component/dashboard/footer.php'; ?>
