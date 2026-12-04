<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../backend/src/payments.php';

$db = database();
$parentId = $db->query("SELECT id FROM courses WHERE code='CLPA'")->fetchColumn();
if (!$parentId) throw new RuntimeException('CLPA programme is missing.');
$query = $db->prepare('SELECT id,price,currency,parent_program_id FROM courses WHERE parent_program_id=? AND status=\'published\' ORDER BY position');
$query->execute([$parentId]);
$courses = $query->fetchAll();
if (count($courses) !== 4) throw new RuntimeException('Expected four independently purchasable CLPA courses.');
foreach ($courses as $course) {
    if ((float) $course['price'] !== 300.0 || $course['currency'] !== 'SGD') {
        throw new RuntimeException('Every CLPA course must cost SGD 300.');
    }
}

$tag = bin2hex(random_bytes(6));
$users = [];
try {
    foreach (['individual', 'cart'] as $kind) {
        $insertUser = $db->prepare('INSERT INTO users (name,username,password_hash) VALUES (?,?,?)');
        $insertUser->execute(['CLPA payment fixture', 'clpa-payment-' . $tag . '-' . $kind, password_hash(bin2hex(random_bytes(12)), PASSWORD_DEFAULT)]);
        $users[$kind] = (int) $db->lastInsertId();
    }

    foreach ($courses as $course) {
        completeDemoPayment($db, $users['individual'], (int) $course['id'], 'fpx', 'Maybank');
    }
    $payments = $db->prepare('SELECT course_id,amount,currency FROM demo_payments WHERE user_id=? ORDER BY course_id');
    $payments->execute([$users['individual']]);
    $paid = $payments->fetchAll();
    if (count($paid) !== 4) throw new RuntimeException('Expected one payment record per CLPA course.');
    foreach ($paid as $payment) {
        if ((float) $payment['amount'] !== 300.0 || $payment['currency'] !== 'SGD') {
            throw new RuntimeException('A CLPA payment did not use its individual SGD 300 fee.');
        }
    }
    $enrollments = $db->prepare('SELECT COUNT(*) FROM enrollments WHERE user_id=?');
    $enrollments->execute([$users['individual']]);
    if ((int) $enrollments->fetchColumn() !== 4) throw new RuntimeException('Expected four separate CLPA enrollment records.');

    try {
        completeDemoCartPayment($db, $users['cart'], [(int) $courses[0]['id'] => null, (int) $courses[1]['id'] => null], 'fpx', 'Maybank');
        throw new RuntimeException('Combined CLPA course checkout should be rejected.');
    } catch (RuntimeException $error) {
        if (!str_contains($error->getMessage(), 'separate registration and payment')) throw $error;
    }
    $payments->execute([$users['cart']]);
    if ($payments->fetchAll()) throw new RuntimeException('Rejected package checkout left payment rows behind.');
    $enrollments->execute([$users['cart']]);
    if ((int) $enrollments->fetchColumn() !== 0) throw new RuntimeException('Rejected package checkout left enrollment rows behind.');

    echo "PASS: four separate SGD 300 payments and enrollment records; combined CLPA cart checkout rejected atomically.\n";
} finally {
    foreach ($users as $userId) {
        $db->prepare('DELETE FROM demo_payments WHERE user_id=?')->execute([$userId]);
        $db->prepare('DELETE FROM enrollments WHERE user_id=?')->execute([$userId]);
        $db->prepare('DELETE FROM users WHERE id=?')->execute([$userId]);
    }
}
