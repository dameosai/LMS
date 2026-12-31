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
        $email = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');
        $phone = trim((string) ($_POST['phone'] ?? ''));

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
            flash('danger', 'Name, valid email, and password (min 8 chars) are required.');
        } else {
            try {
                $parts = preg_split('/\s+/', $name, 2) ?: [$name];
                $uid = generate_user_id(auth_db());
                auth_db()->prepare(
                    'INSERT INTO users (id, name, first_name, last_name, email, phone, password, role, platform, status) VALUES (?, ?, ?, ?, ?, ?, ?, "teacher", "lms", "active")'
                )->execute([$uid, $name, $parts[0], $parts[1] ?? '', $email, $phone !== '' ? $phone : null, hash_password_secure($password)]);
                $pdo->prepare(
                    'INSERT INTO lms_user_roles (user_id, lms_role, platform) VALUES (?, "teacher", "lms")
                     ON DUPLICATE KEY UPDATE lms_role = "teacher", platform = "lms"'
                )->execute([$uid]);
                lms_log('admin', 'Created LMS teacher account', ['teacher_id' => $uid, 'email' => $email]);
                flash('success', 'Teacher account created (role=teacher, platform=lms, bcrypt password).');
            } catch (PDOException $e) {
                flash('danger', 'Could not create teacher (email may already exist).');
            }
        }
    } elseif ($action === 'promote') {
        $uid = trim((string) ($_POST['user_id'] ?? ''));
        if ($uid !== '') {
            auth_db()->prepare('UPDATE users SET role = "teacher", platform = "lms" WHERE id = ? AND role <> "admin"')->execute([$uid]);
            $pdo->prepare(
                'INSERT INTO lms_user_roles (user_id, lms_role, platform) VALUES (?, "teacher", "lms")
                 ON DUPLICATE KEY UPDATE lms_role = "teacher", platform = "lms"'
            )->execute([$uid]);
            flash('success', 'User updated to role=teacher, platform=lms.');
        }
    } elseif ($action === 'toggle_status') {
        $uid = trim((string) ($_POST['user_id'] ?? ''));
        if ($uid !== '') {
            auth_db()->prepare('UPDATE users SET status = IF(status = "active", "inactive", "active") WHERE id = ? AND role <> "admin"')
                ->execute([$uid]);
            flash('success', 'Teacher status updated.');
        }
    } elseif ($action === 'delete') {
        $uid = trim((string) ($_POST['user_id'] ?? ''));
        if ($uid !== '') {
            $pdo->prepare('DELETE FROM lms_user_roles WHERE user_id = ? AND lms_role = "teacher"')->execute([$uid]);
            auth_db()->prepare('UPDATE users SET status = "inactive" WHERE id = ? AND role = "teacher" AND platform = "lms"')->execute([$uid]);
            flash('success', 'Teacher deactivated in LMS.');
        }
    }
    redirect('admin/teachers');
}

$search = trim((string) ($_GET['q'] ?? ''));
$sql = "SELECT id, name, email, phone, status, role, platform, created_at FROM users WHERE role = 'teacher' AND platform = 'lms'";
$params = [];
if ($search !== '') {
    $sql .= ' AND (name LIKE ? OR email LIKE ?)';
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}
$sql .= ' ORDER BY created_at DESC';
$stmt = auth_db()->prepare($sql);
$stmt->execute($params);
$teachers = $stmt->fetchAll();

$courseCounts = [];
foreach ($pdo->query('SELECT teacher_id, COUNT(*) AS cnt FROM lms_courses GROUP BY teacher_id')->fetchAll() as $row) {
    $courseCounts[(string) $row['teacher_id']] = (int) $row['cnt'];
}
foreach ($teachers as &$t) {
    $t['course_count'] = $courseCounts[(string) $t['id']] ?? 0;
}
unset($t);

$pageTitle = 'Teachers';
$activeNav = 'teachers';
require dirname(__DIR__) . '/assets/component/dashboard/header.php';
?>
<div class="page-header">
    <div><h1>Teachers</h1><p>Create and manage LMS-only instructor accounts (<code>role = teacher</code>, <code>platform = lms</code>).</p></div>
</div>

<div class="card">
    <h2 class="card-title" style="margin-bottom:14px">Add New Teacher</h2>
    <form method="post" class="form-grid">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div class="form-group"><label>Full Name</label><input class="form-control" type="text" name="name" required></div>
        <div class="form-group"><label>Email</label><input class="form-control" type="email" name="email" required></div>
        <div class="form-group"><label>Phone</label><input class="form-control" type="text" name="phone"></div>
        <div class="form-group"><label>Password (bcrypt encrypted)</label><input class="form-control" type="password" name="password" minlength="8" required></div>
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
