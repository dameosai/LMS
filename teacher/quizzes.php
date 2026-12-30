<?php
declare(strict_types=1);

if (!defined('DAMEOS_PORTAL')) { define('DAMEOS_PORTAL', 'lms'); } $__liveRoot = '/home/sites/31a/f/ff536b85a5'; require_once (is_file($__liveRoot . '/.env') ? $__liveRoot : dirname(__DIR__, 2)) . '/components/db/config.php';
$user = require_role('teacher');
$pdo = db();
$tid = (string) $user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create_quiz') {
        $courseId = (int) ($_POST['course_id'] ?? 0);
        $title = trim((string) ($_POST['title'] ?? ''));
        $instructions = trim((string) ($_POST['instructions'] ?? ''));
        $timeLimit = max(1, (int) ($_POST['time_limit_minutes'] ?? 20));
        $passing = max(1, min(100, (float) ($_POST['passing_percentage'] ?? 60)));
        $status = ($_POST['status'] ?? 'draft') === 'published' ? 'published' : 'draft';

        $own = $pdo->prepare('SELECT id FROM lms_courses WHERE id = ? AND teacher_id = ?');
        $own->execute([$courseId, $tid]);
        if ($own->fetchColumn() && $title !== '') {
            $pdo->prepare(
                'INSERT INTO lms_quizzes (course_id, teacher_id, title, instructions, time_limit_minutes, passing_percentage, status) VALUES (?, ?, ?, ?, ?, ?, ?)'
            )->execute([$courseId, $tid, $title, $instructions, $timeLimit, $passing, $status]);
            flash('success', 'Quiz created.');
        }
    } elseif ($action === 'add_question') {
        $quizId = (int) ($_POST['quiz_id'] ?? 0);
        $own = $pdo->prepare('SELECT id FROM lms_quizzes WHERE id = ? AND teacher_id = ?');
        $own->execute([$quizId, $tid]);
        if ($own->fetchColumn()) {
            $qText = trim((string) ($_POST['question_text'] ?? ''));
            $qType = in_array($_POST['question_type'] ?? '', ['mcq', 'true_false', 'short_answer'], true) ? $_POST['question_type'] : 'mcq';
            $correct = trim((string) ($_POST['correct_answer'] ?? ''));
            $marks = max(0.5, (float) ($_POST['marks'] ?? 1));
            $optionsRaw = trim((string) ($_POST['options'] ?? ''));
            $optionsJson = null;
            if ($qType === 'mcq') {
                $opts = array_values(array_filter(array_map('trim', explode("\n", $optionsRaw))));
                $optionsJson = json_encode($opts);
            } elseif ($qType === 'true_false') {
                $optionsJson = json_encode(['True', 'False']);
            }
            if ($qText !== '' && $correct !== '') {
                $pdo->prepare(
                    'INSERT INTO lms_quiz_questions (quiz_id, question_text, question_type, options_json, correct_answer, marks) VALUES (?, ?, ?, ?, ?, ?)'
                )->execute([$quizId, $qText, $qType, $optionsJson, $correct, $marks]);
                $pdo->prepare('UPDATE lms_quizzes SET total_marks = (SELECT COALESCE(SUM(marks),0) FROM lms_quiz_questions WHERE quiz_id = ?) WHERE id = ?')
                    ->execute([$quizId, $quizId]);
                flash('success', 'Question added to quiz.');
            }
        }
    } elseif ($action === 'toggle_publish') {
        $quizId = (int) ($_POST['quiz_id'] ?? 0);
        $pdo->prepare('UPDATE lms_quizzes SET status = IF(status = "published", "draft", "published") WHERE id = ? AND teacher_id = ?')
            ->execute([$quizId, $tid]);
        flash('success', 'Quiz status updated.');
    }
    redirect('teacher/quizzes.php');
}

$cStmt = $pdo->prepare('SELECT id, title FROM lms_courses WHERE teacher_id = ? ORDER BY title');
$cStmt->execute([$tid]);
$courses = $cStmt->fetchAll();

