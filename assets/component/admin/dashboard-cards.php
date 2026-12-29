<?php
declare(strict_types=1);
/** @var array<int, array{label:string, value:int|string, hint?:string}> $cards */
$cards = $cards ?? [];
?>
<div class="stats-grid">
    <?php foreach ($cards as $card): ?>
        <div class="stat-card">
            <div class="stat-label"><?= e($card['label']) ?></div>
            <div class="stat-value"><?= e($card['value']) ?></div>
            <?php if (!empty($card['hint'])): ?>
                <div class="stat-hint"><?= e($card['hint']) ?></div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>
