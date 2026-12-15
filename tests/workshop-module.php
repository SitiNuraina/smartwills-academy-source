<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

require_once dirname(__DIR__) . '/backend/src/bootstrap.php';
require_once dirname(__DIR__) . '/backend/src/workshops.php';

function workshopCheck(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}

$db = database();
ensureDemoAccessSchema($db);
ensureClassSessionsSchema($db);
ensureWorkshopRegistrationsSchema($db);
syncCspsWorkshopSchedule($db);
syncCspsWorkshopSchedule($db);
$cspsQuery = $db->prepare("SELECT id FROM courses WHERE code='CSPS'");
$cspsQuery->execute();
$cspsId = (int) $cspsQuery->fetchColumn();
$seededQuery = $db->prepare("SELECT * FROM class_sessions WHERE course_id=? AND seed_key LIKE 'CSPS-2027-%' ORDER BY session_date,start_time");
$seededQuery->execute([$cspsId]);
$sessions = $seededQuery->fetchAll();
workshopCheck(count($sessions) === 27, 'The idempotent seeder must leave exactly 27 identified 2027 workshops.');
$monthCounts = [];
$online = 0;
$physical = 0;
$categoryCounts = ['smartplanner' => 0, 'basic' => 0, 'physical' => 0];
foreach ($sessions as $session) {
    $monthCounts[(int) $session['session_month']] = ($monthCounts[(int) $session['session_month']] ?? 0) + 1;
    $online += (int) ($session['session_format'] === 'Online');
    $physical += (int) ($session['session_format'] === 'Physical');
    $categoryCounts[workshopCategory($session)]++;
    workshopCheck($session['timezone'] === 'Asia/Singapore', 'Every seeded workshop must use Asia/Singapore.');
}
workshopCheck(count($monthCounts) === 12 && array_sum($monthCounts) === 27, 'All 12 months should contain the expected schedule.');
workshopCheck($online === 24 && $physical === 3, 'Expected 24 online and 3 physical workshops.');
workshopCheck($categoryCounts === ['smartplanner' => 12, 'basic' => 12, 'physical' => 3], 'Workshop categories or colors are incorrectly seeded.');
$decemberQuery = $db->prepare("SELECT session_date FROM class_sessions WHERE course_id=? AND seed_key='CSPS-2027-12-18-0900'");
$decemberQuery->execute([$cspsId]);
workshopCheck($decemberQuery->fetchColumn() === '2027-12-18', 'The December Saturday workshop must be on 18 December 2027.');

$smartWriterQuery = $db->query("SELECT id FROM courses WHERE code LIKE 'FOC%' OR title LIKE '%SmartWriter%' ORDER BY id LIMIT 1");
$smartWriterCourseId = (int) $smartWriterQuery->fetchColumn();
if (!$smartWriterCourseId) {
    $testCourseCode = 'FOC-WORKSHOP-TEST-' . bin2hex(random_bytes(4));
    $db->prepare("INSERT INTO courses (code,title,price,status,category) VALUES (?, 'SmartWriter workshop test', 0, 'draft', 'General')")->execute([$testCourseCode]);
    $smartWriterCourseId = (int) $db->lastInsertId();
}

