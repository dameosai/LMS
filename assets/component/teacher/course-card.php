<?php
declare(strict_types=1);
/** @var array $course */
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
            <span><?= e($course['category_name'] ?? 'General') ?></span>
            <?= status_badge((string) $course['status']) ?>
        </div>
        <h3 class="course-title"><?= e($course['title']) ?></h3>
        <div class="course-meta">
            <span><?= (int) ($course['student_count'] ?? 0) ?> students</span>
            <span><?= (int) ($course['lesson_count'] ?? 0) ?> lessons</span>
        </div>
        <div class="course-actions">
            <a class="btn btn-primary btn-sm" href="<?= e(url('teacher/edit-course.php?id=' . (int) $course['id'])) ?>">Edit</a>
            <a class="btn btn-secondary btn-sm" href="<?= e(url('teacher/sections.php?course_id=' . (int) $course['id'])) ?>">Content</a>
            <a class="btn btn-secondary btn-sm" href="<?= e(url('teacher/lessons.php?course_id=' . (int) $course['id'])) ?>">Lessons</a>
        </div>
    </div>
</div>
