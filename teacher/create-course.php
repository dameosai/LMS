<?php
declare(strict_types=1);

if (!defined('DAMEOS_PORTAL')) { define('DAMEOS_PORTAL', 'lms'); } $__liveRoot = '/home/sites/31a/f/ff536b85a5'; require_once (is_file($__liveRoot . '/.env') ? $__liveRoot : dirname(__DIR__, 2)) . '/components/db/config.php';
$user = require_role('teacher');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $title = trim((string) ($_POST['title'] ?? ''));
    $categoryId = (int) ($_POST['category_id'] ?? 0) ?: null;
    $level = in_array($_POST['level'] ?? '', ['beginner', 'intermediate', 'advanced'], true) ? $_POST['level'] : 'beginner';
    $duration = trim((string) ($_POST['duration'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $objectives = trim((string) ($_POST['objectives'] ?? ''));
    $status = ($_POST['submit_mode'] ?? 'draft') === 'publish' ? 'published' : 'draft';
    $thumbnail = null;

    if (isset($_FILES['thumbnail']) && ($_FILES['thumbnail']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        $up = handle_upload($_FILES['thumbnail'], 'course-thumbnails', ['jpg', 'jpeg', 'png', 'webp'], ['image/jpeg', 'image/png', 'image/webp'], 4194304);
        if (!$up['ok']) {
            flash('danger', (string) $up['error']);
            redirect('teacher/create-course.php');
        }
        $thumbnail = $up['path'];
    }

    if ($title === '') {
        flash('danger', 'Course title is required.');
    } else {
        $slug = unique_slug($pdo, 'lms_courses', $title);
        $pdo->prepare(
            'INSERT INTO lms_courses (category_id, teacher_id, title, slug, description, objectives, thumbnail, level, duration, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([$categoryId, (string) $user['id'], $title, $slug, $description, $objectives, $thumbnail, $level, $duration ?: null, $status]);
        $newId = (int) $pdo->lastInsertId();
        flash('success', $status === 'published' ? 'Course published!' : 'Course saved as draft.');
        redirect('teacher/edit-course.php?id=' . $newId);
    }
}

$categories = $pdo->query('SELECT id, name FROM lms_categories ORDER BY name')->fetchAll();

$pageTitle = 'Create Course';
$activeNav = 'create-course';
require dirname(__DIR__) . '/assets/component/dashboard/header.php';
?>
<div class="page-header"><div><h1>Create Course</h1><p>Fill in course details, save as draft, or publish immediately.</p></div></div>

<div class="card">
    <form method="post" enctype="multipart/form-data" class="form-grid">
        <?= csrf_field() ?>
        <div class="form-group"><label>Course Title</label><input class="form-control" type="text" name="title" required></div>
        <div class="form-group">
            <label>Category</label>
            <select class="form-control" name="category_id">
                <option value="">Uncategorized</option>
                <?php foreach ($categories as $cat): ?><option value="<?= (int) $cat['id'] ?>"><?= e($cat['name']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Level</label>
            <select class="form-control" name="level">
                <option value="beginner">Beginner</option>
                <option value="intermediate">Intermediate</option>
                <option value="advanced">Advanced</option>
            </select>
        </div>
        <div class="form-group"><label>Duration</label><input class="form-control" type="text" name="duration" placeholder="e.g. 8 weeks"></div>
        <div class="form-group full"><label>Thumbnail Image</label><input class="form-control" type="file" name="thumbnail" accept="image/*"></div>
        <div class="form-group full"><label>Description</label><textarea class="form-control" name="description"></textarea></div>
        <div class="form-group full"><label>Learning Objectives</label><textarea class="form-control" name="objectives" placeholder="One objective per line"></textarea></div>
        <div class="form-group full" style="display:flex;gap:10px;flex-wrap:wrap">
            <button type="submit" name="submit_mode" value="draft" class="btn btn-secondary">Save Draft</button>
            <button type="submit" name="submit_mode" value="publish" class="btn btn-primary">Publish Course</button>
        </div>
    </form>
</div>
<?php require dirname(__DIR__) . '/assets/component/dashboard/footer.php'; ?>
