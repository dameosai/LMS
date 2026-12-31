<?php
declare(strict_types=1);

if (!defined('DAMEOS_PORTAL')) { define('DAMEOS_PORTAL', 'lms'); } $__liveRoot = '/home/sites/31a/f/ff536b85a5'; require_once (is_file($__liveRoot . '/.env') ? $__liveRoot : dirname(__DIR__, 2)) . '/components/db/config.php';
$user = require_role('admin');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create') {
        $title = trim((string) ($_POST['title'] ?? ''));
        $teacherId = trim((string) ($_POST['teacher_id'] ?? ''));
        $categoryId = (int) ($_POST['category_id'] ?? 0) ?: null;
        $level = in_array($_POST['level'] ?? '', ['beginner', 'intermediate', 'advanced'], true) ? $_POST['level'] : 'beginner';
        $status = in_array($_POST['status'] ?? '', ['draft', 'published', 'archived'], true) ? $_POST['status'] : 'draft';
        $duration = trim((string) ($_POST['duration'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));

        if ($title === '' || $teacherId === '') {
            flash('danger', 'Course title and teacher are required.');
        } else {
            $slug = unique_slug($pdo, 'lms_courses', $title);
            $pdo->prepare(
                'INSERT INTO lms_courses (category_id, teacher_id, title, slug, description, level, duration, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([$categoryId, $teacherId, $title, $slug, $description, $level, $duration ?: null, $status]);
            flash('success', 'Course created.');
        }
    } elseif ($action === 'status') {
        $courseId = (int) ($_POST['course_id'] ?? 0);
        $status = in_array($_POST['status'] ?? '', ['draft', 'published', 'archived'], true) ? $_POST['status'] : 'draft';
        $pdo->prepare('UPDATE lms_courses SET status = ? WHERE id = ?')->execute([$status, $courseId]);
        flash('success', 'Course status updated.');
    } elseif ($action === 'sync_programs') {
        $programs = fetch_dai_learning_programs();
        $added = 0;
        foreach ($programs as $prog) {
            $title = trim((string) ($prog['title'] ?? ''));
            if ($title === '') {
                continue;
            }
            $chk = $pdo->prepare('SELECT COUNT(*) FROM lms_courses WHERE title = ?');
            $chk->execute([$title]);
            if ((int) $chk->fetchColumn() > 0) {
                continue;
            }
            $slug = unique_slug($pdo, 'lms_courses', $title);
            $pdo->prepare(
                'INSERT INTO lms_courses (teacher_id, title, slug, description, duration, thumbnail, status)
                 VALUES (?, ?, ?, ?, ?, ?, "published")'
            )->execute([(string) $user['id'], $title, $slug, (string) ($prog['description'] ?? ''), (string) ($prog['duration'] ?? ''), $prog['image'] ?? null]);
            $added++;
        }
        flash('success', "Imported {$added} new course(s) from DameosAI Learning programs.");
    } elseif ($action === 'delete') {
        $courseId = (int) ($_POST['course_id'] ?? 0);
        $pdo->prepare('DELETE FROM lms_courses WHERE id = ?')->execute([$courseId]);
        flash('success', 'Course deleted.');
    }
    redirect('admin/courses.php');
}

$categories = $pdo->query('SELECT id, name FROM lms_categories ORDER BY name')->fetchAll();
$teachers = auth_db()->query("SELECT id, name FROM users WHERE role = 'teacher' AND platform = 'lms' AND status = 'active' ORDER BY name")->fetchAll();
$courses = $pdo->query(
    'SELECT c.*, cat.name AS category_name,
            (SELECT COUNT(*) FROM lms_enrollments e WHERE e.course_id = c.id) AS student_count
     FROM lms_courses c
     LEFT JOIN lms_categories cat ON cat.id = c.category_id
     ORDER BY c.created_at DESC'
)->fetchAll();
$cTeacherMap = fetch_users_map(array_column($courses, 'teacher_id'));
foreach ($courses as &$c) {
    $c['teacher_name'] = $cTeacherMap[(string) $c['teacher_id']]['name'] ?? '—';
}
unset($c);

$pageTitle = 'Courses';
$activeNav = 'courses';
require dirname(__DIR__) . '/assets/component/dashboard/header.php';
?>
<div class="page-header">
    <div><h1>Courses</h1><p>Create, publish, and oversee all LMS courses.</p></div>
    <form method="post" class="inline-form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="sync_programs">
        <button type="submit" class="btn btn-secondary btn-sm">Sync Programs from DameosAI</button>
    </form>
</div>

<div class="card">
    <h2 class="card-title" style="margin-bottom:14px">Create Course</h2>
    <form method="post" class="form-grid">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div class="form-group"><label>Title</label><input class="form-control" type="text" name="title" required></div>
        <div class="form-group">
            <label>Instructor</label>
            <select class="form-control" name="teacher_id" required>
                <option value="">Select teacher</option>
                <?php foreach ($teachers as $t): ?><option value="<?= e((string) $t['id']) ?>"><?= e($t['name']) ?></option><?php endforeach; ?>
            </select>
        </div>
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
        <div class="form-group"><label>Duration</label><input class="form-control" type="text" name="duration" placeholder="e.g. 6 weeks"></div>
        <div class="form-group">
            <label>Status</label>
            <select class="form-control" name="status">
                <option value="draft">Draft</option>
                <option value="published">Published</option>
            </select>
        </div>
        <div class="form-group full"><label>Description</label><textarea class="form-control" name="description"></textarea></div>
        <div class="form-group full"><button type="submit" class="btn btn-primary">Create Course</button></div>
    </form>
</div>

<div class="card">
    <div class="card-header"><h2 class="card-title">All Courses (<?= count($courses) ?>)</h2></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Course</th><th>Category</th><th>Teacher</th><th>Students</th><th>Status</th><th class="text-right">Actions</th></tr></thead>
            <tbody>
            <?php if ($courses === []): ?>
                <tr><td colspan="6" class="text-muted">No courses created yet.</td></tr>
            <?php else: foreach ($courses as $c): ?>
                <tr>
                    <td><strong><?= e($c['title']) ?></strong></td>
                    <td><?= e($c['category_name'] ?? 'Uncategorized') ?></td>
                    <td><?= e($c['teacher_name'] ?? '—') ?></td>
                    <td><?= (int) $c['student_count'] ?></td>
                    <td><?= status_badge((string) $c['status']) ?></td>
                    <td class="text-right">
                        <form method="post" class="inline-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="status">
                            <input type="hidden" name="course_id" value="<?= (int) $c['id'] ?>">
                            <input type="hidden" name="status" value="<?= $c['status'] === 'published' ? 'draft' : 'published' ?>">
                            <button class="btn btn-secondary btn-sm" type="submit"><?= $c['status'] === 'published' ? 'Unpublish' : 'Publish' ?></button>
                        </form>
                        <form method="post" class="inline-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="course_id" value="<?= (int) $c['id'] ?>">
                            <button class="btn btn-danger btn-sm" type="submit" data-confirm="Delete this course?">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require dirname(__DIR__) . '/assets/component/dashboard/footer.php'; ?>
