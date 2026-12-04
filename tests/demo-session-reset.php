<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/backend/src/learning.php';

$db = database();
if (!academyDemoOverrideEnabled()) throw new RuntimeException('Run this test only in explicitly enabled development or staging.');
ensureDemoAccessSchema($db);
ensureDemoCourseSessionSchema($db);
ensureAssessmentAttemptSchema($db);

$account = $db->query("SELECT u.id,e.id AS enrollment_id FROM users u JOIN enrollments e ON e.user_id=u.id AND e.course_id=3 AND e.access_type='demo' WHERE u.email='demo@smartwills.com' AND u.active=1 AND u.demo_privileged=1")->fetch();
if (!$account) throw new RuntimeException('The active privileged CSPS demo enrollment is missing.');
$_SESSION['user_id'] = (int)$account['id'];
$enrollmentId = (int)$account['enrollment_id'];

$db->beginTransaction();
try {
    academyEnsureCspsDemoSession(3);
    $session = $db->prepare('SELECT session_started_at,session_expires_at,last_reset_at FROM academy_demo_course_sessions WHERE user_id=? AND course_id=3');
    $session->execute([$account['id']]);
    if (!$session->fetch()) throw new RuntimeException('The first demo access did not establish a session.');

    $lesson = $db->query('SELECT l.id FROM lessons l JOIN modules m ON m.id=l.module_id WHERE m.course_id=3 ORDER BY m.position,m.id,l.position,l.id LIMIT 1')->fetchColumn();
    if (!$lesson) throw new RuntimeException('CSPS has no lesson fixture.');
    $db->prepare('INSERT INTO lesson_progress(enrollment_id,lesson_id) VALUES(?,?) ON DUPLICATE KEY UPDATE completed_at=completed_at')->execute([$enrollmentId,$lesson]);

    $otherLesson = $db->query('SELECT m.course_id,l.id FROM lessons l JOIN modules m ON m.id=l.module_id WHERE m.course_id<>3 ORDER BY m.course_id,m.position,l.position LIMIT 1')->fetch();
    if (!$otherLesson) throw new RuntimeException('A second course is required to test course isolation.');
    $fixtureEmail = 'demo-reset-test-' . bin2hex(random_bytes(6)) . '@example.invalid';
    $db->prepare("INSERT INTO users(name,email,password_hash,role) VALUES('Demo reset fixture',?,?,'student')")->execute([$fixtureEmail,password_hash(bin2hex(random_bytes(16)),PASSWORD_DEFAULT)]);
    $otherUserId = (int)$db->lastInsertId();
    $db->prepare("INSERT INTO enrollments(user_id,course_id,access_type) VALUES(?,3,'paid')")->execute([$otherUserId]);
    $otherLearnerEnrollmentId = (int)$db->lastInsertId();
    $db->prepare('INSERT INTO lesson_progress(enrollment_id,lesson_id) VALUES(?,?)')->execute([$otherLearnerEnrollmentId,$lesson]);
    $genuineReference = 'AS-RESET-TEST-' . strtoupper(bin2hex(random_bytes(5)));
    $db->prepare('INSERT INTO certificates(enrollment_id,reference,is_demo) VALUES(?,?,0)')->execute([$otherLearnerEnrollmentId,$genuineReference]);
    $db->prepare("INSERT INTO enrollments(user_id,course_id,access_type) VALUES(?,?, 'demo')")->execute([$otherUserId,$otherLesson['course_id']]);
    $otherCourseEnrollmentId = (int)$db->lastInsertId();
    $db->prepare('INSERT INTO lesson_progress(enrollment_id,lesson_id) VALUES(?,?)')->execute([$otherCourseEnrollmentId,$otherLesson['id']]);

    $db->prepare("INSERT INTO assessment_attempts(enrollment_id,answers,result,passed,question_ids,status) VALUES(?,JSON_ARRAY(),JSON_OBJECT('score',0,'total',50,'passed',false),0,JSON_ARRAY(),'submitted')")->execute([$enrollmentId]);
    $fixtureRef = 'DEMO-TEST-FIXTURE-' . strtoupper(bin2hex(random_bytes(5)));
    $db->prepare('DELETE FROM certificates WHERE enrollment_id=?')->execute([$enrollmentId]);
    $db->prepare('INSERT INTO certificates(enrollment_id,reference,is_demo) VALUES(?,?,1)')->execute([$enrollmentId,$fixtureRef]);
    $db->prepare('UPDATE academy_demo_course_sessions SET session_expires_at=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 1 SECOND) WHERE user_id=? AND course_id=3')->execute([$account['id']]);

    academyEnsureCspsDemoSession(3);
    $countForEnrollment = static function (string $table) use ($db, $enrollmentId): int {
        $query = $db->prepare("SELECT COUNT(*) FROM {$table} WHERE enrollment_id=?");
        $query->execute([$enrollmentId]);
        return (int)$query->fetchColumn();
    };
    if ($countForEnrollment('lesson_progress') !== 0) throw new RuntimeException('Lesson progress survived the expired-session reset.');
    if ($countForEnrollment('assessment_attempts') !== 0) throw new RuntimeException('Assessment attempts survived the expired-session reset.');
    if ($countForEnrollment('certificates') !== 0) throw new RuntimeException('Demo certificate survived the expired-session reset.');
    $otherLearnerProgress = $db->prepare('SELECT COUNT(*) FROM lesson_progress WHERE enrollment_id=?');
    $otherLearnerProgress->execute([$otherLearnerEnrollmentId]);
    if ((int)$otherLearnerProgress->fetchColumn() !== 1) throw new RuntimeException('Another student’s CSPS progress was changed.');
    $genuineCertificate = $db->prepare('SELECT COUNT(*) FROM certificates WHERE enrollment_id=? AND reference=? AND is_demo=0');
    $genuineCertificate->execute([$otherLearnerEnrollmentId,$genuineReference]);
    if ((int)$genuineCertificate->fetchColumn() !== 1) throw new RuntimeException('A genuine certificate was changed.');
    $otherCourseProgress = $db->prepare('SELECT COUNT(*) FROM lesson_progress WHERE enrollment_id=?');
    $otherCourseProgress->execute([$otherCourseEnrollmentId]);
    if ((int)$otherCourseProgress->fetchColumn() !== 1) throw new RuntimeException('The demo account’s other-course progress was changed.');
    $stillEnrolled = $db->prepare('SELECT COUNT(*) FROM enrollments WHERE id=? AND user_id=? AND course_id=3 AND access_type=\'demo\'');
    $stillEnrolled->execute([$enrollmentId,$account['id']]);
    if ((int)$stillEnrolled->fetchColumn() !== 1) throw new RuntimeException('The demo enrollment was changed by the reset.');
    $activeSession = $db->prepare('SELECT session_expires_at > UTC_TIMESTAMP() AND last_reset_at >= session_started_at FROM academy_demo_course_sessions WHERE user_id=? AND course_id=3');
    $activeSession->execute([$account['id']]);
    if ((int)$activeSession->fetchColumn() !== 1) throw new RuntimeException('The expired session was not renewed.');
    $duration = $db->prepare('SELECT TIMESTAMPDIFF(SECOND,UTC_TIMESTAMP(),session_expires_at) BETWEEN 86390 AND 86400 FROM academy_demo_course_sessions WHERE user_id=? AND course_id=3');
    $duration->execute([$account['id']]);
    if ((int)$duration->fetchColumn() !== 1) throw new RuntimeException('The renewed session does not last 24 hours.');
    echo "PASS: 24-hour CSPS demo reset clears only its course activity and preserves another course and learner.\n";
} finally {
    // Keep the real demo account's progress, certificate, and session untouched.
    if ($db->inTransaction()) $db->rollBack();
}
