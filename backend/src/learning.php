<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once __DIR__ . '/intakes.php';

if (PHP_SAPI !== 'cli') header('Cache-Control: no-store');

function academySignedIn(): bool { 
    return currentUser() !== null; 
}

function academyDemoOverrideEnabled(): bool {
    $config = databaseConfig();
    return academyDemoEnvironmentAllowed((string)($config['environment'] ?? 'production'), $config['demo_mode'] ?? false);
}

function academyDemoEnvironmentAllowed(string $environment, $enabled): bool {
    return in_array(strtolower(trim($environment)), ['development', 'staging'], true)
        && filter_var($enabled, FILTER_VALIDATE_BOOLEAN);
}

function academyDemoIdentityAllowed(array $user): bool {
    return (int)($user['demo_privileged'] ?? 0) === 1
        && strtolower(trim((string)($user['email'] ?? ''))) === 'demo@smartwills.com';
}

function academyDemoPrivileged(?array $user = null): bool {
    if (!academyDemoOverrideEnabled()) return false;
    $user ??= currentUser();
    return $user !== null && academyDemoIdentityAllowed($user);
}

function academyCreateCspsDemoEnrollment(PDO $db, int $userId, ?string $intakeDate = null): void {
    if (!academyDemoOverrideEnabled()) throw new RuntimeException('CSPS demo access is disabled.', 403);
    ensureDemoAccessSchema($db);
    $db->beginTransaction();
    try {
        $query = $db->prepare("SELECT id, email, demo_privileged, active FROM users WHERE id=? FOR UPDATE");
        $query->execute([$userId]);
        $user = $query->fetch();
        if (!$user || (int)$user['active'] !== 1 || (int)$user['demo_privileged'] !== 1 || strtolower($user['email']) !== 'demo@smartwills.com') {
            throw new RuntimeException('This account is not authorised for CSPS demo access.', 403);
        }
        $course = $db->query("SELECT id, code FROM courses WHERE code='CSPS' AND status='published' FOR UPDATE")->fetch();
        if (!$course || (int)$course['id'] !== 3) throw new RuntimeException('CSPS course configuration is unavailable.', 409);
        $intakeDate = validateCourseIntake('CSPS', $intakeDate);
        $existing = $db->prepare('SELECT access_type FROM enrollments WHERE user_id=? AND course_id=3 FOR UPDATE');
        $existing->execute([$userId]);
        $existingType = $existing->fetchColumn();
        if ($existingType === 'paid') throw new RuntimeException('This CSPS account already has a paid enrolment.', 409);
        if ($existingType === false) {
            $insert = $db->prepare("INSERT INTO enrollments(user_id,course_id,intake_date,access_type) VALUES(?,3,?,'demo')");
            $insert->execute([$userId, $intakeDate]);
        }
        $db->prepare('DELETE FROM pending_checkouts WHERE user_id=? AND course_id=3')->execute([$userId]);
        error_log('CSPS demo enrollment granted for privileged account user_id=' . $userId);
        $db->commit();
    } catch (Throwable $error) {
        if ($db->inTransaction()) $db->rollBack();
        throw $error;
    }
}

function academyEnsureCspsDemoSession(int $courseId): void {
    if ($courseId !== 3 || !academyDemoOverrideEnabled()) return;
    $user = currentUser();
    if (!$user || ($user['role'] ?? '') !== 'student' || !academyDemoIdentityAllowed($user)) return;
    $db = database();
    ensureDemoAccessSchema($db);
    ensureDemoCourseSessionSchema($db);
    $userId = (int)$user['id'];
    $ownsTransaction = !$db->inTransaction();
    if ($ownsTransaction) $db->beginTransaction();
    $didReset = false;
    try {
        // Locking the account serializes refreshes and concurrent tabs for this demo user.
        $userQuery = $db->prepare("SELECT id FROM users WHERE id=? AND email='demo@smartwills.com' AND demo_privileged=1 AND active=1 AND role='student' FOR UPDATE");
        $userQuery->execute([$userId]);
        if (!$userQuery->fetchColumn()) { if ($ownsTransaction) $db->commit(); return; }

        $enrollmentQuery = $db->prepare("SELECT e.id, e.access_type FROM enrollments e JOIN courses c ON c.id=e.course_id WHERE e.user_id=? AND e.course_id=3 AND c.code='CSPS' FOR UPDATE");
        $enrollmentQuery->execute([$userId]);
        $enrollment = $enrollmentQuery->fetch();
        if (!$enrollment || $enrollment['access_type'] !== 'demo') { if ($ownsTransaction) $db->commit(); return; }
        $enrollmentId = (int)$enrollment['id'];

        $db->prepare("INSERT INTO academy_demo_course_sessions(user_id,course_id,session_started_at,session_expires_at,last_reset_at) VALUES(?,3,UTC_TIMESTAMP(),DATE_ADD(UTC_TIMESTAMP(), INTERVAL 24 HOUR),UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE user_id=VALUES(user_id)")->execute([$userId]);
        $sessionQuery = $db->prepare('SELECT session_expires_at <= UTC_TIMESTAMP() AS expired FROM academy_demo_course_sessions WHERE user_id=? AND course_id=3 FOR UPDATE');
        $sessionQuery->execute([$userId]);
        if ((int)$sessionQuery->fetchColumn() === 1) {
            $deleteProgress = $db->prepare('DELETE lp FROM lesson_progress lp JOIN lessons l ON l.id=lp.lesson_id JOIN modules m ON m.id=l.module_id WHERE lp.enrollment_id=? AND m.course_id=3');
            $deleteProgress->execute([$enrollmentId]);
            $db->prepare('DELETE FROM assessment_attempts WHERE enrollment_id=?')->execute([$enrollmentId]);
            $db->prepare("DELETE FROM certificates WHERE enrollment_id=? AND (is_demo=1 OR reference LIKE 'DEMO-TEST-%')")->execute([$enrollmentId]);
            $db->prepare('UPDATE academy_demo_course_sessions SET session_started_at=UTC_TIMESTAMP(),session_expires_at=DATE_ADD(UTC_TIMESTAMP(), INTERVAL 24 HOUR),last_reset_at=UTC_TIMESTAMP() WHERE user_id=? AND course_id=3')->execute([$userId]);
            $didReset = true;
        }
        if ($ownsTransaction) $db->commit();
        if ($didReset) error_log('CSPS demo learning session reset after expiry for user_id=' . $userId);
    } catch (Throwable $error) {
        if ($ownsTransaction && $db->inTransaction()) $db->rollBack();
        throw $error;
    }
}

