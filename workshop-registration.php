<?php
declare(strict_types=1);

require_once __DIR__ . '/backend/includes/bootstrap.php';
require_once __DIR__ . '/backend/src/smtp.php';
require_once __DIR__ . '/backend/src/workshops.php';
require_once __DIR__ . '/course/catalog.php';

$db = database();
ensureClassSessionsSchema($db);
ensureWorkshopRegistrationsSchema($db);
$sessionId = filter_var($_GET['session'] ?? $_POST['session'] ?? null, FILTER_VALIDATE_INT);
$user = currentUser();
$smartPlannerCode = null;
$studentAccountType = 'Student';
if ($user) {
    $smartPlannerQuery = $db->prepare("SELECT c.code FROM enrollments e JOIN courses c ON c.id=e.course_id WHERE e.user_id=? AND c.code IN ('CSPS','CSPM') AND e.access_type='paid' ORDER BY CASE c.code WHEN 'CSPS' THEN 1 ELSE 2 END LIMIT 1");
    $smartPlannerQuery->execute([(int) $user['id']]);
    $smartPlannerCode = $smartPlannerQuery->fetchColumn() ?: null;
    $typeQuery = $db->prepare("SELECT c.code, c.title FROM enrollments e JOIN courses c ON c.id=e.course_id WHERE e.user_id=? ORDER BY e.enrolled_at, e.id");
    $typeQuery->execute([(int) $user['id']]);
    foreach ($typeQuery->fetchAll() as $accountCourse) {
        if (in_array($accountCourse['code'], ['CSPS', 'CSPM'], true)) { $studentAccountType = 'SmartPlanner · ' . $accountCourse['code']; break; }
        if (str_starts_with($accountCourse['code'], 'FOC') || stripos($accountCourse['title'], 'SmartWriter') !== false) $studentAccountType = 'SmartWriter';
    }
}
$error = '';
$notice = '';
$confirmed = false;
$confirmationLink = is_string($_GET['confirm'] ?? null) ? $_GET['confirm'] : (is_string($_POST['confirm'] ?? null) ? $_POST['confirm'] : '');
if (!$user && $confirmationLink === '' && $_SERVER['REQUEST_METHOD'] === 'GET') $_SESSION['academy_workshop_return'] = 'workshop-registration.php?session=' . (int) $sessionId;

if ($sessionId === false || $sessionId === null || $sessionId < 1) {
    http_response_code(404);
    exit('Workshop not found.');
}

