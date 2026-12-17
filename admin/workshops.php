<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__) . '/backend/src/schema.php';
require_once dirname(__DIR__) . '/backend/src/workshops.php';
require_once dirname(__DIR__) . '/backend/src/smtp.php';
require_once __DIR__ . '/course-admin-support.php';

$localDemoAccess = courseAdminLocalDemoAccessEnabled();
$adminUser = $localDemoAccess ? currentUser() : requireRole('admin');
$isAuthenticatedAdmin = is_array($adminUser) && ($adminUser['role'] ?? '') === 'admin';
$db = database();
ensureClassSessionsSchema($db);
ensureWorkshopRegistrationsSchema($db);

$defaultCourseQuery = $db->prepare("SELECT id FROM courses WHERE code='CSPS' LIMIT 1");
$defaultCourseQuery->execute();
$defaultCourseId = (int) $defaultCourseQuery->fetchColumn();
$rawCourseId = $_GET['course_id'] ?? $_POST['course_id'] ?? null;
$requestedCourseId = courseAdminId($_GET['course_id'] ?? $_POST['course_id'] ?? 0);
if ($rawCourseId !== null && !$requestedCourseId) {
    http_response_code(404);
    exit('Course not found.');
}
$courseId = $requestedCourseId ?: $defaultCourseId;
if (!$courseId) {
    http_response_code(503);
    exit('CSPS course is unavailable.');
}
$courseQuery = $db->prepare('SELECT id,code,title FROM courses WHERE id=?');
$courseQuery->execute([$courseId]);
$course = $courseQuery->fetch();
if (!$course) {
    http_response_code(404);
    exit('Course not found.');
}

$notice = '';
$error = '';
$year = filter_var($_GET['year'] ?? $_POST['year'] ?? 2027, FILTER_VALIDATE_INT);
$year = $year !== false && $year >= 2027 && $year <= 2100 ? (int) $year : 2027;
$month = filter_var($_GET['month'] ?? $_POST['month'] ?? 0, FILTER_VALIDATE_INT);
$month = $month !== false && $month >= 1 && $month <= 12 ? (int) $month : 0;
$selectedWorkshopId = filter_var($_GET['workshop_id'] ?? $_POST['workshop_id'] ?? null, FILTER_VALIDATE_INT);
$selectedWorkshopId = $selectedWorkshopId !== false && $selectedWorkshopId > 0 ? (int) $selectedWorkshopId : 0;
$view = ($_GET['view'] ?? $_POST['view'] ?? 'schedule') === 'registrations' ? 'registrations' : 'schedule';
$categories = ['smartplanner', 'basic', 'physical'];
$formats = ['Online', 'Physical'];

