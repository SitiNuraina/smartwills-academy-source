<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/learning.php';

function saveAcademyLearning(string $action, array $course, array $input): array
{
    if (!academySignedIn()) throw new RuntimeException('Please sign in first.', 401);
    if ($action === 'demo_complete' && !academyDemoOverrideEnabled()) throw new RuntimeException('Demo override is disabled.', 403);
    if ($action === 'enrol' && courseRegistrationComingSoon($course)) throw new RuntimeException('Registration Coming Soon', 403);
    if (courseIsLocked($course)) throw new RuntimeException('Complete the prerequisite course first.', 403);
    if (!academyLessons($course)) throw new RuntimeException('Lessons are not available yet.', 409);
    $db = database();
    $db->beginTransaction();
    try {
        if ($action === 'enrol') {
            $intake = validateCourseIntake($course['code'], $input['intake_date'] ?? null);
            if ((float)($course['payment_amount'] ?? 0) > 0) {
                $paid = $db->prepare("SELECT id FROM demo_payments WHERE user_id=? AND course_id=? AND status='succeeded'");
                $paid->execute([$_SESSION['user_id'], $course['id']]);
                if (!$paid->fetchColumn()) throw new RuntimeException('Complete demo payment before enrolling.', 403);
            }
            $query = $db->prepare('INSERT INTO enrollments (user_id, course_id, intake_date) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE id = id');
            $query->execute([$_SESSION['user_id'], $course['id'], $intake]);
        } 
        elseif (in_array($action, ['complete', 'pass', 'demo_complete'], true)) {
            // Serialize writes for this learner/course to avoid duplicate progress or awards.
            $query = $db->prepare('SELECT id FROM enrollments WHERE user_id = ? AND course_id = ? FOR UPDATE');
            $query->execute([$_SESSION['user_id'], $course['id']]);
            $enrollmentId = $query->fetchColumn();
            if (!$enrollmentId) throw new RuntimeException('Enrol before accessing lessons.', 403);
            $query = $db->prepare('SELECT l.* FROM lessons l JOIN modules m ON m.id = l.module_id WHERE m.course_id = ? ORDER BY m.position, m.id, l.position, l.id');
            $query->execute([$course['id']]);
            $lessons = $query->fetchAll();
            $state = academyState($course['id']);
            if ($action === 'demo_complete') {
                $query = $db->prepare('INSERT INTO lesson_progress (enrollment_id, lesson_id) SELECT ?, ? WHERE NOT EXISTS (SELECT 1 FROM lesson_progress WHERE enrollment_id=? AND lesson_id=?)');
                foreach ($lessons as $lesson) $query->execute([$enrollmentId, $lesson['id'], $enrollmentId, $lesson['id']]);
            }
            elseif ($action === 'complete') {
                $position = filter_var($input['lesson'] ?? null, FILTER_VALIDATE_INT);
                if ($position === false || $position === null || !isset($lessons[$position]) || $position > $state['completed']) throw new RuntimeException('Complete lessons in order.', 400);
                if (trim($lessons[$position]['content'] ?? '') === '') throw new RuntimeException('This lesson content is not available yet.', 409);
                if (($input['video_completed'] ?? null) !== '1') throw new RuntimeException('Watch the full lesson video before marking it complete.', 403);
                $query = $db->prepare('INSERT INTO lesson_progress (enrollment_id, lesson_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE lesson_id = lesson_id');
                $query->execute([$enrollmentId, $lessons[$position]['id']]);
            } 
            else {
                if ($state['completed'] !== count($lessons)) throw new RuntimeException('Complete all lessons first.', 403);
                $questions = academyAssessmentQuestionsForAttempt((int) $course['id'], (int) $enrollmentId);
                if (!$questions) throw new RuntimeException('Assessment is not available yet.', 409);
                $answers = is_string($input['answers'] ?? null) ? json_decode($input['answers'], true) : null;
                $result = academyGradeAssessment($questions, $answers, $course['details']['pass_rate']);
                if ($result === null) throw new RuntimeException('Answer every question before submitting.', 400);
                $result['question_ids'] = array_map(static fn(array $question): int => (int) $question['id'], $questions);
                if (!$state['passed']) {
                    $query = $db->prepare('INSERT INTO assessment_attempts (enrollment_id, answers, result, passed) VALUES (?, ?, ?, ?)');
                    $query->execute([$enrollmentId, json_encode($answers, JSON_THROW_ON_ERROR), json_encode($result, JSON_THROW_ON_ERROR), (int) $result['passed']]);
                }
                if (($state['passed'] || $result['passed']) && courseAwardsCertificate($course)) {
                    $query = $db->prepare('INSERT INTO certificates (enrollment_id, reference) VALUES (?, ?) ON DUPLICATE KEY UPDATE enrollment_id = enrollment_id');
                    $query->execute([$enrollmentId, 'AS-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(8)))]);
                }
            }
        } 
        else {
            throw new RuntimeException('Invalid action.', 400);
        }
        $result = academyState($course['id']);
        $db->commit();
        return $result;
        
    } catch (Throwable $error) {
        if ($db->inTransaction()) $db->rollBack();
        throw $error;
    }
}
