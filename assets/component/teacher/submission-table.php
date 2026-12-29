<?php
declare(strict_types=1);
/** @var array $submissions */
$submissions = $submissions ?? [];
?>
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Student</th>
                <th>Assignment</th>
                <th>Course</th>
                <th>Submitted</th>
                <th>Status</th>
                <th>Marks</th>
            </tr>
        </thead>
        <tbody>
        <?php if ($submissions === []): ?>
            <tr><td colspan="6" class="text-muted">No submissions yet.</td></tr>
        <?php else: foreach ($submissions as $sub): ?>
            <tr>
                <td><strong><?= e($sub['student_name']) ?></strong></td>
                <td><?= e($sub['assignment_title']) ?></td>
                <td><?= e($sub['course_title']) ?></td>
                <td><?= e(format_datetime($sub['submitted_at'] ?? null)) ?></td>
                <td><?= status_badge((string) $sub['status']) ?></td>
                <td><?= $sub['marks_obtained'] !== null ? e($sub['marks_obtained'] . ' / ' . $sub['max_marks']) : '—' ?></td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>
