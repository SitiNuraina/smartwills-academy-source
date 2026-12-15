<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/backend/includes/bootstrap.php';
require_once __DIR__ . '/course-admin-support.php';

$localDemoAccess = courseAdminLocalDemoAccessEnabled();
$adminUser = $localDemoAccess ? currentUser() : requireRole('admin');
$db = database();
$notice = ($_GET['deleted'] ?? '') === '1' ? 'Course deleted.' : '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validCsrf()) {
        http_response_code(403);
        $error = 'Your session expired. Reload the page and try again.';
    } else {
        $courseId = courseAdminId(isset($_POST['course_id']) ? $_POST['course_id'] : 0);
        try {
            if ((!isset($_POST['action']) || $_POST['action'] !== 'delete_course') || !$courseId) {
                throw new RuntimeException('Invalid course management action.');
            }
            $db->beginTransaction();
            $lock = $db->prepare('SELECT id FROM courses WHERE id=? FOR UPDATE');
            $lock->execute([$courseId]);
            if (!$lock->fetchColumn()) throw new RuntimeException('Course not found.');

            foreach ([
                'enrollments' => 'SELECT COUNT(*) FROM enrollments WHERE course_id=?',
                'payments' => 'SELECT COUNT(*) FROM demo_payments WHERE course_id=?',
                'assessment questions' => 'SELECT COUNT(*) FROM assessment_questions WHERE course_id=?',
                'other courses that require this course' => 'SELECT COUNT(*) FROM courses WHERE prerequisite_course_id=? OR parent_program_id=?',
            ] as $label => $sql) {
                $check = $db->prepare($sql);
                $check->execute($label === 'other courses that require this course' ? [$courseId, $courseId] : [$courseId]);
                if ((int) $check->fetchColumn() > 0) {
                    throw new RuntimeException('This course has ' . $label . ' and cannot be deleted. Keep it as a draft instead.');
                }
            }
            $progress = $db->prepare('SELECT COUNT(*) FROM lesson_progress lp JOIN lessons l ON l.id=lp.lesson_id JOIN modules m ON m.id=l.module_id WHERE m.course_id=?');
            $progress->execute([$courseId]);
            if ((int) $progress->fetchColumn() > 0) {
                throw new RuntimeException('Learners have progress in this course. Keep it as a draft to preserve their records.');
            }
            $videos = $db->prepare('SELECT l.video_url FROM lessons l JOIN modules m ON m.id=l.module_id WHERE m.course_id=?');
            $videos->execute([$courseId]);
            $videoPaths = $videos->fetchAll(PDO::FETCH_COLUMN);
            $db->prepare('DELETE l FROM lessons l JOIN modules m ON m.id=l.module_id WHERE m.course_id=?')->execute([$courseId]);
            $db->prepare('DELETE FROM modules WHERE course_id=?')->execute([$courseId]);
            $db->prepare('DELETE FROM courses WHERE id=?')->execute([$courseId]);
            $db->commit();
            courseAdminCleanupUnusedVideos($db, $videoPaths);
            header('Location: course-management.php?deleted=1', true, 303);
            exit;
        } catch (Throwable $exception) {
            if ($db->inTransaction()) $db->rollBack();
            $error = $exception instanceof PDOException
                ? 'The database could not delete this course. It may have learner or related records that must be retained.'
                : $exception->getMessage();
        }
    }
}

$search = is_string($_GET['search'] ?? null) ? trim($_GET['search']) : '';
$sql = 'SELECT c.id,c.code,c.title,c.status,COUNT(DISTINCT m.id) AS module_count,COUNT(DISTINCT l.id) AS lesson_count
    FROM courses c LEFT JOIN modules m ON m.course_id=c.id LEFT JOIN lessons l ON l.module_id=m.id';
