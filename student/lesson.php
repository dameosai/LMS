<?php
declare(strict_types=1);

if (!defined('DAMEOS_PORTAL')) { define('DAMEOS_PORTAL', 'lms'); } $__liveRoot = '/home/sites/31a/f/ff536b85a5'; require_once (is_file($__liveRoot . '/.env') ? $__liveRoot : dirname(__DIR__, 2)) . '/components/db/config.php';
$user = require_role('student');
$pdo = db();
$sid = (string) $user['id'];

$lessonId = (int) ($_GET['id'] ?? $_POST['lesson_id'] ?? 0);
$stmt = $pdo->prepare(
    'SELECT l.*, c.title AS course_title, s.title AS section_title, e.id AS enrollment_id
     FROM lms_lessons l
     INNER JOIN lms_courses c ON c.id = l.course_id
     INNER JOIN lms_course_sections s ON s.id = l.section_id
     INNER JOIN lms_enrollments e ON e.course_id = c.id AND e.student_id = ?
     WHERE l.id = ? LIMIT 1'
);
$stmt->execute([$sid, $lessonId]);
$lesson = $stmt->fetch();

if (!$lesson) {
    flash('danger', 'Lesson not found or you are not enrolled in this course.');
    redirect('student/my-courses.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'complete') {
    require_csrf();
    $pdo->prepare('INSERT IGNORE INTO lms_lesson_progress (enrollment_id, lesson_id, student_id) VALUES (?, ?, ?)')
        ->execute([(int) $lesson['enrollment_id'], $lessonId, $sid]);

    $prog = get_course_progress($pdo, $sid, (int) $lesson['course_id']);
    if ($prog['total'] > 0 && $prog['percent'] >= 100) {
        $pdo->prepare('UPDATE lms_enrollments SET status = "completed", completed_at = NOW() WHERE id = ?')
            ->execute([(int) $lesson['enrollment_id']]);
    }
    flash('success', 'Lesson marked as completed.');
    redirect('student/lesson.php?id=' . $lessonId);
}

$doneStmt = $pdo->prepare('SELECT COUNT(*) FROM lms_lesson_progress WHERE student_id = ? AND lesson_id = ?');
$doneStmt->execute([$sid, $lessonId]);
$isDone = (int) $doneStmt->fetchColumn() > 0;

$navStmt = $pdo->prepare(
    'SELECT l.id, l.title, IF(lp.id IS NOT NULL, 1, 0) AS is_done
     FROM lms_lessons l
     INNER JOIN lms_course_sections s ON s.id = l.section_id
     LEFT JOIN lms_lesson_progress lp ON lp.lesson_id = l.id AND lp.student_id = ?
     WHERE l.course_id = ?
     ORDER BY s.sort_order, l.sort_order, l.id'
);
$navStmt->execute([$sid, (int) $lesson['course_id']]);
$courseLessons = $navStmt->fetchAll();

$prevLesson = null;
$nextLesson = null;
foreach ($courseLessons as $idx => $cl) {
    if ((int) $cl['id'] === $lessonId) {
        $prevLesson = $courseLessons[$idx - 1] ?? null;
        $nextLesson = $courseLessons[$idx + 1] ?? null;
        break;
    }
}

$pageTitle = $lesson['title'];
$activeNav = 'learning';
require dirname(__DIR__) . '/assets/component/dashboard/header.php';
?>
<div class="page-header">
    <div>
        <div class="text-muted" style="font-size:12.5px"><?= e($lesson['course_title']) ?> / <?= e($lesson['section_title']) ?></div>
        <h1><?= e($lesson['title']) ?></h1>
    </div>
    <a class="btn btn-secondary btn-sm" href="<?= e(url('student/learning.php?course_id=' . (int) $lesson['course_id'])) ?>">Course Outline</a>
</div>

<div class="learning-grid">
    <div class="card">
        <?php if ($lesson['content_type'] === 'video' && !empty($lesson['file_path'])): ?>
            <video controls style="width:100%;border-radius:10px;margin-bottom:16px;background:#000">
                <source src="<?= e(media_url((string) $lesson['file_path'])) ?>">
            </video>
        <?php elseif (!empty($lesson['content_url'])): ?>
            <p><a class="btn btn-primary btn-sm" href="<?= e((string) $lesson['content_url']) ?>" target="_blank" rel="noopener noreferrer">Open Lesson Resource</a></p>
        <?php endif; ?>

        <?php if (!empty($lesson['file_path']) && $lesson['content_type'] !== 'video'): ?>
            <p><a class="btn btn-secondary btn-sm" href="<?= e(media_url((string) $lesson['file_path'])) ?>" target="_blank" rel="noopener">Download Attachment</a></p>
        <?php endif; ?>

        <div><?= nl2br(e((string) ($lesson['description'] ?? 'No written notes for this lesson.'))) ?></div>

        <hr style="border:0;border-top:1px solid var(--border);margin:20px 0">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap">
            <div>
                <?php if ($prevLesson): ?>
                    <a class="btn btn-secondary btn-sm" href="<?= e(url('student/lesson.php?id=' . (int) $prevLesson['id'])) ?>">← Previous</a>
                <?php endif; ?>
            </div>
            <div>
                <?php if ($isDone): ?>
                    <?= status_badge('completed') ?>
                <?php else: ?>
                    <form method="post" class="inline-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="complete">
                        <input type="hidden" name="lesson_id" value="<?= $lessonId ?>">
                        <button type="submit" class="btn btn-success btn-sm">Mark Complete</button>
                    </form>
                <?php endif; ?>
            </div>
            <div>
                <?php if ($nextLesson): ?>
                    <a class="btn btn-primary btn-sm" href="<?= e(url('student/lesson.php?id=' . (int) $nextLesson['id'])) ?>">Next →</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="card">
        <h2 class="card-title" style="margin-bottom:12px">Course Lessons</h2>
        <?php foreach ($courseLessons as $cl): ?>
            <a class="lesson-item<?= (int) $cl['id'] === $lessonId ? ' active' : ((int) $cl['is_done'] === 1 ? ' done' : '') ?>"
               href="<?= e(url('student/lesson.php?id=' . (int) $cl['id'])) ?>">
                <span style="font-size:13px"><?= e($cl['title']) ?></span>
                <span><?= (int) $cl['is_done'] === 1 ? '✓' : '' ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</div>
<?php require dirname(__DIR__) . '/assets/component/dashboard/footer.php'; ?>