if (($_GET['export'] ?? '') === 'csv') {
    $where = ['s.course_id=?'];
    $params = [$courseId];
    $where[] = 's.session_year=?';
    $params[] = $year;
    if ($month) {
        $where[] = 's.session_month=?';
        $params[] = $month;
    }
    if ($selectedWorkshopId) {
        $where[] = 's.id=?';
        $params[] = $selectedWorkshopId;
    }
    $exportQuery = $db->prepare("SELECT s.session_date,s.start_time,s.duration_minutes,s.session_format,s.category,s.topic,s.trainer_name,s.status,u.name,u.email,r.status AS registration_status,r.confirmed_at FROM class_sessions s LEFT JOIN workshop_registrations r ON r.class_session_id=s.id LEFT JOIN users u ON u.id=r.user_id WHERE " . implode(' AND ', $where) . ' ORDER BY s.session_date,s.start_time,u.name');
    $exportQuery->execute($params);
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="csps-workshop-registrations-' . $year . ($month ? '-' . str_pad((string) $month, 2, '0', STR_PAD_LEFT) : '') . '.csv"');
    $output = fopen('php://output', 'wb');
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, ['Workshop date', 'Start time (SGT)', 'Duration minutes', 'Format', 'Category', 'Topic', 'Instructor', 'Workshop status', 'Participant name', 'Participant email', 'Registration status', 'Confirmed at (UTC)']);
    while ($row = $exportQuery->fetch(PDO::FETCH_NUM)) {
        foreach ($row as &$value) {
            $value = (string) ($value ?? '');
            if (preg_match('/\A[\s]*[=+@\-]/u', $value)) {
                $value = "'" . $value;
            }
        }
        unset($value);
        fputcsv($output, $row);
    }
    fclose($output);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validCsrf()) {
        http_response_code(403);
        $error = 'Your session expired. Reload and try again.';
    } else {
        $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
        try {
            if ($action === 'save_workshop') {
                $id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);
                $id = $id !== false && $id > 0 ? (int) $id : 0;
                $topic = adminWorkshopPostText('topic');
                $speaker = adminWorkshopPostText('speaker');
                $date = adminWorkshopPostText('session_date');
                $time = adminWorkshopPostText('start_time');
                $duration = filter_var($_POST['duration_minutes'] ?? 90, FILTER_VALIDATE_INT);
                $capacityInput = filter_var($_POST['capacity'] ?? null, FILTER_VALIDATE_INT);
                $format = adminWorkshopPostText('session_format');
                $category = adminWorkshopPostText('category');
                $status = adminWorkshopPostText('status');
                $description = adminWorkshopPostText('description');
                $zoomUrl = adminWorkshopPostText('zoom_url');
                $recordingUrl = adminWorkshopPostText('recording_url');
                $dateValue = DateTimeImmutable::createFromFormat('!Y-m-d', $date, new DateTimeZone('Asia/Singapore'));
                if (
                    $topic === '' || adminWorkshopLength($topic) > 255 ||
                    $speaker === '' || adminWorkshopLength($speaker) > 255 ||
                    !$dateValue || $dateValue->format('Y-m-d') !== $date ||
                    !preg_match('/\A(?:[01]\d|2[0-3]):[0-5]\d\z/', $time) ||
                    $duration === false || $duration < 15 || $duration > 480 ||
                    $capacityInput === false || $capacityInput < 0 || $capacityInput > 65535
                ) {
                    throw new RuntimeException('Enter a valid topic, instructor, date, time, duration and capacity.');
                }
                if (!in_array($format, $formats, true) || !in_array($category, $categories, true) || !in_array($status, ['scheduled', 'cancelled'], true)) {
                    throw new RuntimeException('Choose valid workshop type and status values.');
                }
                if (($category === 'physical') !== ($format === 'Physical') || ($category === 'basic' && $format !== 'Online')) {
                    throw new RuntimeException('Basic and regular SmartPlanner workshops are online; physical workshops use the physical category.');
                }
                if (adminWorkshopLength($description) > 10000) {
                    throw new RuntimeException('Description must be 10,000 characters or fewer.');
                }
                foreach (['Zoom link' => $zoomUrl, 'Recording link' => $recordingUrl] as $label => $url) {
                    if ($url !== '' && (strlen($url) > 2048 || !filter_var($url, FILTER_VALIDATE_URL) || !in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['https', 'http'], true))) {
                        throw new RuntimeException($label . ' must be a valid HTTP or HTTPS URL.');
                    }
                }
                $capacity = (int) $capacityInput;
                $eligibility = $category === 'basic' ? 'all' : 'smartplanner';
                $sessionYear = (int) $dateValue->format('Y');
                $sessionMonth = (int) $dateValue->format('n');
                if ($sessionYear < 2027 || $sessionYear > 2100) {
                    throw new RuntimeException('Workshop year must be 2027 or later.');
                }

                $db->beginTransaction();
                if ($id) {
                    $lockSession = $db->prepare('SELECT id FROM class_sessions WHERE id=? AND course_id=? FOR UPDATE');
                    $lockSession->execute([$id, $courseId]);
                    if (!$lockSession->fetchColumn()) {
                        throw new RuntimeException('Workshop not found.');
                    }
                    $capacityCheck = $db->prepare("SELECT COUNT(*) FROM workshop_registrations WHERE class_session_id=? AND status='confirmed'");
                    $capacityCheck->execute([$id]);
                    if ($capacity > 0 && (int) $capacityCheck->fetchColumn() > $capacity) {
                        throw new RuntimeException('This workshop already has more confirmed participants than the selected capacity. Keep a higher limit or contact participants before reducing it.');
                    }
                    $update = $db->prepare('UPDATE class_sessions SET session_year=?,session_month=?,topic=?,trainer_name=?,session_date=?,start_time=?,duration_minutes=?,timezone=?,session_format=?,category=?,capacity=?,eligibility=?,description=?,status=?,zoom_url=?,recording_url=? WHERE id=? AND course_id=?');
                    $update->execute([$sessionYear, $sessionMonth, $topic, $speaker, $date, $time . ':00', (int) $duration, 'Asia/Singapore', $format, $category, $capacity, $eligibility, $description !== '' ? $description : null, $status, $zoomUrl !== '' ? $zoomUrl : null, $recordingUrl !== '' ? $recordingUrl : null, $id, $courseId]);
                } else {
                    $insert = $db->prepare('INSERT INTO class_sessions (course_id,session_year,session_month,topic,trainer_name,session_date,start_time,duration_minutes,timezone,session_format,category,capacity,eligibility,description,status,zoom_url,recording_url) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
                    $insert->execute([$courseId, $sessionYear, $sessionMonth, $topic, $speaker, $date, $time . ':00', (int) $duration, 'Asia/Singapore', $format, $category, $capacity, $eligibility, $description !== '' ? $description : null, $status, $zoomUrl !== '' ? $zoomUrl : null, $recordingUrl !== '' ? $recordingUrl : null]);
                    $id = (int) $db->lastInsertId();
                }
                $db->commit();
                header('Location: workshops.php?course_id=' . $courseId . '&view=' . $view . '&year=' . $sessionYear . '&month=' . $sessionMonth . '&workshop_id=' . $id . '&saved=1', true, 303);
                exit;
            }

            if ($action === 'delete_workshop') {
                $id = filter_var($_POST['workshop_id'] ?? null, FILTER_VALIDATE_INT);
                if ($id === false || $id < 1) {
                    throw new RuntimeException('Choose a valid workshop to delete.');
                }
                $db->beginTransaction();
                $lockSession = $db->prepare('SELECT id FROM class_sessions WHERE id=? AND course_id=? FOR UPDATE');
                $lockSession->execute([(int) $id, $courseId]);
                if (!$lockSession->fetchColumn()) {
                    throw new RuntimeException('Workshop not found.');
                }
                $registrationCount = $db->prepare('SELECT COUNT(*) FROM workshop_registrations WHERE class_session_id=?');
                $registrationCount->execute([(int) $id]);
                if ((int) $registrationCount->fetchColumn() > 0) {
                    throw new RuntimeException('This workshop has registration records and cannot be deleted. Cancel it instead to preserve its participants.');
                }
                $db->prepare('DELETE FROM class_sessions WHERE id=? AND course_id=?')->execute([(int) $id, $courseId]);
                $db->commit();
                header('Location: workshops.php?course_id=' . $courseId . '&view=' . $view . '&year=' . $year . '&month=' . $month . '&deleted=1', true, 303);
                exit;
            }

            if ($action === 'registration_status') {
                $registrationId = filter_var($_POST['registration_id'] ?? null, FILTER_VALIDATE_INT);
                $registrationStatus = adminWorkshopPostText('registration_status');
                if ($registrationId === false || $registrationId < 1 || !in_array($registrationStatus, ['pending', 'confirmed', 'cancelled'], true)) {
                    throw new RuntimeException('Choose a valid registration and status.');
                }
                $db->beginTransaction();
                $lockRegistration = $db->prepare('SELECT r.id,r.status,s.id AS session_id,s.capacity,s.category FROM workshop_registrations r JOIN class_sessions s ON s.id=r.class_session_id WHERE r.id=? AND s.course_id=? FOR UPDATE');
                $lockRegistration->execute([(int) $registrationId, $courseId]);
                $lockedRegistration = $lockRegistration->fetch();
                if (!$lockedRegistration) {
                    throw new RuntimeException('Registration not found.');
                }
                $capacity = workshopCapacity($lockedRegistration);
                if ($registrationStatus === 'confirmed' && $lockedRegistration['status'] !== 'confirmed' && $capacity !== null) {
                    $capacityCheck = $db->prepare("SELECT COUNT(*) FROM workshop_registrations WHERE class_session_id=? AND status='confirmed'");
                    $capacityCheck->execute([(int) $lockedRegistration['session_id']]);
                    if ((int) $capacityCheck->fetchColumn() >= $capacity) {
                        throw new RuntimeException('This session has no remaining capacity.');
                    }
                }
                $update = $db->prepare('UPDATE workshop_registrations r JOIN class_sessions s ON s.id=r.class_session_id SET r.status=?, r.confirmed_at=IF(?=\'confirmed\',COALESCE(r.confirmed_at,UTC_TIMESTAMP()),NULL), r.confirmation_token_hash=NULL, r.confirmation_expires_at=NULL WHERE r.id=? AND s.course_id=?');
                $update->execute([$registrationStatus, $registrationStatus, (int) $registrationId, $courseId]);
                $db->commit();
                header('Location: workshops.php?course_id=' . $courseId . '&view=' . $view . '&year=' . $year . '&month=' . $month . '&workshop_id=' . $selectedWorkshopId . '&updated=1', true, 303);
                exit;
            }

            if ($action === 'send_notification') {
                if (!$isAuthenticatedAdmin) {
                    throw new RuntimeException('Sign in with an administrator account to email workshop participants. Local demo access does not send emails.');
                }
                $workshopId = filter_var($_POST['workshop_id'] ?? null, FILTER_VALIDATE_INT);
                $subject = adminWorkshopPostText('email_subject');
                $message = adminWorkshopPostText('email_message');
                if ($workshopId === false || $workshopId < 1 || $subject === '' || adminWorkshopLength($subject) > 200 || $message === '' || adminWorkshopLength($message) > 10000) {
                    throw new RuntimeException('Enter an email subject and message of up to 10,000 characters.');
                }
                $workshopQuery = $db->prepare("SELECT * FROM class_sessions WHERE id=? AND course_id=?");
                $workshopQuery->execute([(int) $workshopId, $courseId]);
                $workshop = $workshopQuery->fetch();
                if (!$workshop) {
                    throw new RuntimeException('Workshop not found.');
                }
                $recipientQuery = $db->prepare("SELECT u.name,u.email FROM workshop_registrations r JOIN users u ON u.id=r.user_id WHERE r.class_session_id=? AND r.status='confirmed' ORDER BY r.id");
                $recipientQuery->execute([(int) $workshopId]);
                $recipients = [];
                $invalidRecipientCount = 0;
                foreach ($recipientQuery->fetchAll() as $recipient) {
                    if (is_string($recipient['email']) && filter_var($recipient['email'], FILTER_VALIDATE_EMAIL)) {
                        $recipients[] = $recipient;
                    } else {
                        $invalidRecipientCount++;
                    }
                }
                if (!$recipients) {
                    throw new RuntimeException('There are no confirmed participants with valid email addresses for this workshop.');
                }
                $dateLabel = date('j F Y', strtotime((string) $workshop['session_date']));
                $bodyTemplate = "Hi {name},\n\n" . $message . "\n\nWorkshop: " . $workshop['topic'] . "\nDate: " . $dateLabel . "\nTime: " . substr((string) $workshop['start_time'], 0, 5) . " (Asia/Singapore)\nInstructor: " . $workshop['trainer_name'];
                if (!empty($workshop['zoom_url'])) {
                    $bodyTemplate .= "\nZoom link: " . $workshop['zoom_url'];
                }
                $sentCount = 0;
                foreach ($recipients as $recipient) {
                    $body = str_replace('{name}', (string) $recipient['name'], $bodyTemplate);
                    try {
                        sendAcademyEmail((string) $recipient['email'], $subject, $body);
                        $sentCount++;
                    } catch (Throwable $mailError) {
                        error_log('Workshop notification failed for workshop ' . (int) $workshopId . ' after ' . $sentCount . ' successful messages: ' . $mailError->getMessage());
                        throw new RuntimeException('Email delivery stopped after sending ' . $sentCount . ' of ' . count($recipients) . ' messages. Delivery may be partial; check SMTP settings and logs before retrying.');
                    }
                }
                error_log('Workshop notification sent for workshop ' . (int) $workshopId . ' to ' . $sentCount . ' confirmed participants.');
                header('Location: workshops.php?course_id=' . $courseId . '&view=' . $view . '&year=' . $year . '&month=' . $month . '&workshop_id=' . (int) $workshopId . '&sent=' . $sentCount . '&skipped=' . $invalidRecipientCount, true, 303);
                exit;
            }

            throw new RuntimeException('Invalid workshop management action.');
        } catch (Throwable $exception) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $error = $exception instanceof PDOException
                ? 'Could not save the change. Check for another session at the same date and time.'
                : $exception->getMessage();
        }
    }
}

