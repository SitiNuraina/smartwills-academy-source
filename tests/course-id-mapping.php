<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/course/catalog.php';
require_once dirname(__DIR__) . '/backend/src/payments.php';

function mappingCheck(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
}

$expected = [1 => 'CSPM', 2 => 'CSPM-I', 3 => 'CSPS', 5 => 'CSPS-I'];
$db = database();
$lessonQuery = $db->prepare(
    'SELECT l.id, l.title, l.video_url, m.id AS module_id, m.course_id
     FROM lessons l
     JOIN modules m ON m.id = l.module_id
     WHERE m.course_id = ?
     ORDER BY m.position, m.id, l.position, l.id'
);

foreach ($expected as $courseId => $expectedCode) {
    $course = courseById($courseId);
    mappingCheck($course !== null, "Course ID $courseId was not found by database ID.");
    mappingCheck($course['id'] === $courseId, "Course ID $courseId resolved to another database record.");
    mappingCheck($course['code'] === $expectedCode, "Course ID $courseId resolved to {$course['code']} instead of $expectedCode.");
    mappingCheck(($courses[$courseId]['code'] ?? null) === $expectedCode, "Catalog key $courseId does not identify $expectedCode.");

    $lessonQuery->execute([$courseId]);
    $rows = $lessonQuery->fetchAll();
    mappingCheck(count($rows) > 0, "$expectedCode has no lessons to verify.");
    mappingCheck(count($rows) === count($course['lesson_videos']), "$expectedCode player video count does not match its database lessons.");
    mappingCheck(count($rows) === count(academyLessons($course)), "$expectedCode player lesson count does not match its database lessons.");
    mappingCheck(array_column($rows, 'title') === academyLessons($course), "$expectedCode player lessons differ from its database lessons.");
    $playerModuleIds = array_column($course['player_modules'], 'id');
    $verified[] = "$expectedCode #$courseId: " . count($course['player_modules']) . ' modules, ' . count($rows) . ' lessons';

    foreach ($rows as $index => $lesson) {
        mappingCheck((int) $lesson['course_id'] === $courseId, "$expectedCode lesson {$lesson['id']} belongs to another course.");
        mappingCheck(in_array((int) $lesson['module_id'], $playerModuleIds, true), "$expectedCode lesson {$lesson['id']} was grouped under another module.");
        $expectedVideo = $lesson['video_url'] ?? 'assets/video/testvideo.mp4';
        mappingCheck($course['lesson_videos'][$index] === $expectedVideo, "$expectedCode video mapping differs at lesson {$lesson['id']}.");
    }

    $academyStates = [];
    $catalogRegion = 'all';
    ob_start();
    require dirname(__DIR__) . '/course/catalog-card.php';
    $cardHtml = ob_get_clean();
    mappingCheck(str_contains($cardHtml, 'href="course/course.php?id=' . $courseId . '"'), "$expectedCode listing card does not pass its actual database ID.");
}

$mismatchedProgress = (int) $db->query(
    'SELECT COUNT(*) FROM lesson_progress lp
     JOIN enrollments e ON e.id = lp.enrollment_id
     JOIN lessons l ON l.id = lp.lesson_id
     JOIN modules m ON m.id = l.module_id
     WHERE m.course_id <> e.course_id'
)->fetchColumn();
mappingCheck($mismatchedProgress === 0, 'Lesson progress contains a lesson from a different course than its enrollment.');

