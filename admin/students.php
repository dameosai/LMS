<?php
declare(strict_types=1);

if (!defined('DAMEOS_PORTAL')) { define('DAMEOS_PORTAL', 'lms'); } $__liveRoot = '/home/sites/31a/f/ff536b85a5'; require_once (is_file($__liveRoot . '/.env') ? $__liveRoot : dirname(__DIR__, 2)) . '/components/db/config.php';
$user = require_role('admin');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'sync_single') {
        $appId = (int) ($_POST['app_id'] ?? 0);
        if ($appId > 0) {
            $aStmt = lms_db()->prepare(
                'SELECT a.*, p.title AS program_title, p.description AS program_description, p.duration AS program_duration, p.image AS program_image
                 FROM learning_applications a
                 LEFT JOIN learning_programs p ON p.id = a.program_id
                 WHERE a.id = ? AND a.status = "accepted" LIMIT 1'
            );
            $aStmt->execute([$appId]);
            $app = $aStmt->fetch();
            if ($app) {
                $res = sync_learning_application_to_lms($app, !empty($_POST['send_email']));
                flash(!empty($res['ok']) ? 'success' : 'danger', !empty($res['ok']) ? 'Student synced from DameosAI Learning with role=student, platform=lms, and enrolled in applied course.' : (string) ($res['error'] ?? 'Sync failed.'));
            }
        }
    } elseif ($action === 'sync_learning_all') {
        $apps = fetch_dai_learning_applications('accepted');
        $synced = 0;
        foreach ($apps as $app) {
            $res = sync_learning_application_to_lms($app, !empty($_POST['send_email']));
            if (!empty($res['ok'])) {
                $synced++;
            }
        }
        flash('success', "Synced {$synced} approved student(s) from DameosAI Learning portal (role=student, platform=lms).");
    } elseif ($action === 'toggle_status') {
        $uid = trim((string) ($_POST['user_id'] ?? ''));
        if ($uid !== '') {
            auth_db()->prepare('UPDATE users SET status = IF(status = "active", "inactive", "active") WHERE id = ? AND role <> "admin"')
                ->execute([$uid]);
            flash('success', 'Student status updated.');
        }
    } elseif ($action === 'enroll') {
        $studentId = trim((string) ($_POST['student_id'] ?? ''));
        $courseId = (int) ($_POST['course_id'] ?? 0);
        if ($studentId !== '' && $courseId > 0) {
            $pdo->prepare('INSERT IGNORE INTO lms_enrollments (course_id, student_id) VALUES (?, ?)')->execute([$courseId, $studentId]);
            notify($pdo, $studentId, 'Course Enrollment', 'You have been enrolled in a new course.', 'success', 'student/my-courses');
            flash('success', 'Student enrolled in course.');
        }
    } elseif ($action === 'delete') {
        $uid = trim((string) ($_POST['user_id'] ?? ''));
        if ($uid !== '') {
            $pdo->prepare('DELETE FROM lms_enrollments WHERE student_id = ?')->execute([$uid]);
            $pdo->prepare('DELETE FROM lms_user_roles WHERE user_id = ? AND lms_role = "student"')->execute([$uid]);
            flash('success', 'Student removed from LMS.');
        }
    }
    redirect('admin/students');
}

// Fetch approved learning applications directly from DameosAI DB
$approvedApps = fetch_dai_learning_applications('accepted');

// Fetch synced students from DameosAI users (role=student, platform=lms)
$search = trim((string) ($_GET['q'] ?? ''));
$sql = "SELECT id, name, email, phone, status, role, platform, created_at FROM users WHERE role = 'student' AND platform = 'lms'";
$params = [];
if ($search !== '') {
    $sql .= ' AND (name LIKE ? OR email LIKE ?)';
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}
$sql .= ' ORDER BY created_at DESC';
$stmt = auth_db()->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();

// Map existing users by email to mark synced status on learning_applications table
$existingByEmail = [];
foreach ($students as $st) {
    $existingByEmail[strtolower((string) $st['email'])] = $st;
}

$enrollCounts = [];
foreach ($pdo->query('SELECT student_id, COUNT(*) AS cnt FROM lms_enrollments GROUP BY student_id')->fetchAll() as $row) {
    $enrollCounts[(string) $row['student_id']] = (int) $row['cnt'];
}
foreach ($students as &$st) {
    $st['enrollment_count'] = $enrollCounts[(string) $st['id']] ?? 0;
}
unset($st);

$allCourses = $pdo->query('SELECT id, title FROM lms_courses ORDER BY title')->fetchAll();

$pageTitle = 'Students';
$activeNav = 'students';
require dirname(__DIR__) . '/assets/component/dashboard/header.php';
?>
<div class="page-header">
    <div>
        <h1>Students</h1>
        <p>Students come directly from DameosAI Learning Applications (<code>role = student</code>, <code>platform = lms</code>, bcrypt password, auto-enrolled in their applied course).</p>
    </div>
    <?php if ($approvedApps !== []): ?>
    <form method="post" class="inline-form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="sync_learning_all">
        <button type="submit" class="btn btn-primary btn-sm">Sync All Approved (<?= count($approvedApps) ?>)</button>
    </form>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Approved DameosAI Learning Applications (<?= count($approvedApps) ?>)</h2>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Student</th>
                    <th>LMS Email</th>
                    <th>Applied Course</th>
                    <th>Role / Platform</th>
                    <th>LMS Status</th>
                    <th class="text-right">Action</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($approvedApps === []): ?>
                <tr><td colspan="6" class="text-muted">No accepted learning applications found in DameosAI database.</td></tr>
            <?php else: foreach ($approvedApps as $app):
                $appEmail = strtolower(trim((string) ($app['lms_email'] ?: $app['email'])));
                $isSynced = isset($existingByEmail[$appEmail]);
            ?>
                <tr>
                    <td><strong><?= e($app['name'] ?: trim(($app['first_name'] ?? '') . ' ' . ($app['last_name'] ?? ''))) ?></strong><div class="text-muted" style="font-size:12px"><?= e($app['mobile'] ?? '') ?></div></td>
                    <td><?= e($appEmail) ?></td>
                    <td><?= e($app['program_title'] ?? '—') ?></td>
                    <td><span class="badge badge-info">student</span> <span class="badge badge-neutral">lms</span></td>
                    <td><?= $isSynced ? status_badge('active') : '<span class="badge badge-warning">Not Synced</span>' ?></td>
                    <td class="text-right">
                        <form method="post" class="inline-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="sync_single">
                            <input type="hidden" name="app_id" value="<?= (int) $app['id'] ?>">
                            <button type="submit" class="btn btn-secondary btn-sm"><?= $isSynced ? 'Re-sync' : 'Sync to LMS' ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <h2 class="card-title" style="margin-bottom:14px">Manual Course Enrollment</h2>
    <form method="post" class="form-grid">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="enroll">
        <div class="form-group">
            <label>Student</label>
            <select class="form-control" name="student_id" required>
                <option value="">Select synced student</option>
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
        <div class="form-group full"><button type="submit" class="btn btn-secondary btn-sm">Enroll Student</button></div>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Active LMS Students (<?= count($students) ?>)</h2>
        <form method="get" class="filter-bar mb-0">
            <input class="form-control" type="search" name="q" value="<?= e($search) ?>" placeholder="Search students...">
            <button class="btn btn-secondary btn-sm" type="submit">Search</button>
        </form>
    </div>
    <?php require dirname(__DIR__) . '/assets/component/admin/student-table.php'; ?>
</div>
<?php require dirname(__DIR__) . '/assets/component/dashboard/footer.php'; ?>
