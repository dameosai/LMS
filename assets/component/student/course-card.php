<?php
declare(strict_types=1);
/** @var array $course */
$percent = (int) ($course['progress_percent'] ?? 0);
?>
<div class="course-card">
    <div class="course-thumb">
        <?php if (!empty($course['thumbnail'])): ?>
            <img src="<?= e(media_url((string) $course['thumbnail'])) ?>" alt="<?= e($course['title']) ?>">
        <?php else: ?>
            <?= e(initials((string) $course['title'])) ?>
        <?php endif; ?>
    </div>
    <div class="course-body">
        <div class="course-meta">
            <span><?= e($course['category_name'] ?? 'Course') ?></span>
            <span><?= e($course['teacher_name'] ?? '') ?></span>
        </div>
        <h3 class="course-title"><?= e($course['title']) ?></h3>
        <div>
            <div class="course-meta" style="margin-bottom:4px">
                <span>Progress</span>
                <strong><?= $percent ?>%</strong>
            </div>
            <div class="progress"><div class="progress-bar" style="width:<?= $percent ?>%"></div></div>
        </div>
        <div class="course-actions">
            <a class="btn btn-primary btn-sm" href="<?= e(url('student/learning.php?course_id=' . (int) $course['id'])) ?>">Continue Learning</a>
        </div>
    </div>
</div>
