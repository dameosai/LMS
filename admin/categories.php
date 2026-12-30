<?php
declare(strict_types=1);

if (!defined('DAMEOS_PORTAL')) { define('DAMEOS_PORTAL', 'lms'); } $__liveRoot = '/home/sites/31a/f/ff536b85a5'; require_once (is_file($__liveRoot . '/.env') ? $__liveRoot : dirname(__DIR__, 2)) . '/components/db/config.php';
$user = require_role('admin');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create') {
        $name = trim((string) ($_POST['name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        if ($name === '') {
            flash('danger', 'Category name is required.');
        } else {
            $slug = unique_slug($pdo, 'lms_categories', $name);
            $pdo->prepare('INSERT INTO lms_categories (name, slug, description) VALUES (?, ?, ?)')->execute([$name, $slug, $description]);
            flash('success', 'Category added.');
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['category_id'] ?? 0);
        $pdo->prepare('DELETE FROM lms_categories WHERE id = ?')->execute([$id]);
        flash('success', 'Category deleted.');
    }
    redirect('admin/categories.php');
}

$categories = $pdo->query(
    'SELECT cat.*, (SELECT COUNT(*) FROM lms_courses c WHERE c.category_id = cat.id) AS course_count
     FROM lms_categories cat ORDER BY cat.name'
)->fetchAll();

$pageTitle = 'Categories';
$activeNav = 'categories';
require dirname(__DIR__) . '/assets/component/dashboard/header.php';
?>
<div class="page-header"><div><h1>Categories</h1><p>Organize courses into clear learning tracks.</p></div></div>

<div class="card">
    <h2 class="card-title" style="margin-bottom:14px">Add Category</h2>
    <form method="post" class="form-grid">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div class="form-group"><label>Name</label><input class="form-control" type="text" name="name" required></div>
        <div class="form-group"><label>Description</label><input class="form-control" type="text" name="description"></div>
        <div class="form-group full"><button type="submit" class="btn btn-primary">Add Category</button></div>
    </form>
</div>

<div class="card">
    <div class="card-header"><h2 class="card-title">All Categories</h2></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Name</th><th>Slug</th><th>Description</th><th>Courses</th><th class="text-right">Action</th></tr></thead>
            <tbody>
            <?php if ($categories === []): ?>
                <tr><td colspan="5" class="text-muted">No categories yet.</td></tr>
            <?php else: foreach ($categories as $cat): ?>
                <tr>
                    <td><strong><?= e($cat['name']) ?></strong></td>
                    <td><code><?= e($cat['slug']) ?></code></td>
                    <td><?= e($cat['description'] ?: '—') ?></td>
                    <td><?= (int) $cat['course_count'] ?></td>
                    <td class="text-right">
                        <form method="post" class="inline-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="category_id" value="<?= (int) $cat['id'] ?>">
                            <button class="btn btn-danger btn-sm" type="submit" data-confirm="Delete this category?">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require dirname(__DIR__) . '/assets/component/dashboard/footer.php'; ?>
