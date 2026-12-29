<?php
declare(strict_types=1);
/** @var array $students */
/** @var bool $showActions */
$students = $students ?? [];
$showActions = $showActions ?? true;
?>
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Role / Platform</th>
                <th>Enrollments</th>
                <th>Status</th>
                <th>Joined</th>
                <?php if ($showActions): ?><th class="text-right">Actions</th><?php endif; ?>
            </tr>
        </thead>
        <tbody>
        <?php if ($students === []): ?>
            <tr><td colspan="<?= $showActions ? 7 : 6 ?>" class="text-muted">No students found.</td></tr>
        <?php else: foreach ($students as $s): ?>
            <tr>
                <td><strong><?= e($s['name']) ?></strong></td>
                <td><?= e($s['email']) ?></td>
                <td><span class="badge badge-info"><?= e((string) ($s['role'] ?? 'student')) ?></span> <span class="badge badge-neutral"><?= e((string) ($s['platform'] ?? 'lms')) ?></span></td>
                <td><?= (int) ($s['enrollment_count'] ?? 0) ?></td>
                <td><?= status_badge((string) $s['status']) ?></td>
                <td><?= e(format_date($s['created_at'] ?? null)) ?></td>
                <?php if ($showActions): ?>
                <td class="text-right">
                    <form method="post" class="inline-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="toggle_status">
                        <input type="hidden" name="user_id" value="<?= e((string) $s['id']) ?>">
                        <button class="btn btn-secondary btn-sm" type="submit"><?= $s['status'] === 'active' ? 'Deactivate' : 'Activate' ?></button>
                    </form>
                    <form method="post" class="inline-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="user_id" value="<?= e((string) $s['id']) ?>">
                        <button class="btn btn-danger btn-sm" type="submit" data-confirm="Delete this student account?">Delete</button>
                    </form>
                </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>
