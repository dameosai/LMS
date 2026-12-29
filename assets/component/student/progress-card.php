<?php
declare(strict_types=1);
/** @var string $label */
/** @var int|string $value */
/** @var int|null $percent */
$label = $label ?? '';
$value = $value ?? 0;
$percent = $percent ?? null;
?>
<div class="stat-card">
    <div class="stat-label"><?= e($label) ?></div>
    <div class="stat-value"><?= e($value) ?></div>
    <?php if ($percent !== null): ?>
        <div class="progress" style="margin-top:10px"><div class="progress-bar" style="width:<?= max(0, min(100, (int) $percent)) ?>%"></div></div>
    <?php endif; ?>
</div>