if (($_GET['saved'] ?? '') === '1') {
    $notice = 'Workshop saved.';
}
if (($_GET['deleted'] ?? '') === '1') {
    $notice = 'Workshop deleted.';
}
if (($_GET['updated'] ?? '') === '1') {
    $notice = 'Registration status updated. The participant record was retained.';
}
if (isset($_GET['sent'])) {
    $sent = filter_var($_GET['sent'], FILTER_VALIDATE_INT);
    $skipped = filter_var($_GET['skipped'] ?? 0, FILTER_VALIDATE_INT);
    $notice = 'Email sent to ' . max(0, $sent === false ? 0 : $sent) . ' confirmed participant(s).' .
        ($skipped !== false && $skipped > 0 ? ' ' . $skipped . ' registration(s) had no valid email address and were skipped.' : '');
}

$where = ['s.course_id=?', 's.session_date IS NOT NULL', 's.session_year=?'];
$params = [$courseId, $year];
if ($month) {
    $where[] = 's.session_month=?';
    $params[] = $month;
}
$sessionsQuery = $db->prepare("SELECT s.*, (SELECT COUNT(*) FROM workshop_registrations r WHERE r.class_session_id=s.id AND r.status='confirmed') AS confirmed_count, (SELECT COUNT(*) FROM workshop_registrations r WHERE r.class_session_id=s.id AND r.status='pending') AS pending_count FROM class_sessions s WHERE " . implode(' AND ', $where) . ' ORDER BY s.session_date,s.start_time,s.id');
$sessionsQuery->execute($params);
$sessions = $sessionsQuery->fetchAll();

