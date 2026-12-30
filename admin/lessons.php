<?php
declare(strict_types=1);

if (!defined('DAMEOS_PORTAL')) { define('DAMEOS_PORTAL', 'lms'); } $__liveRoot = '/home/sites/31a/f/ff536b85a5'; require_once (is_file($__liveRoot . '/.env') ? $__liveRoot : dirname(__DIR__, 2)) . '/components/db/config.php';
$user = require_role('admin');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    require_csrf();
    $pdo->prepare('DELETE FROM lms_lessons WHERE id = ?')->execute([(int) ($_POST['lesson_id'] ?? 0)]);
    flash('success', 'Lesson removed.');
    redirect('admin/lessons.php');
}

$lessons = $pdo->query(
    'SELECT l.*, c.title AS course_title, s.title AS section_title
     FROM lms_lessons l
     INNER JOIN lms_courses c ON c.id = l.course_id
     INNER JOIN lms_course_sections s ON s.id = l.section_id
     ORDER BY c.title, s.sort_order, l.sort_order'
)->fetchAll();

$pageTitle = 'Lessons';
$activeNav = 'lessons';
require dirname(__DIR__) . '/assets/component/dashboard/header.php';
?>
<div class="page-header"><div><h1>Lessons</h1><p>Overview of all course lessons across the platform.</p></div></div>
<div class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Lesson</th><th>Course</th><th>Section</th><th>Type</th><th>Duration</th><th class="text-right">Action</th></tr></thead>
            <tbody>
            <?php if ($lessons === []): ?>
                <tr><td colspan="6" class="text-muted">No lessons found.</td></tr>
            <?php else: foreach ($lessons as $l): ?>
                <tr>
                    <td><strong><?= e($l['title']) ?></strong></td>
                    <td><?= e($l['course_title']) ?></td>
                    <td><?= e($l['section_title']) ?></td>
                    <td><?= e(ucfirst((string) $l['content_type'])) ?></td>
                    <td><?= e($l['duration'] ?: '—') ?></td>
                    <td class="text-right">
                        <form method="post" class="inline-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="lesson_id" value="<?= (int) $l['id'] ?>">
                            <button class="btn btn-danger btn-sm" type="submit" data-confirm="Delete this lesson?">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require dirname(__DIR__) . '/assets/component/dashboard/footer.php'; ?>
