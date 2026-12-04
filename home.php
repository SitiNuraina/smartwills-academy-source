<?php
$allowUnavailableCatalog = true;
require_once __DIR__ . '/course/catalog.php';
$regionalCourse = null;
$singaporeCourse = null;
$regionCourses = [
    'Malaysia' => [],
    'Singapore' => [],
    'Thailand' => [],
];
$clpaModuleOneId = null;

$homeCourseCodes = ['CSPS', 'CSPS-I', 'CSPM', 'CSPM-I', 'CLPA'];
if (academySignedIn()) $homeCourseCodes[] = 'HELP';
foreach ($courses as $course) {
    if (isClpaModule($course)) {
        if ((int) ($course['position'] ?? 0) === 1) $clpaModuleOneId = (int) $course['id'];
        continue;
    }
    if (!in_array($course['code'] ?? '', $homeCourseCodes, true)) continue;
    if (($course['code'] ?? '') === 'CSPM') {
        $regionalCourse = $course;
    }
    if (($course['code'] ?? '') === 'CSPS') {
        $singaporeCourse = $course;
    }

    $region = $course['region'] ?? '';
    if (isset($regionCourses[$region])) {
        $regionCourses[$region][] = $course;
    }
}

$singaporeCourseOrder = ['CSPS', 'CSPS-I', 'HELP', 'CLPA'];
usort($regionCourses['Singapore'], static fn($a, $b) => array_search($a['code'], $singaporeCourseOrder, true) <=> array_search($b['code'], $singaporeCourseOrder, true));

$courseCards = [
    [
        'id' => 'singapore',
        'name' => 'Singapore',
        'region' => 'Singapore',
        'image' => 'assets/image/sgbrochure.jpg',
        'description' => 'Explore professional certification programmes in Singapore and gain recognised credentials for your career.',
        'status' => 'Available',
        'action' => 'Explore Programme',
    ],
    [
        'id' => 'malaysia',
        'name' => 'Malaysia',
        'region' => 'Malaysia',
        'image' => 'assets/image/mybrochure.jpg',
        'description' => 'Build your expertise with industry-focused courses in Malaysia.',
        'status' => 'Available',
        'action' => 'Explore Programme',
    ],
    [
        'id' => 'thailand',
        'name' => 'Thailand',
        'region' => 'Thailand',
        'image' => 'assets/image/thaibrochure.jpg',
        'description' => 'Discover professional development opportunities in Thailand and expand your regional network.',
        'status' => 'Coming soon',
        'action' => 'Coming soon',
    ],
];

usort($courseCards, static fn($a, $b) => array_search($a['region'], ['Singapore', 'Malaysia', 'Thailand']) <=> array_search($b['region'], ['Singapore', 'Malaysia', 'Thailand']));