$editWorkshop = null;
if ($selectedWorkshopId) {
    $editQuery = $db->prepare('SELECT * FROM class_sessions WHERE id=? AND course_id=?');
    $editQuery->execute([$selectedWorkshopId, $courseId]);
    $editWorkshop = $editQuery->fetch() ?: null;
}
$showWorkshopForm = (($_GET['add'] ?? '') === '1') || $editWorkshop !== null;
$participants = [];
$confirmedEmailCount = 0;
if ($editWorkshop) {
    $participantQuery = $db->prepare("SELECT r.id AS registration_id,r.status,r.created_at,r.confirmed_at,u.name,u.email,COALESCE((SELECT GROUP_CONCAT(DISTINCT pc.code ORDER BY pc.code SEPARATOR ', ') FROM enrollments pe JOIN courses pc ON pc.id=pe.course_id WHERE pe.user_id=u.id),'Student') AS student_program FROM workshop_registrations r JOIN users u ON u.id=r.user_id WHERE r.class_session_id=? ORDER BY r.created_at,u.name");
    $participantQuery->execute([$selectedWorkshopId]);
    $participants = $participantQuery->fetchAll();
    $confirmedEmailCount = count(array_filter($participants, static fn(array $participant): bool => $participant['status'] === 'confirmed' && is_string($participant['email']) && (bool) filter_var($participant['email'], FILTER_VALIDATE_EMAIL)));
}

