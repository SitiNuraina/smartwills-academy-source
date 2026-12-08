<?php
if (!isset($course) || !is_array($course)) return;

$courseId = (int) $course['id'];
$cover = match ($course['code'] ?? '') {
    'CSPS' => 'assets/image/csps-catalog-topic.jpg',
    'CSPS-I' => 'assets/image/csps-i-catalog-adviser.jpg',
    'CSPM' => 'assets/image/cspm-catalog-crop.jpg',
    'CSPM-I' => 'assets/image/cspm-i-catalog-overhead.jpg',
    'CLPA' => 'assets/image/clpa-catalog-topic.jpg',
    'HELP' => 'assets/image/help-catalog-topic.jpg',
    default => $course['cover'],
};
$isClpaProgramme = ($course['code'] ?? '') === 'CLPA';
$catalogCategory = ($course['code'] ?? '') === 'HELP' ? 'Certification' : $course['category'];
$details = courseDetails($course);
$states = $academyStates ?? null;
$state = $isClpaProgramme ? ['completed' => 0, 'passed' => false] : ($states !== null ? ($states[$courseId] ?? ['completed' => 0, 'passed' => false]) : academyState($courseId));
$enrolled = !$isClpaProgramme && ($states !== null ? isset($states[$courseId]) : academyEnrolled($courseId));
$freeTraining = courseIsFreeTraining($course);
$passed = !empty($state['passed']);
$enrollmentStatus = $passed ? 'Completed' : ($enrolled ? 'Enrolled' : 'Not enrolled');
$enrollmentStatusClass = $passed ? 'is-completed' : ($enrolled ? 'is-enrolled' : 'is-not-enrolled');
?>
<article class="card course-card catalog-card" <?= isset($catalogRegion) && $catalogRegion !== 'all' && $course['region'] !== $catalogRegion ? 'hidden' : '' ?> data-region="<?= escapeHtml($course['region']) ?>" data-category="<?= escapeHtml($catalogCategory) ?>" data-search="<?= escapeHtml($course['title'] . ' ' . $course['description'] . ' ' . implode(' ', array_column($course['trainers'], 'name'))) ?>">
    <div class="course-cover<?= ($course['code'] ?? '') === 'CSPS-I' ? ' course-cover-csps-i' : '' ?>">
        <?php if (hasImage($cover)): ?>
            <img src="<?= escapeHtml($cover) ?>" alt="<?= escapeHtml($course['title']) ?> cover" loading="lazy">
        <?php else: ?><span><?= escapeHtml($course['code']) ?></span><?php endif; ?>
    </div>
    <div class="card-body course-body">
        <h2><?= escapeHtml($course['title']) ?></h2>
        <?php if (($course['code'] ?? '') === 'CSPS'): ?><span class="course-required-label">Required for Singapore</span><?php endif; ?>
        <?php if (($course['code'] ?? '') === 'CSPM'): ?><span class="course-required-label">Required for Malaysia</span><?php endif; ?>
        <ul class="course-card-metadata"><li><?= $isClpaProgramme ? 'Four individual registrations' : ($freeTraining ? 'Free · ' : '') . escapeHtml($details['duration']) ?></li><li><?= $isClpaProgramme ? '4 courses' : count($details['modules']) . ' modules' ?></li></ul>
        <?php if ($passed && $course['category'] === 'Certification'): ?><p class="catalog-certificate-note">Certificate available</p><?php endif; ?>
    </div>
    <div class="course-price">
        <?php if ($isClpaProgramme): ?><span class="price-value">4 separately priced courses</span><?php elseif (!$freeTraining): ?><span class="price-value"><?= escapeHtml(courseDisplayPrice($course)) ?></span><?php endif; ?>
        <div class="catalog-card-actions">
            <span class="course-enrollment-status <?= $enrollmentStatusClass ?>"><?= escapeHtml($enrollmentStatus) ?></span>
        <?php if (($course['region'] ?? '') === 'Thailand'): ?>
        <button class="btn-primary view-course" type="button" disabled aria-disabled="true">Coming soon</button>
        <?php else: ?>
            <a class="btn-primary view-course" href="<?= $isClpaProgramme ? 'clpa-courses.php' : 'course/course.php?id=' . $courseId ?>" aria-label="View: <?= escapeHtml($course['title']) ?>"><?= $isClpaProgramme ? 'View courses' : 'View' ?></a>
        <?php endif; ?>
        </div>
    </div>
</article>
