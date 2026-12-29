<?php
declare(strict_types=1);
/** @var array $certificate */
?>
<div class="certificate-card">
    <div class="text-muted" style="text-transform:uppercase;letter-spacing:0.08em;font-size:12px;margin-bottom:8px">
        <?= e(APP_NAME) ?> · Certificate of Completion
    </div>
    <h2 style="margin-bottom:6px;color:var(--secondary)"><?= e($certificate['student_name']) ?></h2>
    <p class="text-muted" style="margin-bottom:10px">has successfully completed the course</p>
    <h3 style="color:var(--primary);margin-bottom:16px"><?= e($certificate['course_title']) ?></h3>
    <div class="certificate-code">
        ID: <?= e($certificate['certificate_code']) ?> · Issued <?= e(format_date($certificate['issued_at'] ?? null)) ?>
    </div>
    <div class="no-print" style="margin-top:16px">
        <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">Print / Save PDF</button>
    </div>
</div>
