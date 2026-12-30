<?php
declare(strict_types=1);

if (!defined('DAMEOS_PORTAL')) { define('DAMEOS_PORTAL', 'lms'); } $__liveRoot = '/home/sites/31a/f/ff536b85a5'; require_once (is_file($__liveRoot . '/.env') ? $__liveRoot : dirname(__DIR__, 2)) . '/components/db/config.php';
$user = require_role('teacher');
$pdo = db();
$tid = (string) $user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create') {
        $courseId = (int) ($_POST['course_id'] ?? 0);
        $title = trim((string) ($_POST['title'] ?? ''));
        $instructions = trim((string) ($_POST['instructions'] ?? ''));
        $dueDate = trim((string) ($_POST['due_date'] ?? ''));
        $maxMarks = max(1, (float) ($_POST['max_marks'] ?? 100));
        $status = ($_POST['status'] ?? 'published') === 'draft' ? 'draft' : 'published';
        $attachment = null;

        $own = $pdo->prepare('SELECT id FROM lms_courses WHERE id = ? AND teacher_id = ?');
        $own->execute([$courseId, $tid]);
        if (!$own->fetchColumn()) {
            flash('danger', 'Invalid course selection.');
            redirect('teacher/assignments.php');
        }

        if (isset($_FILES['attachment']) && ($_FILES['attachment']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $up = handle_upload($_FILES['attachment'], 'assignments/attachments');
            if (!$up['ok']) {
                flash('danger', (string) $up['error']);
                redirect('teacher/assignments.php');
            }
            $attachment = $up['path'];
        }

        if ($title !== '') {
            $pdo->prepare(
                'INSERT INTO lms_assignments (course_id, teacher_id, title, instructions, attachment_path, due_date, max_marks, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([$courseId, $tid, $title, $instructions, $attachment, $dueDate !== '' ? $dueDate : null, $maxMarks, $status]);
            flash('success', 'Assignment created.');
        }
    } elseif ($action === 'delete') {
        $pdo->prepare('DELETE FROM lms_assignments WHERE id = ? AND teacher_id = ?')->execute([(int) ($_POST['assignment_id'] ?? 0), $tid]);
        flash('success', 'Assignment deleted.');
    }
    redirect('teacher/assignments.php');
}

$cStmt = $pdo->prepare('SELECT id, title FROM lms_courses WHERE teacher_id = ? ORDER BY title');
$cStmt->execute([$tid]);
$courses = $cStmt->fetchAll();

$aStmt = $pdo->prepare(
    'SELECT a.*, c.title AS course_title,
            (SELECT COUNT(*) FROM lms_assignment_submissions s WHERE s.assignment_id = a.id) AS submission_count
     FROM lms_assignments a INNER JOIN lms_courses c ON c.id = a.course_id
     WHERE a.teacher_id = ? ORDER BY a.created_at DESC'
);
$aStmt->execute([$tid]);
$assignments = $aStmt->fetchAll();

$pageTitle = 'Assignments';
$activeNav = 'assignments';
require dirname(__DIR__) . '/assets/component/dashboard/header.php';
?>
<div class="page-header"><div><h1>Assignments</h1><p>Create and manage coursework for your students.</p></div></div>

<div class="card">
    <h2 class="card-title" style="margin-bottom:14px">Create Assignment</h2>
    <form method="post" enctype="multipart/form-data" class="form-grid">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div class="form-group"><label>Title</label><input class="form-control" type="text" name="title" required></div>
        <div class="form-group">
            <label>Course</label>
            <select class="form-control" name="course_id" required>
                <?php foreach ($courses as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['title']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="form-group"><label>Due Date</label><input class="form-control" type="datetime-local" name="due_date"></div>
        <div class="form-group"><label>Maximum Marks</label><input class="form-control" type="number" step="0.5" min="1" name="max_marks" value="100"></div>
        <div class="form-group">
            <label>Status</label>
            <select class="form-control" name="status"><option value="published">Published</option><option value="draft">Draft</option></select>
        </div>
        <div class="form-group"><label>Attachment (optional)</label><input class="form-control" type="file" name="attachment"></div>
        <div class="form-group full"><label>Instructions</label><textarea class="form-control" name="instructions"></textarea></div>
        <div class="form-group full"><button type="submit" class="btn btn-primary"<?= $courses === [] ? ' disabled' : '' ?>>Create Assignment</button></div>
    </form>
</div>

<div class="card">
    <div class="card-header"><h2 class="card-title">My Assignments (<?= count($assignments) ?>)</h2></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Assignment</th><th>Course</th><th>Due</th><th>Marks</th><th>Submissions</th><th>Status</th><th class="text-right">Action</th></tr></thead>
            <tbody>
            <?php if ($assignments === []): ?>
                <tr><td colspan="7" class="text-muted">No assignments yet.</td></tr>
            <?php else: foreach ($assignments as $a): ?>
                <tr>
                    <td><strong><?= e($a['title']) ?></strong></td>
                    <td><?= e($a['course_title']) ?></td>
                    <td><?= e(format_datetime($a['due_date'])) ?></td>
                    <td><?= e($a['max_marks']) ?></td>
                    <td><?= (int) $a['submission_count'] ?></td>
                    <td><?= status_badge((string) $a['status']) ?></td>
                    <td class="text-right">
                        <a class="btn btn-secondary btn-sm" href="<?= e(url('teacher/submissions.php')) ?>">Submissions</a>
                        <form method="post" class="inline-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="assignment_id" value="<?= (int) $a['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm" data-confirm="Delete this assignment?">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require dirname(__DIR__) . '/assets/component/dashboard/footer.php'; ?>
