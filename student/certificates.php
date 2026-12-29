<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/db/config.php';
$user = require_role('student');
$pdo = db();

$stmt = $pdo->prepare(
    'SELECT cert.*, c.title AS course_title
     FROM lms_certificates cert
     INNER JOIN lms_courses c ON c.id = cert.course_id
     WHERE cert.student_id = ?
     ORDER BY cert.issued_at DESC'
);
$stmt->execute([(string) $user['id']]);
$certificates = $stmt->fetchAll();
foreach ($certificates as &$cert) {
    $cert['student_name'] = (string) $user['name'];
}
unset($cert);

$pageTitle = 'Certificates';
$activeNav = 'certificates';
require dirname(__DIR__) . '/assets/component/dashboard/header.php';
?>
<div class="page-header"><div><h1>Certificates</h1><p>Download or print your earned completion certificates.</p></div></div>

<?php if ($certificates === []): ?>
    <div class="card empty-state"><h3>No certificates earned yet</h3><p>Complete your enrolled courses to earn DameosAI certificates.</p></div>
<?php else: ?>
    <div class="grid-2">
        <?php foreach ($certificates as $certificate) { require dirname(__DIR__) . '/assets/component/student/certificate-card.php'; } ?>
    </div>
<?php endif; ?>
<?php require dirname(__DIR__) . '/assets/component/dashboard/footer.php'; ?>
