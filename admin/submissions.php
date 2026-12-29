<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/db/config.php';
$user = require_role('admin');
$pdo = db();

$submissions = $pdo->query(
    'SELECT s.*, a.title AS assignment_title, a.max_marks, c.title AS course_title
     FROM lms_assignment_submissions s
     INNER JOIN lms_assignments a ON a.id = s.assignment_id
     INNER JOIN lms_courses c ON c.id = a.course_id
     ORDER BY s.submitted_at DESC'
)->fetchAll();
$uMap = fetch_users_map(array_column($submissions, 'student_id'));
foreach ($submissions as &$sub) {
    $sub['student_name'] = $uMap[(string) $sub['student_id']]['name'] ?? 'Unknown';
}
unset($sub);

$pageTitle = 'Submissions';
$activeNav = 'submissions';
require dirname(__DIR__) . '/assets/component/dashboard/header.php';
?>
<div class="page-header"><div><h1>Submissions</h1><p>Review all student assignment submissions.</p></div></div>
<div class="card">
    <?php require dirname(__DIR__) . '/assets/component/teacher/submission-table.php'; ?>
</div>
<?php require dirname(__DIR__) . '/assets/component/dashboard/footer.php'; ?>
