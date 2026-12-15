<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__) . '/backend/src/schema.php';
require_once __DIR__ . '/course-admin-support.php';

$localDemoAccess = courseAdminLocalDemoAccessEnabled();
$adminUser = $localDemoAccess ? currentUser() : requireRole('admin');
$db = database();
ensureLessonVideoColumn($db);

function courseAdminVideoName(string $videoPath): string
{
    $path = parse_url($videoPath, PHP_URL_PATH);
    return basename(rawurldecode(is_string($path) ? $path : $videoPath));
}

$notice = ($_GET['saved'] ?? '') === '1' ? 'Course content saved.' : '';
$error = '';
$selectedCourseId = courseAdminId($_GET['course_id'] ?? $_POST['course_id'] ?? 0);
$uploadedVideo = null;
$cleanupVideos = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (courseAdminRequestExceedsPostLimit()) {
        http_response_code(413);
        $error = 'The upload exceeds PHP post_max_size. Set post_max_size above 4G, upload_max_filesize to 4G, then restart Apache.';
    } elseif (!validCsrf()) {
        http_response_code(403);
        $error = 'Your session expired. Reload the page and try again.';
    } else {
        try {
            $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
            $courseId = courseAdminId($_POST['course_id'] ?? 0);

            if ($action === 'add_course') {
                $code = courseAdminField('code', 50, 'Course code');
                $title = courseAdminField('title', 255, 'Course title');
                $description = courseAdminField('description', 65535, 'Description', false);
                $position = (int) $db->query('SELECT COALESCE(MAX(position),0)+1 FROM courses')->fetchColumn();
                $insert = $db->prepare("INSERT INTO courses (code,title,description,status,position) VALUES (?,?,?,'draft',?)");
                $insert->execute([$code, $title, $description !== '' ? $description : null, $position]);
                $selectedCourseId = (int) $db->lastInsertId();
            } elseif ($action === 'save_course') {
                if (!$courseId) throw new RuntimeException('Choose a course to update.');
                $code = courseAdminField('code', 50, 'Course code');
                $title = courseAdminField('title', 255, 'Course title');
                $description = courseAdminField('description', 65535, 'Description', false);
                $status = is_string($_POST['status'] ?? null) ? $_POST['status'] : '';
                if (!in_array($status, ['draft', 'published'], true)) throw new RuntimeException('Choose a valid course status.');
                $update = $db->prepare('UPDATE courses SET code=?,title=?,description=?,status=? WHERE id=?');
                $update->execute([$code, $title, $description !== '' ? $description : null, $status, $courseId]);
                if ($update->rowCount() === 0) {
                    $exists = $db->prepare('SELECT id FROM courses WHERE id=?');
                    $exists->execute([$courseId]);
                    if (!$exists->fetchColumn()) throw new RuntimeException('Course not found.');
                }
            } elseif ($action === 'add_module') {
                if (!$courseId) throw new RuntimeException('Choose a course first.');
                $title = courseAdminField('module_title', 255, 'Module title');
                $description = courseAdminField('module_description', 65535, 'Module description', false);
                $db->beginTransaction();
                $lock = $db->prepare('SELECT id FROM courses WHERE id=? FOR UPDATE');
                $lock->execute([$courseId]);
                if (!$lock->fetchColumn()) throw new RuntimeException('Course not found.');
                $positionQuery = $db->prepare('SELECT COALESCE(MAX(position),0)+1 FROM modules WHERE course_id=?');
                $positionQuery->execute([$courseId]);
                $position = (int) $positionQuery->fetchColumn();
                $insert = $db->prepare('INSERT INTO modules (course_id,title,position,player_title,description) VALUES (?,?,?,?,?)');
                $insert->execute([$courseId, $title, $position, $title, $description !== '' ? $description : null]);
                $db->commit();
            } elseif ($action === 'save_module') {
                $moduleId = courseAdminId($_POST['module_id'] ?? 0);
                $title = courseAdminField('module_title', 255, 'Module title');
                $description = courseAdminField('module_description', 65535, 'Module description', false);
                $update = $db->prepare('UPDATE modules SET title=?,player_title=?,description=? WHERE id=? AND course_id=?');
                $update->execute([$title, $title, $description !== '' ? $description : null, $moduleId, $courseId]);
                if ($update->rowCount() === 0) {
                    $check = $db->prepare('SELECT id FROM modules WHERE id=? AND course_id=?');
                    $check->execute([$moduleId, $courseId]);
                    if (!$check->fetchColumn()) throw new RuntimeException('Module not found.');
                }
            } elseif ($action === 'delete_module') {
                $moduleId = courseAdminId($_POST['module_id'] ?? 0);
                $db->beginTransaction();
                $check = $db->prepare('SELECT id FROM modules WHERE id=? AND course_id=? FOR UPDATE');
                $check->execute([$moduleId, $courseId]);
                if (!$check->fetchColumn()) throw new RuntimeException('Module not found.');
                $videos = $db->prepare('SELECT video_url FROM lessons WHERE module_id=?');
                $videos->execute([$moduleId]);
                $cleanupVideos = $videos->fetchAll(PDO::FETCH_COLUMN);
                $progress = $db->prepare('SELECT COUNT(*) FROM lesson_progress lp JOIN lessons l ON l.id=lp.lesson_id WHERE l.module_id=?');
                $progress->execute([$moduleId]);
                if ((int) $progress->fetchColumn() > 0) {
                    throw new RuntimeException('Learners have progress in this module. Keep it to preserve their records.');
                }
                $db->prepare('DELETE FROM lessons WHERE module_id=?')->execute([$moduleId]);
                $db->prepare('DELETE FROM modules WHERE id=? AND course_id=?')->execute([$moduleId, $courseId]);
                $db->commit();
            } elseif ($action === 'add_lesson') {
                $moduleId = courseAdminId($_POST['module_id'] ?? 0);
                $title = courseAdminField('lesson_title', 255, 'Lesson title');
                $minutes = filter_var($_POST['estimated_minutes'] ?? '', FILTER_VALIDATE_INT);
                if ($minutes === false || $minutes < 0 || $minutes > 100000) throw new RuntimeException('Enter a valid lesson duration in minutes.');
                $db->beginTransaction();
                $moduleCheck = $db->prepare('SELECT id FROM modules WHERE id=? AND course_id=? FOR UPDATE');
                $moduleCheck->execute([$moduleId, $courseId]);
                if (!$moduleCheck->fetchColumn()) throw new RuntimeException('Module not found.');
                $uploadedVideo = courseAdminReceiveVideo(true);
                $positionQuery = $db->prepare('SELECT COALESCE(MAX(position),0)+1 FROM lessons WHERE module_id=?');
                $positionQuery->execute([$moduleId]);
                $insert = $db->prepare('INSERT INTO lessons (module_id,title,content,video_url,estimated_minutes,position) VALUES (?,?,NULL,?,?,?)');
                $insert->execute([$moduleId, $title, $uploadedVideo['relative'], $minutes > 0 ? $minutes : null, (int) $positionQuery->fetchColumn()]);
                $db->commit();
                $uploadedVideo = null;
            } elseif ($action === 'save_lesson') {
                $lessonId = courseAdminId($_POST['lesson_id'] ?? 0);
                $title = courseAdminField('lesson_title', 255, 'Lesson title');
                $content = courseAdminField('lesson_content', 1000000, 'Lesson content', false);
                $minutes = filter_var($_POST['estimated_minutes'] ?? '', FILTER_VALIDATE_INT);
                if ($minutes === false || $minutes < 0 || $minutes > 100000) throw new RuntimeException('Enter a valid lesson duration in minutes.');
                $db->beginTransaction();
                $lessonQuery = $db->prepare('SELECT l.video_url FROM lessons l JOIN modules m ON m.id=l.module_id WHERE l.id=? AND m.course_id=? FOR UPDATE');
                $lessonQuery->execute([$lessonId, $courseId]);
                $oldVideo = $lessonQuery->fetchColumn();
                if (!is_string($oldVideo)) throw new RuntimeException('Lesson not found.');
                $uploadedVideo = courseAdminReceiveVideo(false);
                $videoPath = $uploadedVideo['relative'] ?? $oldVideo;
                $update = $db->prepare('UPDATE lessons l JOIN modules m ON m.id=l.module_id SET l.title=?,l.content=?,l.video_url=?,l.estimated_minutes=? WHERE l.id=? AND m.course_id=?');
                $update->execute([$title, $content !== '' ? $content : null, $videoPath, $minutes > 0 ? $minutes : null, $lessonId, $courseId]);
                $db->commit();
                if ($uploadedVideo) $cleanupVideos[] = $oldVideo;
                $uploadedVideo = null;
            } elseif ($action === 'delete_lesson') {
                $lessonId = courseAdminId($_POST['lesson_id'] ?? 0);
                $db->beginTransaction();
                $lessonQuery = $db->prepare('SELECT l.video_url FROM lessons l JOIN modules m ON m.id=l.module_id WHERE l.id=? AND m.course_id=? FOR UPDATE');
                $lessonQuery->execute([$lessonId, $courseId]);
                $videoPath = $lessonQuery->fetchColumn();
                if (!is_string($videoPath)) throw new RuntimeException('Lesson not found.');
                $progress = $db->prepare('SELECT COUNT(*) FROM lesson_progress WHERE lesson_id=?');
                $progress->execute([$lessonId]);
                if ((int) $progress->fetchColumn() > 0) {
                    throw new RuntimeException('Learners have completed this lesson. Keep it to preserve their progress records.');
                }
                $db->prepare('DELETE FROM lessons WHERE id=?')->execute([$lessonId]);
                $db->commit();
                $cleanupVideos[] = $videoPath;
            } else {
                throw new RuntimeException('Invalid course management action.');
            }

            if ($db->inTransaction()) $db->commit();
            courseAdminCleanupUnusedVideos($db, $cleanupVideos);
            header('Location: course-editor.php?course_id=' . $selectedCourseId . '&saved=1', true, 303);
            exit;
        } catch (Throwable $exception) {
            if ($db->inTransaction()) $db->rollBack();
            if ($uploadedVideo && is_file($uploadedVideo['absolute']) && !unlink($uploadedVideo['absolute'])) {
                error_log('Course admin: could not remove upload after its database save failed.');
            }
            $error = $exception instanceof PDOException
                ? 'The database could not save this change. Check that the course code is unique and no learner records depend on content being deleted.'
                : $exception->getMessage();
        }
    }
}