$registrationQuery = $db->prepare("SELECT r.id AS registration_id,r.status,r.created_at,r.confirmed_at,u.name,u.email,s.id AS session_id,s.topic,s.trainer_name,s.session_date,s.start_time FROM workshop_registrations r JOIN class_sessions s ON s.id=r.class_session_id JOIN users u ON u.id=r.user_id WHERE s.course_id=? AND s.session_year=?" . ($month ? ' AND s.session_month=?' : '') . ' ORDER BY s.session_date,s.start_time,r.created_at');
$registrationQuery->execute($month ? [$courseId, $year, $month] : [$courseId, $year]);
$allRegistrations = $registrationQuery->fetchAll();

$yearOptions = $db->prepare('SELECT DISTINCT session_year FROM class_sessions WHERE course_id=? AND session_year>=2027 ORDER BY session_year');
$yearOptions->execute([$courseId]);
$years = array_map('intval', $yearOptions->fetchAll(PDO::FETCH_COLUMN));
if (!in_array($year, $years, true)) {
    $years[] = $year;
}
sort($years);

$instructorNames = [];
$instructorQuery = $db->query('SELECT name FROM instructors WHERE name IS NOT NULL AND name<>"" ORDER BY name');
foreach ($instructorQuery->fetchAll(PDO::FETCH_COLUMN) as $name) {
    $instructorNames[] = (string) $name;
}
$previousInstructors = $db->prepare('SELECT DISTINCT trainer_name FROM class_sessions WHERE course_id=? AND trainer_name<>"" ORDER BY trainer_name');
$previousInstructors->execute([$courseId]);
$instructorNames = array_values(array_unique(array_merge($instructorNames, array_map('strval', $previousInstructors->fetchAll(PDO::FETCH_COLUMN)))));

function adminWorkshopPostText(string $key): string
{
    return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
}

