<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once __DIR__ . '/intakes.php';

if (PHP_SAPI !== 'cli') header('Cache-Control: no-store');

function academySignedIn(): bool { 
    return currentUser() !== null; 
}

function academyDemoOverrideEnabled(): bool {
    return getenv('ACADEMY_DEMO_OVERRIDE') === '1'
        || in_array($_SERVER['SERVER_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
}

function courseAwardsCertificate(array $course): bool {
    return ($course['category'] ?? '') === 'Certification';
}

function academyEnrollment($courseId): ?array {
    if (!academySignedIn()) return null;
    $query = database()->prepare('SELECT * FROM enrollments WHERE user_id = ? AND course_id = ?');
    $query->execute([$_SESSION['user_id'], $courseId]);
    return $query->fetch() ?: null;
}

function academyEnrolled($courseId): bool { 
    return academyEnrollment($courseId) !== null; 
}

function academyEnrollments(): array {
    if (!academySignedIn()) return [];
    $query = database()->prepare('SELECT course_id FROM enrollments WHERE user_id = ? ORDER BY enrolled_at, id');
    $query->execute([$_SESSION['user_id']]);
    return $query->fetchAll(PDO::FETCH_COLUMN);
}

function academyStates(): array {
    if (!academySignedIn()) return [];

    $query = database()->prepare('SELECT id, course_id FROM enrollments WHERE user_id = ? ORDER BY enrolled_at, id');
    $query->execute([$_SESSION['user_id']]);
    $enrollments = $query->fetchAll();
    if (!$enrollments) return [];

    $states = [];
    foreach ($enrollments as $enrollment) {
        $courseId = (int) $enrollment['course_id'];
        $states[$courseId] = ['completed' => 0, 'passed' => false, 'assessment' => null];
    }

    $progress = database()->prepare(
        'SELECT e.course_id, lp.completed_at
         FROM enrollments e
         JOIN modules m ON m.course_id = e.course_id
         JOIN lessons l ON l.module_id = m.id
         LEFT JOIN lesson_progress lp ON lp.enrollment_id = e.id AND lp.lesson_id = l.id
         WHERE e.user_id = ?
         ORDER BY e.course_id, m.position, m.id, l.position, l.id'
    );
    $progress->execute([$_SESSION['user_id']]);
    $stopped = [];
    foreach ($progress->fetchAll() as $lesson) {
        $courseId = (int) $lesson['course_id'];
        if ($lesson['completed_at'] === null) {
            $stopped[$courseId] = true;
        } elseif (!isset($stopped[$courseId])) {
            $states[$courseId]['completed']++;
        }
    }

    $attempts = database()->prepare(
        'SELECT e.course_id, a.result, a.passed
         FROM enrollments e
         JOIN assessment_attempts a ON a.enrollment_id = e.id
         WHERE e.user_id = ?
         ORDER BY e.course_id, a.passed DESC, a.id DESC'
    );
    $attempts->execute([$_SESSION['user_id']]);
    $attemptedCourses = [];
    foreach ($attempts->fetchAll() as $attempt) {
        $courseId = (int) $attempt['course_id'];
        if (isset($attemptedCourses[$courseId])) continue;
        $states[$courseId]['assessment'] = json_decode($attempt['result'], true, 512, JSON_THROW_ON_ERROR);
        $states[$courseId]['passed'] = (bool) $attempt['passed'];
        $attemptedCourses[$courseId] = true;
    }

    $certificates = database()->prepare(
        'SELECT e.course_id, c.reference, c.issued_at
         FROM enrollments e
         JOIN certificates c ON c.enrollment_id = e.id
         WHERE e.user_id = ?'
    );
    $certificates->execute([$_SESSION['user_id']]);
    foreach ($certificates->fetchAll() as $certificate) {
        $courseId = (int) $certificate['course_id'];
        if ($states[$courseId]['passed']) {
            $states[$courseId]['certificate_id'] = $certificate['reference'];
            $states[$courseId]['completed_at'] = $certificate['issued_at'];
        }
    }

    return $states;
}

function academyState($courseId): array {
    $state = ['completed' => 0, 'passed' => false, 'assessment' => null];
    $enrollment = academyEnrollment($courseId);
    if (!$enrollment) return $state;
    $query = database()->prepare('SELECT l.id, lp.completed_at FROM lessons l JOIN modules m ON m.id = l.module_id LEFT JOIN lesson_progress lp ON lp.lesson_id = l.id AND lp.enrollment_id = ? WHERE m.course_id = ? ORDER BY m.position, m.id, l.position, l.id');
    $query->execute([$enrollment['id'], $courseId]);
    foreach ($query->fetchAll() as $lesson) {
        if ($lesson['completed_at'] === null) break;
        $state['completed']++;
    }
    $query = database()->prepare('SELECT result, passed, answers FROM assessment_attempts WHERE enrollment_id = ? ORDER BY passed DESC, id DESC LIMIT 1');
    $query->execute([$enrollment['id']]);
    if ($attempt = $query->fetch()) {
        $state['assessment'] = json_decode($attempt['result'], true, 512, JSON_THROW_ON_ERROR);
        $answers = json_decode($attempt['answers'], true, 512, JSON_THROW_ON_ERROR);
        $questionIds = $state['assessment']['question_ids'] ?? null;
        $questions = academyAssessmentQuestions((int) $courseId, is_array($questionIds) ? $questionIds : null);
        foreach ($state['assessment']['feedback'] ?? [] as $index => $feedback) {
            $feedback['answer'] ??= $answers[$index] ?? null;
            $feedback['correct_answer'] ??= $questions[$index]['answer'] ?? null;
            $state['assessment']['feedback'][$index] = $feedback;
        }
        $state['passed'] = (bool) $attempt['passed'];
    }
    $query = database()->prepare('SELECT reference, issued_at FROM certificates WHERE enrollment_id = ?');
    $query->execute([$enrollment['id']]);
    if (($certificate = $query->fetch()) && $state['passed']) {
        $state['certificate_id'] = $certificate['reference'];
        $state['completed_at'] = $certificate['issued_at'];
    }
    return $state;
}

function academyModules($course): array { return $course['player_modules']; }

function academyLessons($course): array {
    $modules = academyModules($course);
    return $modules ? array_merge(...array_column($modules, 'lessons')) : [];
}

function academyLessonMinutes($course): array { return $course['lesson_minutes']; }

function academyAssessmentQuestions(int $courseId, ?array $questionIds = null): array {
    $query = database()->prepare('SELECT * FROM assessment_questions WHERE course_id = ? ORDER BY position, id');
    $query->execute([$courseId]);
    $questions = $query->fetchAll();
    if ($questionIds !== null) {
        $byId = [];
        foreach ($questions as $question) $byId[(int) $question['id']] = $question;
        $questions = [];
        foreach ($questionIds as $questionId) {
            if (isset($byId[(int) $questionId])) $questions[] = $byId[(int) $questionId];
        }
    }
    foreach ($questions as &$question) {
        $question['options'] = json_decode($question['options'], true, 512, JSON_THROW_ON_ERROR);
        $question['answer'] = (int) $question['correct_option'];
    }
    return $questions;
}

function academyAssessmentQuestionsForAttempt(int $courseId, int $enrollmentId): array {
    $questions = academyAssessmentQuestions($courseId);
    $course = database()->prepare('SELECT code FROM courses WHERE id = ?');
    $course->execute([$courseId]);
    if ($course->fetchColumn() !== 'CSPS') return $questions;
    if (count($questions) !== 60) throw new RuntimeException('The CSPS assessment requires exactly 60 questions.', 409);

    $poolIds = array_map(static fn(array $question): int => (int) $question['id'], $questions);
    $isValidSelection = static function ($selection) use ($poolIds): bool {
        if (!is_array($selection) || count($selection) !== 50) return false;
        $selection = array_map('intval', $selection);
        return count(array_unique($selection)) === 50 && !array_diff($selection, $poolIds);
    };

    $_SESSION['academy_assessment_question_ids'] ??= [];
    $selection = $_SESSION['academy_assessment_question_ids'][$enrollmentId] ?? null;
    if (!$isValidSelection($selection)) {
        $attempt = database()->prepare('SELECT result FROM assessment_attempts WHERE enrollment_id = ? ORDER BY passed DESC, id DESC LIMIT 1');
        $attempt->execute([$enrollmentId]);
        $previousResult = $attempt->fetchColumn();
        $previousQuestionIds = $previousResult === false
            ? null
            : json_decode($previousResult, true, 512, JSON_THROW_ON_ERROR)['question_ids'] ?? null;
        $selection = $isValidSelection($previousQuestionIds) ? array_map('intval', $previousQuestionIds) : null;
    }
    if (!$isValidSelection($selection)) {
        $selection = $poolIds;
        shuffle($selection);
        $selection = array_slice($selection, 0, 50);
    }
    $_SESSION['academy_assessment_question_ids'][$enrollmentId] = $selection;

    return academyAssessmentQuestions($courseId, $selection);
}

function academyPlayerAssessment(int $courseId, int $enrollmentId): array {
    try {
        return ['questions' => academyAssessmentQuestionsForAttempt($courseId, $enrollmentId), 'error' => null];
    } catch (RuntimeException $error) {
        if ($error->getCode() !== 409) throw $error;
        error_log('Assessment unavailable for course ' . $courseId . ': ' . $error->getMessage());
        return ['questions' => [], 'error' => 'Assessment is temporarily unavailable. You can still review your lessons.'];
    }
}

function academyGradeAssessment(array $questions, $answers, int $passRate): ?array {
    if (!$questions || !is_array($answers) || !array_is_list($answers) || count($answers) !== count($questions) || $passRate < 1 || $passRate > 100) return null;
    $score = 0;
    $feedback = [];
    foreach ($questions as $index => $question) {
        if (!is_int($answers[$index]) || !array_key_exists($answers[$index], $question['options'])) return null;
        $correct = $answers[$index] === $question['answer'];
        $score += (int) $correct;
        $feedback[] = [
            'correct' => $correct,
            'answer' => $answers[$index],
            'correct_answer' => $question['answer'],
            'explanation' => $question['explanation'],
        ];
    }
    return ['score' => $score, 'total' => count($questions), 'passed' => $score * 100 >= $passRate * count($questions), 'feedback' => $feedback];
}
