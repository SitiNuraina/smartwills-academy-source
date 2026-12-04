<?php
require_once __DIR__ . '/catalog.php';

$id = filter_var($_GET['id'] ?? courseIdByCode('CSPM'), FILTER_VALIDATE_INT);
$course = ($id !== false && $id >= 1) ? courseById((int) $id) : null;

if (($course['code'] ?? '') === 'CLPA') {
    header('Location: ../clpa-courses.php', true, 303);
    exit;
}

if (!$course) { http_response_code(404); }

$title = $course ? $course['title'] : 'Course not found';
$isClpaModule = $course ? isClpaModule($course) : false;
$price = $course ? ($isClpaModule ? $course['currency'] . ' ' . number_format((float) $course['payment_amount'], 0) : courseDisplayPrice($course)) : '';
$enrolmentLocked = $course ? courseIsLocked($course) : false;
$details = $course ? courseDetails($course) : null;
$isSelfPacedCsps = ($course['code'] ?? '') === 'CSPS';
$compactEnrolStrip = in_array($course['code'] ?? '', ['CSPS', 'CSPM'], true);
$courseBenefits = $course['benefits'] ?? null;
$courseContentCards = $course['content_cards'] ?? null;
$hasCourseContentCards = is_array($courseContentCards) && $courseContentCards !== [];
$courseIntakeDates = $course ? courseIntakes($course['code']) : [];
$showCourseIntakes = !empty($courseIntakeDates);
$paidCourse = $course && (float) ($course['payment_amount'] ?? 0) > 0;
$moduleCount = $details ? count($details['modules']) : 0;
$lessonCount = $details ? array_sum(array_column($details['modules'], 'lessons')) : 0;
$isEnrolled = $course ? academyEnrolled($id) : false;

