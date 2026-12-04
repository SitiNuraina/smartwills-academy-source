<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/course/catalog.php';
require dirname(__DIR__) . '/backend/controller/learning.php';
require dirname(__DIR__) . '/course/certificates.php';
function ensure(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
}
function rejected(callable $action, int $code): void {
    try { $action(); } catch (RuntimeException $error) {
        ensure($error->getCode() === $code, 'Unexpected rejection: ' . $error->getMessage());
        return;
    }
    throw new RuntimeException('Expected rejection');
}
$db = database();
$users = [];
$courseIds = [];
try {
    $cspsQuery = $db->query("SELECT id, pass_rate FROM courses WHERE code = 'CSPS'");
    $cspsCourse = $cspsQuery->fetch();
    ensure($cspsCourse && (int) $cspsCourse['pass_rate'] === 80, 'CSPS pass rate should be 80%');
    $cspsPool = academyAssessmentQuestions((int) $cspsCourse['id']);
    ensure(count($cspsPool) === 60, 'CSPS should have 60 assessment questions');
    ensure(count(array_filter($cspsPool, static fn(array $question): bool => trim($question['explanation']) !== '')) === 60, 'Every CSPS question should have an explanation');
    $sampleFeedback = academyGradeAssessment([$cspsPool[0]], [$cspsPool[0]['answer']], 80);
    ensure($sampleFeedback['feedback'][0]['explanation'] === $cspsPool[0]['explanation'], 'Assessment feedback should include the saved explanation');
    foreach ([1, 2] as $number) {
        $db->prepare('INSERT INTO users (name, username, password_hash) VALUES (?, ?, ?)')->execute(['Storage test', 'test-' . bin2hex(random_bytes(10)), password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT)]);
        $users[] = (int) $db->lastInsertId();
    }
    foreach ([0, 99] as $price) {
        $db->prepare("INSERT INTO courses (code, title, price, status, category, pass_rate) VALUES (?, 'Storage test', ?, 'published', 'Certification', 80)")->execute(['TEST-' . bin2hex(random_bytes(8)), $price]);
        $id = (int) $db->lastInsertId();
        $courseIds[] = $id;
        $db->prepare("INSERT INTO modules (course_id, title, position) VALUES (?, 'Test module', 1)")->execute([$id]);
        $moduleId = (int) $db->lastInsertId();
        foreach ([1, 2] as $position) $db->prepare("INSERT INTO lessons (module_id, title, content, position) VALUES (?, 'Test lesson', ?, ?)")->execute([$moduleId, $position === 1 ? 'Test content' : null, $position]);
    }
    $courseId = $courseIds[0];
    $courses = loadAcademyCatalog($db);
    $course = courseById($courseId);
    ensure($course !== null, 'Test course lookup failed.');
    $_SESSION = ['user_id' => $users[0]];
    rejected(fn() => saveAcademyLearning('complete', $course, ['lesson' => 0]), 403);
    saveAcademyLearning('enrol', $course, []);
    saveAcademyLearning('enrol', $course, []);
    $batchedStates = academyStates();
    ensure(array_keys($batchedStates) === [$courseId], 'Batched states should include enrolled courses only');
    ensure($batchedStates[$courseId]['completed'] === 0 && !$batchedStates[$courseId]['passed'], 'Initial batched state is incorrect');
    rejected(fn() => saveAcademyLearning('complete', $course, ['lesson' => 1]), 400);
    rejected(fn() => saveAcademyLearning('complete', $course, ['lesson' => 0]), 403);
    saveAcademyLearning('complete', $course, ['lesson' => 0, 'video_completed' => '1']);
    saveAcademyLearning('complete', $course, ['lesson' => 0, 'video_completed' => '1']);
    ensure(academyState($courseId)['completed'] === 1, 'Duplicate completion');
    ensure(academyStates()[$courseId]['completed'] === 1, 'Batched state missed saved lesson progress');
    rejected(fn() => saveAcademyLearning('complete', $course, ['lesson' => 1]), 403);
    $_SESSION = [];
    ensure(!academyEnrolled($courseId), 'Logged-out access');
    $_SESSION = ['user_id' => $users[1]];
    ensure(!academyEnrolled($courseId) && academyState($courseId)['completed'] === 0, 'Cross-account progress');
    $_SESSION = ['user_id' => $users[0]];
    ensure(academyState($courseId)['completed'] === 1, 'Progress lost across sessions');
    $db->prepare('UPDATE lessons l JOIN modules m ON m.id=l.module_id SET l.content=? WHERE m.course_id=?')->execute(['Test content', $courseId]);
    saveAcademyLearning('complete', $course, ['lesson' => 1, 'video_completed' => '1']);
    saveAcademyLearning('complete', $course, ['lesson' => 1, 'video_completed' => '1']);
    ensure(empty(academyState($courseId)['certificate_id']), 'Certificate issued before assessment');
    $certificateCount = $db->prepare('SELECT COUNT(*) FROM certificates c JOIN enrollments e ON e.id=c.enrollment_id WHERE e.user_id=? AND e.course_id=?');
    $certificateCount->execute([$users[0], $courseId]);
    ensure((int)$certificateCount->fetchColumn() === 0, 'Premature certificate stored');
    rejected(fn() => saveAcademyLearning('pass', $course, ['answers' => '[0]']), 409);
    $db->prepare('INSERT INTO assessment_questions (course_id, question, options, correct_option, explanation, position) VALUES (?, ?, ?, 0, ?, 1)')->execute([$courseId, 'Test question', '["Correct","Incorrect"]', 'Test explanation']);
    ensure(!saveAcademyLearning('pass', $course, ['answers' => '[1]'])['passed'], 'Wrong answer passed');
    ensure(empty(academyState($courseId)['certificate_id']), 'Failed assessment awarded certificate');
    // An existing certificate from the old completion-only policy must stay inaccessible.
    $db->prepare('INSERT INTO certificates (enrollment_id, reference) VALUES (?, ?)')->execute([academyEnrollment($courseId)['id'], 'LEGACY-' . bin2hex(random_bytes(8))]);
    ensure(empty(academyState($courseId)['certificate_id']) && !isset(earnedCertificates()[$courseId]), 'Legacy certificate accessible before passing');
    $db->prepare('DELETE FROM certificates WHERE enrollment_id=?')->execute([academyEnrollment($courseId)['id']]);
    ensure(saveAcademyLearning('pass', $course, ['answers' => '[0]'])['passed'], 'Correct answer failed');
    $reference = academyState($courseId)['certificate_id'] ?? null;
    ensure($reference !== null && isset(earnedCertificates()[$courseId]), 'Passed assessment did not award certificate');
    $batchedPassedState = academyStates()[$courseId];
    ensure($batchedPassedState['passed'] && $batchedPassedState['assessment']['passed'], 'Batched state missed assessment result');
    ensure($batchedPassedState['certificate_id'] === $reference, 'Batched state missed certificate');
    saveAcademyLearning('pass', $course, ['answers' => '[0]']);
    saveAcademyLearning('complete', $course, ['lesson' => 1, 'video_completed' => '1']);
    ensure(academyState($courseId)['certificate_id'] === $reference, 'Duplicate certificate');
    $certificateCount->execute([$users[0], $courseId]);
    ensure((int)$certificateCount->fetchColumn() === 1, 'Duplicate certificate stored');
    rejected(fn() => saveAcademyLearning('enrol', courseById($courseIds[1]), []), 403);
    $_SESSION = ['user_id' => $users[1]];
    $lockedCourse = courseById($courseIds[1]);
    ensure($lockedCourse !== null, 'Locked test course lookup failed.');
    $lockedCourse['prerequisite'] = $course['code'];
    $lockedCourse['prerequisite_id'] = $courseId;
    rejected(fn() => saveAcademyLearning('enrol', $lockedCourse, []), 403);
    $_SESSION = ['user_id' => $users[0]];
    $db->prepare('UPDATE users SET active=0 WHERE id=?')->execute([$users[0]]);
    rejected(fn() => saveAcademyLearning('complete', $course, ['lesson' => 0, 'video_completed' => '1']), 401);
    echo 'PASS: persistent progress, account isolation, lesson order, unavailable content, paid access, assessment, certificates and inactive accounts.' . PHP_EOL;
} finally {
    // Clean up only fixtures created by this test.
    foreach ($users as $userId) {
        foreach (['certificates', 'assessment_attempts', 'lesson_progress'] as $table) $db->prepare('DELETE t FROM ' . $table . ' t JOIN enrollments e ON e.id=t.enrollment_id WHERE e.user_id=?')->execute([$userId]);
        $db->prepare('DELETE FROM enrollments WHERE user_id=?')->execute([$userId]);
        $db->prepare('DELETE FROM users WHERE id=?')->execute([$userId]);
    }
    foreach ($courseIds as $id) {
        $db->prepare('DELETE FROM assessment_questions WHERE course_id=?')->execute([$id]);
        $db->prepare('DELETE l FROM lessons l JOIN modules m ON m.id=l.module_id WHERE m.course_id=?')->execute([$id]);
        $db->prepare('DELETE FROM modules WHERE course_id=?')->execute([$id]);
        $db->prepare('DELETE FROM courses WHERE id=?')->execute([$id]);
    }
}
