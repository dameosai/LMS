<?php
declare(strict_types=1);
/** @var array $courses */
$courses = $courses ?? [];
?>
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Course</th>
                <th>Category</th>
                <th>Instructor</th>
                <th>Students</th>
                <th>Status</th>
                <th>Created</th>
            </tr>
        </thead>
        <tbody>
        <?php if ($courses === []): ?>
            <tr><td colspan="6" class="text-muted">No courses found.</td></tr>
        <?php else: foreach ($courses as $c): ?>
            <tr>
                <td><strong><?= e($c['title']) ?></strong><div class="text-muted" style="font-size:12px"><?= e(ucfirst((string) ($c['level'] ?? 'beginner'))) ?></div></td>
                <td><?= e($c['category_name'] ?? 'Uncategorized') ?></td>
                <td><?= e($c['teacher_name'] ?? '—') ?></td>
                <td><?= (int) ($c['student_count'] ?? 0) ?></td>
                <td><?= status_badge((string) $c['status']) ?></td>
                <td><?= e(format_date($c['created_at'] ?? null)) ?></td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>
