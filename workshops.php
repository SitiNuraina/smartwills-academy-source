<?php
declare(strict_types=1);

require_once __DIR__ . '/backend/includes/bootstrap.php';
require_once __DIR__ . '/course/catalog.php';

$id = (int) courseIdByCode('CSPS');
$course = courseById($id);
if (!$course) {
    http_response_code(503);
    exit('Workshop schedule is temporarily unavailable.');
}
$months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
$workshopFilterAction = 'workshops.php';
$classEventRows = [];
ensureClassSessionsSchema(database());
$yearQuery = database()->prepare('SELECT DISTINCT session_year FROM class_sessions WHERE course_id=? AND session_date IS NOT NULL ORDER BY session_year');
$yearQuery->execute([$id]);
$availableWorkshopYears = array_map('intval', $yearQuery->fetchAll(PDO::FETCH_COLUMN));
if (!$availableWorkshopYears) $availableWorkshopYears = [2027];
$requestedWorkshopYear = filter_var($_GET['workshop_year'] ?? 2027, FILTER_VALIDATE_INT);
$selectedWorkshopYear = in_array((int) $requestedWorkshopYear, $availableWorkshopYears, true) ? (int) $requestedWorkshopYear : (in_array(2027, $availableWorkshopYears, true) ? 2027 : $availableWorkshopYears[0]);
$scheduleQuery = database()->prepare('SELECT * FROM class_sessions WHERE course_id=? AND session_year=? AND session_date IS NOT NULL ORDER BY session_date, start_time, id');
$scheduleQuery->execute([$id,$selectedWorkshopYear]);
$classEventRows = $scheduleQuery->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CSPS Workshop Schedule <?= (int) $selectedWorkshopYear ?> | SmartWills Academy</title>
    <link rel="stylesheet" href="assets/css/global.css"><link rel="stylesheet" href="assets/css/components.css"><link rel="stylesheet" href="assets/css/learning.css"><link rel="stylesheet" href="assets/css/workshops.css?v=<?= filemtime(__DIR__ . '/assets/css/workshops.css') ?>">
<link rel="stylesheet" href="assets/css/typography.css?v=<?= filemtime(__DIR__ . '/assets/css/typography.css') ?>">
    <script src="assets/js/workshop-filters.js?v=<?= filemtime(__DIR__ . '/assets/js/workshop-filters.js') ?>" defer></script>
</head>
<body class="academy-page workshop-page">
<main class="workshop-schedule-shell">
    <a class="workshop-back" href="home.php">← SmartWills Academy</a>
    <?php $showPublicWorkshopFilters = true; require __DIR__ . '/course/class-recording.php'; ?>
</main>
</body>
</html>
