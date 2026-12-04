<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/backend/src/bootstrap.php';

// Run against this checkout's local Apache instance; never follows redirects.
$base = 'http://127.0.0.1/smartwills%20academy/';
$client = curl_init();
curl_setopt_array($client, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => '', CURLOPT_TIMEOUT => 15]);
function checkHttp(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
}
function requestHttp(string $path, ?array $post = null): array {
    global $client, $base;
    curl_setopt($client, CURLOPT_URL, $base . $path);
    curl_setopt($client, CURLOPT_POST, $post !== null);
    if ($post !== null) curl_setopt($client, CURLOPT_POSTFIELDS, http_build_query($post));
    $body = curl_exec($client);
    if ($body === false) throw new RuntimeException('HTTP request failed: ' . curl_error($client));
    return [(int) curl_getinfo($client, CURLINFO_HTTP_CODE), $body];
}
function csrfHttp(string $body): string {
    checkHttp((bool) preg_match('/name="csrf" value="([^"]+)"/', $body, $match), 'CSRF field missing');
    return $match[1];
}
$db = database();
$userId = $guestUserId = $courseId = null;
$tag = bin2hex(random_bytes(8));
$username = 'http-test-' . $tag;
$password = bin2hex(random_bytes(16));
$guestEmail = 'checkout-' . $tag . '@example.com';
$signupLimitKey = hash('sha256', 'signup-ip:127.0.0.1');
$signupLimitQuery = $db->prepare('SELECT * FROM login_limits WHERE identity_hash = ?');
$signupLimitQuery->execute([$signupLimitKey]);
$priorSignupLimit = $signupLimitQuery->fetch();
$loginIpKey = hash('sha256', 'ip:127.0.0.1');
$loginIpQuery = $db->prepare('SELECT * FROM login_limits WHERE identity_hash = ?');
$loginIpQuery->execute([$loginIpKey]);
$priorLoginIpLimit = $loginIpQuery->fetch();
try {
    $db->prepare('INSERT INTO users(name,username,password_hash) VALUES (?,?,?)')->execute(['HTTP test learner', $username, password_hash($password, PASSWORD_DEFAULT)]);
    $userId = (int) $db->lastInsertId();
    $db->prepare("INSERT INTO courses(code,title,price,status,category,pass_rate) VALUES (?, 'HTTP test course', 12.34, 'published', 'Certification', 80)")->execute(['HTTP-' . $tag]);
    $courseId = (int) $db->lastInsertId();
    $db->prepare("INSERT INTO modules(course_id,title,position) VALUES (?, 'HTTP module', 1)")->execute([$courseId]);
    $moduleId = (int) $db->lastInsertId();
    $db->prepare("INSERT INTO lessons(module_id,title,content,position) VALUES (?, 'HTTP lesson', 'Test learning content', 1)")->execute([$moduleId]);
    $db->prepare("INSERT INTO assessment_questions(course_id,question,options,correct_option,explanation,position) VALUES (?, 'Choose the correct answer', '[\"Correct\",\"Incorrect\"]', 0, 'The first option is correct.', 1)")->execute([$courseId]);

    foreach (['data/assessment_questions.sql', 'tmp/mysql-restored/verified-academy.sql'] as $path) {
        checkHttp(requestHttp($path)[0] === 403, 'Sensitive file not blocked: ' . $path);
    }
    checkHttp(requestHttp('home.php')[0] === 200, 'Home unavailable');
    checkHttp(requestHttp('download-certificate.php?id=' . $courseId)[0] === 403, 'Anonymous certificate access');
    [$status, $checkoutBody] = requestHttp('payment.php?id=' . $courseId);
    checkHttp($status === 200 && str_contains($checkoutBody, 'Create your account') && str_contains($checkoutBody, 'name="password_confirmation"'), 'Guest checkout does not include account signup');
    $guestCheckout = [
        'csrf' => csrfHttp($checkoutBody),
        'name' => 'HTTP Checkout Learner',
        'email' => $guestEmail,
        'region' => 'Malaysia',
        'password' => 'Checkout!42',
        'password_confirmation' => 'Checkout!42',
        'billing_address_line1' => '22 Checkout Avenue',
        'billing_address_line2' => '',
        'billing_city' => 'Kuala Lumpur',
        'billing_state' => 'Wilayah Persekutuan',
        'billing_postcode' => '50000',
        'billing_country' => 'Malaysia',
        'method' => 'fpx',
        'provider' => 'Maybank',
    ];
    checkHttp(requestHttp('payment.php?id=' . $courseId, array_replace($guestCheckout, ['provider' => 'Invalid provider']))[0] === 200, 'Invalid guest payment was not rejected');
    $guestAccountQuery = $db->prepare('SELECT id FROM users WHERE email = ?');
    $guestAccountQuery->execute([$guestEmail]);
    checkHttp($guestAccountQuery->fetchColumn() === false, 'Failed guest checkout left an account behind');
    checkHttp(requestHttp('payment.php?id=' . $courseId, $guestCheckout)[0] === 303, 'Guest checkout did not complete');
    $guestAccountQuery->execute([$guestEmail]);
    $guestUserId = (int) $guestAccountQuery->fetchColumn();
    checkHttp($guestUserId > 0, 'Guest checkout account was not created');
    $guestPaymentQuery = $db->prepare("SELECT COUNT(*) FROM demo_payments WHERE user_id = ? AND course_id = ? AND status = 'succeeded'");
    $guestPaymentQuery->execute([$guestUserId, $courseId]);
    checkHttp((int) $guestPaymentQuery->fetchColumn() === 1, 'Guest checkout payment was not recorded');
    $guestEnrollmentQuery = $db->prepare('SELECT COUNT(*) FROM enrollments WHERE user_id = ? AND course_id = ?');
    $guestEnrollmentQuery->execute([$guestUserId, $courseId]);
    checkHttp((int) $guestEnrollmentQuery->fetchColumn() === 1, 'Guest checkout enrollment was not created');
    [$status, $body] = requestHttp('login.php');
    checkHttp($status === 200 && str_contains($body, 'Your demo payment is complete. Sign in to start learning.'), 'Successful guest checkout did not lead to login');
    checkHttp(requestHttp('login.php', ['action' => 'login', 'email' => $guestEmail, 'password' => 'Checkout!42', 'csrf' => csrfHttp($body)])[0] === 303, 'Checkout learner could not sign in');
    checkHttp(requestHttp('course-player.php?id=' . $courseId)[0] === 200, 'Checkout learner could not start learning');
    curl_close($client);
    $client = curl_init();
    curl_setopt_array($client, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEFILE => '', CURLOPT_TIMEOUT => 15]);

    [$status, $body] = requestHttp('login.php');
    checkHttp($status === 200, 'Login page unavailable');
    checkHttp(requestHttp('login.php', ['action' => 'login', 'email' => $username, 'password' => $password, 'csrf' => csrfHttp($body)])[0] === 303, 'Login failed');
    [$status, $body] = requestHttp('profile.php');
    checkHttp($status === 200 && str_contains($body, 'name="username"') && str_contains($body, 'class="profile-details-toolbar"') && str_contains($body, 'class="profile-member-since profile-inline-edit-summary"') && str_contains($body, 'Member ID #') && str_contains($body, 'class="profile-content-grid"') && str_contains($body, 'id="profile-overview-tab-profile"') && str_contains($body, 'id="profile-overview-tab-security"') && str_contains($body, 'id="profile-overview-tab-address"') && str_contains($body, 'id="profile-edit-form"') && str_contains($body, 'id="billing-edit-form"') && str_contains($body, 'id="password-change-form"') && !str_contains($body, '<dialog') && str_contains($body, 'data-toggle-editor="profile"') && str_contains($body, 'class="profile-security-heading profile-inline-edit-toggle" type="button" data-toggle-editor="security"') && str_contains($body, 'class="profile-security-heading profile-inline-edit-toggle" type="button" data-toggle-editor="address"') && str_contains($body, 'aria-selected="true" tabindex="0">Personal details</button>') && str_contains($body, 'id="profile-region" name="region" data-custom-dropdown') && str_contains($body, 'name="billing_address_line1"') && str_contains($body, 'backend/billing-address.php') && str_contains($body, 'assets/js/billing.js') && str_contains($body, 'assets/js/dropdown.js') && str_contains($body, 'class="password-eye-slash"') && str_contains($body, 'name="current_password"'), 'Tabbed inline profile editors, profile-tab member metadata, security/billing cards, region dropdown, or eye password control missing');
    $profileCsrf = csrfHttp($body);
    $profileEmail = 'http-profile-' . $tag . '@example.com';
    checkHttp(requestHttp('backend/profile-details.php', [
        'csrf' => $profileCsrf,
        'name' => 'Updated HTTP Learner',
        'email' => $profileEmail,
        'username' => 'updated-' . $tag,
        'region' => 'Thailand',
        'role' => 'admin',
    ])[0] === 303, 'Profile update redirect failed');
    $profileQuery = $db->prepare('SELECT name,email,username,region,role FROM users WHERE id=?');
    $profileQuery->execute([$userId]);
    $updatedProfile = $profileQuery->fetch();
    checkHttp($updatedProfile && $updatedProfile['name'] === 'Updated HTTP Learner' && $updatedProfile['email'] === $profileEmail && $updatedProfile['username'] === 'updated-' . $tag && $updatedProfile['region'] === 'Thailand' && $updatedProfile['role'] === 'student', 'Profile values did not persist safely while preserving account type');
    $profileAddress = [
        'csrf' => $profileCsrf,
        'billing_address_line1' => '10 Profile Road',
        'billing_address_line2' => 'Unit 2',
        'billing_city' => 'Johor Bahru',
        'billing_state' => 'Johor',
        'billing_postcode' => '80000',
        'billing_country' => 'Malaysia',
    ];
    checkHttp(requestHttp('backend/billing-address.php', $profileAddress)[0] === 303, 'Billing address profile update redirect failed');
    $profileAddressQuery = $db->prepare('SELECT billing_address_line1,billing_address_line2,billing_city,billing_state,billing_postcode,billing_country FROM users WHERE id=?');
    $profileAddressQuery->execute([$userId]);
    checkHttp($profileAddressQuery->fetch() === [
        'billing_address_line1' => '10 PROFILE ROAD',
        'billing_address_line2' => 'UNIT 2',
        'billing_city' => 'JOHOR BAHRU',
        'billing_state' => 'JOHOR',
        'billing_postcode' => '80000',
        'billing_country' => 'MALAYSIA',
    ], 'Billing address did not persist from the profile page');
    $passwordData = [
        'csrf' => $profileCsrf,
        'current_password' => 'incorrect-current-password',
        'new_password' => 'NewPass!42',
        'password_confirmation' => 'NewPass!42',
    ];
    checkHttp(requestHttp('backend/profile-password.php', $passwordData)[0] === 303, 'Incorrect current password was not handled');
    $storedPassword = $db->prepare('SELECT password_hash FROM users WHERE id=?');
    $storedPassword->execute([$userId]);
    checkHttp(password_verify($password, $storedPassword->fetchColumn()), 'Incorrect current password changed the password');
    $passwordData['current_password'] = $password;
    $passwordData['password_confirmation'] = 'DifferentPass!42';
    checkHttp(requestHttp('backend/profile-password.php', $passwordData)[0] === 303, 'Mismatched password confirmation was not handled');
    $passwordData['new_password'] = 'weakpass';
    $passwordData['password_confirmation'] = 'weakpass';
    checkHttp(requestHttp('backend/profile-password.php', $passwordData)[0] === 303, 'Weak password was not rejected');
    $storedPassword->execute([$userId]);
    checkHttp(password_verify($password, $storedPassword->fetchColumn()), 'Invalid password change modified the stored password');
    $passwordData['current_password'] = $password;
    $passwordData['new_password'] = 'NewPass!42';
    $passwordData['password_confirmation'] = 'NewPass!42';
    checkHttp(requestHttp('backend/profile-password.php', $passwordData)[0] === 303, 'Password update failed');
    $storedPassword->execute([$userId]);
    $updatedPasswordHash = $storedPassword->fetchColumn();
    checkHttp(password_verify('NewPass!42', $updatedPasswordHash) && !password_verify($password, $updatedPasswordHash), 'New password hash was not stored correctly');
    [$status, $body] = requestHttp('profile.php');
    checkHttp($status === 200 && str_contains($body, 'Password changed successfully.') && str_contains($body, 'id="profile-overview-panel-security" role="tabpanel" aria-labelledby="profile-overview-tab-security"') && str_contains($body, 'id="profile-overview-tab-security" type="button" role="tab" aria-controls="profile-overview-panel-security" aria-selected="true" tabindex="0">Account security</button>'), 'Password success feedback or security tab selection missing');
    [$status, $body] = requestHttp('payment.php?id=' . $courseId);
    checkHttp($status === 200, 'Checkout unavailable after login');
    $csrf = csrfHttp($body);
    checkHttp(requestHttp('backend/learning-action.php', ['action' => 'enrol', 'course' => $courseId, 'csrf' => $csrf])[0] === 303, 'Paid enrolment redirect failed');
    $checkoutAddress = [
        'billing_address_line1' => '22 CHECKOUT AVENUE',
        'billing_address_line2' => '',
        'billing_city' => 'KUALA LUMPUR',
        'billing_state' => 'WILAYAH PERSEKUTUAN',
        'billing_postcode' => '50000',
        'billing_country' => 'MALAYSIA',
    ];
    $expectedCheckoutAddress = $checkoutAddress;
    $expectedCheckoutAddress['billing_address_line2'] = null;
    checkHttp(requestHttp('payment.php?id=' . $courseId, array_merge(['method' => 'fpx', 'provider' => 'Maybank', 'csrf' => $csrf], $checkoutAddress))[0] === 303, 'Demo payment failed');
    $profileAddressQuery->execute([$userId]);
    checkHttp($profileAddressQuery->fetch() === $expectedCheckoutAddress, 'Checkout billing address did not replace the saved profile address');
    [$status, $body] = requestHttp('payment.php?id=' . $courseId);
    checkHttp($status === 200 && str_contains($body, 'Payment successful'), 'Payment receipt missing');
    checkHttp(requestHttp('course-player.php?id=' . $courseId)[0] === 200, 'Enrolled player unavailable');
    checkHttp(requestHttp('download-certificate.php?id=' . $courseId)[0] === 403, 'Certificate available before completion');
    $action = ['course' => $courseId, 'csrf' => $csrf];
    // Explicitly override the token to verify rejection before saving progress.
    checkHttp(requestHttp('backend/learning-action.php', array_merge($action, ['action' => 'complete', 'lesson' => 0, 'csrf' => 'invalid']))[0] === 403, 'Invalid CSRF accepted');
    [$status, $body] = requestHttp('backend/learning-action.php', $action + ['action' => 'complete', 'lesson' => 0, 'video_completed' => '1']);
    checkHttp($status === 200 && json_decode($body, true, 512, JSON_THROW_ON_ERROR)['completed'] === 1, 'Lesson completion failed');
    checkHttp(requestHttp('download-certificate.php?id=' . $courseId)[0] === 403, 'Certificate available without passing');
    [$status, $body] = requestHttp('backend/learning-action.php', $action + ['action' => 'pass', 'answers' => '[1]']);
    checkHttp($status === 200 && !json_decode($body, true, 512, JSON_THROW_ON_ERROR)['passed'], 'Wrong assessment answer passed');
    [$status, $body] = requestHttp('backend/learning-action.php', $action + ['action' => 'pass', 'answers' => '[0]']);
    checkHttp($status === 200 && !empty(json_decode($body, true, 512, JSON_THROW_ON_ERROR)['certificate_id']), 'Passed assessment did not award certificate');
    [$status, $body] = requestHttp('download-certificate.php?id=' . $courseId);
    checkHttp($status === 200 && str_starts_with($body, '%PDF-'), 'Certificate PDF download failed');
    checkHttp(requestHttp('backend/learning-action.php', $action + ['action' => 'logout'])[0] === 303, 'Logout failed');
    checkHttp(requestHttp('download-certificate.php?id=' . $courseId)[0] === 403, 'Certificate accessible after logout');
    echo "PASS: HTTP file protection, login, paid enrolment, demo payment, lessons, CSRF, assessment, certificate PDF and logout.\n";
} finally {
    if ($userId !== null) {
        foreach (['certificates', 'assessment_attempts', 'lesson_progress'] as $table) $db->prepare('DELETE t FROM ' . $table . ' t JOIN enrollments e ON e.id=t.enrollment_id WHERE e.user_id=?')->execute([$userId]);
        $db->prepare('DELETE FROM demo_payments WHERE user_id=?')->execute([$userId]);
        $db->prepare('DELETE FROM enrollments WHERE user_id=?')->execute([$userId]);
        $db->prepare('DELETE FROM users WHERE id=?')->execute([$userId]);
        $db->prepare('DELETE FROM login_limits WHERE identity_hash=?')->execute([hash('sha256', 'email:' . $username)]);
    }
    if ($guestUserId !== null) {
        $db->prepare('DELETE FROM demo_payments WHERE user_id=?')->execute([$guestUserId]);
        $db->prepare('DELETE FROM enrollments WHERE user_id=?')->execute([$guestUserId]);
        $db->prepare('DELETE FROM users WHERE id=?')->execute([$guestUserId]);
    }
    if ($courseId !== null) {
        $db->prepare('DELETE FROM assessment_questions WHERE course_id=?')->execute([$courseId]);
        $db->prepare('DELETE l FROM lessons l JOIN modules m ON m.id=l.module_id WHERE m.course_id=?')->execute([$courseId]);
        $db->prepare('DELETE FROM modules WHERE course_id=?')->execute([$courseId]);
        $db->prepare('DELETE FROM courses WHERE id=?')->execute([$courseId]);
    }
    if ($priorSignupLimit) {
        $db->prepare('UPDATE login_limits SET attempts = ?, window_started = ? WHERE identity_hash = ?')->execute([$priorSignupLimit['attempts'], $priorSignupLimit['window_started'], $signupLimitKey]);
    } else {
        $db->prepare('DELETE FROM login_limits WHERE identity_hash = ?')->execute([$signupLimitKey]);
    }
    $db->prepare('DELETE FROM login_limits WHERE identity_hash = ?')->execute([hash('sha256', 'email:' . $guestEmail)]);
    if ($priorLoginIpLimit) {
        $db->prepare('UPDATE login_limits SET attempts = ?, window_started = ? WHERE identity_hash = ?')->execute([$priorLoginIpLimit['attempts'], $priorLoginIpLimit['window_started'], $loginIpKey]);
    } else {
        $db->prepare('DELETE FROM login_limits WHERE identity_hash = ?')->execute([$loginIpKey]);
    }
    curl_close($client);
}
