<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/learning.php';

function saveAcademyLearning(string $action, array $course, array $input): array
{
    if (!academySignedIn()) throw new RuntimeException('Please sign in first.', 401);
    ensureDemoAccessSchema(database());
    if ($action === 'demo_complete' && (($course['code'] ?? '') !== 'CSPS' || !academyDemoPrivileged())) throw new RuntimeException('Demo override is restricted to the authorised CSPS demo account.', 403);
    if ($action === 'enrol' && courseRegistrationComingSoon($course)) throw new RuntimeException('Registration Coming Soon', 403);
    if ($action === 'enrol' && ($course['code'] ?? '') === 'CSPS') {
        $user = currentUser();
        if (!academyDemoPrivileged($user)) throw new RuntimeException('CSPS access requires verified payment.', 403);
        academyCreateCspsDemoEnrollment(database(), (int)$user['id'], $input['intake_date'] ?? null);
        return ['enrolled' => true, 'demo' => true];
    }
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
        elseif (in_array($action, ['complete', 'pass', 'assessment_start', 'assessment_save', 'demo_complete'], true)) {
            // Serialize writes for this learner/course to avoid duplicate progress or awards.
            $query = $db->prepare('SELECT id FROM enrollments WHERE user_id = ? AND course_id = ? FOR UPDATE');
            $query->execute([$_SESSION['user_id'], $course['id']]);
            $enrollmentId = $query->fetchColumn();
            if (!$enrollmentId) throw new RuntimeException('Enrol before accessing lessons.', 403);
            if ($action === 'demo_complete') {
                $access = $db->prepare("SELECT access_type FROM enrollments WHERE id=? AND user_id=? AND course_id=3");
                $access->execute([$enrollmentId, $_SESSION['user_id']]);
                if ($access->fetchColumn() !== 'demo') throw new RuntimeException('Demo override requires a CSPS demo enrolment.', 403);
            }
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
                if (($input['video_completed'] ?? null) !== '1') throw new RuntimeException('Finish the lesson video before marking it complete.', 403);
                $query = $db->prepare('INSERT INTO lesson_progress (enrollment_id, lesson_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE lesson_id = lesson_id');
                $query->execute([$enrollmentId, $lessons[$position]['id']]);
            } 
            elseif (in_array($action, ['pass', 'assessment_start', 'assessment_save'], true)) {
                if (!$state['passed'] && $state['completed'] !== count($lessons)) throw new RuntimeException('Complete all lesson videos before taking the assessment.', 403);
                $isCsps = ($course['code'] ?? '') === 'CSPS';
                if (in_array($action, ['assessment_start', 'assessment_save'], true) && !$isCsps) throw new RuntimeException('Invalid assessment action.', 400);
                if ($action === 'assessment_start') {
                    if ($state['passed']) throw new RuntimeException('You have already passed this assessment.', 409);
                    $latest = $db->prepare('SELECT id, status, passed FROM assessment_attempts WHERE enrollment_id = ? ORDER BY id DESC LIMIT 1');
                    $latest->execute([$enrollmentId]);
                    $previous = $latest->fetch();
                    if ($previous && $previous['status'] === 'in_progress') {
                        // Reuse the open attempt; only a submitted failure starts a new one.
                    } else {
                        $bank = academyAssessmentQuestions((int) $course['id']);
                        if (count($bank) !== 60) throw new RuntimeException('The CSPS assessment requires exactly 60 active questions.', 409);
                        academyCreateCspsAssessmentAttempt((int) $course['id'], (int) $enrollmentId, $bank);
                    }
                } elseif ($action === 'assessment_save') {
                    $latest = $db->prepare("SELECT id, question_ids, status FROM assessment_attempts WHERE enrollment_id = ? ORDER BY id DESC LIMIT 1 FOR UPDATE");
                    $latest->execute([$enrollmentId]);
                    $attempt = $latest->fetch();
                    if (!$attempt || $attempt['status'] !== 'in_progress' || (int) $attempt['id'] !== (int) ($input['attempt_id'] ?? 0)) throw new RuntimeException('This assessment attempt is no longer available.', 409);
                    $ids = json_decode($attempt['question_ids'], true, 512, JSON_THROW_ON_ERROR);
                    $questions = academyAssessmentQuestions((int) $course['id'], $ids);
                    $answers = is_string($input['answers'] ?? null) ? json_decode($input['answers'], true) : null;
                    if (!$questions || !is_array($answers) || !array_is_list($answers) || count($answers) !== count($questions)) throw new RuntimeException('Assessment answers are invalid.', 400);
                    foreach ($answers as $index => $answer) {
                        if ($answer !== null && (!is_int($answer) || !array_key_exists($answer, $questions[$index]['options']))) throw new RuntimeException('Assessment answers are invalid.', 400);
                    }
                    $update = $db->prepare("UPDATE assessment_attempts SET answers = ? WHERE id = ? AND enrollment_id = ? AND status = 'in_progress'");
                    $update->execute([json_encode($answers, JSON_THROW_ON_ERROR), $attempt['id'], $enrollmentId]);
                } else {
                    $answers = is_string($input['answers'] ?? null) ? json_decode($input['answers'], true) : null;
                    if ($isCsps) {
                        $latest = $db->prepare("SELECT id, question_ids, status FROM assessment_attempts WHERE enrollment_id = ? ORDER BY id DESC LIMIT 1 FOR UPDATE");
                        $latest->execute([$enrollmentId]);
                        $attempt = $latest->fetch();
                        if (!$attempt || $attempt['status'] !== 'in_progress' || (int) $attempt['id'] !== (int) ($input['attempt_id'] ?? 0)) throw new RuntimeException('This assessment attempt is no longer available.', 409);
                        $questions = academyAssessmentQuestions((int) $course['id'], json_decode($attempt['question_ids'], true, 512, JSON_THROW_ON_ERROR));
                        if (!is_array($answers) || count($answers) !== 50) throw new RuntimeException('Answer every question before submitting.', 400);
                    } else {
                        $questions = academyAssessmentQuestionsForAttempt((int) $course['id'], (int) $enrollmentId);
                    }
                    if (!$questions) throw new RuntimeException('Assessment is not available yet.', 409);
                    $result = academyGradeAssessment($questions, $answers, $course['details']['pass_rate']);
                    if ($result === null) throw new RuntimeException('Answer every question before submitting.', 400);
                    $result['question_ids'] = array_map(static fn(array $question): int => (int) $question['id'], $questions);
                    if (!$state['passed']) {
                        if ($isCsps) {
                            $update = $db->prepare("UPDATE assessment_attempts SET answers = ?, result = ?, passed = ?, status = 'submitted' WHERE id = ? AND enrollment_id = ? AND status = 'in_progress'");
                            $update->execute([json_encode($answers, JSON_THROW_ON_ERROR), json_encode($result, JSON_THROW_ON_ERROR), (int) $result['passed'], $attempt['id'], $enrollmentId]);
                        } else {
                            $query = $db->prepare("INSERT INTO assessment_attempts (enrollment_id, answers, result, passed, question_ids, status) VALUES (?, ?, ?, ?, ?, 'submitted')");
                            $query->execute([$enrollmentId, json_encode($answers, JSON_THROW_ON_ERROR), json_encode($result, JSON_THROW_ON_ERROR), (int) $result['passed'], json_encode($result['question_ids'], JSON_THROW_ON_ERROR)]);
                        }
                    }
                    if (($state['passed'] || $result['passed']) && courseAwardsCertificate($course)) {
            $demo = $db->prepare("SELECT access_type FROM enrollments WHERE id=?");
            $demo->execute([$enrollmentId]);
            $isDemo = $demo->fetchColumn() === 'demo';
            $reference = ($isDemo ? 'DEMO-TEST-' : 'AS-') . date('Y') . '-' . strtoupper(bin2hex(random_bytes(8)));
            $query = $db->prepare('INSERT INTO certificates (enrollment_id, reference, is_demo) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE enrollment_id = enrollment_id');
            $query->execute([$enrollmentId, $reference, (int)$isDemo]);
                    }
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
