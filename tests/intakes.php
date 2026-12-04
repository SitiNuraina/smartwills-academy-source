<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/backend/src/payments.php';
$db = database();
$course = $db->query("SELECT * FROM courses WHERE code='CSPM' AND status='published'")->fetch();
if (!$course) throw new RuntimeException('Published CSPM required.');
$db->prepare('INSERT INTO users (name,username,password_hash) VALUES (?,?,?)')->execute(['Intake test', 'intake-test-' . bin2hex(random_bytes(8)), password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT)]);
$user = (int)$db->lastInsertId();
try {
    if (courseIntakes('CSPM') !== []) throw new LogicException('CSPM must not expose intake dates.');
    $reference = completeDemoPayment($db,$user,(int)$course['id'],'fpx','Maybank',null);
    $q=$db->prepare('SELECT intake_date FROM enrollments WHERE user_id=? AND course_id=?');
    $q->execute([$user,$course['id']]);
    if ($q->fetchColumn() !== null) throw new LogicException('CSPM enrollment unexpectedly has an intake date.');
    if (completeDemoPayment($db,$user,(int)$course['id'],'fpx','Maybank') !== $reference) throw new LogicException('Repeated payment changed reference.');
    echo "PASS: CSPM intake dates removed; enrollment and repeated payment safe.\n";
} finally {
    $db->prepare('DELETE a FROM assessment_attempts a JOIN enrollments e ON e.id=a.enrollment_id WHERE e.user_id=?')->execute([$user]);
    $db->prepare('DELETE FROM demo_payments WHERE user_id=?')->execute([$user]);
    $db->prepare('DELETE FROM enrollments WHERE user_id=?')->execute([$user]);
    $db->prepare('DELETE FROM users WHERE id=?')->execute([$user]);
}