$course = null;
if ($selectedCourseId) {
    $courseQuery = $db->prepare('SELECT id,code,title,description,status FROM courses WHERE id=?');
    $courseQuery->execute([$selectedCourseId]);
    $course = $courseQuery->fetch() ?: null;
    if (!$course) {
        http_response_code(404);
        $error = 'Course not found.';
    }
}

$modules = [];
if ($course) {
    $moduleQuery = $db->prepare('SELECT id,title,position,description FROM modules WHERE course_id=? ORDER BY position,id');
    $moduleQuery->execute([$selectedCourseId]);
    $modules = $moduleQuery->fetchAll();
    $lessonQuery = $db->prepare('SELECT id,module_id,title,content,video_url,estimated_minutes,position FROM lessons WHERE module_id=? ORDER BY position,id');
    foreach ($modules as &$module) {
        $lessonQuery->execute([(int) $module['id']]);
        $module['lessons'] = $lessonQuery->fetchAll();
    }
    unset($module);
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $course ? 'Edit Course' : 'Add Course' ?> | SmartWills Academy Admin</title>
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
    <section class="page-content editor-page">
        <a class="back-link" href="course-management.php">← Back to courses</a>
        <div class="page-heading editor-page-heading">
            <div><h1><?= $course ? 'Edit course' : 'Add course' ?></h1><p><?= $course ? courseAdminEscape($course['title']) : 'Create a course, then add its modules and lessons.' ?></p></div>
            <?php if ($course): ?><span class="status-badge <?= courseAdminEscape($course['status']) ?>"><?= courseAdminEscape(ucfirst($course['status'])) ?></span><?php endif; ?>
        </div>
        <?php if ($localDemoAccess): ?><p class="message demo-warning" role="note">Local demo access is active. Changes affect the configured local database.</p><?php endif; ?>
        <?php if ($notice !== ''): ?><p class="message success" role="status"><?= courseAdminEscape($notice) ?></p><?php endif; ?>
        <?php if ($error !== ''): ?><p class="message error" role="alert"><?= courseAdminEscape($error) ?></p><?php endif; ?>

        <?php if (!$course && !$selectedCourseId): ?>
            <section class="panel">
                <h2>Course details</h2>
                <form method="post" class="form-grid">
                    <input type="hidden" name="csrf" value="<?= courseAdminEscape($_SESSION['csrf']) ?>"><input type="hidden" name="action" value="add_course">
                    <label>Course code<input name="code" maxlength="50" required value="<?= courseAdminEscape($_POST['code'] ?? '') ?>" placeholder="e.g. CSPS"></label>
                    <label>Course title<input name="title" maxlength="255" required value="<?= courseAdminEscape($_POST['title'] ?? '') ?>"></label>
                    <label class="wide">Description<textarea name="description" rows="4"><?= courseAdminEscape($_POST['description'] ?? '') ?></textarea></label>
                    <div class="wide"><button class="button primary" type="submit">Create course</button></div>
                </form>
            </section>
        <?php elseif ($course): ?>
            <section class="panel">
                <h2>Course details</h2>
                <form method="post" class="form-grid">
                    <input type="hidden" name="csrf" value="<?= courseAdminEscape($_SESSION['csrf']) ?>"><input type="hidden" name="action" value="save_course"><input type="hidden" name="course_id" value="<?= (int) $course['id'] ?>">
                    <label>Course code<input name="code" maxlength="50" required value="<?= courseAdminEscape($course['code']) ?>"></label>
                    <label>Course title<input name="title" maxlength="255" required value="<?= courseAdminEscape($course['title']) ?>"></label>
                    <label>Status<select name="status"><option value="draft" <?= $course['status'] === 'draft' ? 'selected' : '' ?>>Draft</option><option value="published" <?= $course['status'] === 'published' ? 'selected' : '' ?>>Published</option></select></label>
                    <label class="wide">Description<textarea name="description" rows="4"><?= courseAdminEscape($course['description']) ?></textarea></label>
                    <div class="wide"><button class="button primary" type="submit">Save changes</button></div>
                </form>
            </section>

            <section class="module-list" aria-label="Course modules">
                <?php foreach ($modules as $module): ?>
                    <details class="panel module-panel">
                        <summary><span class="module-number"><?= str_pad((string) $module['position'], 2, '0', STR_PAD_LEFT) ?></span><strong><?= courseAdminEscape($module['title']) ?></strong><small><?= count($module['lessons']) ?> lessons</small></summary>
                        <form method="post" class="form-grid compact">
                            <input type="hidden" name="csrf" value="<?= courseAdminEscape($_SESSION['csrf']) ?>"><input type="hidden" name="action" value="save_module"><input type="hidden" name="course_id" value="<?= (int) $course['id'] ?>"><input type="hidden" name="module_id" value="<?= (int) $module['id'] ?>">
                            <label>Module title<input name="module_title" maxlength="255" required value="<?= courseAdminEscape($module['title']) ?>"></label>
                            <label class="wide">Description<textarea name="module_description" rows="2"><?= courseAdminEscape($module['description']) ?></textarea></label>
                            <div class="wide"><button class="button secondary" type="submit">Save module</button></div>
                        </form>
                        <div class="lesson-list">
                            <?php foreach ($module['lessons'] as $lesson): ?>
                                <form method="post" enctype="multipart/form-data" class="lesson-form">
                                    <input type="hidden" name="csrf" value="<?= courseAdminEscape($_SESSION['csrf']) ?>"><input type="hidden" name="action" value="save_lesson"><input type="hidden" name="course_id" value="<?= (int) $course['id'] ?>"><input type="hidden" name="lesson_id" value="<?= (int) $lesson['id'] ?>">
                                    <label>Lesson title<input name="lesson_title" maxlength="255" required value="<?= courseAdminEscape($lesson['title']) ?>"></label>
                                    <label>Duration (minutes)<input type="number" name="estimated_minutes" min="0" max="100000" value="<?= (int) ($lesson['estimated_minutes'] ?? 0) ?>"></label>
                                    <label class="wide">Lesson content<textarea name="lesson_content" rows="3"><?= courseAdminEscape($lesson['content']) ?></textarea></label>
                                    <div class="video-upload wide"><span>Current video: <strong><?= courseAdminEscape(courseAdminVideoName((string) $lesson['video_url'])) ?></strong></span><label>Replace with MP4<input type="file" name="video_file" accept=".mp4,video/mp4"></label></div>
                                    <div class="lesson-actions"><button class="button secondary" type="submit">Save lesson</button></div>
                                </form>
                                <form method="post" class="delete-lesson" onsubmit="return confirm('Delete this lesson? Learner progress prevents deletion.');">
                                    <input type="hidden" name="csrf" value="<?= courseAdminEscape($_SESSION['csrf']) ?>"><input type="hidden" name="action" value="delete_lesson"><input type="hidden" name="course_id" value="<?= (int) $course['id'] ?>"><input type="hidden" name="lesson_id" value="<?= (int) $lesson['id'] ?>"><button class="button danger outline" type="submit">Delete lesson</button>
                                </form>
                            <?php endforeach; ?>
                        </div>
                        <details class="add-lesson"><summary>＋ Add lesson</summary>
                            <form method="post" enctype="multipart/form-data" class="form-grid compact">
                                <input type="hidden" name="csrf" value="<?= courseAdminEscape($_SESSION['csrf']) ?>"><input type="hidden" name="action" value="add_lesson"><input type="hidden" name="course_id" value="<?= (int) $course['id'] ?>"><input type="hidden" name="module_id" value="<?= (int) $module['id'] ?>">
                                <label>Lesson title<input name="lesson_title" maxlength="255" required></label>
                                <label>Duration (minutes)<input type="number" name="estimated_minutes" min="0" max="100000" value="0"></label>
                                <label class="wide">MP4 video file<input type="file" name="video_file" accept=".mp4,video/mp4" required></label>
                                <div class="wide"><button class="button primary" type="submit">Add lesson</button></div>
                            </form>
                        </details>
                        <form method="post" class="module-delete" onsubmit="return confirm('Delete this module and all its lessons? Learner progress prevents deletion.');">
                            <input type="hidden" name="csrf" value="<?= courseAdminEscape($_SESSION['csrf']) ?>"><input type="hidden" name="action" value="delete_module"><input type="hidden" name="course_id" value="<?= (int) $course['id'] ?>"><input type="hidden" name="module_id" value="<?= (int) $module['id'] ?>"><button class="button danger outline" type="submit">Delete module</button>
                        </form>
                    </details>
                <?php endforeach; ?>
            </section>
            <details class="panel add-module"><summary>＋ Add module</summary>
                <form method="post" class="form-grid">
                    <input type="hidden" name="csrf" value="<?= courseAdminEscape($_SESSION['csrf']) ?>"><input type="hidden" name="action" value="add_module"><input type="hidden" name="course_id" value="<?= (int) $course['id'] ?>">
                    <label>Module title<input name="module_title" maxlength="255" required></label>
                    <label class="wide">Description<textarea name="module_description" rows="2"></textarea></label>
                    <div class="wide"><button class="button primary" type="submit">Add module</button></div>
                </form>
            </details>
            <p class="video-upload-note">MP4 only · maximum 4 GB per video. Apache/PHP must allow `upload_max_filesize=4G` and `post_max_size` above 4G; restart Apache after changing `php.ini`.</p>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