function courseAwardsCertificate(array $course): bool {
    return ($course['category'] ?? '') === 'Certification';
}

function academyEnrollment($courseId): ?array {
    if (!academySignedIn()) return null;
    ensureDemoAccessSchema(database());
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
    academyEnsureCspsDemoSession(3);
    ensureAssessmentAttemptSchema(database());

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
         WHERE e.user_id = ? AND a.status = \'submitted\'
         ORDER BY e.course_id, a.id DESC'
    );
    $attempts->execute([$_SESSION['user_id']]);
    $attemptedCourses = [];
    foreach ($attempts->fetchAll() as $attempt) {
        $courseId = (int) $attempt['course_id'];
        if (isset($attemptedCourses[$courseId])) continue;
        $states[$courseId]['assessment'] = academyPublicAssessmentResult(
            json_decode($attempt['result'], true, 512, JSON_THROW_ON_ERROR),
            (bool) $attempt['passed']
        );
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
    if (!database()->inTransaction()) academyEnsureCspsDemoSession((int)$courseId);
    ensureAssessmentAttemptSchema(database());
    $state = ['completed' => 0, 'passed' => false, 'assessment' => null];
    $enrollment = academyEnrollment($courseId);
    if (!$enrollment) return $state;
    $query = database()->prepare('SELECT l.id, lp.completed_at FROM lessons l JOIN modules m ON m.id = l.module_id LEFT JOIN lesson_progress lp ON lp.lesson_id = l.id AND lp.enrollment_id = ? WHERE m.course_id = ? ORDER BY m.position, m.id, l.position, l.id');
    $query->execute([$enrollment['id'], $courseId]);
    foreach ($query->fetchAll() as $lesson) {
        if ($lesson['completed_at'] === null) break;
        $state['completed']++;
    }
    $query = database()->prepare('SELECT result, passed, status FROM assessment_attempts WHERE enrollment_id = ? ORDER BY id DESC LIMIT 1');
    $query->execute([$enrollment['id']]);
    if ($attempt = $query->fetch()) {
        if ($attempt['status'] === 'submitted') {
            $storedResult = json_decode($attempt['result'], true, 512, JSON_THROW_ON_ERROR);
            $state['passed'] = (bool) $attempt['passed'];
            $state['assessment'] = academyPublicAssessmentResult($storedResult, $state['passed']);
        }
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

function academyPublicAssessmentResult(array $result, bool $passed): array {
    $public = [
        'score' => (int) ($result['score'] ?? 0),
        'total' => (int) ($result['total'] ?? 0),
        'passed' => $passed,
    ];
    if ($passed) {
        $public['feedback'] = array_map(static fn(array $feedback): array => [
            'correct' => (bool) ($feedback['correct'] ?? false),
            'answer' => (int) ($feedback['answer'] ?? 0),
        ], $result['feedback'] ?? []);
    }
    return $public;
}

function academyAssessmentQuestions(int $courseId, ?array $questionIds = null): array {
    $sql = 'SELECT * FROM assessment_questions WHERE course_id = ?';
    if ($questionIds === null) $sql .= ' AND active = 1';
    $sql .= ' ORDER BY position, id';
    $query = database()->prepare($sql);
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

function academyAssessmentAttemptForEnrollment(int $courseId, int $enrollmentId): array {
    ensureAssessmentAttemptSchema(database());
    $questions = academyAssessmentQuestions($courseId);
    $course = database()->prepare('SELECT code FROM courses WHERE id = ?');
    $course->execute([$courseId]);
    if ($course->fetchColumn() !== 'CSPS') return ['questions' => $questions, 'attempt_id' => null, 'answers' => [], 'status' => null];
    if (count($questions) !== 60) throw new RuntimeException('The CSPS assessment requires exactly 60 active questions.', 409);
    $db = database();
    $ownedTransaction = !$db->inTransaction();
    if ($ownedTransaction) $db->beginTransaction();
    try {
        $enrollment = $db->prepare('SELECT id FROM enrollments WHERE id = ? AND course_id = ? FOR UPDATE');
        $enrollment->execute([$enrollmentId, $courseId]);
        if (!$enrollment->fetchColumn()) throw new RuntimeException('Enrol before accessing lessons.', 403);
        $attemptQuery = $db->prepare('SELECT id, question_ids, answers, result, passed, status FROM assessment_attempts WHERE enrollment_id = ? ORDER BY id DESC LIMIT 1');
        $attemptQuery->execute([$enrollmentId]);
        $attempt = $attemptQuery->fetch();
        if (!$attempt) $attempt = academyCreateCspsAssessmentAttempt($courseId, $enrollmentId, $questions);
        if ($ownedTransaction) $db->commit();
    } catch (Throwable $error) {
        if ($ownedTransaction && $db->inTransaction()) $db->rollBack();
        throw $error;
    }
    $result = json_decode($attempt['result'], true, 512, JSON_THROW_ON_ERROR);
    $questionIds = is_string($attempt['question_ids']) ? json_decode($attempt['question_ids'], true, 512, JSON_THROW_ON_ERROR) : ($result['question_ids'] ?? null);
    if (!is_array($questionIds) || count($questionIds) !== 50 || count(array_unique(array_map('intval', $questionIds))) !== 50) {
        throw new RuntimeException('This CSPS assessment attempt is invalid.', 409);
    }
    $answers = json_decode($attempt['answers'], true, 512, JSON_THROW_ON_ERROR);
    return [
        'questions' => academyAssessmentQuestions($courseId, $questionIds),
        'attempt_id' => (int) $attempt['id'],
        'answers' => is_array($answers) ? $answers : [],
        'status' => $attempt['status'],
    ];
}

function academyAssessmentQuestionsForAttempt(int $courseId, int $enrollmentId): array {
    return academyAssessmentAttemptForEnrollment($courseId, $enrollmentId)['questions'];
}

function academyCreateCspsAssessmentAttempt(int $courseId, int $enrollmentId, ?array $questions = null): array {
    $questions ??= academyAssessmentQuestions($courseId);
    if (count($questions) !== 60) throw new RuntimeException('The CSPS assessment requires exactly 60 active questions.', 409);
    $ids = array_map(static fn(array $question): int => (int) $question['id'], $questions);
    $previousQuery = database()->prepare('SELECT question_ids FROM assessment_attempts WHERE enrollment_id = ? ORDER BY id DESC LIMIT 1');
    $previousQuery->execute([$enrollmentId]);
    $previousIds = $previousQuery->fetchColumn();
    $previousSet = $previousIds === false || $previousIds === null ? [] : json_decode($previousIds, true, 512, JSON_THROW_ON_ERROR);
    $previousSet = is_array($previousSet) ? array_map('intval', $previousSet) : [];
    sort($previousSet);
    do {
        $selection = $ids;
        shuffle($selection);
        $selection = array_slice($selection, 0, 50);
        $comparison = $selection;
        sort($comparison);
    } while (count($previousSet) === 50 && $comparison === $previousSet);
    $ids = $selection;
    $answers = array_fill(0, 50, null);
    $result = ['score' => 0, 'total' => 50, 'passed' => false, 'question_ids' => $ids, 'status' => 'in_progress'];
    $insert = database()->prepare("INSERT INTO assessment_attempts (enrollment_id, answers, result, passed, question_ids, status) VALUES (?, ?, ?, 0, ?, 'in_progress')");
    $insert->execute([$enrollmentId, json_encode($answers, JSON_THROW_ON_ERROR), json_encode($result, JSON_THROW_ON_ERROR), json_encode($ids, JSON_THROW_ON_ERROR)]);
    return [
        'id' => (int) database()->lastInsertId(),
        'question_ids' => json_encode($ids, JSON_THROW_ON_ERROR),
        'answers' => json_encode($answers, JSON_THROW_ON_ERROR),
        'result' => json_encode($result, JSON_THROW_ON_ERROR),
        'passed' => 0,
        'status' => 'in_progress',
    ];
}

function academyPlayerAssessment(int $courseId, int $enrollmentId): array {
    try {
        return [...academyAssessmentAttemptForEnrollment($courseId, $enrollmentId), 'error' => null];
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
