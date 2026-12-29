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
                $pdo->prepare('INSERT INTO lms_user_roles (user_id, lms_role) VALUES (?, "student")')->execute([$uid]);
                flash('success', 'Student account created in shared DameosAI users table.');
            } catch (PDOException $e) {
                flash('danger', 'Could not create student (email may already exist).');
            }
        }
    } elseif ($action === 'toggle_status') {
        $uid = trim((string) ($_POST['user_id'] ?? ''));
        if ($uid !== '') {
            dai_db()->prepare('UPDATE users SET status = IF(status = "active", "inactive", "active") WHERE id = ? AND role <> "admin"')
                ->execute([$uid]);
            flash('success', 'Student status updated.');
        }
    } elseif ($action === 'enroll') {
        $studentId = trim((string) ($_POST['student_id'] ?? ''));
        $courseId = (int) ($_POST['course_id'] ?? 0);
        if ($studentId !== '' && $courseId > 0) {
            $pdo->prepare('INSERT IGNORE INTO lms_enrollments (course_id, student_id) VALUES (?, ?)')->execute([$courseId, $studentId]);
            notify($pdo, $studentId, 'Course Enrollment', 'You have been enrolled in a new course.', 'success', 'student/my-courses.php');
            flash('success', 'Student enrolled in course.');
        }
    } elseif ($action === 'sync_learning_all') {
        $apps = fetch_dai_learning_applications('accepted');
        $synced = 0;
        foreach ($apps as $app) {
            $res = sync_learning_application_to_lms($app, true);
            if (!empty($res['ok'])) {
                $synced++;
            }
        }
        flash('success', "Synced {$synced} approved student(s) from DameosAI Learning portal.");
    } elseif ($action === 'delete') {
        $uid = trim((string) ($_POST['user_id'] ?? ''));
        if ($uid !== '') {
            $pdo->prepare('DELETE FROM lms_enrollments WHERE student_id = ?')->execute([$uid]);
            $pdo->prepare('DELETE FROM lms_user_roles WHERE user_id = ? AND lms_role = "student"')->execute([$uid]);
            flash('success', 'Student removed from LMS.');
        }
    }
    redirect('admin/students.php');
}

$search = trim((string) ($_GET['q'] ?? ''));
$sql = "SELECT id, name, email, phone, status, role, created_at FROM users WHERE role <> 'admin'";
$params = [];
if ($search !== '') {
    $sql .= ' AND (name LIKE ? OR email LIKE ?)';
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}
$sql .= ' ORDER BY created_at DESC';
$stmt = dai_db()->prepare($sql);
$stmt->execute($params);
$allUsers = $stmt->fetchAll();

$lmsRoles = fetch_lms_roles_map();
$enrollCounts = [];
foreach ($pdo->query('SELECT student_id, COUNT(*) AS cnt FROM lms_enrollments GROUP BY student_id')->fetchAll() as $row) {
    $enrollCounts[(string) $row['student_id']] = (int) $row['cnt'];
}
$students = [];
foreach ($allUsers as $u) {
    if (($lmsRoles[(string) $u['id']]['lms_role'] ?? 'student') !== 'student') {
        continue;
    }
    $u['enrollment_count'] = $enrollCounts[(string) $u['id']] ?? 0;
    $students[] = $u;
}

$allCourses = $pdo->query('SELECT id, title FROM lms_courses ORDER BY title')->fetchAll();
$approvedApps = fetch_dai_learning_applications('accepted');

$pageTitle = 'Students';
$activeNav = 'students';
require dirname(__DIR__) . '/assets/component/dashboard/header.php';
?>
<div class="page-header">
    <div><h1>Students</h1><p>Create, manage, and enroll student accounts from shared DameosAI users.</p></div>
    <?php if ($approvedApps !== []): ?>
    <form method="post" class="inline-form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="sync_learning_all">
        <button type="submit" class="btn btn-primary btn-sm">Sync <?= count($approvedApps) ?> Approved from DameosAI Learning</button>
    </form>
    <?php endif; ?>
</div>

<div class="grid-2">
    <div class="card">
        <h2 class="card-title" style="margin-bottom:14px">Add Student</h2>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="create">
            <div class="form-group"><label>Full Name</label><input class="form-control" type="text" name="name" required></div>
            <div class="form-group"><label>Email</label><input class="form-control" type="email" name="email" required></div>
            <div class="form-group"><label>Phone</label><input class="form-control" type="text" name="phone"></div>
            <div class="form-group"><label>Temporary Password</label><input class="form-control" type="password" name="password" minlength="8" required></div>
            <button type="submit" class="btn btn-primary">Create Student</button>
        </form>
    </div>

    <div class="card">
        <h2 class="card-title" style="margin-bottom:14px">Enroll Student in Course</h2>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="enroll">
            <div class="form-group">
                <label>Student</label>
                <select class="form-control" name="student_id" required>
                    <option value="">Select student</option>
                    <?php foreach ($students as $s): ?>
                        <option value="<?= e((string) $s['id']) ?>"><?= e($s['name'] . ' (' . $s['email'] . ')') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Course</label>
                <select class="form-control" name="course_id" required>
                    <option value="">Select course</option>
                    <?php foreach ($allCourses as $c): ?>
                        <option value="<?= (int) $c['id'] ?>"><?= e($c['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-secondary">Enroll Student</button>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">All Students (<?= count($students) ?>)</h2>
        <form method="get" class="filter-bar mb-0">
            <input class="form-control" type="search" name="q" value="<?= e($search) ?>" placeholder="Search students...">
            <button class="btn btn-secondary btn-sm" type="submit">Search</button>
        </form>
    </div>
    <?php require dirname(__DIR__) . '/assets/component/admin/student-table.php'; ?>
</div>
<?php require dirname(__DIR__) . '/assets/component/dashboard/footer.php'; ?>
