<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/backend/includes/bootstrap.php';
require_once __DIR__ . '/course-admin-support.php';

$localDemoAccess = courseAdminLocalDemoAccessEnabled();
$adminUser = $localDemoAccess ? currentUser() : requireRole('admin');
$adminSection = 'dashboard';
$db = database();
$now = new DateTimeImmutable('now', new DateTimeZone('Asia/Singapore'));
$upcomingSql = "status = 'scheduled' AND (session_date > ? OR (session_date = ? AND start_time >= ?))";
$upcomingParams = [$now->format('Y-m-d'), $now->format('Y-m-d'), $now->format('H:i:s')];
$counts = $db->query("SELECT
    (SELECT COUNT(*) FROM courses WHERE status = 'published') AS courses,
    (SELECT COUNT(*) FROM lessons) AS lessons,
    (SELECT COUNT(DISTINCT user_id) FROM workshop_registrations WHERE status = 'confirmed') AS registrations,
    (SELECT COUNT(*) FROM assessment_questions WHERE active = 1) AS questions")->fetch();
$countWorkshops = $db->prepare("SELECT COUNT(*) FROM class_sessions WHERE $upcomingSql");
$countWorkshops->execute($upcomingParams);
$metrics = [
    ['Courses', $counts['courses'], 'Published courses', 'course-management.php'],
    ['Lessons', $counts['lessons'], 'Learning lessons', 'course-management.php'],
    ['Workshops', $countWorkshops->fetchColumn(), 'Upcoming sessions', 'workshops.php'],
    ['Registrations', $counts['registrations'], 'Confirmed participants', 'workshops.php?view=registrations'],
    ['Questions', $counts['questions'], 'Active assessment questions', 'assessments.php'],
];
$workshopQuery = $db->prepare("SELECT id, topic, trainer_name, session_date, start_time, duration_minutes FROM class_sessions
    WHERE $upcomingSql ORDER BY session_date, start_time, id LIMIT 2");
$workshopQuery->execute($upcomingParams);
$workshops = $workshopQuery->fetchAll();
$showAll = ($_GET['activity'] ?? '') === 'all';
$activityLimit = $showAll ? 30 : 3;
$activities = $db->query("SELECT activity.*, UNIX_TIMESTAMP(happened_at) AS activity_timestamp FROM (
    SELECT 'course' AS kind, 'Course created' AS label, CONVERT(title USING utf8mb4) COLLATE utf8mb4_unicode_ci AS detail, created_at AS happened_at, id FROM courses
    UNION ALL
    SELECT 'registration', 'Workshop registration received', CONVERT(s.topic USING utf8mb4) COLLATE utf8mb4_unicode_ci, r.created_at, r.id
        FROM workshop_registrations r JOIN class_sessions s ON s.id = r.class_session_id
    UNION ALL
    SELECT 'workshop', 'Workshop updated', CONVERT(topic USING utf8mb4) COLLATE utf8mb4_unicode_ci, updated_at, id FROM class_sessions WHERE updated_at > created_at
) AS activity ORDER BY happened_at DESC, kind, id DESC LIMIT $activityLimit")->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard | SmartWills Academy Admin</title>
    <link rel="stylesheet" href="../assets/css/admin-course-management.css?v=<?= filemtime(__DIR__ . '/../assets/css/admin-course-management.css') ?>">
    <link rel="stylesheet" href="../assets/css/admin-sidebar.css?v=<?= filemtime(__DIR__ . '/../assets/css/admin-sidebar.css') ?>">
</head>
<body class="dashboard-page planner-dashboard">
<?php require __DIR__ . '/sidebar.php'; ?>
<main class="admin-main">
    <header class="topbar"><span>SMARTWILLS RT ACADEMY / ADMIN</span><strong><?= escape($adminUser['name'] ?? 'Demo Admin') ?> · Admin</strong></header>
    <div class="page-content dashboard-content">
        <div class="planner-welcome">
            <div><h1>Dashboard</h1><p>Welcome Back, Admin</p></div>
            <time datetime="<?= $now->format('Y-m-d') ?>"><?= $now->format('l, j F Y') ?></time>
        </div>
        <?php if ($localDemoAccess): ?><p class="message demo-warning">Local demo access is active.</p><?php endif; ?>
        <section class="dashboard-metrics" aria-label="Academy overview">
            <?php foreach ($metrics as [$label, $total, $description, $href]): ?>
                <a class="dashboard-metric" href="<?= escape($href) ?>">
                    <span><?= $label ?></span><strong><?= number_format((int) $total) ?></strong><small><?= $description ?></small>
                </a>
            <?php endforeach; ?>
        </section>
        <div class="dashboard-panels">
            <section class="dashboard-panel" id="activities" aria-labelledby="activity-heading">
                <div class="dashboard-panel-heading"><h2 id="activity-heading">Recent Activities</h2><a href="<?= $showAll ? 'index.php' : '?activity=all#activities' ?>"><?= $showAll ? 'Show less' : 'View all →' ?></a></div>
                <?php foreach ($activities as $activity): ?>
                    <?php $activityTime = (new DateTimeImmutable('@' . $activity['activity_timestamp']))->setTimezone($now->getTimezone()); ?>
                    <div class="dashboard-activity"><span class="dashboard-activity-icon <?= escape($activity['kind']) ?>" aria-hidden="true"><?= strtoupper($activity['kind'][0]) ?></span><div><strong><?= escape($activity['label']) ?></strong><p><?= escape($activity['detail']) ?></p><time datetime="<?= $activityTime->format(DATE_ATOM) ?>"><?= $activityTime->format('d M Y · h:i A') ?></time></div></div>
                <?php endforeach; ?>
                <?php if (!$activities): ?><p class="dashboard-empty">No recent activity.</p><?php endif; ?>
            </section>
            <section class="dashboard-panel" aria-labelledby="workshops-heading">
                <div class="dashboard-panel-heading"><h2 id="workshops-heading">Upcoming Workshops</h2></div>
                <?php foreach ($workshops as $workshop): ?>
                    <?php $start = new DateTimeImmutable($workshop['session_date'] . ' ' . $workshop['start_time'], $now->getTimezone()); ?>
                    <a class="dashboard-workshop" href="workshops.php?year=<?= $start->format('Y') ?>&amp;month=<?= $start->format('n') ?>&amp;workshop_id=<?= (int) $workshop['id'] ?>">
                        <span class="planner-workshop-date" aria-hidden="true"><strong><?= $start->format('d') ?></strong><?= $start->format('M') ?></span>
                        <div class="planner-workshop-info"><strong><?= escape($workshop['topic']) ?></strong><p><?= $start->format('d M Y · h:i A') ?> – <?= $start->modify('+' . (int) $workshop['duration_minutes'] . ' minutes')->format('h:i A') ?></p><p>Instructor: <?= escape($workshop['trainer_name']) ?></p></div>
                        <span class="dashboard-status">Upcoming</span>
                    </a>
                <?php endforeach; ?>
                <?php if (!$workshops): ?><p class="dashboard-empty">No upcoming workshops.</p><?php endif; ?>
            </section>
        </div>
        <section class="dashboard-actions" aria-labelledby="actions-heading">
            <h2 id="actions-heading">Quick Actions</h2>
            <div><a class="button primary" href="course-editor.php">+ Add Course</a><a class="button" href="workshops.php?add=1">+ Add Workshop</a><a class="button" href="assessments.php?add=1#add-question">+ Add Question</a></div>
        </section>
    </div>
</main>
</body>
</html>
