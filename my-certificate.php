<?php
require_once __DIR__ . '/course/certificates.php';
$basePath = '';
$activeNav = 'certificate';
$certificates = earnedCertificates();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>My Certificate | SmartWills Academy</title>
    <?php foreach (['global', 'components', 'home', 'header', 'learning', 'certificate', 'footer'] as $stylesheet): ?>
    <link rel="stylesheet" href="assets/css/<?= $stylesheet ?>.css?v=<?= filemtime(__DIR__ . '/assets/css/' . $stylesheet . '.css') ?>">
    <?php endforeach; ?>
    <link rel="stylesheet" href="assets/css/typography.css?v=1">
    <script src="assets/js/header.js" defer></script>
</head>
<body class="academy-page certificate-page">
<a class="skip-link" href="#certificate-main">Skip to My Certificate</a>
<?php require __DIR__ . '/course/header.php'; ?>
<main class="learning-main certificate-main" id="certificate-main">
<section class="certificate-welcome" aria-labelledby="certificate-title">
    <div class="certificate-welcome-copy">
        <p class="welcome-brand">SMARTWILLS ACADEMY <span aria-hidden="true"></span></p>
        <h1 id="certificate-title">My Certificate</h1>
        <p>View and download the certificates you have earned.</p>
    </div>
</section>
<?php if (!$certificates): ?>
<section class="certificate-empty" aria-labelledby="certificate-empty-title">
    <h2 id="certificate-empty-title">No certificates yet</h2>
    <p><?= academySignedIn() ? 'Complete a course and pass its assessment to earn a certificate.' : 'Sign in, complete a course and pass its assessment to earn a certificate.' ?></p>
    <a class="learning-primary certificate-cta" href="<?= academySignedIn() ? 'my-learning.php' : 'home.php' ?>"><?= academySignedIn() ? 'Continue Learning' : 'Browse Courses' ?> <span aria-hidden="true">→</span></a>
</section>
<?php else: ?>
<section class="certificate-list" aria-label="Earned certificates">
<?php foreach ($certificates as $courseId => $certificate): ?>
<article class="certificate-row<?= ($certificate['code'] ?? '') === 'CSPM-I' ? ' certificate-row-wasiatku' : '' ?>" id="certificate-<?= $courseId ?>">
    <div class="certificate-symbol" aria-hidden="true"><svg viewBox="0 0 48 48"><path d="M27 38H8a3 3 0 0 1-3-3V9a3 3 0 0 1 3-3h32a3 3 0 0 1 3 3v18M13 14h22M13 21h13M13 28h8"/><circle cx="33" cy="30" r="7"/><path d="m28 35-3 10 8-4 7 4-3-10"/></svg></div>
    <div class="certificate-copy"><p><?= !empty($certificate['demo']) ? 'DEMO / TEST CERTIFICATE · NOT AN OFFICIAL CREDENTIAL' : (($certificate['code'] ?? '') === 'CSPM-I' ? 'WasiatKu Malaysia · Certificate of Completion' : 'Certificate of Completion') ?></p><h2><?= escapeHtml($certificate['title']) ?></h2><p><?= !empty($certificate['demo']) ? 'This test certificate was generated in a demo environment and is not valid as a professional credential.' : 'Congratulations on completing your certification course.' ?></p></div>
    <dl class="certificate-meta"><div><dt>Date Completed</dt><dd><?= escapeHtml($certificate['date']) ?></dd></div><div><dt>Certificate ID</dt><dd><?= escapeHtml($certificate['reference']) ?></dd></div></dl>
    <div class="certificate-actions"><a class="certificate-preview" href="download-certificate.php?id=<?= $courseId ?>&amp;preview=1" target="_blank" rel="noopener" aria-label="View certificate for <?= escapeHtml($certificate['title']) ?> (opens in a new tab)">View Certificate</a>
    <a class="certificate-download" href="download-certificate.php?id=<?= $courseId ?>" aria-label="Download certificate for <?= escapeHtml($certificate['title']) ?>"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v12m-5-5 5 5 5-5M4 15v5h16v-5"/></svg>Download PDF</a></div>
</article>
<?php endforeach; ?>
</section>
<?php endif; ?>
</main>
<?php require __DIR__ . '/course/footer.php'; ?>
</body>
</html>
