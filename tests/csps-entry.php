<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__) . '/course/catalog.php';
require_once dirname(__DIR__) . '/backend/src/payments.php';
$cspsId = courseIdByCode('CSPS');
$cspmId = courseIdByCode('CSPM');
if ($cspsId === null || $cspmId === null) throw new RuntimeException('Expected certification courses.');
$csps = courseById((int) $cspsId);
$cspm = courseById((int) $cspmId);
if (!$csps || !$cspm) throw new RuntimeException('Direct-entry course lookup failed.');
foreach ([$csps, $cspm] as $course) {
    if (courseIsLocked($course, [])) throw new RuntimeException($course['code'] . ' must allow direct entry.');
    if ($course['prerequisite'] !== null || $course['prerequisite_id'] !== null) {
        throw new RuntimeException($course['code'] . ' must not advertise a prerequisite.');
    }
}
echo "PASS: CSPS and CSPM allow direct entry without prerequisites.\n";
$db = database();
$userIds = [];
$availableIntakes = array_values(array_filter(courseIntakes('CSPS'), 'intakeAvailable'));
$intakeDate = $availableIntakes[0] ?? null;
try {
    foreach (['single', 'cart'] as $checkout) {
        $db->prepare('INSERT INTO users(name,username,password_hash) VALUES (?,?,?)')->execute(['CSPS entry test', 'csps-test-' . bin2hex(random_bytes(8)), password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT)]);
        $userId = (int) $db->lastInsertId();
        $userIds[] = $userId;
        $reference = $checkout === 'single'
            ? completeDemoPayment($db, $userId, $cspsId, 'card', 'Demo Visa', $intakeDate)
            : completeDemoCartPayment($db, $userId, [$cspsId => $intakeDate], 'card', 'Demo Visa');
        if (!$reference) throw new RuntimeException('CSPS checkout failed.');
        $query = $db->prepare('SELECT course_id FROM enrollments WHERE user_id=?');
        $query->execute([$userId]);
        if (array_map('intval', $query->fetchAll(PDO::FETCH_COLUMN)) !== [$cspsId]) throw new RuntimeException('Expected CSPS-only enrollment.');
    }
    echo "PASS: single and cart CSPS direct checkout.\n";
} finally {
    foreach ($userIds as $userId) {
        $db->prepare('DELETE FROM demo_payments WHERE user_id=?')->execute([$userId]);
        $db->prepare('DELETE FROM enrollments WHERE user_id=?')->execute([$userId]);
        $db->prepare('DELETE FROM users WHERE id=?')->execute([$userId]);
    }
}
