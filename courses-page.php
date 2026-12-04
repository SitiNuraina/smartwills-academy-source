<?php
require_once __DIR__ . '/course/catalog.php';
$catalogUser = currentUser();
$catalogRegion = $catalogUser['region'] ?? '';
if (!$catalogUser && is_string($_GET['region'] ?? null) && in_array($_GET['region'], ['Malaysia', 'Singapore'], true)) {
    $catalogRegion = $_GET['region'];
}
if ($catalogUser && !in_array($catalogRegion, ['Malaysia', 'Singapore', 'Thailand'], true)) {
    header('Location: choose-region.php', true, 303);
    exit;
}
$catalogRegion = in_array($catalogRegion, ['Malaysia', 'Singapore', 'Thailand'], true) ? $catalogRegion : 'all';
$singaporeView = $catalogRegion === 'Singapore';
$academyStates = array_filter(academyStates(), static fn(array $state, int $courseId): bool => (courseById($courseId)['code'] ?? '') !== 'CLPA', ARRAY_FILTER_USE_BOTH);
$hasEnrollment = (bool) $academyStates;
$hasActiveLearning = false;
$totalLessons = 0;
$completedLessons = 0;
foreach ($courses as $course) {
    $state = $academyStates[(int) $course['id']] ?? null;
    if ($state === null) continue;
    if (!empty($state['passed'])) continue;
    $hasActiveLearning = true;
    $totalLessons += count(academyLessons($course));
    $completedLessons += (int) $state['completed'];
}
$learningProgress = $totalLessons > 0 ? (int) round($completedLessons / $totalLessons * 100) : 0;
$displayCourses = array_filter($courses, static fn(array $course): bool => !isClpaModule($course));
$regionalId = courseIdByCode('CSPM');
$malaysiaId = courseIdByCode('CSPM');
$singaporeId = courseIdByCode('CSPS');
$journeySignedIn = academySignedIn();
$regionalPassed = $journeySignedIn && $regionalId !== null && isset($academyStates[$regionalId]);
$malaysiaPassed = $journeySignedIn && $malaysiaId !== null && !empty($academyStates[$malaysiaId]['passed']);
$singaporePassed = $journeySignedIn && $singaporeId !== null && !empty($academyStates[$singaporeId]['passed']);
$journeyComplete = $singaporeView ? $singaporePassed : $malaysiaPassed;
uasort($displayCourses, fn($a, $b) => (($b['code'] ?? '') === 'CSPM') <=> (($a['code'] ?? '') === 'CSPM'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smartwills Planner | Courses</title>
    <link rel="stylesheet" href="assets/css/global.css?v=<?= filemtime(__DIR__ . '/assets/css/global.css') ?>">
    <link rel="stylesheet" href="assets/css/components.css">
    <link rel="stylesheet" href="assets/css/home.css">
    <link rel="stylesheet" href="assets/css/listing.css?v=<?= filemtime(__DIR__ . '/assets/css/listing.css') ?>">
    <script src="assets/js/home.js?v=<?= filemtime(__DIR__ . '/assets/js/home.js') ?>" defer></script>
    <script src="assets/js/dropdown.js" defer></script>
<link rel="stylesheet" href="assets/css/header.css?v=<?= filemtime(__DIR__ . '/assets/css/header.css') ?>">
    <link rel="stylesheet" href="assets/css/footer.css?v=<?= filemtime(__DIR__ . '/assets/css/footer.css') ?>">
    <script src="assets/js/header.js" defer></script>
<link rel="stylesheet" href="assets/css/typography.css?v=1">
</head>
<body class="academy-page">
    <a class="skip-link" href="#courses">Skip to courses</a>
    <div class="wrapper">
        <div class="main-content">
            <?php $basePath = ''; $activeNav = 'courses'; require __DIR__ . '/course/header.php'; ?>
            <main class="content course-content" id="courses">
                <section class="listing-intro" aria-labelledby="listing-title">
                    <div class="listing-welcome-copy">
                        <p class="listing-eyebrow">SMARTWILLS ACADEMY</p>
                        <h1 id="listing-title">Explore <?= $catalogRegion === 'all' ? '' : escapeHtml($catalogRegion) . ' ' ?>Courses</h1>
                        <p>Build your knowledge and discover your SmartPlanner certification journey.</p>
                    </div>
                    <?php if ($hasActiveLearning): ?>
                    <aside class="journey-start-card current-learning-card" aria-labelledby="current-learning-title">
                        <div class="current-learning-heading">
                            <h2 id="current-learning-title">Current Learning</h2>
                            <p class="current-learning-percent" aria-hidden="true"><?= $learningProgress ?>%</p>
                        </div>
                        <div class="current-learning-track" role="progressbar" aria-label="Active course lesson progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $learningProgress ?>" aria-valuetext="<?= $completedLessons ?> of <?= $totalLessons ?> lessons completed">
                            <span style="width: <?= $learningProgress ?>%"></span>
                        </div>
                        <p class="current-learning-summary"><?= $completedLessons ?> of <?= $totalLessons ?> lessons completed</p>
                        <a class="journey-start-link" href="my-learning.php">Continue Learning <span aria-hidden="true">→</span></a>
                    </aside>
                    <?php elseif (!$hasEnrollment): ?>
                    <aside class="journey-start-card" aria-labelledby="journey-start-title">
                        <p class="journey-start-label">YOUR FIRST STEP</p>
                        <h2 id="journey-start-title">Start Your Journey</h2>
                        <p class="journey-course-name"><?= $singaporeView ? 'CSPS — Required for Singapore' : ($catalogRegion === 'Malaysia' ? 'CSPM — Required for Malaysia' : 'Choose Malaysia or Singapore') ?></p>
                        <p class="journey-start-description"><?= $singaporeView ? 'Enrol directly in CSPS.' : ($catalogRegion === 'Malaysia' ? 'CSPM is required for Malaysia. Enrol directly to begin your certification.' : 'Choose your country below to see your certification pathway.') ?></p>
                        <a class="journey-start-link" href="<?= $catalogRegion === 'all' ? '#country-pathway-title' : 'course/course.php?id=' . ($singaporeView ? $singaporeId : courseIdByCode('CSPM')) ?>"><?= $singaporeView ? 'Explore CSPS' : ($catalogRegion === 'all' ? 'Choose country' : 'Explore CSPM') ?> <span aria-hidden="true">→</span></a>
                    </aside>
                    <?php else: ?>
                    <aside class="journey-start-card" aria-labelledby="journey-start-title">
                        <p class="journey-start-label">NEXT STEP</p>
                        <h2 id="journey-start-title">Ready for another course?</h2>
                        <p class="journey-start-description">You have completed your enrolled courses. Explore the available programmes.</p>
                        <a class="journey-start-link" href="#browse-title">Browse Courses <span aria-hidden="true">→</span></a>
                    </aside>
                    <?php endif; ?>
                </section>
                <?php if ($singaporeView): ?>
                <!-- Singapore certification journey commented out for now.
                <section class="certification-pathway journey-refined" aria-labelledby="singapore-pathway-title">
                    <div class="pathway-heading"><div><p class="pathway-eyebrow">YOUR PATH TO CERTIFICATION</p><h2 id="singapore-pathway-title">Your Singapore certification journey</h2></div><span>CSPS is required for Singapore.</span></div>
                    <ol class="pathway-steps">
                        <li class="journey-current"><span class="step-number">01</span><div class="pathway-card-copy"><strong>Enrol in CSPS <span class="pathway-required">Required</span></strong><p>Start directly with Certified SmartPlanner Singapore.</p><?php if ($singaporeId !== null): ?><a class="pathway-action pathway-action-secondary" href="course/course.php?id=<?= $singaporeId ?>">View CSPS →</a><?php endif; ?></div></li>
                        <li><span class="step-number">02</span><div class="pathway-card-copy"><strong>Complete your learning</strong><p>Complete the CSPS lessons and pass its assessment.</p></div></li>
                        <li><span class="step-number">03</span><div class="pathway-card-copy"><strong>Earn your CSPS certificate</strong><p>View your certificate after completing and passing CSPS.</p></div></li>
                    </ol>
                </section>
                -->
                <?php elseif ($catalogRegion === 'Malaysia'): ?>
                <!-- Malaysia certification journey commented out for now.
                <section class="certification-pathway journey-refined" aria-labelledby="pathway-title">
                    <div class="pathway-heading"><div><p class="pathway-eyebrow">YOUR PATH TO CERTIFICATION</p><h2 id="pathway-title">Your Malaysia certification journey</h2></div><span>CSPM → Assessment → CSPM certificate.</span></div>
                    <ol class="pathway-steps">
                        <li class="<?= $regionalPassed ? 'journey-done' : 'journey-current' ?>">
                            <span class="step-number" aria-label="Step 1"><?= $regionalPassed ? '✓' : '01' ?></span>
                            <div class="pathway-card-copy"><div class="pathway-card-top"><span class="pathway-stage">BUILD YOUR FOUNDATION</span><svg class="pathway-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M12 5v15M12 5C9 3 5 3 2 4v15c3-1 7-1 10 1 3-2 7-2 10-1V4c-3-1-7-1-10 1Z"/></svg></div>
                            <strong>Start with CSPM <span class="pathway-required">Malaysia</span></strong><p>Required for Malaysia. Enrol directly in CSPM.</p>
                            <?php if ($journeySignedIn): ?><span class="pathway-status"><?= $regionalPassed ? '✓ Completed' : 'Your current step' ?></span><?php endif; ?>
                            </div>
                        </li>
                        <li class="<?= $journeyComplete ? 'journey-done' : ($regionalPassed ? 'journey-current' : 'journey-upcoming') ?>">
                            <span class="step-number" aria-label="Step 2"><?= $journeyComplete ? '✓' : '02' ?></span>
                            <div class="pathway-card-copy"><div class="pathway-card-top"><span class="pathway-stage">CHOOSE YOUR PATH</span><svg class="pathway-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="12" cy="12" r="9"/><ellipse cx="12" cy="12" rx="4" ry="9"/><path d="M3 12h18M5 7h14M5 17h14"/></svg></div>
                            <strong>Complete your learning</strong><p>Complete all CSPM lessons and pass its assessment.</p>
                            <?php if ($journeySignedIn): ?><span class="pathway-status"><?= $journeyComplete ? '✓ Completed' : ($regionalPassed ? 'Your current step' : 'Complete CSPM and pass its assessment') ?></span><?php endif; ?>
                            <div class="pathway-course-actions"><?php if ($malaysiaId !== null): ?><a class="pathway-action pathway-action-secondary" href="course/course.php?id=<?= $malaysiaId ?>">View CSPM</a><?php endif; ?></div></div>
                        </li>
                        <li class="<?= $journeyComplete ? 'journey-done' : 'journey-upcoming' ?>">
                            <span class="step-number" aria-label="Step 3"><?= $journeyComplete ? '✓' : '03' ?></span>
                            <div class="pathway-card-copy"><div class="pathway-card-top"><span class="pathway-stage">REACH YOUR MILESTONE</span><svg class="pathway-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="12" cy="9" r="6"/><path d="m8 14-2 8 6-3 6 3-2-8"/><path d="m9 9 2 2 4-4"/></svg></div>
                            <strong>Earn your CSPM certificate</strong><p>Complete the CSPM lessons and pass its assessment to earn your certificate.</p>
                            <span class="pathway-status"><?= $journeyComplete ? '✓ Journey completed' : 'Complete CSPM and pass its assessment' ?></span>
                            <?php if ($journeyComplete): ?><a class="pathway-action pathway-action-secondary" href="my-certificate.php">View certificates <span aria-hidden="true">→</span></a><?php endif; ?></div>
                        </li>
                    </ol>
                </section>
                -->
                <?php elseif ($catalogRegion === 'all'): ?>
                <section class="certification-pathway journey-refined" aria-labelledby="country-pathway-title">
                    <div class="pathway-heading"><div><p class="pathway-eyebrow">YOUR PATH TO CERTIFICATION</p><h2 id="country-pathway-title">Your Certification Journey</h2></div></div>
                    <ol class="pathway-steps">
                        <li><span class="step-number">01</span><div class="pathway-card-copy"><strong>Choose Certified SmartPlanner Regional</strong><p>Select Malaysia, Singapore, or another country.</p></div></li>
                        <li><span class="step-number">02</span><div class="pathway-card-copy"><strong>Complete the Learning and Assessment</strong><p>Complete the learning modules and pass the assessment.</p></div></li>
                        <li><span class="step-number">03</span><div class="pathway-card-copy"><strong>Get Certified</strong><p>Receive your certificate.</p></div></li>
                    </ol>
                </section>
                <?php endif; ?>
                <section class="course-browser" aria-labelledby="browse-title">
                <h2 id="browse-title">Find your next course</h2>
                <div class="course-filters" role="search" aria-label="Find courses">
                    <div class="form-group search-field"><label for="course-search">Search courses</label><input id="course-search" type="search" placeholder="Search title, description or instructor…"></div>
                    <input type="hidden" id="region-filter" value="<?= escapeHtml($catalogRegion) ?>" data-default-region="<?= escapeHtml($catalogRegion) ?>">
                    <div class="form-group"><label for="category-filter">Category</label><select id="category-filter"><option value="all">All categories</option><option value="Foundation">Foundation</option><option value="Certification">Certification</option><option value="General">General</option></select></div>
                    <button class="btn-outline" id="reset-filters" type="button">Clear filters</button>
                </div>
                <div class="region-pills" role="group" aria-label="Country / region">
                    <button type="button" data-region-value="all" aria-pressed="true">All</button>
                    <button type="button" data-region-value="Singapore" aria-pressed="false" aria-label="Singapore"><img class="country-flag" src="assets/image/flags/singapore-circle.png?v=<?= filemtime(__DIR__ . '/assets/image/flags/singapore-circle.png') ?>" alt="" aria-hidden="true"><span class="region-tooltip" aria-hidden="true">SG</span></button>
                    <button type="button" data-region-value="Malaysia" aria-pressed="false" aria-label="Malaysia"><img class="country-flag" src="assets/image/flags/malaysia-circle.png?v=<?= filemtime(__DIR__ . '/assets/image/flags/malaysia-circle.png') ?>" alt="" aria-hidden="true"><span class="region-tooltip" aria-hidden="true">MY</span></button>
                    <button type="button" data-region-value="Thailand" aria-pressed="false" aria-label="Thailand"><img class="country-flag" src="assets/image/flags/thailand-circle.png?v=<?= filemtime(__DIR__ . '/assets/image/flags/thailand-circle.png') ?>" alt="" aria-hidden="true"><span class="region-tooltip" aria-hidden="true">TH</span></button>
                </div>
                <p class="course-results" id="course-results" role="status" aria-live="polite"><?= count($courses) ?> courses</p>
                <?php
                $courseGroups = ['foundation' => [], 'certification' => [], 'general' => [], 'other' => []];
                $shownFreeTraining = [];
                foreach ($displayCourses as $item) {
                    if (($item['region'] ?? '') === 'Singapore' && ($item['category'] ?? '') === 'General' && ($item['code'] ?? '') !== 'HELP') continue;
                    $group = ($item['code'] ?? '') === 'HELP' ? 'certification'
                        : ($item['category'] === 'Foundation' ? 'foundation'
                        : ($item['category'] === 'Certification' ? 'certification'
                        : ($item['category'] === 'General' ? 'general' : 'other')));
                    // Keep one free training offering per country, hiding language duplicates.
                    if ($group === 'general' && courseIsFreeTraining($item)) {
                        $trainingRegion = $item['region'] ?? '';
                        if (isset($shownFreeTraining[$trainingRegion])) continue;
                        $shownFreeTraining[$trainingRegion] = true;
                    }
                    $courseGroups[$group][] = $item;
                }
                $groupTitles = ['foundation' => 'Foundation Courses', 'certification' => 'Certification Courses', 'general' => 'General Courses', 'other' => 'Other Courses'];
                ?>
                <?php foreach ($courseGroups as $group => $items): if (!$items) continue; ?>
                <section class="catalog-section" data-course-section aria-labelledby="group-<?= $group ?>">
                    <div class="catalog-section-heading"><h2 id="group-<?= $group ?>"><?= $groupTitles[$group] ?></h2></div>
                    <div class="course-grid catalog-grid catalog-<?= $group ?>">
                        <?php foreach ($items as $course): require __DIR__ . '/course/catalog-card.php'; endforeach; ?>
                    </div>
                </section>
                <?php endforeach; ?>
                <div class="course-empty" id="course-empty" hidden><h3>No courses found</h3><p>Try another search or clear the filters to see all courses.</p></div>
                </section>
            </main>
        </div>
    </div>

    <?php require __DIR__ . '/course/footer.php'; ?>
</body>
</html>
