<?php
require_once __DIR__ . '/course/catalog.php';

$clpaModules = array_values(array_filter($courses, 'isClpaModule'));
usort($clpaModules, static fn(array $a, array $b): int => (int) $a['position'] <=> (int) $b['position']);
$clpaModuleCovers = [
    'TGS-2024046846' => 'assets/image/clpa_m1_PIP1.png',
    'TGS-2024047724' => 'assets/image/clpa_m1_PTP1.jpg',
    'TGS-2024045411' => 'assets/image/clapa_m1_MEP1.jpg',
    'TGS-2024047965' => 'assets/image/clpa_m1_BIZ1.jpg',
];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CLPA Courses | SmartWills Academy</title>
    <link rel="stylesheet" href="assets/css/global.css">
    <link rel="stylesheet" href="assets/css/components.css">
    <link rel="stylesheet" href="assets/css/home.css">
    <link rel="stylesheet" href="assets/css/clpa.css?v=<?= filemtime(__DIR__ . '/assets/css/clpa.css') ?>">
    <link rel="stylesheet" href="assets/css/header.css">
    <link rel="stylesheet" href="assets/css/footer.css?v=<?= filemtime(__DIR__ . '/assets/css/footer.css') ?>">
<link rel="stylesheet" href="assets/css/typography.css?v=1">
</head>
<body class="academy-page">
    <div class="wrapper"><div class="main-content">
        <?php $basePath = ''; $activeNav = 'courses'; require __DIR__ . '/course/header.php'; ?>
        <main class="clpa-page">
            <nav class="breadcrumbs" aria-label="Breadcrumb"><a href="home.php">Home</a><span aria-hidden="true">/</span><span aria-current="page">CLPA Courses</span></nav>
            <header class="clpa-heading">
                <p class="clpa-eyebrow">ONE PROGRAMME · FOUR INDIVIDUAL COURSES</p>
                <h1>Certified Legacy Planning Associate (CLPA)</h1>
                <p>Register and pay separately for each course. You can choose the courses you want to take.</p>
                <a class="btn-primary clpa-brochure-download" href="assets/Brochure/CLPA-Brochure.pdf" target="_blank" rel="noopener" aria-label="View the CLPA brochure in a new tab">Brochure</a>
            </header>
            <?php if (count($clpaModules) === 4): ?>
            <section class="clpa-module-grid" aria-label="CLPA courses">
                <?php foreach ($clpaModules as $index => $module): ?>
                <?php $cover = $clpaModuleCovers[$module['code']] ?? $module['cover']; ?>
                <article class="clpa-module-card">
                    <div class="clpa-module-image">
                        <?php if (hasImage($cover)): ?><img src="<?= escapeHtml($cover) ?>" alt="<?= escapeHtml($module['title']) ?>" loading="lazy"><?php else: ?><span>CLPA · <?= $index + 1 ?></span><?php endif; ?>
                    </div>
                    <div class="clpa-module-copy">
                        <p class="clpa-module-number"><?= escapeHtml($module['code']) ?></p>
                        <h2><?= escapeHtml($module['title']) ?></h2>
                        <div class="clpa-module-meta"><strong><?= escapeHtml($module['currency']) ?> <?= number_format((float) $module['payment_amount'], 0) ?></strong></div>
                        <div class="clpa-module-actions">
                            <a class="btn-primary" href="course/course.php?id=<?= (int) $module['id'] ?>">View Details</a>
                        </div>
                    </div>
                </article>
                <?php endforeach; ?>
            </section>
            <?php else: ?>
            <section class="clpa-empty"><h2>Course details are being prepared</h2><p>The four individual CLPA courses will appear here once setup is complete.</p></section>
            <?php endif; ?>
        </main>
        <?php require __DIR__ . '/course/footer.php'; ?>
    </div></div>
</body>
</html>
