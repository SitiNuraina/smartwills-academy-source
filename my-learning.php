<?php require_once __DIR__ . '/course/catalog.php'; 
$basePath = ''; 
$activeNav = 'learning'; 
$learningCourseData = [];
$academyStates = academyStates();
foreach ($academyStates as $courseId => $state) {
    $course = courseById((int) $courseId);
    if (!$course) continue;
    $courseCode = $course['code'] ?? 'COURSE-' . $courseId;
    $courseDetails = courseDetails($course);
    $learningCourseData[$courseCode] = [
        'id' => (int) $courseId,
        'code' => $courseCode,
        'parent_program_code' => $course['parent_program_code'] ?? '',
        'title' => $course['title'],
        'description' => $course['description'],
        'details' => $courseDetails,
        'completed' => (int) ($state['completed'] ?? 0),
        'passed' => (bool) ($state['passed'] ?? false),
        'assessment' => $state['assessment'] ?? null,
        'lessons' => academyLessons($course),
        'lessonMinutes' => academyLessonMinutes($course),
        'totalLessons' => count(academyLessons($course)),
        'href' => 'course-player.php?id=' . (int) $courseId,
    ];
}
$initialCourse = null;
foreach ($learningCourseData as $entry) {
    if (!$initialCourse) $initialCourse = $entry;
    if (!$entry['passed'] && $entry['completed'] < $entry['totalLessons']) {
        $initialCourse = $entry;
        if ($entry['completed'] > 0) break;
    }
}
$initialCourseHref = $initialCourse ? $initialCourse['href'] . ($initialCourse['passed'] ? '&lesson=0' : '') : 'courses-page.php';
$initialModuleTitle = !empty($initialCourse['passed']) ? 'Review your completed modules' : 'Modules completed. Proceed to assessment.';
$moduleLessonEnd = 0;
foreach ($initialCourse['details']['modules'] ?? [] as $initialModule) {
    $moduleLessonEnd += (int) $initialModule['lessons'];
    if ((int) $initialCourse['completed'] < $moduleLessonEnd) {
        $initialModuleTitle = $initialModule['title'];
        break;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>My Learning | SmartWills Academy</title>
        <link rel="stylesheet" href="assets/css/global.css?v=<?= filemtime(__DIR__ . '/assets/css/global.css') ?>">
        <link rel="stylesheet" href="assets/css/components.css">
        <link rel="stylesheet" href="assets/css/home.css">
        <link rel="stylesheet" href="assets/css/header.css?v=<?= filemtime(__DIR__ . '/assets/css/header.css') ?>">
        <link rel="stylesheet" href="assets/css/footer.css?v=<?= filemtime(__DIR__ . '/assets/css/footer.css') ?>">
        <link rel="stylesheet" href="assets/css/learning.css?v=<?= filemtime(__DIR__ . '/assets/css/learning.css') ?>">
        <link rel="stylesheet" href="assets/css/learning-dashboard.css?v=<?= filemtime(__DIR__ . '/assets/css/learning-dashboard.css') ?>">
        <script src="assets/js/header.js" defer></script>
        <script src="assets/js/learning.js?v=<?= filemtime(__DIR__ . '/assets/js/learning.js') ?>" defer></script>
    <link rel="stylesheet" href="assets/css/typography.css?v=1">
</head>
    <body class="academy-page learning-page" data-learning-view="dashboard">
        <a class="skip-link" href="#learning-main">Skip to My Learning</a>
<?php require __DIR__ . '/course/header.php'; ?>
<main class="learning-main" id="learning-main">
<p id="learning-notice" class="learning-muted" role="status" aria-live="polite"></p>

<section class="learning-card" id="learning-empty" style="padding: 28px" <?= $learningCourseData ? 'hidden' : '' ?>>
    <h2>No enrolled courses yet</h2>
    <p class="learning-muted">Start your learning journey by enrolling in a course.</p>
    <a class="learning-primary" href="home.php">Browse courses →</a>
</section>
<section class="learning-welcome" aria-label="My Learning overview" <?= !$learningCourseData ? 'hidden' : '' ?>>
    <div class="dashboard-welcome-copy"><h1>My Learning Dashboard</h1><p>Track your learning progress and access your courses.</p></div>
    <section class="learning-stats" aria-label="Learning overview">
        <article><div class="dashboard-stat-value"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 4c4-1 6 0 9 2 3-2 5-3 9-2v15c-4-1-6 0-9 2-3-2-5-3-9-2zM12 6v15"/></svg><strong id="enrolled-course-total">00</strong></div><span>Enrolled courses</span></article>
        <article><div class="dashboard-stat-value"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 11a9 9 0 1 1-5-7M8 10l4 4 9-10"/></svg><strong data-overall-progress>0%</strong></div><span>Overall completion</span></article>
    </section>
    <div class="dashboard-sr-only" aria-hidden="true"><span data-progress-text></span><span data-completed-count></span><span id="total-lesson-count"></span></div>
</section>
<div class="learning-dashboard" <?= !$learningCourseData ? 'hidden' : '' ?>>
    <div class="dashboard-grid">
    <section class="learning-card enrolled-card current-course-card" aria-labelledby="enrolled-title">
        <div class="course-banner">
            <span class="course-code" id="selected-course-code">CSPM</span>
            <span id="selected-course-label">REGIONAL<br>CERTIFICATION</span>
            <span class="banner-orbit" aria-hidden="true">◎</span>
        </div>
        <div class="learning-card-body">
            <div class="learning-row">
                <p class="eyebrow">CURRENT COURSE</p>
                <span class="status-pill <?= !empty($initialCourse['passed']) ? 'completed' : 'current' ?>" id="course-status"><?= !empty($initialCourse['passed']) ? 'Completed' : 'In progress' ?></span>
            </div>
            <h2 id="enrolled-title"><?= escapeHtml($initialModuleTitle) ?></h2>
        <section class="dashboard-selected-progress" id="current-learning-progress" aria-labelledby="current-learning-title">
            <h2 class="dashboard-sr-only" id="current-learning-title">Current course progress</h2>
            <progress class="learning-progress active-course-progress" id="active-course-progress" value="0" max="100" aria-label="Selected course progress">0%</progress>
            <strong data-course-progress-text>0%</strong>
            <span class="dashboard-sr-only"><span data-course-completed>0</span> of <span data-course-total>0</span> lessons completed</span>
        </section>
        <a href="<?= escapeHtml($initialCourseHref) ?>" class="learning-primary" id="continue-learning"><?= !empty($initialCourse['passed']) ? 'Review Course' : 'Continue Learning' ?> <span aria-hidden="true">→</span></a>
        <a href="<?= escapeHtml($initialCourse ? $initialCourse['href'] . '&view=classes' : 'courses-page.php') ?>" class="learning-secondary dashboard-workshop-link" id="open-workshop" <?= empty($initialCourse['passed']) || (int) ($initialCourse['totalLessons'] ?? 0) === 0 || (int) ($initialCourse['completed'] ?? 0) < (int) ($initialCourse['totalLessons'] ?? 0) ? 'hidden' : '' ?>>Workshop <span aria-hidden="true">→</span></a>
            <div class="course-metadata">
                <div><span>Estimated duration</span><strong id="selected-course-duration"><?= escapeHtml($initialCourse['details']['duration'] ?? '') ?></strong></div>
                <div><span>Course format</span><strong id="selected-course-format"><?= count($initialCourse['details']['modules'] ?? []) ?> modules</strong></div>
            </div>

    </div>
</section>
        <div class="dashboard-course-lists" id="dashboard-course-lists" hidden>
            <section class="learning-card module-card in-progress-courses-card" aria-labelledby="in-progress-courses-title">
                <div class="learning-row">
                    <h2 id="in-progress-courses-title">Continue Learning</h2>
                    <span class="learning-muted" id="in-progress-course-count">0 courses</span>
                </div>
                <p class="learning-muted">Select a course to see your progress and continue learning.</p>
                <ol id="in-progress-courses" class="module-list" aria-label="Courses in progress"></ol>
            </section>
            <section class="learning-card module-card completed-courses-card" aria-labelledby="your-courses-title">
                <div class="learning-row">
                    <h2 id="your-courses-title">Completed Courses</h2>
                    <span class="learning-muted" id="enrolled-course-count">0 completed</span>
                </div>
                <p class="learning-muted">View any course you have completed.</p>
                <ol id="dashboard-modules" class="module-list" aria-label="Completed courses"></ol>
            </section>
        </div>
    </div>
</div>
<noscript><p>Enable JavaScript to explore the interactive dashboard and module statuses.</p>
</noscript>
</main>
<script type="application/json" id="learning-course-data"><?= json_encode($learningCourseData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>

<?php require __DIR__ . '/course/footer.php'; ?>
</body>
</html>
