<?php

declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

require dirname(__DIR__) . '/course/catalog.php';
require dirname(__DIR__) . '/backend/controller/learning.php';
require dirname(__DIR__) . '/course/certificates.php';

function cspsCheck(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
}
function cspsReject(callable $action, int $status): void {
    try { $action(); } catch (RuntimeException $error) {
        cspsCheck($error->getCode() === $status, 'Unexpected rejection: ' . $error->getMessage());
        return;
    }
    throw new RuntimeException('Expected assessment action to be rejected.');
}

$db = database();
ensureAssessmentAttemptSchema($db);
$courseQuery = $db->prepare("SELECT id FROM courses WHERE code = 'CSPS'");
$courseQuery->execute();
$courseId = (int) $courseQuery->fetchColumn();
$course = courseById($courseId);
cspsCheck($course !== null, 'CSPS course is missing.');
$bank = academyAssessmentQuestions($courseId);
cspsCheck(count($bank) === 60, 'CSPS should have exactly 60 active questions.');
$users = [];
try {
    foreach ([1, 2] as $n) {
        $db->prepare('INSERT INTO users (name, username, password_hash) VALUES (?, ?, ?)')->execute([
            'CSPS assessment test', 'csps-test-' . bin2hex(random_bytes(10)), password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT)
        ]);
        $users[] = (int) $db->lastInsertId();
    }
    $learnerId = $users[0];
    $db->prepare('INSERT INTO enrollments (user_id, course_id) VALUES (?, ?)')->execute([$learnerId, $courseId]);
    $enrollmentId = (int) $db->lastInsertId();
    $db->prepare('INSERT INTO lesson_progress (enrollment_id, lesson_id) SELECT ?, l.id FROM lessons l JOIN modules m ON m.id=l.module_id WHERE m.course_id=?')
        ->execute([$enrollmentId, $courseId]);
    $_SESSION = ['user_id' => $learnerId];

    $first = academyPlayerAssessment($courseId, $enrollmentId);
    $firstIds = array_map(static fn(array $question): int => (int) $question['id'], $first['questions']);
    cspsCheck(count($firstIds) === 50 && count(array_unique($firstIds)) === 50, 'An attempt must have 50 unique questions.');
    cspsCheck(count($first['answers']) === 50 && count(array_filter($first['answers'], static fn($answer): bool => $answer !== null)) === 0, 'New attempt should start with 50 blank answers.');

    $partial = array_fill(0, 50, null);
    $partial[0] = $first['questions'][0]['answer'];
    $partial[1] = ($first['questions'][1]['answer'] + 1) % count($first['questions'][1]['options']);
    saveAcademyLearning('assessment_save', $course, ['attempt_id' => $first['attempt_id'], 'answers' => json_encode($partial, JSON_THROW_ON_ERROR)]);
    $refreshed = academyPlayerAssessment($courseId, $enrollmentId);
    cspsCheck($refreshed['attempt_id'] === $first['attempt_id'], 'Refresh must preserve the attempt.');
    cspsCheck(array_map(static fn(array $question): int => (int) $question['id'], $refreshed['questions']) === $firstIds, 'Refresh must preserve question order and selection.');
    cspsCheck($refreshed['answers'] === $partial, 'Refresh must preserve saved answers.');

    $answers = [];
    foreach ($refreshed['questions'] as $index => $question) {
        $answers[] = $index < 39 ? $question['answer'] : (($question['answer'] + 1) % count($question['options']));
    }
    $failed = saveAcademyLearning('pass', $course, ['attempt_id' => $first['attempt_id'], 'answers' => json_encode($answers, JSON_THROW_ON_ERROR)]);
    cspsCheck(!$failed['passed'] && $failed['assessment']['score'] === 39 && $failed['assessment']['total'] === 50, '39/50 must fail.');
    cspsCheck(!isset($failed['assessment']['feedback']), 'Failed response must not include question-level feedback.');
    $stored = $db->prepare('SELECT result, status FROM assessment_attempts WHERE id=?');
    $stored->execute([$first['attempt_id']]);
    $failedRow = $stored->fetch();
    cspsCheck($failedRow['status'] === 'submitted' && count(json_decode($failedRow['result'], true, 512, JSON_THROW_ON_ERROR)['feedback']) === 50, 'Full result must be preserved privately in the database.');

    saveAcademyLearning('assessment_start', $course, []);
    $second = academyPlayerAssessment($courseId, $enrollmentId);
    cspsCheck(academyState($courseId)['assessment'] === null, 'An active retake should show the saved question form, not the prior result.');
    $secondIds = array_map(static fn(array $question): int => (int) $question['id'], $second['questions']);
    cspsCheck($second['attempt_id'] !== $first['attempt_id'] && $secondIds !== $firstIds, 'Retake should get another random set.');
    $answers = [];
    foreach ($second['questions'] as $index => $question) {
        $answers[] = $index < 40 ? $question['answer'] : (($question['answer'] + 1) % count($question['options']));
    }
    $passed = saveAcademyLearning('pass', $course, ['attempt_id' => $second['attempt_id'], 'answers' => json_encode($answers, JSON_THROW_ON_ERROR)]);
    cspsCheck($passed['passed'] && $passed['assessment']['score'] === 40, '40/50 must pass.');
    cspsCheck(count($passed['assessment']['feedback']) === 50, 'Passed results should include a 50-question review.');
    cspsCheck(!isset($passed['assessment']['feedback'][0]['correct_answer'], $passed['assessment']['feedback'][0]['explanation']), 'Public review must not include the answer key or explanations.');
    cspsCheck(!empty($passed['certificate_id']) && isset(earnedCertificates()[$courseId]), 'Passing should unlock the certificate.');
    $attemptCount = $db->prepare('SELECT COUNT(*) FROM assessment_attempts WHERE enrollment_id=?');
    $attemptCount->execute([$enrollmentId]);
    cspsCheck((int) $attemptCount->fetchColumn() === 2, 'Both attempts should remain on record.');
    cspsReject(fn() => saveAcademyLearning('assessment_start', $course, []), 409);

    $_SESSION = ['user_id' => $users[1]];
    cspsReject(fn() => saveAcademyLearning('pass', $course, ['attempt_id' => $second['attempt_id'], 'answers' => json_encode($answers)]), 403);
    echo "PASS: CSPS 60-question bank, persisted random attempts, refresh answers, 39/50 fail, retake, 40/50 pass, result privacy and certificate gating.\n";
} finally {
    foreach ($users as $userId) {
        $db->prepare('DELETE FROM certificates WHERE enrollment_id IN (SELECT id FROM enrollments WHERE user_id=?)')->execute([$userId]);
        $db->prepare('DELETE FROM assessment_attempts WHERE enrollment_id IN (SELECT id FROM enrollments WHERE user_id=?)')->execute([$userId]);
        $db->prepare('DELETE FROM lesson_progress WHERE enrollment_id IN (SELECT id FROM enrollments WHERE user_id=?)')->execute([$userId]);
        $db->prepare('DELETE FROM enrollments WHERE user_id=?')->execute([$userId]);
        $db->prepare('DELETE FROM users WHERE id=?')->execute([$userId]);
    }
    $_SESSION = [];
}