$qStmt = $pdo->prepare(
    'SELECT q.*, c.title AS course_title,
            (SELECT COUNT(*) FROM lms_quiz_questions qq WHERE qq.quiz_id = q.id) AS question_count,
            (SELECT COUNT(*) FROM lms_quiz_attempts qa WHERE qa.quiz_id = q.id) AS attempt_count
     FROM lms_quizzes q INNER JOIN lms_courses c ON c.id = q.course_id
     WHERE q.teacher_id = ? ORDER BY q.created_at DESC'
);
$qStmt->execute([$tid]);
$quizzes = $qStmt->fetchAll();

$pageTitle = 'Quizzes';
$activeNav = 'quizzes';
require dirname(__DIR__) . '/assets/component/dashboard/header.php';
?>
<div class="page-header"><div><h1>Quizzes</h1><p>Build assessments with multiple-choice, true/false, and short-answer questions.</p></div></div>

<div class="grid-2">
    <div class="card">
        <h2 class="card-title" style="margin-bottom:14px">Create Quiz</h2>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create_quiz">
            <div class="form-group"><label>Title</label><input class="form-control" type="text" name="title" required></div>
            <div class="form-group">
                <label>Course</label>
                <select class="form-control" name="course_id" required>
                    <?php foreach ($courses as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['title']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="form-grid">
                <div class="form-group"><label>Time Limit (min)</label><input class="form-control" type="number" min="1" name="time_limit_minutes" value="20"></div>
                <div class="form-group"><label>Passing %</label><input class="form-control" type="number" min="1" max="100" name="passing_percentage" value="60"></div>
            </div>
            <div class="form-group"><label>Instructions</label><textarea class="form-control" name="instructions"></textarea></div>
            <button type="submit" class="btn btn-primary"<?= $courses === [] ? ' disabled' : '' ?>>Create Quiz</button>
        </form>
    </div>

    <div class="card">
        <h2 class="card-title" style="margin-bottom:14px">Add Question</h2>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_question">
            <div class="form-group">
                <label>Quiz</label>
                <select class="form-control" name="quiz_id" required>
                    <?php foreach ($quizzes as $q): ?><option value="<?= (int) $q['id'] ?>"><?= e($q['title']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="form-grid">
                <div class="form-group">
                    <label>Type</label>
                    <select class="form-control" name="question_type">
                        <option value="mcq">Multiple Choice</option>
                        <option value="true_false">True / False</option>
                        <option value="short_answer">Short Answer</option>
                    </select>
                </div>
                <div class="form-group"><label>Marks</label><input class="form-control" type="number" step="0.5" min="0.5" name="marks" value="1"></div>
            </div>
            <div class="form-group"><label>Question</label><textarea class="form-control" name="question_text" required></textarea></div>
            <div class="form-group"><label>Options (one per line, for MCQ)</label><textarea class="form-control" name="options"></textarea></div>
            <div class="form-group"><label>Correct Answer</label><input class="form-control" type="text" name="correct_answer" required></div>
            <button type="submit" class="btn btn-secondary"<?= $quizzes === [] ? ' disabled' : '' ?>>Add Question</button>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><h2 class="card-title">My Quizzes (<?= count($quizzes) ?>)</h2></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Quiz</th><th>Course</th><th>Questions</th><th>Total Marks</th><th>Attempts</th><th>Status</th><th class="text-right">Action</th></tr></thead>
            <tbody>
            <?php if ($quizzes === []): ?>
                <tr><td colspan="7" class="text-muted">No quizzes yet.</td></tr>
            <?php else: foreach ($quizzes as $q): ?>
                <tr>
                    <td><strong><?= e($q['title']) ?></strong></td>
                    <td><?= e($q['course_title']) ?></td>
                    <td><?= (int) $q['question_count'] ?></td>
                    <td><?= e($q['total_marks']) ?></td>
                    <td><?= (int) $q['attempt_count'] ?></td>
                    <td><?= status_badge((string) $q['status']) ?></td>
                    <td class="text-right">
                        <form method="post" class="inline-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="toggle_publish">
                            <input type="hidden" name="quiz_id" value="<?= (int) $q['id'] ?>">
                            <button type="submit" class="btn btn-secondary btn-sm"><?= $q['status'] === 'published' ? 'Unpublish' : 'Publish' ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require dirname(__DIR__) . '/assets/component/dashboard/footer.php'; ?>