$params = [];
if ($search !== '') {
    $sql .= ' WHERE c.title LIKE ? OR c.code LIKE ?';
    $params = ['%' . $search . '%', '%' . $search . '%'];
}
$sql .= ' GROUP BY c.id ORDER BY c.position,c.id';
$query = $db->prepare($sql);
$query->execute($params);
$courses = $query->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Course Management | SmartWills Academy Admin</title>
    <link rel="stylesheet" href="../assets/css/admin-course-management.css">
</head>
<body>
<aside class="admin-sidebar">
    <a class="brand" href="../home.php"><img src="../assets/image/academy-logo.png" alt=""> <span><strong>SMARTWILLS RT ACADEMY</strong><small>Admin Panel</small></span></a>
    <nav aria-label="Admin navigation"><a class="nav-link active" href="course-management.php">▣ <span>Course Management</span></a><a class="nav-link" href="workshops.php">▦ <span>Workshop Management</span></a></nav>
    <div class="sidebar-bottom"><form method="post" action="../login.php"><input type="hidden" name="csrf" value="<?= courseAdminEscape($_SESSION['csrf']) ?>"><button class="logout-button" type="submit" name="action" value="logout">↪ <span>Logout</span></button></form></div>
</aside>
<main class="admin-main">
    <header class="topbar"><span>SMARTWILLS RT ACADEMY &nbsp; ADMIN<?= $localDemoAccess ? ' · LOCAL DEMO' : '' ?></span><span><?= courseAdminEscape($adminUser['name'] ?? 'Demo Admin') ?> · Admin</span></header>
    <section class="page-content">
        <div class="page-heading">
            <div><h1>Course Content Management</h1><p>Manage courses, modules, lessons and learning videos.</p></div>
            <form class="search-form" method="get" role="search"><label class="sr-only" for="course-search">Search courses</label><input id="course-search" type="search" name="search" placeholder="Search course" value="<?= courseAdminEscape($search) ?>"><button aria-label="Search courses" type="submit">⌕</button></form>
        </div>
        <?php if ($localDemoAccess): ?><p class="message demo-warning" role="note">Local demo access is active. Changes affect the configured local database.</p><?php endif; ?>
        <?php if ($notice !== ''): ?><p class="message success" role="status"><?= courseAdminEscape($notice) ?></p><?php endif; ?>
        <?php if ($error !== ''): ?><p class="message error" role="alert"><?= courseAdminEscape($error) ?></p><?php endif; ?>
        <div class="course-list-header"><h2>Courses <span><?= count($courses) ?></span></h2><a class="button primary" href="course-editor.php">＋ Add course</a></div>
        <section class="course-list" aria-label="Courses">
            <?php foreach ($courses as $index => $course): ?>
                <article class="course-row">
                    <a class="course-summary" href="course-editor.php?course_id=<?= (int) $course['id'] ?>">
                        <span class="course-number"><?= str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?></span>
                        <span class="course-info"><strong><?= courseAdminEscape($course['title']) ?></strong><small><?= courseAdminEscape($course['code']) ?> · <?= (int) $course['module_count'] ?> modules · <?= (int) $course['lesson_count'] ?> lessons · <?= courseAdminEscape(strtoupper($course['status'])) ?></small></span>
                    </a>
                    <a class="button secondary" href="course-editor.php?course_id=<?= (int) $course['id'] ?>">Edit course</a>
                    <form method="post" onsubmit="return confirm('Delete this course and its modules and lessons? Courses with learner or related records cannot be deleted.');">
                        <input type="hidden" name="csrf" value="<?= courseAdminEscape($_SESSION['csrf']) ?>"><input type="hidden" name="action" value="delete_course"><input type="hidden" name="course_id" value="<?= (int) $course['id'] ?>">
                        <button class="button danger" type="submit">Delete</button>
                    </form>
                </article>
            <?php endforeach; ?>
            <?php if (!$courses): ?><p class="empty-state">No courses found.</p><?php endif; ?>
        </section>
    </section>
</main>
</body>
</html>
