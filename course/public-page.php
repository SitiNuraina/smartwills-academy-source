<?php
$allowUnavailableCatalog = true;
require_once __DIR__ . '/catalog.php';
$basePath = '';
$landingHeader = true;
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#bd1e32">
    <title><?= escapeHtml($pageTitle) ?> | SmartWills Academy</title>
    <link rel="stylesheet" href="assets/css/global.css?v=<?= filemtime(dirname(__DIR__) . '/assets/css/global.css') ?>">
    <link rel="stylesheet" href="assets/css/components.css">
    <link rel="stylesheet" href="assets/css/home.css">
    <link rel="stylesheet" href="assets/css/header.css?v=<?= filemtime(dirname(__DIR__) . '/assets/css/header.css') ?>">
    <link rel="stylesheet" href="assets/css/footer.css?v=<?= filemtime(dirname(__DIR__) . '/assets/css/footer.css') ?>">
    <link rel="stylesheet" href="assets/css/landing.css?v=<?= filemtime(dirname(__DIR__) . '/assets/css/landing.css') ?>">
    <link rel="stylesheet" href="assets/css/landing-refined.css?v=<?= filemtime(dirname(__DIR__) . '/assets/css/landing-refined.css') ?>">
    <script src="assets/js/landing.js?v=<?= filemtime(dirname(__DIR__) . '/assets/js/landing.js') ?>" defer></script>
    <script src="assets/js/header.js?v=<?= filemtime(dirname(__DIR__) . '/assets/js/header.js') ?>" defer></script>
</head>
<body class="academy-page academy-refined">
    <a class="skip-link" href="#page-content">Skip to content</a>
    <div class="wrapper">
        <div class="main-content">
            <?php require __DIR__ . '/header.php'; ?>
            <main class="content landing-main" id="page-content">
                <?php require $pageContent; ?>
            </main>
            <?php require __DIR__ . '/footer.php'; ?>
        </div>
    </div>
</body>
</html>