$originalSession = $_SESSION ?? [];
$db->beginTransaction();
try {
    $db->prepare('INSERT INTO users (name, username, password_hash) VALUES (?, ?, ?)')->execute([
        'Course ID mapping fixture',
        'course-map-' . bin2hex(random_bytes(8)),
        password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT),
    ]);
    $userId = (int) $db->lastInsertId();
    $_SESSION['user_id'] = $userId;
    foreach ($expected as $courseId => $_expectedCode) {
        $db->prepare('INSERT INTO enrollments (user_id, course_id) VALUES (?, ?)')->execute([$userId, $courseId]);
        $enrollmentId = (int) $db->lastInsertId();
        $lessonQuery->execute([$courseId]);
        $firstLesson = $lessonQuery->fetch();
        $db->prepare('INSERT INTO lesson_progress (enrollment_id, lesson_id) VALUES (?, ?)')->execute([$enrollmentId, $firstLesson['id']]);
    }
    $states = academyStates();
    mappingCheck(array_map('intval', array_keys($states)) === array_keys($expected), 'Enrolled course states were not keyed by the actual course IDs.');
    foreach ($expected as $courseId => $_expectedCode) {
        mappingCheck(($states[$courseId]['completed'] ?? 0) === 1, "Progress for course $courseId was not associated with its own enrollment and lesson.");
        mappingCheck((int) (academyEnrollment($courseId)['course_id'] ?? 0) === $courseId, "Enrollment lookup for course $courseId returned another course.");
    }

    foreach ([1, 3] as $prerequisiteCourseId) {
        $q = $db->prepare('SELECT id FROM enrollments WHERE user_id=? AND course_id=?');
        $q->execute([$userId, $prerequisiteCourseId]);
        $prerequisiteEnrollmentId = (int) $q->fetchColumn();
        $db->prepare('INSERT INTO assessment_attempts (enrollment_id, answers, result, passed) VALUES (?, ?, ?, 1)')->execute([$prerequisiteEnrollmentId, '[]', '{"passed":true}']);
    }

    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    foreach ($expected as $courseId => $expectedCode) {
        $_GET['id'] = (string) $courseId;
        ob_start();
        include dirname(__DIR__) . '/course-player.php';
        $playerHtml = ob_get_clean();
        mappingCheck((bool) preg_match('/<script id="learning-config" type="application\/json">(.*?)<\/script>/s', $playerHtml, $configMatch), "$expectedCode course player did not render its learning configuration.");
        $playerConfig = json_decode($configMatch[1], true, 512, JSON_THROW_ON_ERROR);
        $course = courseById($courseId);
        mappingCheck(($playerConfig['id'] ?? null) === $courseId && ($playerConfig['code'] ?? null) === $expectedCode, "$expectedCode player route loaded another course.");
        mappingCheck(($playerConfig['modules'] ?? null) === $course['player_modules'], "$expectedCode player route loaded another course's modules.");
        mappingCheck(($playerConfig['videos'] ?? null) === $course['lesson_videos'], "$expectedCode player route loaded another course's videos.");
        $refreshHtml = '';
        ob_start();
        include dirname(__DIR__) . '/course-player.php';
        $refreshHtml = ob_get_clean();
        mappingCheck(str_contains($refreshHtml, '"id":' . $courseId) && str_contains($refreshHtml, '"code":"' . $expectedCode . '"'), "$expectedCode course selection changed after refreshing the player.");
    }

    $storedPaymentQuery = $db->prepare('SELECT course_id FROM demo_payments WHERE user_id=?');
    $storedEnrollmentQuery = $db->prepare('SELECT course_id FROM enrollments WHERE user_id=? ORDER BY id DESC LIMIT 1');
    foreach ($expected as $courseId => $_expectedCode) {
        $db->prepare('INSERT INTO users (name, username, password_hash) VALUES (?, ?, ?)')->execute([
            'Course payment mapping fixture',
            'course-pay-map-' . bin2hex(random_bytes(8)),
            password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT),
        ]);
        $paymentUserId = (int) $db->lastInsertId();
        $course = courseById($courseId);
        $prerequisiteId = (int) ($course['prerequisite_id'] ?? 0);
        if ($prerequisiteId > 0) {
            $db->prepare('INSERT INTO enrollments (user_id, course_id) VALUES (?, ?)')->execute([$paymentUserId, $prerequisiteId]);
            $prerequisiteEnrollmentId = (int) $db->lastInsertId();
            $db->prepare('INSERT INTO assessment_attempts (enrollment_id, answers, result, passed) VALUES (?, ?, ?, 1)')->execute([$prerequisiteEnrollmentId, '[]', '{"passed":true}']);
        }
        completeDemoPayment($db, $paymentUserId, $courseId, 'fpx', 'Maybank');
        $storedPaymentQuery->execute([$paymentUserId]);
        $storedEnrollmentQuery->execute([$paymentUserId]);
        mappingCheck((int) $storedPaymentQuery->fetchColumn() === $courseId, "$expectedCode payment was recorded against another course ID.");
        mappingCheck((int) $storedEnrollmentQuery->fetchColumn() === $courseId, "$expectedCode enrollment was recorded against another course ID.");
    }
} finally {
    $db->rollBack();
    $_SESSION = $originalSession;
}

echo "PASS: listing IDs, sparse catalog keys, course-specific modules/lessons/videos, enrollment keys and lesson progress.\n";
echo implode(PHP_EOL, $verified) . PHP_EOL;
