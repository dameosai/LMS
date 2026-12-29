<?php
declare(strict_types=1);
/** @var array $teachers */
/** @var bool $showActions */
$teachers = $teachers ?? [];
$showActions = $showActions ?? true;
?>
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Role / Platform</th>
                <th>Courses</th>
                <th>Status</th>
                <th>Joined</th>
                <?php if ($showActions): ?><th class="text-right">Actions</th><?php endif; ?>
            </tr>
        </thead>
        <tbody>
        <?php if ($teachers === []): ?>
            <tr><td colspan="<?= $showActions ? 7 : 6 ?>" class="text-muted">No teachers found.</td></tr>
        <?php else: foreach ($teachers as $t): ?>
            <tr>
                <td><strong><?= e($t['name']) ?></strong></td>
                <td><?= e($t['email']) ?></td>
                <td><span class="badge badge-info"><?= e((string) ($t['role'] ?? 'teacher')) ?></span> <span class="badge badge-neutral"><?= e((string) ($t['platform'] ?? 'lms')) ?></span></td>
                <td><?= (int) ($t['course_count'] ?? 0) ?></td>
                <td><?= status_badge((string) $t['status']) ?></td>
                <td><?= e(format_date($t['created_at'] ?? null)) ?></td>
                <?php if ($showActions): ?>
                <td class="text-right">
                    <form method="post" class="inline-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="toggle_status">
                        <input type="hidden" name="user_id" value="<?= e((string) $t['id']) ?>">
                        <button class="btn btn-secondary btn-sm" type="submit"><?= $t['status'] === 'active' ? 'Deactivate' : 'Activate' ?></button>
                    </form>
                    <form method="post" class="inline-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="user_id" value="<?= e((string) $t['id']) ?>">
                        <button class="btn btn-danger btn-sm" type="submit" data-confirm="Delete this teacher account and their courses?">Delete</button>
                    </form>
                </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
</div>
