<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/db/config.php';
$user = require_role('admin');
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'issue') {
        $studentId = trim((string) ($_POST['student_id'] ?? ''));
        $courseId = (int) ($_POST['course_id'] ?? 0);
        if ($studentId !== '' && $courseId > 0) {
            $code = 'DAM-' . strtoupper(bin2hex(random_bytes(4))) . '-' . date('Y');
            try {
                $pdo->prepare(
                    'INSERT INTO lms_certificates (certificate_code, student_id, course_id, issued_by) VALUES (?, ?, ?, ?)'
                )->execute([$code, $studentId, $courseId, (string) $user['id']]);
                notify($pdo, $studentId, 'Certificate Issued', 'Your completion certificate is now available.', 'success', 'student/certificates.php');
                flash('success', 'Certificate issued.');
            } catch (PDOException $e) {
                flash('warning', 'A certificate has already been issued for this student and course.');
            }
        }
    } elseif ($action === 'delete') {
        $pdo->prepare('DELETE FROM lms_certificates WHERE id = ?')->execute([(int) ($_POST['certificate_id'] ?? 0)]);
        flash('success', 'Certificate revoked.');
    }
    redirect('admin/certificates.php');
}

$students = $pdo->query("SELECT u.id, u.name, u.email FROM users u LEFT JOIN lms_user_roles r ON r.user_id = u.id WHERE u.role <> 'admin' AND COALESCE(r.lms_role, 'student') = 'student' ORDER BY u.name")->fetchAll();
$courses = $pdo->query('SELECT id, title FROM lms_courses ORDER BY title')->fetchAll();
$certificates = $pdo->query(
    'SELECT cert.*, u.name AS student_name, c.title AS course_title
     FROM lms_certificates cert
     INNER JOIN users u ON u.id = cert.student_id
     INNER JOIN lms_courses c ON c.id = cert.course_id
     ORDER BY cert.issued_at DESC'
)->fetchAll();

$pageTitle = 'Certificates';
$activeNav = 'certificates';
require dirname(__DIR__) . '/assets/component/dashboard/header.php';
?>
<div class="page-header"><div><h1>Certificates</h1><p>Issue and manage course completion certificates.</p></div></div>

<div class="card">
    <h2 class="card-title" style="margin-bottom:14px">Issue Certificate</h2>
    <form method="post" class="form-grid">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="issue">
        <div class="form-group">
            <label>Student</label>
            <select class="form-control" name="student_id" required>
                <option value="">Select student</option>
                <?php foreach ($students as $s): ?><option value="<?= e((string) $s['id']) ?>"><?= e($s['name'] . ' (' . $s['email'] . ')') ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Course</label>
            <select class="form-control" name="course_id" required>
                <option value="">Select course</option>
                <?php foreach ($courses as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['title']) ?></option><?php endforeach; ?>
            </select>
        </div>
        <div class="form-group full"><button type="submit" class="btn btn-primary">Issue Certificate</button></div>
    </form>
</div>

<div class="card">
    <div class="card-header"><h2 class="card-title">Issued Certificates (<?= count($certificates) ?>)</h2></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Certificate ID</th><th>Student</th><th>Course</th><th>Issued</th><th class="text-right">Action</th></tr></thead>
            <tbody>
            <?php if ($certificates === []): ?>
                <tr><td colspan="5" class="text-muted">No certificates issued yet.</td></tr>
            <?php else: foreach ($certificates as $cert): ?>
                <tr>
                    <td><code><?= e($cert['certificate_code']) ?></code></td>
                    <td><strong><?= e($cert['student_name']) ?></strong></td>
                    <td><?= e($cert['course_title']) ?></td>
                    <td><?= e(format_date($cert['issued_at'])) ?></td>
                    <td class="text-right">
                        <form method="post" class="inline-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="certificate_id" value="<?= (int) $cert['id'] ?>">
                            <button class="btn btn-danger btn-sm" type="submit" data-confirm="Revoke this certificate?">Revoke</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require dirname(__DIR__) . '/assets/component/dashboard/footer.php'; ?>
