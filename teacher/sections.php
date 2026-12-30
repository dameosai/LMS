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
    $courseId = (int) ($_POST['course_id'] ?? 0);

    $own = $pdo->prepare('SELECT id FROM lms_courses WHERE id = ? AND teacher_id = ?');
    $own->execute([$courseId, $tid]);
    if ($own->fetchColumn()) {
        if ($action === 'create') {
            $title = trim((string) ($_POST['title'] ?? ''));
            $description = trim((string) ($_POST['description'] ?? ''));
            $order = (int) ($_POST['sort_order'] ?? 0);
            if ($title !== '') {
                $pdo->prepare('INSERT INTO lms_course_sections (course_id, title, description, sort_order) VALUES (?, ?, ?, ?)')
                    ->execute([$courseId, $title, $description, $order]);
                flash('success', 'Section added.');
            }
        } elseif ($action === 'delete') {
            $sid = (int) ($_POST['section_id'] ?? 0);
            $pdo->prepare('DELETE FROM lms_course_sections WHERE id = ? AND course_id = ?')->execute([$sid, $courseId]);
            flash('success', 'Section removed.');
        }
    }
    redirect('teacher/sections.php?course_id=' . $courseId);
}

$sections = [];
if ($selectedCourseId > 0) {
    $sStmt = $pdo->prepare(
        'SELECT s.*, (SELECT COUNT(*) FROM lms_lessons l WHERE l.section_id = s.id) AS lesson_count
         FROM lms_course_sections s
         INNER JOIN lms_courses c ON c.id = s.course_id
         WHERE s.course_id = ? AND c.teacher_id = ?
         ORDER BY s.sort_order, s.id'
    );
    $sStmt->execute([$selectedCourseId, $tid]);
    $sections = $sStmt->fetchAll();
}

$pageTitle = 'Course Sections';
$activeNav = 'sections';
require dirname(__DIR__) . '/assets/component/dashboard/header.php';
?>
<div class="page-header">
    <div><h1>Course Sections</h1><p>Organize course modules and ordering.</p></div>
    <form method="get" class="filter-bar mb-0">
        <select class="form-control" name="course_id" onchange="this.form.submit()">
            <?php foreach ($courses as $c): ?>
                <option value="<?= (int) $c['id'] ?>"<?= $selectedCourseId === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['title']) ?></option>
            <?php endforeach; ?>
        </select>
    </form>
</div>

<?php if ($courses === []): ?>
    <div class="card empty-state"><h3>Create a course first</h3><p>You need at least one course before adding sections.</p></div>
<?php else: ?>
<div class="card">
    <h2 class="card-title" style="margin-bottom:14px">Add Section</h2>
    <form method="post" class="form-grid">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <input type="hidden" name="course_id" value="<?= $selectedCourseId ?>">
        <div class="form-group"><label>Section Title</label><input class="form-control" type="text" name="title" required></div>
        <div class="form-group"><label>Sort Order</label><input class="form-control" type="number" name="sort_order" value="<?= count($sections) + 1 ?>"></div>
        <div class="form-group full"><label>Description</label><textarea class="form-control" name="description"></textarea></div>
        <div class="form-group full"><button type="submit" class="btn btn-primary">Add Section</button></div>
    </form>
</div>

<div class="card">
    <div class="card-header"><h2 class="card-title">Sections (<?= count($sections) ?>)</h2></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Order</th><th>Title</th><th>Lessons</th><th class="text-right">Action</th></tr></thead>
            <tbody>
            <?php if ($sections === []): ?>
                <tr><td colspan="4" class="text-muted">No sections added yet.</td></tr>
            <?php else: foreach ($sections as $s): ?>
                <tr>
                    <td><?= (int) $s['sort_order'] ?></td>
                    <td><strong><?= e($s['title']) ?></strong><div class="text-muted" style="font-size:12px"><?= e($s['description'] ?? '') ?></div></td>
                    <td><?= (int) $s['lesson_count'] ?></td>
                    <td class="text-right">
                        <a class="btn btn-secondary btn-sm" href="<?= e(url('teacher/lessons.php?course_id=' . $selectedCourseId)) ?>">Lessons</a>
                        <form method="post" class="inline-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="course_id" value="<?= $selectedCourseId ?>">
                            <input type="hidden" name="section_id" value="<?= (int) $s['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm" data-confirm="Delete this section and its lessons?">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>
<?php require dirname(__DIR__) . '/assets/component/dashboard/footer.php'; ?>