function moduleDescriptionSections(string $description): array
{
    $intro = [];
    $topics = [];
    $currentTopic = null;

    foreach (preg_split('/\R\s*\R/u', trim($description)) as $paragraph) {
        $paragraph = trim($paragraph);
        if ($paragraph === '' || strcasecmp($paragraph, 'This course covers:') === 0) continue;

        $lines = preg_split('/\R/u', $paragraph);
        $firstLine = trim(array_shift($lines));
        if (preg_match('/^(\d+)\.\s*(.+)$/u', $firstLine, $match)) {
            if ($currentTopic !== null) $topics[] = $currentTopic;
            $titleAndDescription = preg_split('/\s+[–—-]\s+/u', trim($match[2]), 2);
            $currentTopic = [
                'number' => (int) $match[1],
                'title' => trim($titleAndDescription[0]),
                'description' => trim($titleAndDescription[1] ?? ''),
            ];
            $remaining = trim(implode("\n", $lines));
            if ($remaining !== '') {
                $currentTopic['description'] .= ($currentTopic['description'] !== '' ? "\n" : '') . $remaining;
            }
        } elseif ($currentTopic !== null) {
            $currentTopic['description'] .= ($currentTopic['description'] !== '' ? "\n" : '') . $paragraph;
        } else {
            $intro[] = $paragraph;
        }
    }

    if ($currentTopic !== null) $topics[] = $currentTopic;
    return ['intro' => $intro, 'topics' => $topics];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= escapeHtml($title) ?> | SmartWills Academy</title>
    <link rel="stylesheet" href="../assets/css/global.css?v=<?= filemtime(__DIR__ . '/../assets/css/global.css') ?>">
    <link rel="stylesheet" href="../assets/css/components.css">
    <link rel="stylesheet" href="../assets/css/home.css">
    <link rel="stylesheet" href="../assets/css/course.css?v=<?= filemtime(__DIR__ . '/../assets/css/course.css') ?>">
    <?php if ($isClpaModule): ?><link rel="stylesheet" href="../assets/css/clpa.css?v=<?= filemtime(__DIR__ . '/../assets/css/clpa.css') ?>"><?php endif; ?>
    <script src="../assets/js/course.js?v=<?= filemtime(__DIR__ . '/../assets/js/course.js') ?>" defer></script>
<link rel="stylesheet" href="../assets/css/header.css?v=<?= filemtime(__DIR__ . '/../assets/css/header.css') ?>">
    <script src="../assets/js/header.js" defer></script>
<link rel="stylesheet" href="../assets/css/typography.css?v=1">
</head>
<body class="academy-page">
<a class="skip-link" href="#course-main">Skip to course</a>
<div class="wrapper"><div class="main-content">
    <?php $basePath = '../'; require __DIR__ . '/header.php'; ?>
    <main id="course-main" class="detail-main">

        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="../home.php">Courses</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page"><?= escapeHtml($title) ?></span>
        </nav>
        <?php if (!$course): ?>
            <section class="detail-surface">
                <h1>Course not found</h1>
                <p>This course is unavailable. Browse the course listing to choose another course.</p>
                <a class="btn-primary" href="../home.php">Browse courses</a>
            </section>
        <?php else: ?>
        <section class="course-hero" aria-labelledby="course-title">
            <div class="hero-copy">
                <div class="hero-badges"><span class="badge badge-red"><?= escapeHtml($course['category'] ?? 'General') ?></span><span class="badge badge-blue"><?= escapeHtml($course['region'] ?? 'General') ?></span></div>
                <h1 id="course-title"><?= escapeHtml($title) ?></h1>
                <?php if ($isClpaModule): ?><p class="clpa-course-code">Course code: <?= escapeHtml($course['code']) ?></p><?php endif; ?>
                <p class="hero-description"><?= escapeHtml($course['description']) ?></p>
                <?php if (is_array($courseBenefits) && is_string($courseBenefits['title'] ?? null) && is_array($courseBenefits['items'] ?? null) && $courseBenefits['items']): ?>
                <section class="csps-benefits" aria-labelledby="csps-benefits-title">
                    <h2 id="csps-benefits-title"><?= escapeHtml($courseBenefits['title']) ?></h2>
                    <ol class="csps-benefits-list">
                        <?php foreach ($courseBenefits['items'] as $benefit): ?>
                        <?php if (!is_array($benefit) || !is_string($benefit['title'] ?? null) || !is_array($benefit['descriptions'] ?? null)) continue; ?>
                        <li>
                            <h3><?= escapeHtml($benefit['title']) ?></h3>
                            <?php foreach ($benefit['descriptions'] as $description): ?>
                            <?php if (!is_string($description)) continue; ?>
                            <p><?= escapeHtml($description) ?></p>
                            <?php endforeach; ?>
                        </li>
                        <?php endforeach; ?>
                    </ol>
                </section>
                <?php elseif ($showCourseIntakes): ?>
                <fieldset class="intake-picker" id="intake-picker" aria-describedby="intake-help">
                    <legend>Choose your intake date</legend>
                    <p class="intake-picker-note" id="intake-help">Choose one available intake to continue. Registration closes on 31 October 2026 at 23:59. Past intake dates are closed.</p>
                    <div class="intake-options">
                        <?php foreach ($courseIntakeDates as $intake): $date = new DateTimeImmutable($intake); $available = intakeAvailable($intake); ?>
                        <label class="intake-option<?= !$available ? ' intake-closed' : '' ?>">
                            <input type="radio" name="intake_date" value="<?= $intake ?>" form="course-enrol-form" required <?= !$available ? 'disabled' : '' ?> data-label="<?= escapeHtml($date->format('j F Y')) ?>">
                            <span class="intake-option-card"><span class="intake-month"><?= $date->format('F') ?> intake</span><span class="intake-date"><span><?= $date->format('d') ?></span> <?= $date->format('M Y') ?></span><span class="intake-weekday"><?= $date->format('l') ?> <span class="intake-availability"><?= $available ? 'Available' : 'Closed' ?></span></span></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                    <p class="intake-selection" id="intake-selection" aria-live="polite">No date selected — choose an intake above.</p>
                    <?php if (!empty($_SESSION['learning_error'])): ?><p class="intake-error" role="alert"><?= escapeHtml($_SESSION['learning_error']) ?></p><?php unset($_SESSION['learning_error']); endif; ?>
                </fieldset>
                <?php endif; ?>
            </div>
            <div class="hero-cover">
                <?php if (hasImage($course['cover'])): ?>
                    <img src="../<?= escapeHtml($course['cover']) ?>" alt="<?= escapeHtml($title) ?> cover"><?php else: ?><span><?= escapeHtml($title) ?></span><?php endif; ?>
            </div>
        </section>
<section class="enrol-strip detail-surface<?= $compactEnrolStrip ? ' enrol-strip-self-paced' : '' ?>" id="course-registration" aria-label="Enrolment information">
            <?php if (!$compactEnrolStrip): ?>
            <div>
                <span class="muted">Current status</span>
                <span class="badge badge-orange"><?= academyEnrolled($id) ? 'Enrolled' : ($enrolmentLocked ? 'Enrolment locked' : 'Not Enrolled') ?></span>
            </div>
            <?php endif; ?>
            <div>
                <span class="muted"><?= $isClpaModule ? 'Course fee' : 'Course price' ?></span>
                <strong class="detail-price"><?= escapeHtml($price) ?></strong>
                <?php if ($isClpaModule): ?><small class="muted">This registration and payment apply to this course only.</small><?php endif; ?>
            </div>
            <?php if (!$compactEnrolStrip): ?>
            <div>
                <span class="muted"><?= $isClpaModule ? 'Duration' : 'Estimated duration' ?></span>
                <strong><?= escapeHtml($details['duration']) ?></strong>
                <small class="muted"><?= $isClpaModule ? 'Classroom training' : $moduleCount . ' modules · ' . $lessonCount . ' lessons' ?></small>
            </div>
            <?php endif; ?>
            <div>
                <?php if ($isClpaModule && empty($courseContentCards['external_url'])): ?>
                    <button type="button" class="btn-primary" disabled>Register Now</button>
                    <small class="muted">Registration link will be available soon.</small>
                <?php elseif ($isClpaModule && !academyEnrolled($id)): ?>
                    <a class="btn-primary" href="<?= escapeHtml($courseContentCards['external_url']) ?>" target="_blank" rel="noopener noreferrer">Register Now →</a>
                    <small class="muted">Registration opens in a new tab.</small>
                <?php elseif (academyEnrolled($id) && !$enrolmentLocked): ?>
                    <a class="btn-primary" href="../course-player.php?id=<?= $id ?>">Continue Learning →</a>
                <?php elseif (courseRegistrationComingSoon($course)): ?>
                    <button type="button" class="btn-primary" disabled>Registration Coming Soon</button>
                    <small class="muted">External registration will be available here once the link is ready.</small>
                <?php elseif ($enrolmentLocked): ?>
                    <button type="button" class="btn-primary" disabled aria-describedby="prerequisite-message">Complete prerequisite first</button>
                    <small class="muted" id="prerequisite-message">Complete the prerequisite course and pass its assessment before enrolling in this course.</small>

                <?php else: ?>
                    <?php if (academySignedIn()): ?>
                        <form id="course-enrol-form" method="<?= $paidCourse ? 'get' : 'post' ?>" action="<?= $paidCourse ? '../payment.php' : '../backend/learning-action.php' ?>">
                            <?php if (!$paidCourse): ?>
                            <input type="hidden" name="csrf" value="<?= escapeHtml($_SESSION['csrf']) ?>">
                            <input type="hidden" name="action" value="enrol">
                            <?php endif; ?>
                            <input type="hidden" name="<?= $paidCourse ? 'id' : 'course' ?>" value="<?= $id ?>">
                            <button class="btn-primary" <?= $showCourseIntakes ? 'data-intake-enrol aria-describedby="intake-selection"' : '' ?>>Enrol now →</button>
                        </form>
                    <?php elseif ($paidCourse): ?>
                        <form id="course-enrol-form" method="get" action="../payment.php">
                            <input type="hidden" name="id" value="<?= $id ?>">
                            <button class="btn-primary" <?= $showCourseIntakes ? 'data-intake-enrol aria-describedby="intake-selection"' : '' ?>>Enroll Now</button>
                        </form>
                    <?php else: ?>
                        <a class="btn-primary" href="../login.php">Sign in to enrol →</a>
                    <?php endif; ?>
                    <?php if ((float) $course['payment_amount'] <= 0): ?>
                    <small class="muted">Free course. No payment required.</small>
                    <?php endif; ?>

                <?php endif; ?>
            </div>
        </section>
        <section class="detail-surface course-sections" aria-label="Course information">
            <div class="course-tabs" role="tablist" aria-label="Course sections">
                <button type="button" id="tab-overview" role="tab" aria-selected="true" aria-controls="panel-overview">Overview</button>
                <button type="button" id="tab-content" role="tab" aria-selected="false" aria-controls="panel-content" tabindex="-1">Content</button>
                <button type="button" id="tab-instructor" role="tab" aria-selected="false" aria-controls="panel-instructor" tabindex="-1">Instructor</button>
            </div>
            <div class="tab-panel" id="panel-overview" role="tabpanel" aria-labelledby="tab-overview" tabindex="0">
                <div class="overview-grid">
                    <div><h2>Course overview</h2>
                    <div class="overview-copy">
                    <?php if ($isSelfPacedCsps): ?>
                    <?php foreach (preg_split('/\R\s*\R/u', trim($details['overview'])) as $paragraph): ?>
                    <p><?= escapeHtml($paragraph) ?></p>
                    <?php endforeach; ?>
                    <h2>Key Benefits (CSPS)</h2>
                    <ul class="objective-list csps-key-benefits">
                        <li><strong>Exclusive Bundled Offer</strong><p>Join for SGD 488 and receive a FREE PRO Will, Corporate Trustee Appointment and Premium Printing (worth SGD 495).</p></li>
                        <li><strong>Expand into Cross-Border Wills</strong><p>Serve clients with estate planning needs in Singapore, Malaysia, Hong Kong and beyond.</p></li>
                        <li><strong>Learn from Experts</strong><p>Gain practical knowledge from professional trainers, lawyers and trustees.</p></li>
                        <li><strong>Earn Higher Commissions</strong><p>Unlock higher commission opportunities as a certified planner.</p></li>
                        <li><strong>Get Certified (CSPS)</strong><p>Build credibility with professional certification.</p></li>
                        <li><strong>Offer More Services</strong><p>Expand your services to include wills, testamentary trusts, trust products and more.</p></li>
                        <li><strong>Handle Probate and Administration Cases</strong><p>Submit Grant of Probate and Letters of Administration cases through the platform.</p></li>
                        <li><strong>Enjoy Flexible Learning</strong><p>Learn at your own pace and join monthly online classes covering a variety of topics.</p></li>
                    </ul>
                    <?php else: ?>
                    <?php
                    $overviewBlocks = [];
                    foreach (preg_split('/\R/u', trim($details['overview'])) as $line) {
                        $line = trim($line);
                        if ($line === '') continue;
                        $isBenefit = preg_match('/^(?:✅|✓|✔)\s*/u', $line) === 1;
                        $last = count($overviewBlocks) - 1;
                        if ($isBenefit && $last >= 0 && $overviewBlocks[$last]['benefits']) {
                            $overviewBlocks[$last]['lines'][] = $line;
                        } else {
                            $overviewBlocks[] = ['benefits' => $isBenefit, 'lines' => [$line]];
                        }
                    }
                    ?>
                    <?php foreach ($overviewBlocks as $block): ?>
                        <?php if ($block['benefits']): ?>
                            <ul class="objective-list">
                            <?php foreach ($block['lines'] as $benefit): ?>
                                <li><?= escapeHtml(preg_replace('/^(?:✅|✓|✔)\s*/u', '', $benefit)) ?></li>
                            <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <p><?= escapeHtml($block['lines'][0]) ?></p>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <?php if (($course['code'] ?? '') === 'CSPM'): ?>
                    <section class="cspm-learning-overview" aria-label="CSPM solution areas">
                        <div class="cspm-learning-grid">
                            <article><h3>SmartWills Pro</h3><h4>Comprehensive Will Writing</h4><p>Understand comprehensive Will Writing solutions available through CSPM SmartPlanners.</p></article>
                            <article><h3>SmartCare</h3><h4>Insurance Trust &amp; Takaful Trust</h4><p>Learn about Insurance Trust and Takaful Trust solutions within the SmartPlanner platform.</p></article>
                            <article><h3>SmartExec</h3><h4>Estate Administration</h4><p>Solutions covering Estate Administration, including Grant of Probate (GP), Letters of Administration (LA) and resealing of foreign Wills.</p></article>
                            <article><h3>SmartWills Cross-Border</h3><h4>Comprehensive Will Writing</h4><p>Will Writing solutions through our current country platforms in Malaysia, Singapore, Hong Kong and Thailand.</p></article>
                        </div>
                    </section>
                    <?php endif; ?>
                    <?php endif; ?>
                    </div>
                    <?php if ($isClpaModule && !empty($courseContentCards['course_covers'])): ?>
                    <section class="clpa-course-content clpa-overview-covers" aria-label="What this course covers">
                        <h3>What this course covers</h3>
                        <ul><?php foreach ($courseContentCards['course_covers'] as $coveredTopic): ?><li><?= escapeHtml($coveredTopic) ?></li><?php endforeach; ?></ul>
                    </section>
                    <?php endif; ?>
                    </div>
                    <aside class="course-facts" aria-label="Course information">
                        <h3>Course information</h3>
                        <?php if ($isSelfPacedCsps): ?>
                        <dl>
                            <div><dt>Course format</dt><dd>4 modules · 8-hour online course</dd></div>
                            <div><dt>Assessment</dt><dd>Pass the 50-question assessment with <?= (int) $details['pass_rate'] ?>% to become a Certified SmartPlanner Singapore.</dd></div>
                            <div><dt>Monthly live sessions</dt><dd>12 monthly online sessions with lawyers, trustees and trainers, including Q&amp;A and practical discussion.</dd></div>
                        </dl>
                        <?php elseif (($course['code'] ?? '') === 'CSPM'): ?>
                        <dl>
                            <div><dt>Course format</dt><dd>One-day professional training · 6 core topic areas</dd></div>
                            <div><dt>Assessment</dt><dd>Pass the CSPM examination with <?= (int) $details['pass_rate'] ?>% to become a Certified SmartPlanner Malaysia.</dd></div>
                            <div><dt>Certification</dt><dd>Receive CSPM certification after completing the required training and examination.</dd></div>
                        </dl>
                        <?php elseif ($isClpaModule): ?>
                        <dl><div><dt>Course code</dt><dd><?= escapeHtml($course['code']) ?></dd></div>
                        <div><dt>Instructor</dt><dd><?= escapeHtml($courseContentCards['instructor'] ?? 'Keon') ?></dd></div>
                        <div><dt>Course fee</dt><dd><?= escapeHtml($price) ?></dd></div>
                        <div><dt>Duration</dt><dd><?= escapeHtml($details['duration']) ?></dd></div></dl>
                        <?php else: ?>
                        <dl><div><dt>Designed for</dt><dd><?= escapeHtml($details['audience']) ?></dd></div>
                        <div><dt>Study time</dt><dd><?= escapeHtml($details['duration']) ?></dd></div>
                        <div><dt>Course format</dt><dd><?= $moduleCount ?> modules · <?= $lessonCount ?> lessons</dd></div>
                        <div><dt>Certification</dt><dd><?= escapeHtml($details['certificate']) ?></dd></div></dl>
                        <?php endif; ?>
                    </aside>
                </div>
            </div>
            <div class="tab-panel" id="panel-content" role="tabpanel" aria-labelledby="tab-content" tabindex="0" hidden>
                <div class="panel-heading"><div><h2>Course content</h2><p class="muted"><?= $isClpaModule ? 'Explore the lesson sections included in this course.' : ($hasCourseContentCards ? 'Learn the core SmartPlanner solutions and how to apply them when serving clients.' : 'Explore the course structure before you enrol.') ?></p></div><span class="badge badge-blue"><?= $isClpaModule ? count($courseContentCards['sections'] ?? []) . ' sections' : ($hasCourseContentCards ? count($courseContentCards) . ' service areas' : $moduleCount . ' modules · ' . $lessonCount . ' lessons') ?></span></div>
                <?php if ($isClpaModule): ?>
                <section class="clpa-course-content" aria-label="Course sections and lessons">
                    <h3>Course content</h3>
                    <?php foreach ($courseContentCards['sections'] ?? [] as $section): ?>
                    <section class="clpa-lesson-section">
                        <h4><?= escapeHtml($section['title']) ?></h4>
                        <ul><?php foreach ($section['lessons'] ?? [] as $lessonName): ?><li><?= escapeHtml($lessonName) ?></li><?php endforeach; ?></ul>
                    </section>
                    <?php endforeach; ?>
                </section>
                <?php elseif ($hasCourseContentCards): ?>
                <?php foreach ($courseContentCards as $cardIndex => $contentCard): ?>
                <?php if (!is_array($contentCard) || !is_string($contentCard['title'] ?? null) || !is_string($contentCard['description'] ?? null)) continue; ?>
                <article class="csps-programme-module" aria-labelledby="cspm-topic-<?= (int) $cardIndex ?>">
                    <header class="csps-module-header">
                        <span class="csps-module-number"><?= str_pad((string) ($cardIndex + 1), 2, '0', STR_PAD_LEFT) ?></span>
                        <div class="csps-module-heading">
                            <h3 id="cspm-topic-<?= (int) $cardIndex ?>"><?= escapeHtml($contentCard['title']) ?></h3>
                            <p><?= escapeHtml($contentCard['description']) ?></p>
                        </div>
                    </header>
                    <div class="csps-module-enrol">
                        <?php if ($isEnrolled): ?>
                        <a href="../course-player.php?id=<?= (int) $id ?>">Continue Learning →</a>
                        <?php else: ?>
                        <a href="../payment.php?id=<?= (int) $id ?>">Enrol to unlock →</a>
                        <?php endif; ?>
                    </div>
                </article>
                <?php endforeach; ?>
                <?php else: ?>
                <?php foreach ($details['modules'] as $index => $module): ?>
                <?php if ($isSelfPacedCsps): $sections = moduleDescriptionSections($module['description'] ?? ''); ?>
                <article class="csps-programme-module" aria-labelledby="csps-module-<?= $index ?>">
                    <header class="csps-module-header">
                        <span class="csps-module-number"><?= str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?></span>
                        <div class="csps-module-heading">
                            <h3 id="csps-module-<?= $index ?>"><?= escapeHtml($module['title']) ?></h3>
                            <?php foreach ($sections['intro'] as $paragraph): ?><p><?= escapeHtml($paragraph) ?></p><?php endforeach; ?>
                        </div>
                        <span class="csps-module-category"><?= escapeHtml(['Wills', 'Trusts', 'Probate & LPA', 'FinTech'][$index] ?? '') ?></span>
                    </header>
                    <?php if ($sections['topics']): ?>
                    <div class="csps-module-outcomes">
                        <h4>What you will learn</h4>
                        <ol class="csps-outcome-grid">
                            <?php foreach ($sections['topics'] as $topic): ?>
                            <li><span class="csps-outcome-number"><?= str_pad((string) $topic['number'], 2, '0', STR_PAD_LEFT) ?></span><div><h5><?= escapeHtml($topic['title']) ?></h5><p><?= escapeHtml($topic['description']) ?></p></div></li>
                            <?php endforeach; ?>
                        </ol>
                    </div>
                    <?php endif; ?>
                    <div class="csps-module-enrol">
                        <?php if ($isEnrolled): ?>
                        <a href="../course-player.php?id=<?= (int) $id ?>">Continue Learning →</a>
                        <?php else: ?>
                        <a href="../payment.php?id=<?= (int) $id ?>">Enrol to unlock →</a>
                        <?php endif; ?>
                    </div>
                </article>
                <?php continue; endif; ?>
                <details class="lesson-group" <?= $index === 0 ? 'open' : '' ?>><summary><span><?= str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?></span><strong><?= escapeHtml($module['title']) ?></strong><span class="module-meta"><?= $module['lessons'] ?> lessons · <?= escapeHtml($module['duration']) ?></span></summary>
                    <?php if (!empty($module['description'])): ?>
                        <?php $descriptionSections = moduleDescriptionSections($module['description']); ?>
                        <?php if ($isSelfPacedCsps): ?>
                        <div class="csps-module-copy">
                            <?php foreach ($descriptionSections['intro'] as $paragraph): ?><p><?= nl2br(escapeHtml($paragraph)) ?></p><?php endforeach; ?>
                            <?php if ($descriptionSections['topics']): ?>
                            <p><strong>You will learn</strong></p>
                            <ul>
                                <?php foreach ($descriptionSections['topics'] as $topic): ?>
                                <li><?= escapeHtml($topic['title']) ?><?php if ($topic['description'] !== ''): ?> <?= nl2br(escapeHtml($topic['description'])) ?><?php endif; ?></li>
                                <?php endforeach; ?>
                            </ul>
                            <?php endif; ?>
                        </div>
                        <?php else: ?>
                        <div class="module-description">
                            <?php if ($descriptionSections['intro']): ?><div class="module-overview"><?php foreach ($descriptionSections['intro'] as $introIndex => $paragraph): ?><p<?= $introIndex === 0 ? ' class="module-overview-title"' : '' ?>><?= nl2br(escapeHtml($paragraph)) ?></p><?php endforeach; ?></div><?php endif; ?>
                            <?php if ($descriptionSections['topics']): ?>
                            <div class="module-topics-heading"><?= $isSelfPacedCsps ? 'You will learn' : 'Topics covered' ?></div>
                            <ol class="module-topic-list">
                                <?php foreach ($descriptionSections['topics'] as $topic): ?>
                                <li><span class="module-topic-number"><?= str_pad((string) $topic['number'], 2, '0', STR_PAD_LEFT) ?></span><div><h3><?= escapeHtml($topic['title']) ?></h3><?php if ($topic['description'] !== ''): ?><p><?= nl2br(escapeHtml($topic['description'])) ?></p><?php endif; ?></div></li>
                                <?php endforeach; ?>
                            </ol>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                    <?php endif; ?>
                    <div class="lesson-topic"><span class="badge badge-red"><?= academyEnrolled($id) ? 'Available in My Learning' : 'Enrol to unlock' ?></span></div>
                </details>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <div class="tab-panel" id="panel-instructor" role="tabpanel" aria-labelledby="tab-instructor" tabindex="0" hidden>
                <h2>About the instructor</h2>
                <?php if (!empty($course['trainers'])): ?>
                <div class="trainer-list">
                <?php foreach ($course['trainers'] as $trainer): ?>
                    <article class="instructor-profile trainer-profile">
                        <?php if (hasImage($trainer['photo'] ?? '')): ?><img src="../<?= escapeHtml($trainer['photo']) ?>" alt="<?= escapeHtml($trainer['name']) ?>" loading="lazy"><?php endif; ?>
                        <div><?php if (!empty($trainer['label'])): ?><span class="badge badge-blue"><?= escapeHtml($trainer['label']) ?></span><?php endif; ?><h3><?= escapeHtml($trainer['name']) ?></h3><p class="trainer-role"><?= escapeHtml($trainer['role']) ?></p>
                        <?php foreach (preg_split('/\R\s*\R/u', $trainer['biography']) as $paragraph): ?><p><?= escapeHtml($paragraph) ?></p><?php endforeach; ?></div>
                    </article>
                <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="trainer-list">
                <article class="instructor-profile trainer-profile">
                    <?php if (hasImage('assets/image/person.png')): ?><img src="../assets/image/person.png" alt="Ng Hooi Peng"><?php else: ?><span class="teacher-avatar profile-avatar" aria-label="Instructor photo placeholder">NP</span><?php endif; ?>
                    <div><h3>NG HOOI PENG</h3><p class="trainer-role">Course instructor</p><p>Instructor biography will be added soon.</p></div>
                </article>
                </div>
                <?php endif; ?>
            </div>
        </section>
        <?php endif; ?>
    </main>
</div></div>
</body>
</html>
