<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__) . '/course/catalog.php';
require_once dirname(__DIR__) . '/backend/src/payments.php';
require_once dirname(__DIR__) . '/backend/src/external-payment.php';
$db = database();
ensurePendingCheckoutTable($db);
ensureExternalPaymentTable($db);
$email = 'pending-test-' . bin2hex(random_bytes(6)) . '@example.test';
$password = 'TestPass!23';
$userId = $existingUserId = $cspmUserId = null;
$cookie = '';
$base = getenv('PENDING_CHECKOUT_TEST_URL') ?: 'http://127.0.0.1/smartwills-academy/';
function request(string $path, ?array $post = null): array {
    global $cookie, $base;
    $curl = curl_init($base . $path);
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false, CURLOPT_COOKIE => $cookie]);
    if ($post !== null) { curl_setopt($curl, CURLOPT_POST, true); curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($post)); }
    $response = curl_exec($curl);
    if ($response === false) throw new RuntimeException(curl_error($curl));
    $headerSize = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
    $headers = substr($response, 0, $headerSize);
    if (preg_match('/Set-Cookie: (academy_session=[^;]+)/i', $headers, $match)) $cookie = $match[1];
    preg_match('/Location: ([^\r\n]+)/i', $headers, $location);
    $result = ['status' => curl_getinfo($curl, CURLINFO_HTTP_CODE), 'location' => $location[1] ?? '', 'body' => substr($response, $headerSize)];
    curl_close($curl);
    return $result;
}
function check(bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); echo "PASS: $message\n"; }
function csrf(array $response): string {
    if (!preg_match('/name="csrf" value="([^"]+)"/', $response['body'], $match)) throw new RuntimeException('Missing CSRF token.');
    return html_entity_decode($match[1]);
}
try {
    $id = courseIdByCode('CSPS');
    check($id === 3 && courseById($id)['code'] === 'CSPS', 'CSPS uses its actual database course ID.');
    $page = request('payment.php?id=' . $id);
    check($page['status'] === 303 && $page['location'] === 'signup.php?id=' . $id, 'Register opens Sign Up (status ' . $page['status'] . ', location ' . $page['location'] . ').');
    $page = request($page['location']);
    check($page['status'] === 200 && str_contains($page['body'], 'checkout-password'), 'Guest starts with account registration.');
    $billing = ['billing_address_line1' => '1 Test Road', 'billing_address_line2' => '', 'billing_city' => 'Singapore', 'billing_state' => '', 'billing_postcode' => '123456', 'billing_country' => 'Singapore'];
    $registered = request('signup.php?id=' . $id, array_merge($billing, ['csrf' => csrf($page), 'name' => 'Pending checkout test', 'email' => $email, 'region' => 'Singapore', 'password' => $password, 'password_confirmation' => $password]));
    $q = $db->prepare('SELECT id FROM users WHERE email=?'); $q->execute([$email]); $userId = (int) $q->fetchColumn();
    check($userId > 0 && $registered['status'] === 303, 'Account persists before payment.');
    check(pendingCheckout($db, $userId) !== null, 'Pending checkout stores the selected course.');
    $q = $db->prepare('SELECT COUNT(*) FROM enrollments WHERE user_id=?'); $q->execute([$userId]);
    check((int) $q->fetchColumn() === 0, 'Registration does not grant course access.');
    foreach (['home.php', 'my-learning.php', 'course-player.php?id=' . $id, 'backend/learning-action.php', 'profile.php'] as $path) {
        $blocked = request($path);
        check($blocked['status'] === 303 && str_ends_with($blocked['location'], '/pending-payment.php'), 'Pending account blocked at ' . $path);
    }
    $popup = request('pending-payment.php');
    check(str_contains($popup['body'], 'Your payment is still pending.') && str_contains($popup['body'], 'Continue Payment'), 'Pending popup offers payment continuation.');
    request('login.php', ['csrf' => csrf($popup), 'action' => 'logout']);
    $login = request('login.php');
    $signedIn = request('login.php', ['csrf' => csrf($login), 'action' => 'login', 'email' => $email, 'password' => $password]);
    check($signedIn['status'] === 303, 'Pending account can authenticate again.');
    $blocked = request('my-learning.php');
    check(str_ends_with($blocked['location'], '/pending-payment.php'), 'Login still blocks learning until payment.');
    $payment = request('payment.php?id=' . $id);
    check($payment['status'] === 303 && $payment['location'] === cspsExternalCheckoutUrl(), 'Continue Payment opens exact MySmartWills checkout URL.');
    $failed = request('payment.php?id=' . $id . '&success=1', array_merge($billing, ['csrf' => csrf($popup), 'method' => 'card', 'provider' => 'Demo Visa']));
    check($failed['status'] === 303 && pendingCheckout($db, $userId) !== null, 'Checkout visit and demo payment cannot unlock external checkout.');
    $q = $db->prepare('SELECT COUNT(*) FROM enrollments WHERE user_id=? AND course_id=?'); $q->execute([$userId, $id]);
    check((int) $q->fetchColumn() === 0, 'A failed or frontend-only payment result does not grant CSPS access.');
    confirmExternalCspsPayment($db, $email, 'TEST-VERIFIED-' . bin2hex(random_bytes(6)));
    check(pendingCheckout($db, $userId) === null, 'Verified external payment clears pending restriction.');
    $q = $db->prepare('SELECT course_id FROM external_payment_confirmations WHERE user_id=?'); $q->execute([$userId]);
    check((int) $q->fetchColumn() === $id, 'Verified payment is recorded against CSPS course ID.');
    $q = $db->prepare('SELECT course_id FROM enrollments WHERE user_id=?'); $q->execute([$userId]);
    check((int) $q->fetchColumn() === $id, 'Verified payment activates the matching CSPS enrolment.');
    $q = $db->prepare('SELECT reference FROM external_payment_confirmations WHERE user_id=? AND course_id=?'); $q->execute([$userId, $id]);
    $verifiedReference = (string) $q->fetchColumn();
    confirmExternalCspsPayment($db, $email, $verifiedReference);
    check((int) $db->query("SELECT COUNT(*) FROM enrollments WHERE user_id=" . (int) $userId . " AND course_id=" . (int) $id)->fetchColumn() === 1, 'Repeated payment confirmation remains idempotent.');
    $learning = request('my-learning.php');
    check($learning['status'] === 200, 'Paid account can access learning.');
    request('login.php', ['csrf' => csrf($learning), 'action' => 'logout']);
    $login = request('login.php');
    $signedIn = request('login.php', ['csrf' => csrf($login), 'action' => 'login', 'email' => $email, 'password' => $password]);
    check($signedIn['location'] === 'my-learning.php', 'Verified account login goes directly to My Learning.');
    $learning = request('my-learning.php');
    request('login.php', ['csrf' => csrf($learning), 'action' => 'logout']);

    $existingEmail = 'registered-csps-' . bin2hex(random_bytes(6)) . '@example.test';
    $db->prepare("INSERT INTO users(name,email,password_hash,role,region) VALUES('Existing CSPS learner',?,?, 'student','Singapore')")
        ->execute([$existingEmail, password_hash($password, PASSWORD_DEFAULT)]);
    $existingUserId = (int) $db->lastInsertId();
    $login = request('login.php');
    $signedIn = request('login.php', ['csrf' => csrf($login), 'action' => 'login', 'email' => $existingEmail, 'password' => $password]);
    check($signedIn['status'] === 303, 'Existing student can sign in before registering for CSPS.');
    $registered = request('payment.php?id=' . $id);
    check($registered['status'] === 303 && $registered['location'] === 'pending-payment.php', 'Signed-in CSPS registration creates a pending record before payment.');
    $q = $db->prepare('SELECT course_id FROM pending_checkouts WHERE user_id=?'); $q->execute([$existingUserId]);
    check((int) $q->fetchColumn() === $id, 'Pending CSPS checkout keeps database course ID.');
    $q = $db->prepare('SELECT COUNT(*) FROM enrollments WHERE user_id=?'); $q->execute([$existingUserId]);
    check((int) $q->fetchColumn() === 0, 'Unpaid CSPS registration has no learning access.');
    $pendingPage = request('pending-payment.php');
    check(str_contains($pendingPage['body'], 'Your payment is still pending.') && str_contains($pendingPage['body'], 'Continue Payment'), 'Existing student sees the pending payment page.');
    $gateway = request('payment.php?id=' . $id);
    check($gateway['status'] === 303 && $gateway['location'] === cspsExternalCheckoutUrl(), 'Continue Payment uses the configured CSPS checkout.');
    confirmExternalCspsPayment($db, $existingEmail, 'TEST-EXISTING-' . bin2hex(random_bytes(6)));
    $q = $db->prepare('SELECT course_id FROM enrollments WHERE user_id=?'); $q->execute([$existingUserId]);
    check((int) $q->fetchColumn() === $id, 'Verified existing-student payment unlocks only CSPS.');

    $cspmCourseId = courseIdByCode('CSPM');
    $cspmEmail = 'cspm-flow-' . bin2hex(random_bytes(6)) . '@example.test';
    $db->prepare("INSERT INTO users(name,email,password_hash,role,region) VALUES('CSPM flow learner',?,?, 'student','Malaysia')")
        ->execute([$cspmEmail, password_hash($password, PASSWORD_DEFAULT)]);
    $cspmUserId = (int) $db->lastInsertId();
    completeDemoPayment($db, $cspmUserId, $cspmCourseId, 'fpx', 'Maybank');
    $q = $db->prepare('SELECT course_id FROM demo_payments WHERE user_id=?'); $q->execute([$cspmUserId]);
    check((int) $q->fetchColumn() === $cspmCourseId, 'Reference CSPM payment still creates its matching enrolment.');
} finally {
    if (!$userId) { $q = $db->prepare('SELECT id FROM users WHERE email=?'); $q->execute([$email]); $userId = (int) $q->fetchColumn(); }
    foreach ([$userId, $existingUserId, $cspmUserId] as $testUserId) if ($testUserId) {
        foreach (['external_payment_confirmations', 'pending_checkouts', 'demo_payments', 'enrollments'] as $table) { $q = $db->prepare("DELETE FROM $table WHERE user_id=?"); $q->execute([$testUserId]); }
        $q = $db->prepare('DELETE FROM users WHERE id=?'); $q->execute([$testUserId]);
    }
}
