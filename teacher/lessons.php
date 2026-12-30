<?php
declare(strict_types=1);

if (!defined('DAMEOS_PORTAL')) { define('DAMEOS_PORTAL', 'lms'); } $__liveRoot = '/home/sites/31a/f/ff536b85a5'; require_once (is_file($__liveRoot . '/.env') ? $__liveRoot : dirname(__DIR__, 2)) . '/components/db/config.php';
$user = require_role('teacher');
$pdo = db();
$tid = (string) $user['id'];

$cStmt = $pdo->prepare('SELECT id, title FROM lms_courses WHERE teacher_id = ? ORDER BY title');
$cStmt->execute([$tid]);
$courses = $cStmt->fetchAll();
$selectedCourseId = (int) ($_GET['course_id'] ?? ($courses[0]['id'] ?? 0));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create') {
        $courseId = (int) ($_POST['course_id'] ?? 0);
        $sectionId = (int) ($_POST['section_id'] ?? 0);
        $title = trim((string) ($_POST['title'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $contentType = in_array($_POST['content_type'] ?? '', ['video', 'document', 'presentation', 'text', 'link'], true) ? $_POST['content_type'] : 'text';
        $contentUrl = trim((string) ($_POST['content_url'] ?? ''));
        $duration = trim((string) ($_POST['duration'] ?? ''));
        $order = (int) ($_POST['sort_order'] ?? 0);
        $filePath = null;

        $own = $pdo->prepare('SELECT c.id FROM lms_courses c INNER JOIN lms_course_sections s ON s.course_id = c.id WHERE c.id = ? AND s.id = ? AND c.teacher_id = ?');
        $own->execute([$courseId, $sectionId, $tid]);
        if (!$own->fetchColumn()) {
            flash('danger', 'Invalid course or section selection.');
            redirect('teacher/lessons.php?course_id=' . $courseId);
        }

        if (isset($_FILES['lesson_file']) && ($_FILES['lesson_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $subdir = match ($contentType) {
                'video' => 'course-content/videos',
                'presentation' => 'course-content/presentations',
                default => 'course-content/documents',
            };
            $up = handle_upload($_FILES['lesson_file'], $subdir, ['mp4', 'webm', 'pdf', 'doc', 'docx', 'ppt', 'pptx', 'txt', 'zip'], [], 52428800);
            if (!$up['ok']) {
                flash('danger', (string) $up['error']);
                redirect('teacher/lessons.php?course_id=' . $courseId);
            }
            $filePath = $up['path'];
        }

        if ($title !== '') {
            $pdo->prepare(
                'INSERT INTO lms_lessons (course_id, section_id, title, description, content_type, content_url, file_path, duration, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([$courseId, $sectionId, $title, $description, $contentType, $contentUrl ?: null, $filePath, $duration ?: null, $order]);
            flash('success', 'Lesson added.');
        }
        redirect('teacher/lessons.php?course_id=' . $courseId);
    } elseif ($action === 'delete_lesson') {
        $lid = (int) ($_POST['lesson_id'] ?? 0);
        $pdo->prepare(
            'DELETE l FROM lms_lessons l INNER JOIN lms_courses c ON c.id = l.course_id WHERE l.id = ? AND c.teacher_id = ?'
        )->execute([$lid, $tid]);
        flash('success', 'Lesson deleted.');
        redirect('teacher/lessons.php?course_id=' . $selectedCourseId);
    }
}

$sections = [];
$lessons = [];
if ($selectedCourseId > 0) {
    $sStmt = $pdo->prepare('SELECT s.id, s.title FROM lms_course_sections s INNER JOIN lms_courses c ON c.id = s.course_id WHERE s.course_id = ? AND c.teacher_id = ? ORDER BY s.sort_order, s.id');
    $sStmt->execute([$selectedCourseId, $tid]);
    $sections = $sStmt->fetchAll();

    $lStmt = $pdo->prepare(
        'SELECT l.*, s.title AS section_title
         FROM lms_lessons l
         INNER JOIN lms_course_sections s ON s.id = l.section_id
         INNER JOIN lms_courses c ON c.id = l.course_id
         WHERE l.course_id = ? AND c.teacher_id = ?
         ORDER BY s.sort_order, l.sort_order, l.id'
    );
    $lStmt->execute([$selectedCourseId, $tid]);
    $lessons = $lStmt->fetchAll();
}

$pageTitle = 'Lessons';
$activeNav = 'lessons';
require dirname(__DIR__) . '/assets/component/dashboard/header.php';
?>
<div class="page-header">
    <div><h1>Lessons</h1><p>Add videos, documents, presentations, or text lessons to your sections.</p></div>
    <form method="get" class="filter-bar mb-0">
        <select class="form-control" name="course_id" onchange="this.form.submit()">
            <?php foreach ($courses as $c): ?>
                <option value="<?= (int) $c['id'] ?>"<?= $selectedCourseId === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['title']) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<?php if ($courses === [] || $sections === []): ?>
    <div class="card empty-state"><h3>Add a course section first</h3><p>Create at least one section under <a href="<?= e(url('teacher/sections.php?course_id=' . $selectedCourseId)) ?>">Course Sections</a> before adding lessons.</p></div>
<?php else: ?>
<div class="card">
    <h2 class="card-title" style="margin-bottom:14px">Add Lesson</h2>
    <form method="post" enctype="multipart/form-data" class="form-grid">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <input type="hidden" name="course_id" value="<?= $selectedCourseId ?>">
        <div class="form-group"><label>Lesson Title</label><input class="form-control" type="text" name="title" required></div>
        <div class="form-group">
            <label>Section</label>
            <select class="form-control" name="section_id" required>
                <?php foreach ($sections as $s): ?><option value="<?= (int) $s['id'] ?>"><?= e($s['title']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Content Type</label>
            <select class="form-control" name="content_type">
                <option value="text">Text</option>
                <option value="video">Video</option>
                <option value="document">Document</option>
                <option value="presentation">Presentation</option>
                <option value="link">External Link</option>
            </select>
        </div>
        <div class="form-group"><label>Duration</label><input class="form-control" type="text" name="duration" placeholder="e.g. 12 min"></div>
        <div class="form-group"><label>Content URL (optional)</label><input class="form-control" type="url" name="content_url" placeholder="https://..."></div>
        <div class="form-group"><label>Sort Order</label><input class="form-control" type="number" name="sort_order" value="<?= count($lessons) + 1 ?>"></div>
        <div class="form-group full"><label>Upload Resource File (optional)</label><input class="form-control" type="file" name="lesson_file"></div>
        <div class="form-group full"><label>Description / Lesson Notes</label><textarea class="form-control" name="description"></textarea></div>
        <div class="form-group full"><button type="submit" class="btn btn-primary">Add Lesson</button></div>
    </form>
</div>

<div class="card">
    <div class="card-header"><h2 class="card-title">Course Lessons (<?= count($lessons) ?>)</h2></div>
    <?php require dirname(__DIR__) . '/assets/component/teacher/lesson-list.php'; ?>
</div>
<?php endif; ?>
<?php require dirname(__DIR__) . '/assets/component/dashboard/footer.php'; ?>
