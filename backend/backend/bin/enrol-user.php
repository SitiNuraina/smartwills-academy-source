<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') { 
    http_response_code(404); exit; 
    }

require_once dirname(__DIR__, 2) . '/course/catalog.php';

try {
    $userId = filter_var($argv[1] ?? null, FILTER_VALIDATE_INT);
    $courseId = filter_var($argv[2] ?? null, FILTER_VALIDATE_INT);
    if (!$userId || !$courseId) throw new RuntimeException('Usage: php backend/bin/enrol-user.php USER_ID COURSE_ID');
    $_SESSION['user_id'] = $userId;
    $course = $courses[$courseId - 1] ?? null;
    if (!currentUser() || !$course) throw new RuntimeException('Active user or published course not found.');
    if (courseIsLocked($course)) throw new RuntimeException('The course prerequisite has not been passed.');
    $intake = validateCourseIntake($course['code'], $argv[3] ?? null);
    $query = database()->prepare('INSERT INTO enrollments (user_id, course_id, intake_date) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE id = id');
    $query->execute([$userId, $courseId, $intake]);
    echo 'Course access granted.' . PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
