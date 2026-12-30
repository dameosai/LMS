<?php
declare(strict_types=1);

if (!defined('DAMEOS_PORTAL')) { define('DAMEOS_PORTAL', 'lms'); } $__liveRoot = '/home/sites/31a/f/ff536b85a5'; require_once (is_file($__liveRoot . '/.env') ? $__liveRoot : dirname(__DIR__, 2)) . '/components/db/config.php';
$user = require_role('student');
$pdo = db();
$sid = (string) $user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit_quiz') {
    require_csrf();
    $quizId = (int) ($_POST['quiz_id'] ?? 0);
    $answers = $_POST['answers'] ?? [];
    if (!is_array($answers)) {
        $answers = [];
    }

    $qStmt = $pdo->prepare(
        'SELECT q.* FROM lms_quizzes q
         INNER JOIN lms_enrollments e ON e.course_id = q.course_id AND e.student_id = ?
         WHERE q.id = ? AND q.status = "published" LIMIT 1'
    );
    $qStmt->execute([$sid, $quizId]);
    $quiz = $qStmt->fetch();

    if ($quiz) {
        $qs = $pdo->prepare('SELECT * FROM lms_quiz_questions WHERE quiz_id = ? ORDER BY sort_order, id');
        $qs->execute([$quizId]);
        $questions = $qs->fetchAll();

        $obtained = 0.0;
        $total = 0.0;
        foreach ($questions as $q) {
            $total += (float) $q['marks'];
            $given = trim((string) ($answers[$q['id']] ?? ''));
            if (strcasecmp($given, trim((string) $q['correct_answer'])) === 0) {
                $obtained += (float) $q['marks'];
            }
        }
        $pct = $total > 0 ? round(($obtained / $total) * 100, 2) : 0.0;
        $passed = $pct >= (float) $quiz['passing_percentage'] ? 1 : 0;

        $pdo->prepare(
            'INSERT INTO lms_quiz_attempts (quiz_id, student_id, answers_json, obtained_marks, total_marks, percentage, passed, submitted_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())'
        )->execute([$quizId, $sid, json_encode($answers), $obtained, $total, $pct, $passed]);

        flash($passed ? 'success' : 'warning', 'Quiz submitted! Score: ' . $obtained . ' / ' . $total . ' (' . $pct . '%).');
        redirect('student/results.php');
    }
    redirect('student/quizzes.php');
}

$takeId = (int) ($_GET['take'] ?? 0);
$activeQuiz = null;
$activeQuestions = [];
if ($takeId > 0) {
    $qStmt = $pdo->prepare(
        'SELECT q.*, c.title AS course_title FROM lms_quizzes q
         INNER JOIN lms_enrollments e ON e.course_id = q.course_id AND e.student_id = ?
         INNER JOIN lms_courses c ON c.id = q.course_id
         WHERE q.id = ? AND q.status = "published" LIMIT 1'
    );
    $qStmt->execute([$sid, $takeId]);
    $activeQuiz = $qStmt->fetch() ?: null;
    if ($activeQuiz) {
        $qs = $pdo->prepare('SELECT * FROM lms_quiz_questions WHERE quiz_id = ? ORDER BY sort_order, id');
        $qs->execute([$takeId]);
        $activeQuestions = $qs->fetchAll();
    }
}

$stmt = $pdo->prepare(
    'SELECT q.*, c.title AS course_title,
            (SELECT COUNT(*) FROM lms_quiz_questions qq WHERE qq.quiz_id = q.id) AS question_count,
            (SELECT COUNT(*) FROM lms_quiz_attempts qa WHERE qa.quiz_id = q.id AND qa.student_id = ?) AS my_attempts
     FROM lms_quizzes q
     INNER JOIN lms_enrollments e ON e.course_id = q.course_id AND e.student_id = ?
     INNER JOIN lms_courses c ON c.id = q.course_id
     WHERE q.status = "published"
     ORDER BY q.created_at DESC'
);
$stmt->execute([$sid, $sid]);
$quizzes = $stmt->fetchAll();

$pageTitle = 'Quizzes';
$activeNav = 'quizzes';
require dirname(__DIR__) . '/assets/component/dashboard/header.php';
?>
<?php if ($activeQuiz): ?>
    <div class="page-header">
        <div><h1><?= e($activeQuiz['title']) ?></h1><p><?= e($activeQuiz['course_title']) ?> · Passing: <?= e($activeQuiz['passing_percentage']) ?>%</p></div>
        <span class="badge badge-info" style="font-size:14px;padding:6px 12px">Time left: <strong data-quiz-timer="<?= (int) $activeQuiz['time_limit_minutes'] * 60 ?>">--:--</strong></span>
    </div>

    <div class="card">
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="submit_quiz">
            <input type="hidden" name="quiz_id" value="<?= (int) $activeQuiz['id'] ?>">
            <?php if ($activeQuiz['instructions']): ?><p class="text-muted"><?= nl2br(e($activeQuiz['instructions'])) ?></p><?php endif; ?>
            <?php foreach ($activeQuestions as $i => $q):
                $opts = json_decode((string) ($q['options_json'] ?? '[]'), true) ?: [];
            ?>
                <div class="form-group" style="padding:14px;border:1px solid var(--border);border-radius:8px">
                    <label><strong>Q<?= $i + 1 ?>.</strong> <?= e($q['question_text']) ?> <span class="text-muted">(<?= e($q['marks']) ?> marks)</span></label>
                    <?php if ($q['question_type'] === 'short_answer'): ?>
                        <input class="form-control" type="text" name="answers[<?= (int) $q['id'] ?>]" required>
                    <?php else: foreach ($opts as $opt): ?>
                        <label class="checkbox-label" style="display:flex;margin:6px 0">
                            <input type="radio" name="answers[<?= (int) $q['id'] ?>]" value="<?= e((string) $opt) ?>" required> <?= e((string) $opt) ?>
                        </label>
                    <?php endforeach; endif; ?>
                </div>
            <?php endforeach; ?>
            <button type="submit" class="btn btn-primary" data-confirm="Submit your quiz answers now?">Submit Quiz</button>
        </form>
    </div>
<?php else: ?>
    <div class="page-header"><div><h1>Quizzes</h1><p>Take published assessments for your enrolled courses.</p></div></div>
    <div class="card">
        <div class="table-wrap">
            <table>
                <thead><tr><th>Quiz</th><th>Course</th><th>Questions</th><th>Time Limit</th><th>Attempts</th><th class="text-right">Action</th></tr></thead>
                <tbody>
                <?php if ($quizzes === []): ?>
                    <tr><td colspan="6" class="text-muted">No published quizzes available.</td></tr>
                <?php else: foreach ($quizzes as $q): ?>
                    <tr>
                        <td><strong><?= e($q['title']) ?></strong></td>
                        <td><?= e($q['course_title']) ?></td>
                        <td><?= (int) $q['question_count'] ?></td>
                        <td><?= (int) $q['time_limit_minutes'] ?> min</td>
                        <td><?= (int) $q['my_attempts'] ?></td>
                        <td class="text-right"><a class="btn btn-primary btn-sm" href="<?= e(url('student/quizzes.php?take=' . (int) $q['id'])) ?>">Start Quiz</a></td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
<?php require dirname(__DIR__) . '/assets/component/dashboard/footer.php'; ?>
