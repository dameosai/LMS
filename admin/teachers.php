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
                $parts = preg_split('/\s+/', $name, 2) ?: [$name];
                $uid = generate_user_id(dai_db());
                dai_db()->prepare(
                    'INSERT INTO users (id, name, first_name, last_name, email, phone, password, role, status) VALUES (?, ?, ?, ?, ?, ?, ?, "user", "active")'
                )->execute([$uid, $name, $parts[0], $parts[1] ?? '', $email, $phone !== '' ? $phone : null, hash_password_secure($password)]);
                $pdo->prepare('INSERT INTO lms_user_roles (user_id, lms_role) VALUES (?, "teacher")')->execute([$uid]);
                flash('success', 'Teacher account created.');
            } catch (PDOException $e) {
                flash('danger', 'Could not create teacher (email may already exist).');
            }
        }
    } elseif ($action === 'promote') {
        $uid = trim((string) ($_POST['user_id'] ?? ''));
        if ($uid !== '') {
            $pdo->prepare('INSERT INTO lms_user_roles (user_id, lms_role) VALUES (?, "teacher") ON DUPLICATE KEY UPDATE lms_role = "teacher"')
                ->execute([$uid]);
            flash('success', 'Existing DameosAI user assigned Teacher role in LMS.');
        }
    } elseif ($action === 'toggle_status') {
        $uid = trim((string) ($_POST['user_id'] ?? ''));
        if ($uid !== '') {
            dai_db()->prepare('UPDATE users SET status = IF(status = "active", "inactive", "active") WHERE id = ? AND role <> "admin"')
                ->execute([$uid]);
            flash('success', 'Teacher status updated.');
        }
    } elseif ($action === 'delete') {
        $uid = trim((string) ($_POST['user_id'] ?? ''));
        if ($uid !== '') {
            $pdo->prepare('DELETE FROM lms_user_roles WHERE user_id = ? AND lms_role = "teacher"')->execute([$uid]);
            flash('success', 'Teacher role removed from LMS.');
        }
    }
    redirect('admin/teachers.php');
}

$search = trim((string) ($_GET['q'] ?? ''));
$lmsRoles = fetch_lms_roles_map();
$teacherIds = array_keys(array_filter($lmsRoles, static fn(array $r): bool => ($r['lms_role'] ?? '') === 'teacher'));
$teacherMap = fetch_users_map($teacherIds);

$courseCounts = [];
foreach ($pdo->query('SELECT teacher_id, COUNT(*) AS cnt FROM lms_courses GROUP BY teacher_id')->fetchAll() as $row) {
    $courseCounts[(string) $row['teacher_id']] = (int) $row['cnt'];
}

$teachers = [];
foreach ($teacherMap as $t) {
    if ($search !== '' && stripos((string) $t['name'], $search) === false && stripos((string) $t['email'], $search) === false) {
        continue;
    }
    $t['course_count'] = $courseCounts[(string) $t['id']] ?? 0;
    $teachers[] = $t;
}

$allNonAdmin = dai_db()->query("SELECT id, name, email FROM users WHERE role <> 'admin' ORDER BY name LIMIT 100")->fetchAll();
$promotableUsers = array_values(array_filter(
    $allNonAdmin,
    static fn(array $u): bool => ($lmsRoles[(string) $u['id']]['lms_role'] ?? 'student') !== 'teacher'
));

$pageTitle = 'Teachers';
$activeNav = 'teachers';
require dirname(__DIR__) . '/assets/component/dashboard/header.php';
?>
<div class="page-header">
    <div><h1>Teachers</h1><p>Create new instructors or assign the Teacher role to existing DameosAI users.</p></div>
</div>

<div class="grid-2">
    <div class="card">
        <h2 class="card-title" style="margin-bottom:14px">Add New Teacher</h2>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create">
            <div class="form-group"><label>Full Name</label><input class="form-control" type="text" name="name" required></div>
            <div class="form-group"><label>Email</label><input class="form-control" type="email" name="email" required></div>
            <div class="form-group"><label>Phone</label><input class="form-control" type="text" name="phone"></div>
            <div class="form-group"><label>Temporary Password</label><input class="form-control" type="password" name="password" minlength="8" required></div>
            <button type="submit" class="btn btn-primary">Create Teacher</button>
        </form>
    </div>

    <div class="card">
        <h2 class="card-title" style="margin-bottom:14px">Assign Existing User as Teacher</h2>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="promote">
            <div class="form-group">
                <label>DameosAI User</label>
                <select class="form-control" name="user_id" required>
                    <option value="">Select user</option>
                    <?php foreach ($promotableUsers as $pu): ?>
                        <option value="<?= e((string) $pu['id']) ?>"><?= e($pu['name'] . ' (' . $pu['email'] . ')') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-secondary">Assign Teacher Role</button>
        </form>
    </div>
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
