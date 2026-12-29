<?php
declare(strict_types=1);
/** @var array $lessons */
$lessons = $lessons ?? [];
?>
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Order</th>
                <th>Lesson</th>
                <th>Section</th>
                <th>Type</th>
                <th>Duration</th>
                <th class="text-right">Action</th>
            </tr>
        </thead>
        <tbody>
        <?php if ($lessons === []): ?>
            <tr><td colspan="6" class="text-muted">No lessons added yet.</td></tr>
        <?php else: foreach ($lessons as $lesson): ?>
            <tr>
                <td><?= (int) $lesson['sort_order'] ?></td>
                <td><strong><?= e($lesson['title']) ?></strong></td>
                <td><?= e($lesson['section_title'] ?? '—') ?></td>
                <td><?= e(ucfirst((string) $lesson['content_type'])) ?></td>
                <td><?= e($lesson['duration'] ?: '—') ?></td>
                <td class="text-right">
                    <form method="post" class="inline-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete_lesson">
                        <input type="hidden" name="lesson_id" value="<?= (int) $lesson['id'] ?>">
                        <button type="submit" class="btn btn-danger btn-sm" data-confirm="Delete this lesson?">Delete</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>
