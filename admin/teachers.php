<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/db/config.php';
$user = require_role('admin');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create') {
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $phone = trim((string) ($_POST['phone'] ?? ''));

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            flash('danger', 'Name, valid email, and password (min 8 chars) are required.');
        } else {
            try {
                $pdo->prepare(
                    'INSERT INTO users (name, email, password_hash, role, phone, status, email_verified_at) VALUES (?, ?, ?, "teacher", ?, "active", NOW())'
                )->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $phone !== '' ? $phone : null]);
                flash('success', 'Teacher account created.');
            } catch (PDOException $e) {
                flash('danger', 'Could not create teacher (email may already exist).');
            }
        }
    } elseif ($action === 'toggle_status') {
        $uid = (int) ($_POST['user_id'] ?? 0);
        $pdo->prepare('UPDATE users SET status = IF(status = "active", "inactive", "active") WHERE id = ? AND role = "teacher"')
            ->execute([$uid]);
        flash('success', 'Teacher status updated.');
    } elseif ($action === 'delete') {
        $uid = (int) ($_POST['user_id'] ?? 0);
        $pdo->prepare('DELETE FROM users WHERE id = ? AND role = "teacher"')->execute([$uid]);
        flash('success', 'Teacher account deleted.');
    }
    redirect('admin/teachers.php');
}

$search = trim((string) ($_GET['q'] ?? ''));
$sql = 'SELECT u.*, (SELECT COUNT(*) FROM courses c WHERE c.teacher_id = u.id) AS course_count
        FROM users u WHERE u.role = "teacher"';
$params = [];
if ($search !== '') {
    $sql .= ' AND (u.name LIKE ? OR u.email LIKE ?)';
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}
$sql .= ' ORDER BY u.created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$teachers = $stmt->fetchAll();

$pageTitle = 'Teachers';
$activeNav = 'teachers';
require dirname(__DIR__) . '/assets/component/dashboard/header.php';
?>
<div class="page-header">
    <div><h1>Teachers</h1><p>Create and manage instructor accounts.</p></div>
</div>

<div class="card">
    <h2 class="card-title" style="margin-bottom:14px">Add Teacher</h2>
    <form method="post" class="form-grid">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div class="form-group"><label>Full Name</label><input class="form-control" type="text" name="name" required></div>
        <div class="form-group"><label>Email</label><input class="form-control" type="email" name="email" required></div>
        <div class="form-group"><label>Phone</label><input class="form-control" type="text" name="phone"></div>
        <div class="form-group"><label>Temporary Password</label><input class="form-control" type="password" name="password" minlength="8" required></div>
        <div class="form-group full"><button type="submit" class="btn btn-primary">Create Teacher</button></div>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">All Teachers (<?= count($teachers) ?>)</h2>
        <form method="get" class="filter-bar mb-0">
            <input class="form-control" type="search" name="q" value="<?= e($search) ?>" placeholder="Search teachers...">
            <button class="btn btn-secondary btn-sm" type="submit">Search</button>
        </form>
    </div>
    <?php require dirname(__DIR__) . '/assets/component/admin/teacher-table.php'; ?>
</div>
<?php require dirname(__DIR__) . '/assets/component/dashboard/footer.php'; ?>