function adminWorkshopEscape($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function adminWorkshopLength(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

function adminWorkshopCapacityLabel(array $session): string
{
    $capacity = workshopCapacity($session);
    return $capacity === null ? 'Unlimited' : (string) $capacity;
}

$formCategory = (string) ($editWorkshop['category'] ?? 'smartplanner');
$formCapacity = $editWorkshop
    ? ($editWorkshop['capacity'] !== null ? (int) $editWorkshop['capacity'] : match ($formCategory) { 'basic' => 0, 'physical' => 10, default => 30 })
    : 30;
$formFormat = (string) ($editWorkshop['session_format'] ?? 'Online');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= adminWorkshopEscape($course['title']) ?> Workshops | SmartWills Academy Admin</title>
    <link rel="stylesheet" href="../assets/css/admin-workshops.css?v=<?= filemtime(__DIR__ . '/../assets/css/admin-workshops.css') ?>">
    <link rel="stylesheet" href="../assets/css/admin-sidebar.css?v=<?= filemtime(__DIR__ . '/../assets/css/admin-sidebar.css') ?>">
</head>
<body>
<?php $adminSection = 'courses'; require __DIR__ . '/sidebar.php'; ?>
<main class="admin-main">
    <header class="topbar"><span>SMARTWILLS RT ACADEMY &nbsp; ADMIN<?= $localDemoAccess ? ' · LOCAL DEMO' : '' ?></span><span><?= adminWorkshopEscape($adminUser['name'] ?? 'Demo Admin') ?> · Admin</span></header>
    <section class="page-content">
        <div class="page-heading">
            <div><h1><?= adminWorkshopEscape($course['code']) ?> Workshops</h1><p>Manage workshops and registrations for <?= adminWorkshopEscape($course['title']) ?>.</p></div>
            <a class="button primary" href="?course_id=<?= $courseId ?>&amp;view=schedule&amp;year=<?= $year ?>&amp;month=<?= $month ?>&amp;add=1">＋ Add Workshop</a>
        </div>
        <a class="back-link" href="course-editor.php?course_id=<?= $courseId ?>">← Back to course</a>
        <?php if ($localDemoAccess): ?><p class="message demo-warning" role="note">Local demo access is active. Changes affect the configured local database. Sending email requires an authenticated administrator.</p><?php endif; ?>
        <?php if ($notice !== ''): ?><p class="message success" role="status"><?= adminWorkshopEscape($notice) ?></p><?php endif; ?>
        <?php if ($error !== ''): ?><p class="message error" role="alert"><?= adminWorkshopEscape($error) ?></p><?php endif; ?>

        <nav class="tabs" aria-label="Workshop sections">
            <a class="<?= $view === 'schedule' ? 'active' : '' ?>" href="?course_id=<?= $courseId ?>&amp;view=schedule&amp;year=<?= $year ?>&amp;month=<?= $month ?>">Schedule</a>
            <a class="<?= $view === 'registrations' ? 'active' : '' ?>" href="?course_id=<?= $courseId ?>&amp;view=registrations&amp;year=<?= $year ?>&amp;month=<?= $month ?>">Registrations <span><?= count($allRegistrations) ?></span></a>
        </nav>
        <form class="filters" method="get">
            <input type="hidden" name="course_id" value="<?= $courseId ?>">
            <input type="hidden" name="view" value="<?= adminWorkshopEscape($view) ?>">
            <label>Year <select name="year"><?php foreach ($years as $optionYear): ?><option value="<?= $optionYear ?>" <?= $year === $optionYear ? 'selected' : '' ?>><?= $optionYear ?></option><?php endforeach; ?></select></label>
            <label>Month <select name="month"><option value="0">All months</option><?php for ($m = 1; $m <= 12; $m++): ?><option value="<?= $m ?>" <?= $month === $m ? 'selected' : '' ?>><?= date('F', mktime(0, 0, 0, $m, 1)) ?></option><?php endfor; ?></select></label>
            <button class="button" type="submit">Filter</button>
            <a class="button" href="?course_id=<?= $courseId ?>&amp;view=<?= adminWorkshopEscape($view) ?>&amp;year=<?= $year ?>&amp;month=<?= $month ?><?= $selectedWorkshopId ? '&amp;workshop_id=' . $selectedWorkshopId : '' ?>&amp;export=csv">Export CSV</a>
        </form>

        <?php if ($showWorkshopForm): ?>
            <section class="panel">
                <div class="section-heading"><h2><?= $editWorkshop ? 'Edit workshop' : 'Add workshop' ?></h2><a href="?course_id=<?= $courseId ?>&amp;view=schedule&amp;year=<?= $year ?>&amp;month=<?= $month ?>">Close</a></div>
                <form method="post" class="form-grid">
                    <input type="hidden" name="csrf" value="<?= adminWorkshopEscape($_SESSION['csrf']) ?>">
                    <input type="hidden" name="course_id" value="<?= $courseId ?>">
                    <input type="hidden" name="action" value="save_workshop">
                    <input type="hidden" name="id" value="<?= (int) ($editWorkshop['id'] ?? 0) ?>">
                    <input type="hidden" name="view" value="<?= adminWorkshopEscape($view) ?>">
                    <input type="hidden" name="year" value="<?= $year ?>">
                    <input type="hidden" name="month" value="<?= $month ?>">
                    <label>Workshop topic<input name="topic" maxlength="255" required value="<?= adminWorkshopEscape($editWorkshop['topic'] ?? '') ?>"></label>
                    <label>Instructor<input name="speaker" list="instructor-options" maxlength="255" required value="<?= adminWorkshopEscape($editWorkshop['trainer_name'] ?? '') ?>"><datalist id="instructor-options"><?php foreach ($instructorNames as $instructor): ?><option value="<?= adminWorkshopEscape($instructor) ?>"><?php endforeach; ?></datalist><small>Select an existing instructor or type a new name.</small></label>
                    <label>Date<input type="date" name="session_date" min="2027-01-01" max="2100-12-31" required value="<?= adminWorkshopEscape($editWorkshop['session_date'] ?? '') ?>"></label>
                    <label>Start time (Asia/Singapore)<input type="time" name="start_time" required value="<?= adminWorkshopEscape(isset($editWorkshop['start_time']) ? substr((string) $editWorkshop['start_time'], 0, 5) : '') ?>"></label>
                    <label>Duration (minutes)<input type="number" name="duration_minutes" min="15" max="480" required value="<?= (int) ($editWorkshop['duration_minutes'] ?? 90) ?>"></label>
                    <label>Format<select name="session_format"><option value="Online" <?= $formFormat === 'Online' ? 'selected' : '' ?>>Online</option><option value="Physical" <?= $formFormat === 'Physical' ? 'selected' : '' ?>>Physical</option></select></label>
                    <label>Category<select name="category" id="workshop-category"><option value="smartplanner" data-default-capacity="30" <?= $formCategory === 'smartplanner' ? 'selected' : '' ?>>White · SmartPlanner</option><option value="basic" data-default-capacity="0" <?= $formCategory === 'basic' ? 'selected' : '' ?>>Red · Basic</option><option value="physical" data-default-capacity="10" <?= $formCategory === 'physical' ? 'selected' : '' ?>>Green · Physical SmartPlanner</option></select></label>
                    <label>Student limit<input id="workshop-capacity" type="number" name="capacity" min="0" max="65535" required value="<?= $formCapacity ?>"><small>Enter 0 for unlimited; maximum 65,535.</small></label>
                    <label>Status<select name="status"><option value="scheduled" <?= ($editWorkshop['status'] ?? 'scheduled') === 'scheduled' ? 'selected' : '' ?>>Scheduled</option><option value="cancelled" <?= ($editWorkshop['status'] ?? '') === 'cancelled' ? 'selected' : '' ?>>Cancelled</option></select></label>
                    <label class="wide">Description<textarea name="description" rows="3" maxlength="10000"><?= adminWorkshopEscape($editWorkshop['description'] ?? '') ?></textarea></label>
                    <label class="wide">Zoom meeting link<input type="url" name="zoom_url" maxlength="2048" value="<?= adminWorkshopEscape($editWorkshop['zoom_url'] ?? '') ?>"></label>
                    <label class="wide">Recording link (optional)<input type="url" name="recording_url" maxlength="2048" value="<?= adminWorkshopEscape($editWorkshop['recording_url'] ?? '') ?>"></label>
                    <div class="wide form-actions"><button class="button primary" type="submit">Save workshop</button><?php if ($editWorkshop): ?><a class="button" href="?course_id=<?= $courseId ?>&amp;view=schedule&amp;year=<?= $year ?>&amp;month=<?= $month ?>&amp;add=1">Add another</a><?php endif; ?></div>
                </form>
            </section>
        <?php endif; ?>

        <?php if ($view === 'schedule'): ?>
            <section class="panel">
                <div class="section-heading"><h2>Workshops · <?= $year ?><?= $month ? ' · ' . date('F', mktime(0, 0, 0, $month, 1)) : '' ?></h2><span><?= count($sessions) ?> workshops</span></div>
                <div class="table-wrap"><table><thead><tr><th>Date &amp; time</th><th>Workshop &amp; instructor</th><th>Category</th><th>Status</th><th>Registrations</th><th>Limit / seats left</th><th>Actions</th></tr></thead><tbody>
                    <?php foreach ($sessions as $session): $capacity = workshopCapacity($session); $confirmed = (int) $session['confirmed_count']; $left = $capacity === null ? null : max(0, $capacity - $confirmed); ?>
                        <tr>
                            <td><?= adminWorkshopEscape(date('j M Y', strtotime((string) $session['session_date'])) . ' · ' . substr((string) $session['start_time'], 0, 5)) ?></td>
                            <td><strong><?= adminWorkshopEscape($session['topic']) ?></strong><small><?= adminWorkshopEscape($session['trainer_name']) ?></small></td>
                            <td><?= adminWorkshopEscape($session['category']) ?></td>
                            <td><span class="status status-<?= adminWorkshopEscape($session['status']) ?>"><?= adminWorkshopEscape(ucfirst((string) $session['status'])) ?></span></td>
                            <td><?= $confirmed ?> confirmed<small><?= (int) $session['pending_count'] ?> pending</small></td>
                            <td><?= adminWorkshopCapacityLabel($session) ?><small><?= $left === null ? 'No limit' : $left . ' seats left' ?></small></td>
                            <td class="actions"><a class="button small" href="?course_id=<?= $courseId ?>&amp;view=schedule&amp;year=<?= $year ?>&amp;month=<?= $month ?>&amp;workshop_id=<?= (int) $session['id'] ?>">Edit / attendees</a>
                                <form method="post" onsubmit="return confirm('Delete this workshop? Workshops with registrations must be cancelled instead.');">
                                    <input type="hidden" name="csrf" value="<?= adminWorkshopEscape($_SESSION['csrf']) ?>"><input type="hidden" name="course_id" value="<?= $courseId ?>"><input type="hidden" name="action" value="delete_workshop"><input type="hidden" name="workshop_id" value="<?= (int) $session['id'] ?>"><input type="hidden" name="view" value="<?= adminWorkshopEscape($view) ?>"><input type="hidden" name="year" value="<?= $year ?>"><input type="hidden" name="month" value="<?= $month ?>">
                                    <button class="button small danger" type="submit">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$sessions): ?><tr><td class="empty" colspan="7">No workshops for this selection.</td></tr><?php endif; ?>
                </tbody></table></div>
            </section>
            <?php if ($editWorkshop): ?>
                <section class="panel">
                    <div class="section-heading"><h2>Registrations · <?= adminWorkshopEscape($editWorkshop['topic']) ?></h2><a href="?course_id=<?= $courseId ?>&amp;view=registrations&amp;year=<?= $year ?>&amp;month=<?= $month ?>&amp;workshop_id=<?= $selectedWorkshopId ?>">View all registrations</a></div>
                    <div class="table-wrap"><table><thead><tr><th>Participant</th><th>Email</th><th>Program</th><th>Registered</th><th>Status</th><th>Update status</th></tr></thead><tbody>
                        <?php foreach ($participants as $participant): ?>
                            <tr><td><?= adminWorkshopEscape($participant['name']) ?></td><td><?= adminWorkshopEscape($participant['email']) ?></td><td><?= adminWorkshopEscape($participant['student_program'] ?? 'Student') ?></td><td><?= adminWorkshopEscape($participant['created_at']) ?></td><td><?= adminWorkshopEscape(ucfirst((string) $participant['status'])) ?></td><td><form method="post" class="status-form"><input type="hidden" name="csrf" value="<?= adminWorkshopEscape($_SESSION['csrf']) ?>"><input type="hidden" name="course_id" value="<?= $courseId ?>"><input type="hidden" name="action" value="registration_status"><input type="hidden" name="registration_id" value="<?= (int) $participant['registration_id'] ?>"><input type="hidden" name="workshop_id" value="<?= $selectedWorkshopId ?>"><input type="hidden" name="view" value="schedule"><input type="hidden" name="year" value="<?= $year ?>"><input type="hidden" name="month" value="<?= $month ?>"><select name="registration_status"><option value="pending" <?= $participant['status'] === 'pending' ? 'selected' : '' ?>>Pending</option><option value="confirmed" <?= $participant['status'] === 'confirmed' ? 'selected' : '' ?>>Confirmed</option><option value="cancelled" <?= $participant['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option></select><button class="button small" type="submit">Save</button></form></td></tr>
                        <?php endforeach; ?>
                        <?php if (!$participants): ?><tr><td class="empty" colspan="6">No registrations yet.</td></tr><?php endif; ?>
                    </tbody></table></div>
                </section>
                <section class="panel email-panel">
                    <div class="section-heading"><h2>Email participants</h2><span><?= $confirmedEmailCount ?> confirmed recipient(s)</span></div>
                    <?php if (!$isAuthenticatedAdmin): ?>
                        <p class="help">Sending is disabled during local demo access. Sign in with an administrator account to email confirmed participants.</p>
                    <?php elseif ($confirmedEmailCount < 1): ?>
                        <p class="help">There are no confirmed participants with a valid email address.</p>
                    <?php else: ?>
                        <p class="help">This sends a separate email to each confirmed participant. Pending and cancelled registrations are excluded. Workshop date, instructor and Zoom link (if set) are included automatically.</p>
                        <form method="post" class="form-grid" onsubmit="return confirm('Send this email to <?= $confirmedEmailCount ?> confirmed participant(s)?');">
                            <input type="hidden" name="csrf" value="<?= adminWorkshopEscape($_SESSION['csrf']) ?>"><input type="hidden" name="course_id" value="<?= $courseId ?>"><input type="hidden" name="action" value="send_notification"><input type="hidden" name="workshop_id" value="<?= $selectedWorkshopId ?>"><input type="hidden" name="view" value="schedule"><input type="hidden" name="year" value="<?= $year ?>"><input type="hidden" name="month" value="<?= $month ?>">
                            <label class="wide">Email subject<input name="email_subject" maxlength="200" required value="<?= adminWorkshopEscape('Workshop update: ' . $editWorkshop['topic']) ?>"></label>
                            <label class="wide">Message<textarea name="email_message" rows="5" maxlength="10000" required placeholder="Write the update to send to confirmed participants."></textarea></label>
                            <div class="wide form-actions"><button class="button primary" type="submit">Send email to confirmed participants</button></div>
                        </form>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        <?php else: ?>
            <section class="panel">
                <div class="section-heading"><h2>Registrations · <?= $year ?><?= $month ? ' · ' . date('F', mktime(0, 0, 0, $month, 1)) : '' ?></h2><span><?= count($allRegistrations) ?> registrations</span></div>
                <div class="table-wrap"><table><thead><tr><th>Workshop</th><th>Date &amp; time</th><th>Instructor</th><th>Participant</th><th>Email</th><th>Registered</th><th>Status</th><th></th></tr></thead><tbody>
                    <?php foreach ($allRegistrations as $registration): ?>
                        <tr><td><?= adminWorkshopEscape($registration['topic']) ?></td><td><?= adminWorkshopEscape(date('j M Y', strtotime((string) $registration['session_date'])) . ' · ' . substr((string) $registration['start_time'], 0, 5)) ?></td><td><?= adminWorkshopEscape($registration['trainer_name']) ?></td><td><?= adminWorkshopEscape($registration['name']) ?></td><td><?= adminWorkshopEscape($registration['email']) ?></td><td><?= adminWorkshopEscape($registration['created_at']) ?></td><td><span class="status status-<?= adminWorkshopEscape($registration['status']) ?>"><?= adminWorkshopEscape(ucfirst((string) $registration['status'])) ?></span></td><td><a class="button small" href="?course_id=<?= $courseId ?>&amp;view=schedule&amp;year=<?= $year ?>&amp;month=<?= $month ?>&amp;workshop_id=<?= (int) $registration['session_id'] ?>">Workshop</a></td></tr>
                    <?php endforeach; ?>
                    <?php if (!$allRegistrations): ?><tr><td class="empty" colspan="8">No registrations for this selection.</td></tr><?php endif; ?>
                </tbody></table></div>
            </section>
        <?php endif; ?>
    </section>
</main>
<script>
const categorySelect = document.getElementById('workshop-category');
const capacityInput = document.getElementById('workshop-capacity');
if (categorySelect && capacityInput) {
    categorySelect.addEventListener('change', () => {
        if (capacityInput.dataset.edited !== 'true') {
            capacityInput.value = categorySelect.selectedOptions[0].dataset.defaultCapacity;
        }
    });
    capacityInput.addEventListener('input', () => { capacityInput.dataset.edited = 'true'; });
}
</script>
</body>
</html>