$tag = bin2hex(random_bytes(6));
$whiteSession = current(array_filter($sessions, static fn(array $session): bool => $session['category'] === 'smartplanner'));
$redSession = current(array_filter($sessions, static fn(array $session): bool => $session['category'] === 'basic'));
$greenSession = current(array_filter($sessions, static fn(array $session): bool => $session['category'] === 'physical'));
$db->beginTransaction();
try {
    $smartPlannerUsers = [];
    for ($index = 0; $index < 31; $index++) {
        $email = "sw-workshop-{$tag}-{$index}@example.test";
        $username = "sw-workshop-{$tag}-{$index}";
        $db->prepare("INSERT INTO users (name,email,username,password_hash,role) VALUES (?,?,?,?,'student')")->execute(['Workshop Test ' . $index,$email,$username,password_hash(bin2hex(random_bytes(12)),PASSWORD_DEFAULT)]);
        $userId = (int) $db->lastInsertId();
        $db->prepare("INSERT INTO enrollments (user_id,course_id,access_type) VALUES (?,?,'paid')")->execute([$userId,$cspsId]);
        $smartPlannerUsers[] = $userId;
    }
    $writerEmail = "sw-writer-{$tag}@example.test";
    $db->prepare("INSERT INTO users (name,email,username,password_hash,role) VALUES ('Workshop Writer',?,?,?,'student')")->execute([$writerEmail,"sw-writer-{$tag}",password_hash(bin2hex(random_bytes(12)),PASSWORD_DEFAULT)]);
    $writerId = (int) $db->lastInsertId();
    $db->prepare("INSERT INTO enrollments (user_id,course_id,access_type) VALUES (?,?,'paid')")->execute([$writerId,$smartWriterCourseId]);

    workshopCheck(workshopStudentEligible($db,$smartPlannerUsers[0],'student',$whiteSession), 'SmartPlanner must qualify for WHITE.');
    workshopCheck(!workshopStudentEligible($db,$writerId,'student',$whiteSession), 'SmartWriter must not qualify for WHITE.');
    workshopCheck(workshopStudentEligible($db,$smartPlannerUsers[0],'student',$redSession), 'SmartPlanner must qualify for RED.');
    workshopCheck(workshopStudentEligible($db,$writerId,'student',$redSession), 'SmartWriter must qualify for RED.');
    workshopCheck(workshopStudentEligible($db,$smartPlannerUsers[0],'student',$greenSession), 'SmartPlanner must qualify for GREEN.');
    workshopCheck(!workshopStudentEligible($db,$writerId,'student',$greenSession), 'SmartWriter must not qualify for GREEN.');
    workshopCheck(!workshopStudentEligible($db,$smartPlannerUsers[0],'admin',$redSession), 'Non-student roles must not register.');
    workshopCheck(workshopCapacity($redSession) === null && workshopCapacity($whiteSession) === 30 && workshopCapacity($greenSession) === 10, 'Capacity rules must be 30, unlimited and 10.');
    workshopCheck(workshopCapacity(array_merge($whiteSession, ['capacity' => 12])) === 12, 'A workshop must honor its custom student limit.');
    workshopCheck(workshopCapacity(array_merge($whiteSession, ['capacity' => 0])) === null, 'A custom limit of zero must mean unlimited.');

    $saveRegistration = $db->prepare("INSERT INTO workshop_registrations (class_session_id,user_id,status) VALUES (?,?,'confirmed')");
    for ($index = 0; $index < 30; $index++) $saveRegistration->execute([(int) $whiteSession['id'],$smartPlannerUsers[$index]]);
    workshopCheck(!workshopHasCapacity($db,(int) $whiteSession['id'],$whiteSession), 'WHITE must stop at 30 confirmed participants.');
    workshopCheck(!workshopHasCapacity($db,(int) $whiteSession['id'],array_merge($whiteSession, ['capacity' => 12])), 'A custom limit must stop registration once reached.');
    workshopCheck(workshopHasCapacity($db,(int) $whiteSession['id'],array_merge($whiteSession, ['capacity' => 0])), 'An explicit zero limit must allow unlimited registration.');
    for ($index = 0; $index < 10; $index++) $saveRegistration->execute([(int) $greenSession['id'],$smartPlannerUsers[$index]]);
    workshopCheck(!workshopHasCapacity($db,(int) $greenSession['id'],$greenSession), 'GREEN must stop at 10 confirmed participants.');
    for ($index = 0; $index < 31; $index++) $saveRegistration->execute([(int) $redSession['id'],$smartPlannerUsers[$index]]);
    $saveRegistration->execute([(int) $redSession['id'],$writerId]);
    workshopCheck(workshopHasCapacity($db,(int) $redSession['id'],$redSession), 'RED must accept more than 30 confirmed participants.');
    $duplicateRejected = false;
    try { $saveRegistration->execute([(int) $redSession['id'],$smartPlannerUsers[0]]); }
    catch (PDOException) { $duplicateRejected = true; }
    workshopCheck($duplicateRejected, 'Duplicate user/session registrations must be rejected.');
    $persisted = $db->prepare('SELECT COUNT(*) FROM workshop_registrations WHERE class_session_id=? AND user_id=? AND status=\'confirmed\'');
    $persisted->execute([(int) $redSession['id'],$writerId]);
    workshopCheck((int) $persisted->fetchColumn() === 1, 'Confirmed registration should persist after a fresh query.');
    $beforeCancel = workshopConfirmedCount($db,(int) $redSession['id']);
    $db->prepare("UPDATE class_sessions SET status='cancelled' WHERE id=?")->execute([(int) $redSession['id']]);
    workshopCheck(workshopConfirmedCount($db,(int) $redSession['id']) === $beforeCancel, 'Cancelling a workshop must retain registration records.');
    $newSessionDate = '2028-01-13';
    $db->prepare("INSERT INTO class_sessions (course_id,session_year,session_month,topic,trainer_name,session_date,start_time,duration_minutes,timezone,session_format,category,capacity,eligibility,status) VALUES (?,2028,1,'Admin workshop test','Admin test speaker',?,'10:00:00',90,'Asia/Singapore','Online','basic',NULL,'all','scheduled')")->execute([$cspsId,$newSessionDate]);
    $newSessionId = (int) $db->lastInsertId();
    $db->prepare("UPDATE class_sessions SET topic='Edited admin workshop',session_date='2028-02-10',session_month=2,status='cancelled' WHERE id=?")->execute([$newSessionId]);
    $adminEdit = $db->prepare('SELECT topic,session_year,session_month,status FROM class_sessions WHERE id=?');
    $adminEdit->execute([$newSessionId]);
    $edited = $adminEdit->fetch();
    workshopCheck($edited && $edited['topic'] === 'Edited admin workshop' && (int) $edited['session_year'] === 2028 && (int) $edited['session_month'] === 2 && $edited['status'] === 'cancelled', 'Admin add/edit/cancel fields should persist for future schedules.');
    echo "PASS: idempotent 2027 seed, monthly grouping data, eligibility, capacities, unlimited RED registrations, duplicate prevention, admin add/edit/cancel persistence and cancellation retention.\n";
} finally {
    $db->rollBack();
}