$regionalObjectives = [];
if ($regionalCourse !== null) {
    $decodedObjectives = json_decode($regionalCourse['objectives'] ?? '', true);
    if (is_array($decodedObjectives)) {
        $regionalObjectives = $decodedObjectives;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#bd1e32">
    <title>SmartWills Academy | Learn. Grow. Become a SmartPlanner.</title>
    <link rel="stylesheet" href="assets/css/global.css?v=<?= filemtime(__DIR__ . '/assets/css/global.css') ?>">
    <link rel="stylesheet" href="assets/css/components.css">
    <link rel="stylesheet" href="assets/css/home.css">
    <link rel="stylesheet" href="assets/css/header.css?v=<?= filemtime(__DIR__ . '/assets/css/header.css') ?>">
        <link rel="stylesheet" href="assets/css/footer.css?v=<?= filemtime(__DIR__ . '/assets/css/footer.css') ?>">
    <link rel="stylesheet" href="assets/css/landing.css?v=<?= filemtime(__DIR__ . '/assets/css/landing.css') ?>">
    <link rel="stylesheet" href="assets/css/landing-refined.css?v=<?= filemtime(__DIR__ . '/assets/css/landing-refined.css') ?>">
    <script src="assets/js/landing.js?v=<?= filemtime(__DIR__ . '/assets/js/landing.js') ?>" defer></script>
    <script src="assets/js/dropdown.js" defer></script>
    <script src="assets/js/header.js?v=<?= filemtime(__DIR__ . '/assets/js/header.js') ?>" defer></script>
    <link rel="stylesheet" href="assets/css/typography.css?v=1">
</head>
<body class="academy-page academy-refined">
    <a class="skip-link" href="#courses">Skip to courses</a>
    <div class="wrapper">
        <div class="main-content">
            <?php $basePath = ''; $landingHeader = true; require __DIR__ . '/course/header.php'; ?>
            <main class="content landing-main">
                <section class="landing-hero" id="home" aria-labelledby="hero-title">
                    <div class="hero-copy">
                        <p class="hero-eyebrow">SmartWills Academy</p>
                        <h1 id="hero-title">Empowering Knowledge.<br><span>Building Trusted Planners.</span></h1>
                        <p class="hero-description">Discover professional certification programmes designed to equip SmartPlanners with the knowledge, skills and recognition to excel.</p>
                        <div class="hero-actions">
                            <a class="hero-button" href="#courses">Explore Courses <span aria-hidden="true">→</span></a>
                            <a class="hero-button" href="workshops.php">2027 Workshop Schedule <span aria-hidden="true">→</span></a>
                        </div>
                    </div>
                    <div class="hero-artwork">
                        <img src="assets/image/herobanner.png" alt="SmartPlanner colleagues collaborating with the Singapore skyline behind them" fetchpriority="high">
                    </div>
                </section>

                <?php if (!academySignedIn()): ?>
                <section class="certification-journey" aria-labelledby="journey-title">
                    <div class="journey-intro">
                        <p class="section-eyebrow">Your certification pathway</p>
                        <h2 id="journey-title">Choose your<br><span>SmartPlanner</span><br>certification pathway</h2>
                        <p>Follow a simple 3-step journey to gain your certification and unlock new opportunities in your professional future.</p>
                    </div>
                    <div class="pathway-content">
                        <div class="pathway-selector" role="group" aria-label="Certification pathway">
                            <button type="button" data-pathway="Singapore" aria-pressed="true"><img src="assets/image/flags/singapore-circle.png" alt=""> Singapore pathway</button>
                            <button type="button" data-pathway="Malaysia" aria-pressed="false"><img src="assets/image/flags/malaysia-circle.png" alt=""> Malaysia pathway</button>
                        </div>
                        <ol class="journey-steps">
                            <li class="journey-step"><article class="journey-step-card">
                                <div class="journey-step-top"><span class="journey-step-number">01</span><span class="journey-step-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="10" cy="7" r="4"/><path d="M2 22v-3a7 7 0 0 1 14 0v3H2M20 9v8m-4-4h8"/></svg></span></div>
                                <h3>Enroll <span data-pathway-code>CSPS</span></h3>
                                <p data-pathway-description>Choose CSPS and finish the registration process</p>
                                <a class="journey-step-link" data-pathway-link data-singapore-href="<?= $singaporeCourse ? 'course/course.php?id=' . (int) $singaporeCourse['id'] : '#courses' ?>" data-malaysia-href="<?= $regionalCourse ? 'course/course.php?id=' . (int) $regionalCourse['id'] : '#courses' ?>" href="<?= $singaporeCourse ? 'course/course.php?id=' . (int) $singaporeCourse['id'] : '#courses' ?>">View Courses <span aria-hidden="true">→</span></a>
                            </article></li>
                            <li class="journey-step"><article class="journey-step-card">
                                <div class="journey-step-top"><span class="journey-step-number">02</span><span class="journey-step-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M3 4c4-1 6 0 9 2 3-2 5-3 9-2v15c-4-1-6 0-9 2-3-2-5-3-9-2zM12 6v15"/></svg></span></div>
                                <h3>Pass <span>assessment</span></h3><p>Complete the lessons and pass the assessment.</p>
                            </article></li>
                            <li class="journey-step"><article class="journey-step-card">
                                <div class="journey-step-top"><span class="journey-step-number">03</span><span class="journey-step-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="4" y="2" width="16" height="19" rx="2"/><path d="M8 6h8M8 9h8"/><circle cx="12" cy="15" r="3"/><path d="m10 18-1 5 3-2 3 2-1-5"/></svg></span></div>
                                <h3>Earn your <span>certificate</span></h3><p>Get certified and embark on your journey towards an exciting business opportunity in estate planning!</p>
                            </article></li>
                        </ol>
                        <p class="pathway-announcement" role="status" aria-live="polite"></p>
                    </div>
                </section>

                <?php endif; ?>
                <section class="landing-section home-training" aria-labelledby="career-training-title">
                    <div class="home-training-layout">
                        <img src="assets/image/sgbrochure.jpg" alt="Singapore skyline" loading="lazy">
                        <div class="home-training-copy">
                            <h2 id="career-training-title">Estate Planning Education &amp; the SmartWills Platform</h2>
                            <p>Whether you’re new to estate planning or looking to deepen your expertise, learn to use the SmartWills platform, build your technical and interpersonal skills, and develop a holistic approach to estate planning.</p>
                        </div>
                    </div>
                </section>
                <section class="landing-section home-training home-training--practice" aria-labelledby="estate-training-title">
                    <div class="home-training-layout">
                        <img src="assets/image/about-training-workshop.png" alt="A facilitator leading a small-group workshop" width="1536" height="1024" loading="lazy">
                        <div class="home-training-copy">
                            <h2 id="estate-training-title">Professional Trainers and Legal Advisors</h2>
                            <p>Learn from our estate planning coach, trustee, and legal advisors. Each brings a different perspective, from guiding client conversations to understanding a trustee’s role and the legal considerations that shape an estate plan.</p>
                        </div>
                    </div>
                </section>

                <section class="landing-section landing-courses" id="courses" aria-labelledby="courses-title">
                    <div class="landing-section-heading">
                        <div>
                            <p class="section-eyebrow">Your learning journey</p>
                            <h2 id="courses-title">Explore our <em>programmes</em></h2>
                        </div>
                        <p>Gain industry-relevant knowledge and skills with our specialised certification programmes across Asia. Choose the path that matches your goals and build your future today.</p>
                    </div>

                    <div class="landing-course-grid">
                        <?php foreach ($courseCards as $card): ?>
                        <button class="landing-course-card" type="button" <?= $card['region'] === 'Thailand' ? 'disabled aria-disabled="true"' : '' ?> data-course-panel="detail-<?= escapeHtml($card['id']) ?>" aria-controls="detail-<?= escapeHtml($card['id']) ?>" aria-expanded="false">
                            <span class="programme-visual"><img src="<?= escapeHtml($card['image']) ?>" alt="<?= escapeHtml($card['region']) ?> skyline" loading="lazy"><span class="programme-country"><img class="programme-flag" src="assets/image/flags/<?= escapeHtml($card['id']) ?>-circle.png" alt="<?= escapeHtml($card['region']) ?> flag"></span></span>
                            <span class="course-card-copy">
                                <strong><?= escapeHtml($card['region']) ?> Programmes</strong>
                                <span class="programme-description"><?= escapeHtml($card['description']) ?></span>
                                <span class="programme-action"><?= $card['region'] === 'Thailand' ? 'Coming soon' : 'Explore Programme' ?><span aria-hidden="true">→</span></span>
                            </span>
                        </button>
                        <?php endforeach; ?>
                    </div>

                    <?php foreach ($courseCards as $card): ?>
                    <section class="course-details" id="detail-<?= escapeHtml($card['id']) ?>" aria-labelledby="detail-title-<?= escapeHtml($card['id']) ?>" hidden>
                        <div class="course-details-heading">
                            <div>
                                <p class="section-eyebrow"><?= escapeHtml($card['region']) ?> programme</p>
                                <h3 id="detail-title-<?= escapeHtml($card['id']) ?>"><?= escapeHtml($card['name']) ?></h3>
                                <?php if ($card['id'] === 'regional' && $regionalCourse !== null): ?>
                                <p><?= nl2br(escapeHtml($regionalCourse['details']['overview'] ?: $regionalCourse['description'])) ?></p>
                                <?php else: ?>
                                <p><?= escapeHtml($card['description']) ?></p>
                                <?php endif; ?>
                            </div>
                            <button class="course-details-close" type="button" data-close-course-details aria-label="Close programme details">×</button>
                        </div>

                        <?php if ($card['id'] === 'regional'): ?>
                            <?php if ($regionalCourse !== null): ?>
                                                        <?php $regionalModules = $regionalCourse['details']['modules'] ?? []; ?>
                                                        <div class="regional-overview">
                                                            <div>
                                                                <h4>What you will learn</h4>
                                                                <?php if ($regionalObjectives): ?>
                                                                <ul class="regional-objectives">
                                                                    <?php foreach ($regionalObjectives as $objective): ?>
                                                                    <li><?= escapeHtml($objective) ?></li>
                                                                    <?php endforeach; ?>
                                                                </ul>
                                                                <?php elseif ($regionalModules): ?>
                                                                <ul class="regional-objectives">
                                                                    <?php foreach ($regionalModules as $module): ?>
                                                                    <li><strong><?= escapeHtml($module['title']) ?></strong><?php if (!empty($module['description'])): ?> — <?= escapeHtml($module['description']) ?><?php endif; ?></li>
                                                                    <?php endforeach; ?>
                                                                </ul>
                                                                <?php else: ?>
                                                                <p><?= escapeHtml($regionalCourse['description']) ?></p>
                                    <?php endif; ?>
                                </div>
                                <dl class="regional-facts">
                                    <div><dt>Duration</dt><dd><?= escapeHtml($regionalCourse['details']['duration'] ?: 'See course details') ?></dd></div>
                                    <div><dt>For</dt><dd><?= escapeHtml($regionalCourse['details']['audience'] ?: 'SmartPlanner learners') ?></dd></div>
                                    <div><dt>Next step</dt><dd>Malaysia or Singapore certification</dd></div>
                                    <div><dt>Investment</dt><dd><?= escapeHtml(courseDisplayPrice($regionalCourse)) ?></dd></div>
                                </dl>
                                <a class="course-detail-link" href="course/course.php?id=<?= (int) $regionalCourse['id'] ?>">View programme details <span aria-hidden="true">→</span></a>
                            </div>
                            <?php else: ?>
                            <p class="course-list-empty">The regional programme is currently unavailable. Please check back soon.</p>
                            <?php endif; ?>
                        <?php else: ?>
                            <?php $selectedCourses = $regionCourses[$card['region']] ?? []; ?>
                            <?php if ($selectedCourses): ?>
                            <div class="detail-course-list">
                                <?php foreach ($selectedCourses as $course): ?>
                                <article class="detail-course">
                                    <div>
                                        <h4><?= escapeHtml(($course['code'] ?? '') === 'HELP' ? 'HOLISTIC ESTATE & LEGACY PLANING (HELP)' : (($course['code'] ?? '') === 'CLPA' ? 'CERTIFIED LEGACY PLANNING ASSOCIATE(CLPA)' : $course['title'])) ?></h4>
                                        <?php if (($course['code'] ?? '') === 'CSPS'): ?>
                                        <p>Build your expertise in estate planning and explore cross-border business opportunities.</p>
                                        <?php elseif (($course['code'] ?? '') === 'CSPS-I'): ?>
                                        <p>Develop your knowledge of Islamic estate planning to serve Muslim clients.</p>
                                        <?php elseif (($course['code'] ?? '') === 'CSPM'): ?>
                                        <p>Build practical knowledge, strengthen client relationships and grow your professional offering with SmartWills support.</p>
                                        <?php elseif (($course['code'] ?? '') === 'HELP'): ?>
                                        <p>Master Sophisticated Estate Planning for HNW Clients</p>
                                        <?php elseif (($course['code'] ?? '') === 'CLPA'): ?>
                                        <p>The Certified Legacy Planning Associate (CLPA) program introduces the foundations of legacy planning, helping you understand how individuals and families can plan for the preservation and transfer of their wealth.</p>
                                        <?php endif; ?>
                                    </div>
                                    <div class="programme-actions<?= in_array($course['code'] ?? '', ['CSPS-I', 'CSPM-I'], true) ? ' programme-actions-coming-soon' : '' ?>">
                                        <?php if (in_array($course['code'] ?? '', ['CSPS-I', 'CSPM-I'], true)): ?>
                                        <button class="programme-action programme-register" type="button" disabled>Coming Soon in year 2027</button>
                                        <?php else: ?>
                                        <a class="programme-action programme-register" href="<?= ($course['code'] ?? '') === 'CLPA' ? ($clpaModuleOneId ? 'course/course.php?id=' . $clpaModuleOneId : 'clpa-courses.php') : 'payment.php?id=' . (int) $course['id'] ?>">Register Now</a>
                                        <?php endif; ?>
                                        <?php if (!in_array($course['code'] ?? '', ['CSPS-I', 'CSPM-I'], true)): ?>
                                        <a class="programme-action programme-more" href="<?= ($course['code'] ?? '') === 'CLPA' ? 'clpa-courses.php' : 'course/course.php?id=' . (int) $course['id'] . '#course-registration' ?>">Know More</a>
                                        <?php if (($course['code'] ?? '') === 'CLPA'): ?>
                                        <a class="programme-action programme-download" href="assets/Brochure/CLPA-Brochure.pdf" target="_blank" rel="noopener" aria-label="View the CLPA brochure in a new tab">Brochure</a>
                                        <?php elseif ($course['region'] === 'Singapore'): ?>
                                        <a class="programme-action programme-download" href="assets/Brochure/Singapore%20Brochure.pdf" target="_blank" rel="noopener" aria-label="View Singapore brochure (opens in a new tab)">Brochure</a>
                                        <?php else: ?>
                                        <button class="programme-action programme-download" type="button" disabled title="Brochure coming soon">Brochure</button>
                                        <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </article>
                                <?php endforeach; ?>
                            </div>
                            <?php else: ?>
                            <p class="course-list-empty">There are no published courses for this region yet. Please check back soon.</p>
                            <?php endif; ?>
                        <?php endif; ?>
                    </section>
                    <?php endforeach; ?>
                </section>
                <dialog class="benefits-dialog" id="csps-benefits" aria-labelledby="csps-benefits-title">
                    <button class="benefits-close" type="button" data-close-benefits aria-label="Close key benefits">×</button>
                    <header class="benefits-dialog-header"><div><p>SINGAPORE CERTIFICATION</p><h2 id="csps-benefits-title">Certified SmartPlanner Singapore (CSPS)</h2></div><strong class="benefits-price">SGD488</strong></header>
                    <div class="benefits-columns">
                        <section class="benefits-panel" aria-labelledby="benefits-heading">
                            <h3 class="benefits-panel-label" id="benefits-heading"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10h4v11H3zm6 0 5-8c2 0 3 1 2 4l-1 4h5c2 0 2 2 1 5l-2 6H9z"/></svg>Key Benefits</h3>
                            <ul class="benefits-list">
                                <li><h3>Bundled Offer</h3><p>Join for <strong class="benefits-offer">SGD488</strong> and get a <strong class="benefits-offer">Free PRO Will + Corp.Trustee Appointment + Premium Printing</strong> (worth S$495).</p></li>
                                <li><h3>Do Cross-Border Wills</h3><p>Serve clients in Singapore, Malaysia, Hong Kong &amp; beyond.</p></li>
                                <li><h3>Learn from Experts</h3><p>Professional trainers, lawyers &amp; trustees.</p></li>
                                <li><h3>Higher Commissions</h3><p>with certified planner status.</p></li>
                                <li><h3>Get Certified (CSPS)</h3><p>Build instant trust with professional recognition.</p></li>
                                <li><h3>Offer More Services</h3><p>Wills, Testamentary Trusts, trust products &amp; more.</p></li>
                                <li><h3>Do GP &amp; LA Business</h3><p>Submit Grant of Probate &amp; Letter of Administration cases through the platform.</p></li>
                                <li><h3>Flexible Learning</h3><p>2-day online class + optional cross-border sessions.</p></li>
                                <li><h3>Network Globally</h3><p>Meet planners and professionals from other countries.</p></li>
                            </ul>
                        </section>
                    </div>
                </dialog>
            </main>
            <?php require __DIR__ . '/course/footer.php'; ?>
        </div>
    </div>
</body>
</html>
