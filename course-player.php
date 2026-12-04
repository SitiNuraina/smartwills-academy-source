<?php
require_once __DIR__ . '/course/catalog.php'; $basePath = ''; $activeNav = 'learning';

$id = filter_var($_GET['id'] ?? courseIdByCode('CSPM'), FILTER_VALIDATE_INT);

$course = $id !== false && $id >= 1 ? courseById((int) $id) : null;
if (!$course || !academyEnrolled($id) || courseIsLocked($course) || count(academyLessons($course)) === 0) {
    header('Location: ' . ($course ? 'course/course.php?id=' . $id : 'my-learning.php'), true, 303); exit;
}
$learningState = academyState($id);
$enrollment = academyEnrollment($id);
$playerAssessment = academyPlayerAssessment($id, (int) $enrollment['id']);
$questions = $playerAssessment['questions'];
$assessmentAnswers = $playerAssessment['answers'] ?? [];
$assessmentAttemptId = $playerAssessment['attempt_id'] ?? null;

$view = $_GET['view'] ?? 'learning';
$classesView = $view === 'classes';
$materialsView = $view === 'materials';
$learningView = !$classesView && !$materialsView;

$lessonCount = count(academyLessons($course));
$learningProgress = (int) round($learningState['completed'] / $lessonCount * 100);
$learningConfig = ['id' => $id, 'code' => $course['code'] ?? '', 'parentProgramCode' => $course['parent_program_code'] ?? '', 'modules' => academyModules($course), 'contents' => $course['lesson_contents'], 'videos' => $course['lesson_videos'], 'minutes' => academyLessonMinutes($course), 'state' => $learningState, 'csrf' => $_SESSION['csrf'], 'assessmentAttemptId' => $assessmentAttemptId, 'questionCount' => count($questions), 'passRate' => $course['details']['pass_rate']];
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= escapeHtml($course['title']) ?> | SmartWills Academy</title>
        <link rel="stylesheet" href="assets/css/global.css?v=<?= filemtime(__DIR__ . '/assets/css/global.css') ?>">
        <link rel="stylesheet" href="assets/css/components.css">
        <link rel="stylesheet" href="assets/css/home.css">
        <link rel="stylesheet" href="assets/css/header.css?v=<?= filemtime(__DIR__ . '/assets/css/header.css') ?>">
        <link rel="stylesheet" href="assets/css/footer.css?v=<?= filemtime(__DIR__ . '/assets/css/footer.css') ?>">
        <link rel="stylesheet" href="assets/css/learning.css?v=<?= filemtime(__DIR__ . '/assets/css/learning.css') ?>">
        <link rel="stylesheet" href="assets/css/workshops.css?v=<?= filemtime(__DIR__ . '/assets/css/workshops.css') ?>">
        <script src="assets/js/header.js" defer></script>
        <script id="learning-config" type="application/json"><?= json_encode($learningConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
        <?php if ($learningView): ?>
        <script src="assets/js/learning.js?v=<?= filemtime(__DIR__ . '/assets/js/learning.js') ?>" defer></script>
        <?php elseif ($classesView): ?>
        <script src="assets/js/workshop-filters.js?v=<?= filemtime(__DIR__ . '/assets/js/workshop-filters.js') ?>" defer></script>
        <?php endif; ?>
    <link rel="stylesheet" href="assets/css/typography.css?v=<?= filemtime(__DIR__ . '/assets/css/typography.css') ?>">
</head>
<body class="academy-page course-player-page" data-learning-view="player">
<a class="skip-link" href="<?= $classesView ? '#class-recording-title' : ($materialsView ? '#materials-title' : '#lesson-content') ?>">Skip to content</a>
<div class="course-hub-shell">
    <aside class="course-hub-sidebar" aria-label="Learning hub navigation">
        <div class="course-hub-brand">
            <span class="course-hub-mark" aria-hidden="true">S</span>
            <span class="course-hub-name"><?= escapeHtml($course['title']) ?></span>
        </div>
        <nav class="course-hub-nav">
            <a <?= $learningView ? 'class="is-current" aria-current="page"' : '' ?> href="<?= !$learningView ? 'course-player.php?id=' . $id : '' ?>#lesson-content" id="course-learning-nav"><span aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m8 5 11 7-11 7z"/></svg></span>Learning</a>
            <a href="course-player.php?id=<?= $id ?>&view=classes" <?= $classesView ? 'class="is-current" aria-current="page"' : '' ?>><span aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 11h18M7 15h3m4 0h3M7 18h3"/></svg></span>Workshop</a>
            <a href="course-player.php?id=<?= $id ?>&view=materials" <?= $materialsView ? 'class="is-current" aria-current="page"' : '' ?>><span aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h5"/></svg></span>Materials</a>
        </nav>
        <nav class="course-hub-nav course-hub-bottom" aria-label="Dashboard navigation">
            <a href="my-learning.php"><span aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/></svg></span>My Learning</a>
        </nav>
    </aside>
    <?php require __DIR__ . '/course/header.php'; ?>
    <main class="learning-main player-main" id="course-main">
        <?php if ($classesView): ?>
        <?php require __DIR__ . '/course/class-recording.php'; ?>
        <?php elseif ($materialsView): ?>
        <?php require __DIR__ . '/course/materials.php'; ?>
        <?php else: ?>
        <section class="course-lesson-view" id="course-lesson-view">
            <div class="player-grid">
                <section class="lesson-column">
    <article class="learning-card lesson-card" id="lesson-content" tabindex="-1">
        <div class="learning-row">
            <p class="eyebrow" id="lesson-module">REGIONAL FOUNDATIONS</p>
            <span class="status-pill current" id="lesson-status">Current lesson</span>
        </div>
        <h1 id="lesson-title">Understanding regional responsibilities</h1>
        <div class="lesson-video-wrap">
            <video id="lesson-video" controls playsinline preload="metadata" aria-label="Lesson video">
                Your browser does not support HTML video.
            </video>
        </div>
        <div class="reflection-box">
            <p class="eyebrow">PAUSE & REFLECT</p>
            <p id="lesson-reflection"></p>
        </div>
    </article>
    <nav class="lesson-navigation" aria-label="Lesson navigation">
        <button class="learning-secondary" id="previous-lesson" type="button">← Previous</button>
        <span class="learning-muted" id="lesson-position">5 / 10</span>
        <button class="learning-secondary" id="next-lesson" type="button">Next lesson →</button>
    </nav>
    <p id="learning-notice" role="status" aria-live="polite" class="learning-muted"></p>

<section class="learning-card assessment-preview" id="assessment-preview" tabindex="-1" hidden>
    <header class="assessment-header">
        <div>
            <h2>Assessment</h2>
            <p><?= count($questions) ? 'Passing mark: ' . (int) $course['details']['pass_rate'] . '%. Please answer all the questions and read the question carefully.' : escapeHtml($playerAssessment['error'] ?? 'Assessment is not available yet.') ?></p>
        </div>
        <span class="assessment-section-position" id="assessment-section-position"></span>
    </header>
    <form id="assessment-form">
        <?php foreach ($questions as $index => $question): ?>
        <fieldset class="assessment-question" data-question-index="<?= $index ?>">
            <legend><span class="assessment-question-number"><?= str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?></span><span class="assessment-question-copy"><strong>Question <?= $index + 1 ?></strong><small><?= escapeHtml($question['question']) ?></small></span></legend>
            <?php foreach ($question['options'] as $option => $label): ?>
            <label class="assessment-option"><input type="radio" name="answer-<?= $index ?>" value="<?= $option ?>" <?= isset($assessmentAnswers[$index]) && (int) $assessmentAnswers[$index] === $option ? 'checked' : '' ?>> <span><?= escapeHtml($label) ?></span></label>
            <?php endforeach; ?>
        </fieldset>
        <?php endforeach; ?>
        <div class="assessment-pagination" id="assessment-pagination">
            <button type="button" class="learning-secondary" id="assessment-previous-section" disabled>← Previous Section</button>
            <button type="button" class="learning-secondary" id="assessment-next-section">Next Section →</button>
            <button class="learning-primary" id="preview-pass" type="submit" hidden>Submit Assessment →</button>
        </div>
    </form>
    <div id="assessment-result" role="region" aria-live="polite" tabindex="-1" hidden></div>
    <button type="button" class="learning-secondary assessment-retry" id="assessment-retry" hidden>Try Assessment Again</button>
    <div id="assessment-next-actions" hidden>
        <p>You passed this course. Choose your next step below.</p>
        <?php if (courseAwardsCertificate($course)): ?>
        <a class="learning-primary" href="my-certificate.php#certificate-<?= $id ?>">View Certificate →</a>
        <?php endif; ?>
        <a class="learning-secondary" href="courses-page.php">Explore Next Course →</a>
    </div>
    <?php if (courseAwardsCertificate($course)): ?>
    <p class="learning-muted">Complete all lesson videos and pass the assessment to earn your Certificate of Completion. CSPM is required for Malaysia. CSPS is required for Singapore.</p>
    <?php endif; ?>
    <a href="my-learning.php" class="learning-link">Return to My Learning</a>
</section>
                </section>
                <aside class="course-lesson-sidebar learning-card" aria-labelledby="course-outline-title">
                    <p class="eyebrow">YOUR COURSE</p>
                    <h2 id="course-outline-title"><?= escapeHtml($course['title']) ?></h2>
                    <div class="course-outline-progress">
                        <div class="learning-row">
                            <span>Lesson progress</span>
                            <strong data-progress-text><?= $learningProgress ?>%</strong>
                        </div>
                        <progress class="learning-progress" value="<?= $learningProgress ?>" max="100" aria-label="Course progress"></progress>
                        <p class="learning-muted"><span data-completed-count><?= $learningState['completed'] ?></span> of <?= $lessonCount ?> lessons completed</p>
                        <?php if (($course['code'] ?? '') === 'CSPS' && ($enrollment['access_type'] ?? '') === 'demo' && academyDemoPrivileged()): ?>
                        <form method="post" action="backend/learning-action.php">
                            <input type="hidden" name="csrf" value="<?= escapeHtml($_SESSION['csrf']) ?>">
                            <input type="hidden" name="course" value="<?= (int) $id ?>">
                            <button class="btn-outline demo-override-button" type="submit" name="action" value="demo_complete" <?= $learningProgress === 100 ? 'disabled' : '' ?>>Override</button>
                        </form>
                        <?php endif; ?>
                    </div>
                    <nav id="player-modules" class="course-module-list" aria-label="Course lessons"></nav>
                    <button class="course-assessment-link" id="open-assessment" type="button" disabled>Assessment</button>
                </aside>
            </div>
        </section>

<noscript>
    <p>Enable JavaScript to navigate lessons and save progress.</p>
</noscript>
        <?php endif; ?>

</main>
</div>
</body>
</html>

