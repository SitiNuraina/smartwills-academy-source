<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { 
    http_response_code(405); header('Allow: POST'); exit; 
    }

$action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
$json = in_array($action, ['complete', 'pass', 'assessment_start', 'assessment_save'], true);

try {
    if (!validCsrf()) throw new RuntimeException('Your session expired. Refresh and try again.', 403);
    if ($action === 'logout') {
        $_SESSION = [];
        session_regenerate_id(true);
        header('Location: ../home.php', true, 303);
        exit;
    }
    require_once dirname(__DIR__) . '/course/catalog.php';
    require_once __DIR__ . '/controller/learning.php';
    $id = filter_var($_POST['course'] ?? null, FILTER_VALIDATE_INT);
    $course = $id ? courseById((int) $id) : null;
    if (!$course) throw new RuntimeException('Course not found.', 404);
    academyEnsureCspsDemoSession((int)$id);
    if ($action === 'enrol' && (float)$course['payment_amount'] > 0) {
        if (!academySignedIn()) throw new RuntimeException('Please sign in first.', 401);
        if (courseIsLocked($course)) throw new RuntimeException('Complete the prerequisite course first.', 403);
        $intake = validateCourseIntake($course['code'], $_POST['intake_date'] ?? null);
        header('Location: ../' . (academyEnrolled($id) ? 'my-learning.php' : 'payment.php?id=' . $id . ($intake ? '&intake_date=' . rawurlencode($intake) : '')), true, 303);
        exit;
    }
    $state = saveAcademyLearning($action, $course, $_POST);
    if ($action === 'demo_complete') {
        header('Location: ../course-player.php?id=' . (int) $id, true, 303);
        exit;
    }
    if (!$json) {
        header('Location: ../my-learning.php', true, 303);
        exit;
    }
    header('Content-Type: application/json');
    echo json_encode($state, JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    $status = in_array($error->getCode(), [400, 401, 403, 404, 409], true) ? $error->getCode() : 503;
    $message = $status === 503 ? 'The learning service is temporarily unavailable.' : $error->getMessage();
    if ($status === 503) error_log('Learning action: ' . $error->getMessage());
    if ($json) {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode(['error' => $message]);
    } else {
        $_SESSION['learning_error'] = $message;
        header('Location: ../home.php', true, 303);
    }
}
