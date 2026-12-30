<?php
declare(strict_types=1);

if (!defined('DAMEOS_PORTAL')) { define('DAMEOS_PORTAL', 'lms'); } $__liveRoot = '/home/sites/31a/f/ff536b85a5'; require_once (is_file($__liveRoot . '/.env') ? $__liveRoot : dirname(__DIR__, 2)) . '/components/db/config.php';
$user = require_role('student');
$pdo = db();
$sid = (string) $user['id'];

$cStmt = $pdo->prepare(
    'SELECT c.id, c.title, c.description, c.teacher_id
     FROM lms_enrollments e
     INNER JOIN lms_courses c ON c.id = e.course_id
     WHERE e.student_id = ?
     ORDER BY e.enrolled_at DESC'
);
$cStmt->execute([$sid]);
$courses = $cStmt->fetchAll();
$tMap = fetch_users_map(array_column($courses, 'teacher_id'));
foreach ($courses as &$c) {
    $c['teacher_name'] = $tMap[(string) $c['teacher_id']]['name'] ?? '';
}
unset($c);

$courseId = (int) ($_GET['course_id'] ?? ($courses[0]['id'] ?? 0));
$selectedCourse = null;
foreach ($courses as $c) {
    if ((int) $c['id'] === $courseId) {
        $selectedCourse = $c;
        break;
    }
}

$sections = [];
$progress = ['completed' => 0, 'total' => 0, 'percent' => 0];
if ($selectedCourse !== null) {
    $progress = get_course_progress($pdo, $sid, $courseId);
    $sStmt = $pdo->prepare('SELECT * FROM lms_course_sections WHERE course_id = ? ORDER BY sort_order, id');
    $sStmt->execute([$courseId]);
    $sections = $sStmt->fetchAll();

    $lStmt = $pdo->prepare(
        'SELECT l.*, IF(lp.id IS NOT NULL, 1, 0) AS is_done
         FROM lms_lessons l
         LEFT JOIN lms_lesson_progress lp ON lp.lesson_id = l.id AND lp.student_id = ?
         WHERE l.course_id = ?
         ORDER BY l.sort_order, l.id'
    );
    $lStmt->execute([$sid, $courseId]);
    $lessonsBySection = [];
    foreach ($lStmt->fetchAll() as $l) {
        $lessonsBySection[(int) $l['section_id']][] = $l;
    }
}

$pageTitle = 'Continue Learning';
$activeNav = 'learning';
require dirname(__DIR__) . '/assets/component/dashboard/header.php';
?>
<div class="page-header">
    <div><h1>Course Content</h1><p><?= $selectedCourse ? e($selectedCourse['title']) : 'Select an enrolled course to continue.' ?></p></div>
    <?php if ($courses !== []): ?>
    <form method="get" class="filter-bar mb-0">
        <select class="form-control" name="course_id" onchange="this.form.submit()">
            <?php foreach ($courses as $c): ?>
                <option value="<?= (int) $c['id'] ?>"<?= $courseId === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['title']) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
    <?php endif; ?>
</div>

<?php if ($selectedCourse === null): ?>
    <div class="card empty-state"><h3>No enrolled course selected</h3><p>Enroll in a course to access lessons and materials.</p></div>
<?php else: ?>
    <div class="card">
        <div class="course-meta" style="margin-bottom:6px">
            <span>Course Progress (<?= $progress['completed'] ?> / <?= $progress['total'] ?> lessons)</span>
            <strong><?= $progress['percent'] ?>%</strong>
        </div>
        <div class="progress"><div class="progress-bar" style="width:<?= $progress['percent'] ?>%"></div></div>
    </div>

    <?php if ($sections === []): ?>
        <div class="card empty-state"><h3>No sections published yet</h3><p>Your instructor is still preparing content for this course.</p></div>
    <?php else: foreach ($sections as $sec): ?>
        <div class="card">
            <h2 class="card-title" style="margin-bottom:12px"><?= e($sec['title']) ?></h2>
            <?php $secLessons = $lessonsBySection[(int) $sec['id']] ?? []; ?>
            <?php if ($secLessons === []): ?>
                <p class="text-muted mb-0">No lessons in this section yet.</p>
            <?php else: foreach ($secLessons as $l): ?>
                <a class="lesson-item<?= (int) $l['is_done'] === 1 ? ' done' : '' ?>" href="<?= e(url('student/lesson.php?id=' . (int) $l['id'])) ?>">
                    <div>
                        <strong><?= e($l['title']) ?></strong>
                        <div class="text-muted" style="font-size:12px"><?= e(ucfirst((string) $l['content_type'])) ?><?= $l['duration'] ? ' · ' . e($l['duration']) : '' ?></div>
                    </div>
                    <?= (int) $l['is_done'] === 1 ? status_badge('completed') : '<span class="badge badge-neutral">Start</span>' ?>
                </a>
            <?php endforeach; endif; ?>
        </div>
    <?php endforeach; endif; ?>
<?php endif; ?>
<?php require dirname(__DIR__) . '/assets/component/dashboard/footer.php'; ?>