$findSession = $db->prepare("SELECT s.*, c.code AS course_code FROM class_sessions s JOIN courses c ON c.id=s.course_id WHERE s.id=? AND c.code='CSPS' AND s.session_year>=2027");
$findSession->execute([$sessionId]);
$workshop = $findSession->fetch();
if (!$workshop) {
    http_response_code(404);
    exit('Workshop not found.');
}
$category = workshopCategory($workshop);
$isPhysical = $category === 'physical';
$isBasic = $category === 'basic';
$capacity = workshopCapacity($workshop);
$zone = new DateTimeZone('Asia/Singapore');
$startsAt = new DateTimeImmutable($workshop['session_date'] . ' ' . $workshop['start_time'], $zone);
$endsAt = $startsAt->modify('+' . (int) $workshop['duration_minutes'] . ' minutes');
$sessionIsPast = $startsAt <= new DateTimeImmutable('now', $zone);
$sessionIsCancelled = ($workshop['status'] ?? 'scheduled') === 'cancelled';
$baseUrl = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/'))), '/');
if ($baseUrl === '.') $baseUrl = '';
$host = (string) ($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost');
if (!preg_match('/\A[a-zA-Z0-9.:-]+\z/', $host)) $host = (string) ($_SERVER['SERVER_NAME'] ?? 'localhost');
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$siteUrl = $scheme . '://' . $host . $baseUrl;
$confirmedCount = workshopConfirmedCount($db, (int) $sessionId);
$remaining = $capacity === null ? null : max(0, $capacity - $confirmedCount);
$userRegistrationStatus = null;
if ($user) {
    $statusQuery = $db->prepare('SELECT status FROM workshop_registrations WHERE class_session_id=? AND user_id=?');
    $statusQuery->execute([$sessionId,(int) $user['id']]);
    $userRegistrationStatus = $statusQuery->fetchColumn() ?: null;
}

if ($confirmationLink !== '') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !validCsrf()) {
        http_response_code(403);
        $error = 'Your session expired. Reload this page and try again.';
    } elseif (!preg_match('/\A[a-f0-9]{64}\z/i', $confirmationLink)) {
        $error = 'This confirmation link is invalid or has expired.';
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'confirm') {
        try {
            $db->beginTransaction();
            $lockedSession = $db->prepare('SELECT * FROM class_sessions WHERE id=? FOR UPDATE');
            $lockedSession->execute([$sessionId]);
            $lockedWorkshop = $lockedSession->fetch();
            if (!$lockedWorkshop || ($lockedWorkshop['status'] ?? 'scheduled') === 'cancelled') {
                $db->rollBack();
                $error = 'This workshop has been cancelled.';
            }
            $registrationQuery = $db->prepare("SELECT id, user_id, status, confirmation_expires_at FROM workshop_registrations WHERE class_session_id=? AND confirmation_token_hash=? FOR UPDATE");
            $registrationQuery->execute([$sessionId, hash('sha256', strtolower($confirmationLink))]);
            $registration = $registrationQuery->fetch();
            if (!$lockedWorkshop || ($lockedWorkshop['status'] ?? 'scheduled') === 'cancelled') {
                // Cancellation is final for this confirmation link; the registration record remains available to admins.
            } elseif (!$registration || $registration['status'] !== 'pending' || !$registration['confirmation_expires_at'] || strtotime($registration['confirmation_expires_at'] . ' UTC') < time()) {
                $db->rollBack();
                $error = 'This confirmation link is invalid or has expired. Please register again.';
            } elseif (new DateTimeImmutable($lockedWorkshop['session_date'] . ' ' . $lockedWorkshop['start_time'], $zone) <= new DateTimeImmutable('now', $zone)) {
                $db->rollBack();
                $error = 'Registration for this workshop has closed.';
            } else {
            $lockedConfirmed = workshopConfirmedCount($db, (int) $sessionId);
            $lockedCapacity = workshopCapacity($lockedWorkshop);
            if (!workshopHasCapacity($db, (int) $sessionId, $lockedWorkshop)) {
                    $db->rollBack();
                    $error = 'This workshop has just filled up. No seat was reserved.';
                } else {
                    $confirmUpdate = $db->prepare("UPDATE workshop_registrations SET status='confirmed', confirmed_at=UTC_TIMESTAMP(), confirmation_token_hash=NULL, confirmation_expires_at=NULL WHERE id=?");
                    $confirmUpdate->execute([(int) $registration['id']]);
                    $db->commit();
                    $confirmed = true;
                    $confirmedCount = $lockedConfirmed + 1;
                    $remaining = $lockedCapacity === null ? null : max(0, $lockedCapacity - $confirmedCount);
                    $memberQuery = $db->prepare('SELECT name,email FROM users WHERE id=?');
                    $memberQuery->execute([(int) $registration['user_id']]);
                    $member = $memberQuery->fetch();
                    if ($member && filter_var($member['email'], FILTER_VALIDATE_EMAIL)) {
                        $confirmationBody = "Hello {$member['name']},\n\nYour registration is confirmed.\n\nWorkshop: {$workshop['topic']}\nDate: " . $startsAt->format('l, j F Y') . "\nTime: " . $startsAt->format('g:i A') . ' – ' . $endsAt->format('g:i A') . " SGT (Asia/Singapore)\nFormat: " . $workshop['session_format'] . "\nSpeaker: {$workshop['trainer_name']}\nTopic: {$workshop['topic']}";
                        $meetingLink = $workshop['zoom_url'] ?? '';
                        if ($workshop['session_format'] === 'Online' && is_string($meetingLink) && filter_var($meetingLink, FILTER_VALIDATE_URL) && in_array(strtolower((string) parse_url($meetingLink, PHP_URL_SCHEME)), ['http','https'], true)) $confirmationBody .= "\nMeeting link: {$meetingLink}";
                        $confirmationBody .= "\n\nSmartWills Academy";
                        try { sendAcademyEmail((string) $member['email'], 'Your SmartWills Academy workshop registration is confirmed', $confirmationBody); }
                        catch (Throwable $emailError) { error_log('Workshop confirmation email failed for registration ' . (int) $registration['id'] . ': ' . $emailError->getMessage()); }
                    }
                }
            }
        } catch (Throwable $exception) {
            if ($db->inTransaction()) $db->rollBack();
            error_log('Workshop confirmation failed: ' . $exception->getMessage());
            http_response_code(503);
            $error = 'We could not confirm your registration right now. Please try again later.';
        }
    } else {
        $lookup = $db->prepare("SELECT id, status, confirmation_expires_at FROM workshop_registrations WHERE class_session_id=? AND confirmation_token_hash=?");
        $lookup->execute([$sessionId, hash('sha256', strtolower($confirmationLink))]);
        $candidate = $lookup->fetch();
        if ($candidate && $candidate['status'] === 'confirmed') $confirmed = true;
        elseif (!$candidate || $candidate['status'] !== 'pending' || !$candidate['confirmation_expires_at'] || strtotime($candidate['confirmation_expires_at'] . ' UTC') < time()) $error = 'This confirmation link is invalid or has expired. Please register again.';
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'register') {
    if (!validCsrf()) {
        http_response_code(403);
        $error = 'Your session expired. Reload this page and try again.';
    } elseif (!$user) {
        $error = 'Please sign in to register for a workshop.';
    } elseif ($user['role'] !== 'student') {
        http_response_code(403);
        $error = 'Only student accounts can register for workshops.';
    } elseif (!workshopStudentEligible($db, (int) $user['id'], (string) $user['role'], $workshop)) {
        http_response_code(403);
        $error = 'This workshop is exclusively for SmartPlanner members.';
    } elseif ($sessionIsPast) {
        $error = 'Registration for this workshop has closed.';
    } elseif ($sessionIsCancelled) {
        $error = 'This workshop has been cancelled.';
    } elseif (empty($user['email']) || !filter_var($user['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Add a valid email address to your profile before registering.';
    } else {
        $token = bin2hex(random_bytes(32));
        try {
            $db->beginTransaction();
            $lock = $db->prepare('SELECT * FROM class_sessions WHERE id=? FOR UPDATE');
            $lock->execute([$sessionId]);
            $lockedWorkshop = $lock->fetch(PDO::FETCH_ASSOC);
            if (!$lockedWorkshop) throw new RuntimeException('Workshop session not found.', 404);
            if (($lockedWorkshop['status'] ?? 'scheduled') === 'cancelled') throw new RuntimeException('This workshop has been cancelled.');
            if (new DateTimeImmutable($lockedWorkshop['session_date'] . ' ' . $lockedWorkshop['start_time'], $zone) <= new DateTimeImmutable('now', $zone)) throw new RuntimeException('Registration for this workshop has closed.');
            if (!workshopStudentEligible($db, (int) $user['id'], (string) $user['role'], $lockedWorkshop)) throw new RuntimeException('This workshop is exclusively for SmartPlanner members.', 403);
            $lockedCapacity = workshopCapacity($lockedWorkshop);
            $lockedCount = workshopConfirmedCount($db, (int) $sessionId);
            if (!workshopHasCapacity($db, (int) $sessionId, $lockedWorkshop)) throw new RuntimeException('This workshop is fully booked.', 409);
            $existingQuery = $db->prepare('SELECT id, status, confirmation_expires_at FROM workshop_registrations WHERE class_session_id=? AND user_id=? FOR UPDATE');
            $existingQuery->execute([$sessionId, (int) $user['id']]);
            $existing = $existingQuery->fetch();
            if ($existing && $existing['status'] === 'confirmed') throw new RuntimeException('You are already registered for this workshop.', 409);
            $expiresAt = (new DateTimeImmutable('+24 hours', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
            if ($existing) {
                $save = $db->prepare("UPDATE workshop_registrations SET status='pending', confirmation_token_hash=?, confirmation_expires_at=?, confirmed_at=NULL WHERE id=?");
                $save->execute([hash('sha256', $token), $expiresAt, (int) $existing['id']]);
            } else {
                $save = $db->prepare("INSERT INTO workshop_registrations (class_session_id,user_id,status,confirmation_token_hash,confirmation_expires_at) VALUES (?,?,'pending',?,?)");
                $save->execute([$sessionId, (int) $user['id'], hash('sha256', $token), $expiresAt]);
            }
            $db->commit();
            $confirmationUrl = $siteUrl . '/workshop-registration.php?session=' . (int) $sessionId . '&confirm=' . rawurlencode($token);
            $emailBody = "Hello {$user['name']},\n\nPlease confirm your attendance.\n\nWorkshop: {$workshop['topic']}\nDate: " . $startsAt->format('l, j F Y') . "\nTime: " . $startsAt->format('g:i A') . ' – ' . $endsAt->format('g:i A') . " SGT (Asia/Singapore)\nFormat: " . $workshop['session_format'] . "\nSpeaker: {$workshop['trainer_name']}\nTopic: {$workshop['topic']}\n\nConfirm your registration: {$confirmationUrl}\n\nThis link expires in 24 hours. A seat is reserved only after confirmation.\n\nSmartWills Academy";
            try {
                sendAcademyEmail((string) $user['email'], 'Confirm your SmartWills Academy workshop registration', $emailBody);
                $notice = 'We sent an attendance confirmation link to ' . (string) $user['email'] . '. Confirm within 24 hours to reserve your seat.';
            } catch (Throwable $emailError) {
                error_log('Workshop confirmation request email failed for user ' . (int) $user['id'] . ': ' . $emailError->getMessage());
                $notice = 'Your registration request was saved, but we could not deliver the email. Use the confirmation button below to finish registration.';
                $confirmationLink = $token;
            }
        } catch (RuntimeException $exception) {
            if ($db->inTransaction()) $db->rollBack();
            $error = $exception->getCode() >= 400 ? $exception->getMessage() : 'We could not start your registration. Please try again later.';
        } catch (Throwable $exception) {
            if ($db->inTransaction()) $db->rollBack();
            error_log('Workshop registration failed: ' . $exception->getMessage());
            $error = 'Your request could not be completed. Check your email configuration or try again later.';
        }
    }
}

$confirmedCount = workshopConfirmedCount($db, (int) $sessionId);
$remaining = $capacity === null ? null : max(0, $capacity - $confirmedCount);
$userRegistrationStatus = null;
if ($user) {
    $statusQuery = $db->prepare('SELECT status FROM workshop_registrations WHERE class_session_id=? AND user_id=?');
    $statusQuery->execute([$sessionId,(int) $user['id']]);
    $userRegistrationStatus = $statusQuery->fetchColumn() ?: null;
}
$categoryLabel = $isPhysical ? 'Physical SmartPlanner Workshop' : ($isBasic ? 'Basic Online Workshop' : 'Regular SmartPlanner Workshop');
$canRegister = $user && $user['role'] === 'student' && ($isBasic || $smartPlannerCode !== null);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= escapeHtml($workshop['topic']) ?> | SmartWills Academy</title>
    <link rel="stylesheet" href="assets/css/global.css"><link rel="stylesheet" href="assets/css/components.css"><link rel="stylesheet" href="assets/css/header.css"><link rel="stylesheet" href="assets/css/learning.css"><link rel="stylesheet" href="assets/css/workshops.css?v=<?= filemtime(__DIR__ . '/assets/css/workshops.css') ?>">
<link rel="stylesheet" href="assets/css/typography.css?v=<?= filemtime(__DIR__ . '/assets/css/typography.css') ?>">
</head>
<body class="academy-page workshop-page">
<main class="workshop-detail-shell">
            <a class="workshop-back" href="workshops.php">← Back to workshop schedule</a>
    <section class="learning-card workshop-detail-card" aria-labelledby="workshop-title">
        <p class="eyebrow">SMARTWILLS ACADEMY · WORKSHOP REGISTRATION</p>
        <span class="workshop-category-label is-<?= $isPhysical ? 'physical' : ($isBasic ? 'basic' : 'exclusive') ?>"><?= escapeHtml($categoryLabel) ?></span>
        <h1 id="workshop-title"><?= escapeHtml($workshop['topic']) ?></h1>
        <dl class="workshop-detail-facts"><div><dt>Date</dt><dd><?= escapeHtml($startsAt->format('l, j F Y')) ?></dd></div><div><dt>Time</dt><dd><?= escapeHtml($startsAt->format('g:i A') . ' – ' . $endsAt->format('g:i A') . ' MYT / SGT') ?></dd></div><div><dt>Speaker</dt><dd><?= escapeHtml($workshop['trainer_name']) ?></dd></div><div><dt>Format</dt><dd><?= $isPhysical ? 'Physical, face-to-face' : 'Online' ?></dd></div><div><dt>Eligibility</dt><dd><?= $isBasic ? 'Open to all student account types' : 'Active, paid SmartPlanner students' ?></dd></div><?php if ($capacity !== null): ?><div><dt>Available seats</dt><dd><?= $remaining === 0 ? 'Fully booked' : $remaining . ' of ' . $capacity . ' seats remaining' ?></dd></div><?php endif; ?></dl>
        <?php if ($notice !== ''): ?><p class="workshop-message is-success" role="status"><?= escapeHtml($notice) ?></p><?php endif; ?>
        <?php if ($error !== ''): ?><p class="workshop-message is-error" role="alert"><?= escapeHtml($error) ?></p><?php endif; ?>
        <?php if ($confirmed): ?>
            <div class="workshop-message is-success" role="status"><strong>Registration successful.</strong><br>Your registration for <?= escapeHtml($workshop['topic']) ?> is confirmed. Check your registered email for workshop details and any configured online meeting link.</div>
        <?php elseif ($confirmationLink !== '' && $error === ''): ?>
            <form method="post" class="workshop-registration-form"><input type="hidden" name="session" value="<?= (int) $sessionId ?>"><input type="hidden" name="confirm" value="<?= escapeHtml($confirmationLink) ?>"><input type="hidden" name="csrf" value="<?= escapeHtml($_SESSION['csrf']) ?>"><button class="learning-primary" type="submit" name="action" value="confirm">Confirm attendance</button></form>
        <?php elseif (!$user): ?>
            <p>Sign in or create a student account to register. Your profile details will be used automatically.</p>
            <a class="learning-primary" href="login.php">Sign in to continue</a>
        <?php elseif ($userRegistrationStatus === 'confirmed'): ?>
            <p class="workshop-message is-success" role="status">Registration successful. You are already confirmed for this workshop.</p>
        <?php elseif (!$canRegister): ?>
            <p class="workshop-message is-error">This workshop is exclusively for SmartPlanner members.</p>
        <?php elseif ($sessionIsCancelled): ?>
            <p class="workshop-status is-cancelled">This workshop has been cancelled.</p>
        <?php elseif ($sessionIsPast): ?>
            <p class="workshop-status">Registration is closed for this past workshop.</p>
        <?php elseif ($remaining === 0): ?>
            <p class="workshop-status">This workshop is fully booked.</p>
        <?php else: ?>
            <div class="workshop-student-summary"><h2>Your student details</h2><dl><div><dt>Name</dt><dd><?= escapeHtml((string) $user['name']) ?></dd></div><div><dt>Email</dt><dd><?= escapeHtml((string) $user['email']) ?></dd></div><div><dt>Account</dt><dd><?= escapeHtml($studentAccountType) ?></dd></div></dl></div>
            <form method="post" class="workshop-registration-form"><input type="hidden" name="session" value="<?= (int) $sessionId ?>"><input type="hidden" name="csrf" value="<?= escapeHtml($_SESSION['csrf']) ?>"><button class="learning-primary" type="submit" name="action" value="register"><?= $userRegistrationStatus === 'pending' ? 'Resend confirmation email' : 'Register for this workshop' ?></button><p>A confirmation link will be sent to your registered email. Limited seats are reserved after you confirm.</p></form>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
