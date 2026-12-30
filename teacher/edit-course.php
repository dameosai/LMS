<?php
declare(strict_types=1);

if (!defined('DAMEOS_PORTAL')) { define('DAMEOS_PORTAL', 'lms'); } $__liveRoot = '/home/sites/31a/f/ff536b85a5'; require_once (is_file($__liveRoot . '/.env') ? $__liveRoot : dirname(__DIR__, 2)) . '/components/db/config.php';
$user = require_role('teacher');
$pdo = db();

$courseId = (int) ($_GET['id'] ?? $_POST['course_id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM lms_courses WHERE id = ? AND teacher_id = ? LIMIT 1');
$stmt->execute([$courseId, (string) $user['id']]);
$course = $stmt->fetch();

if (!$course) {
    flash('danger', 'Course not found or access denied.');
    redirect('teacher/courses.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $title = trim((string) ($_POST['title'] ?? ''));
    $categoryId = (int) ($_POST['category_id'] ?? 0) ?: null;
    $level = in_array($_POST['level'] ?? '', ['beginner', 'intermediate', 'advanced'], true) ? $_POST['level'] : 'beginner';
    $duration = trim((string) ($_POST['duration'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $objectives = trim((string) ($_POST['objectives'] ?? ''));
    $status = in_array($_POST['status'] ?? '', ['draft', 'published', 'archived'], true) ? $_POST['status'] : 'draft';
    $thumbnail = $course['thumbnail'];

    if (isset($_FILES['thumbnail']) && ($_FILES['thumbnail']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $up = handle_upload($_FILES['thumbnail'], 'course-thumbnails', ['jpg', 'jpeg', 'png', 'webp'], ['image/jpeg', 'image/png', 'image/webp'], 4194304);
        if (!$up['ok']) {
            flash('danger', (string) $up['error']);
            redirect('teacher/edit-course.php?id=' . $courseId);
        }
        $thumbnail = $up['path'];
    }

    if ($title === '') {
        flash('danger', 'Course title is required.');
    } else {
        $slug = unique_slug($pdo, 'lms_courses', $title, $courseId);
        $pdo->prepare(
            'UPDATE lms_courses SET category_id = ?, title = ?, slug = ?, description = ?, objectives = ?, thumbnail = ?, level = ?, duration = ?, status = ? WHERE id = ? AND teacher_id = ?'
        )->execute([$categoryId, $title, $slug, $description, $objectives, $thumbnail, $level, $duration ?: null, $status, $courseId, (string) $user['id']]);
        flash('success', 'Course updated.');
    }
    redirect('teacher/edit-course.php?id=' . $courseId);
}

$categories = $pdo->query('SELECT id, name FROM lms_categories ORDER BY name')->fetchAll();

$pageTitle = 'Edit Course';
$activeNav = 'courses';
require dirname(__DIR__) . '/assets/component/dashboard/header.php';
?>
<div class="page-header">
    <div><h1>Edit Course</h1><p><?= e($course['title']) ?></p></div>
    <div class="page-actions">
        <a class="btn btn-secondary btn-sm" href="<?= e(url('teacher/sections.php?course_id=' . $courseId)) ?>">Sections</a>
        <a class="btn btn-secondary btn-sm" href="<?= e(url('teacher/lessons.php?course_id=' . $courseId)) ?>">Lessons</a>
    </div>
</div>

<div class="card">
    <form method="post" enctype="multipart/form-data" class="form-grid">
        <?= csrf_field() ?>
        <input type="hidden" name="course_id" value="<?= $courseId ?>">
        <div class="form-group"><label>Course Title</label><input class="form-control" type="text" name="title" value="<?= e($course['title']) ?>" required></div>
        <div class="form-group">
            <label>Category</label>
            <select class="form-control" name="category_id">
                <option value="">Uncategorized</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['id'] ?>"<?= (int) $course['category_id'] === (int) $cat['id'] ? ' selected' : '' ?>><?= e($cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Level</label>
            <select class="form-control" name="level">
                <?php foreach (['beginner', 'intermediate', 'advanced'] as $lv): ?>
                    <option value="<?= $lv ?>"<?= $course['level'] === $lv ? ' selected' : '' ?>><?= ucfirst($lv) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group"><label>Duration</label><input class="form-control" type="text" name="duration" value="<?= e($course['duration'] ?? '') ?>"></div>
        <div class="form-group">
            <label>Status</label>
            <select class="form-control" name="status">
                <?php foreach (['draft', 'published', 'archived'] as $st): ?>
                    <option value="<?= $st ?>"<?= $course['status'] === $st ? ' selected' : '' ?>><?= ucfirst($st) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group"><label>Replace Thumbnail</label><input class="form-control" type="file" name="thumbnail" accept="image/*"></div>
        <div class="form-group full"><label>Description</label><textarea class="form-control" name="description"><?= e($course['description'] ?? '') ?></textarea></div>
        <div class="form-group full"><label>Learning Objectives</label><textarea class="form-control" name="objectives"><?= e($course['objectives'] ?? '') ?></textarea></div>
        <div class="form-group full"><button type="submit" class="btn btn-primary">Save Changes</button></div>
    </form>
</div>
<?php require dirname(__DIR__) . '/assets/component/dashboard/footer.php'; ?>
