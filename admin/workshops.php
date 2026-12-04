<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__) . '/backend/src/schema.php';

$admin = requireRole('admin');
$db = database();
ensureClassSessionsSchema($db);
ensureWorkshopRegistrationsSchema($db);
$courseQuery = $db->prepare("SELECT id FROM courses WHERE code='CSPS' LIMIT 1");
$courseQuery->execute();
$courseId = (int) $courseQuery->fetchColumn();
if (!$courseId) { http_response_code(503); exit('CSPS course is unavailable.'); }

$notice = '';
$error = '';
$year = filter_var($_GET['year'] ?? $_POST['year'] ?? 2027, FILTER_VALIDATE_INT);
$year = $year !== false && $year >= 2027 && $year <= 2100 ? (int) $year : 2027;
$month = filter_var($_GET['month'] ?? $_POST['month'] ?? 0, FILTER_VALIDATE_INT);
$month = $month !== false && $month >= 1 && $month <= 12 ? (int) $month : 0;
$selectedWorkshopId = filter_var($_GET['workshop_id'] ?? $_POST['workshop_id'] ?? null, FILTER_VALIDATE_INT);
$selectedWorkshopId = $selectedWorkshopId !== false ? (int) $selectedWorkshopId : 0;
$categories = ['smartplanner', 'basic', 'physical'];
$formats = ['Online', 'Physical'];

if (($_GET['export'] ?? '') === 'csv') {
    $where = ['s.course_id=?'];
    $params = [$courseId];
    if ($year) { $where[] = 's.session_year=?'; $params[] = $year; }
    if ($month) { $where[] = 's.session_month=?'; $params[] = $month; }
    if ($selectedWorkshopId) { $where[] = 's.id=?'; $params[] = $selectedWorkshopId; }
    $exportQuery = $db->prepare("SELECT s.session_date,s.start_time,s.duration_minutes,s.session_format,s.category,s.topic,s.trainer_name,s.status,u.name,u.email,r.status AS registration_status,r.confirmed_at FROM class_sessions s LEFT JOIN workshop_registrations r ON r.class_session_id=s.id LEFT JOIN users u ON u.id=r.user_id WHERE " . implode(' AND ', $where) . ' ORDER BY s.session_date,s.start_time,u.name');
    $exportQuery->execute($params);
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="csps-workshop-registrations-' . $year . ($month ? '-' . str_pad((string) $month, 2, '0', STR_PAD_LEFT) : '') . '.csv"');
    $output = fopen('php://output', 'wb');
    fwrite($output, "\xEF\xBB\xBF");
    fputcsv($output, ['Workshop date', 'Start time (SGT)', 'Duration minutes', 'Format', 'Category', 'Topic', 'Speaker', 'Workshop status', 'Participant name', 'Participant email', 'Registration status', 'Confirmed at (UTC)']);
    while ($row = $exportQuery->fetch(PDO::FETCH_NUM)) {
        foreach ($row as &$value) {
            $value = (string) ($value ?? '');
            if (preg_match('/\A[\s]*[=+@\-]/u', $value)) $value = "'" . $value;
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
        $action = (string) ($_POST['action'] ?? '');
        try {
            if ($action === 'save_workshop') {
                $id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);
                $id = $id !== false ? (int) $id : 0;
                $topic = trim((string) ($_POST['topic'] ?? ''));
                $speaker = trim((string) ($_POST['speaker'] ?? ''));
                $date = (string) ($_POST['session_date'] ?? '');
                $time = (string) ($_POST['start_time'] ?? '');
                $duration = filter_var($_POST['duration_minutes'] ?? 90, FILTER_VALIDATE_INT);
                $format = (string) ($_POST['session_format'] ?? '');
                $category = (string) ($_POST['category'] ?? '');
                $status = (string) ($_POST['status'] ?? 'scheduled');
                $description = trim((string) ($_POST['description'] ?? ''));
                $zoomUrl = trim((string) ($_POST['zoom_url'] ?? ''));
                $recordingUrl = trim((string) ($_POST['recording_url'] ?? ''));
                $dateValue = DateTimeImmutable::createFromFormat('!Y-m-d', $date, new DateTimeZone('Asia/Singapore'));
                if ($topic === '' || mb_strlen($topic) > 255 || $speaker === '' || mb_strlen($speaker) > 255 || !$dateValue || $dateValue->format('Y-m-d') !== $date || !preg_match('/\A(?:[01]\d|2[0-3]):[0-5]\d\z/', $time) || $duration === false || $duration < 15 || $duration > 480) throw new RuntimeException('Enter a valid topic, speaker, date, time and duration.');
                if (!in_array($format, $formats, true) || !in_array($category, $categories, true) || !in_array($status, ['scheduled', 'cancelled'], true)) throw new RuntimeException('Choose valid workshop type and status values.');
                if (($category === 'physical') !== ($format === 'Physical') || ($category === 'basic' && $format !== 'Online')) throw new RuntimeException('Basic and regular SmartPlanner workshops are online; physical workshops use the physical category.');
                foreach (['Zoom link' => $zoomUrl, 'Recording link' => $recordingUrl] as $label => $url) {
                    if ($url !== '' && (!filter_var($url, FILTER_VALIDATE_URL) || !in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['https', 'http'], true))) throw new RuntimeException($label . ' must be a valid HTTP or HTTPS URL.');
                }
                $capacity = $category === 'physical' ? 10 : ($category === 'basic' ? null : 30);
                $eligibility = $category === 'basic' ? 'all' : 'smartplanner';
                $sessionYear = (int) $dateValue->format('Y');
                $sessionMonth = (int) $dateValue->format('n');
                if ($sessionYear < 2027 || $sessionYear > 2100) throw new RuntimeException('Workshop year must be 2027 or later.');
                $db->beginTransaction();
                if ($id) {
                    $lockSession = $db->prepare('SELECT id FROM class_sessions WHERE id=? AND course_id=? FOR UPDATE');
                    $lockSession->execute([$id,$courseId]);
                    if (!$lockSession->fetchColumn()) throw new RuntimeException('Workshop not found.');
                    $capacityCheck = $db->prepare("SELECT COUNT(*) FROM workshop_registrations WHERE class_session_id=? AND status='confirmed'");
                    $capacityCheck->execute([$id]);
                    if ($capacity !== null && (int) $capacityCheck->fetchColumn() > $capacity) throw new RuntimeException('This workshop already has more confirmed participants than the selected capacity. Keep its current category or contact participants before changing it.');
                    $update = $db->prepare('UPDATE class_sessions SET session_year=?,session_month=?,topic=?,trainer_name=?,session_date=?,start_time=?,duration_minutes=?,timezone=?,session_format=?,category=?,capacity=?,eligibility=?,description=?,status=?,zoom_url=?,recording_url=? WHERE id=? AND course_id=?');
                    $update->execute([$sessionYear,$sessionMonth,$topic,$speaker,$date,$time . ':00',(int) $duration,'Asia/Singapore',$format,$category,$capacity,$eligibility,$description !== '' ? $description : null,$status,$zoomUrl !== '' ? $zoomUrl : null,$recordingUrl !== '' ? $recordingUrl : null,$id,$courseId]);
                } else {
                    $insert = $db->prepare('INSERT INTO class_sessions (course_id,session_year,session_month,topic,trainer_name,session_date,start_time,duration_minutes,timezone,session_format,category,capacity,eligibility,description,status,zoom_url,recording_url) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
                    $insert->execute([$courseId,$sessionYear,$sessionMonth,$topic,$speaker,$date,$time . ':00',(int) $duration,'Asia/Singapore',$format,$category,$capacity,$eligibility,$description !== '' ? $description : null,$status,$zoomUrl !== '' ? $zoomUrl : null,$recordingUrl !== '' ? $recordingUrl : null]);
                    $id = (int) $db->lastInsertId();
                }
                $db->commit();
                header('Location: workshops.php?year=' . $sessionYear . '&month=' . $sessionMonth . '&workshop_id=' . $id . '&saved=1', true, 303);
                exit;
            }
            if ($action === 'registration_status') {
                $registrationId = filter_var($_POST['registration_id'] ?? null, FILTER_VALIDATE_INT);
                $registrationStatus = (string) ($_POST['registration_status'] ?? '');
                if (!$registrationId || !in_array($registrationStatus, ['pending', 'confirmed', 'cancelled'], true)) throw new RuntimeException('Choose a valid registration and status.');
                $db->beginTransaction();
                $lockRegistration = $db->prepare('SELECT r.id,r.status,s.id AS session_id,s.capacity FROM workshop_registrations r JOIN class_sessions s ON s.id=r.class_session_id WHERE r.id=? AND s.course_id=? FOR UPDATE');
                $lockRegistration->execute([(int) $registrationId,$courseId]);
                $lockedRegistration = $lockRegistration->fetch();
                if (!$lockedRegistration) throw new RuntimeException('Registration not found.');
                if ($registrationStatus === 'confirmed' && $lockedRegistration['status'] !== 'confirmed' && $lockedRegistration['capacity'] !== null) {
                    $capacityCheck = $db->prepare("SELECT COUNT(*) FROM workshop_registrations WHERE class_session_id=? AND status='confirmed'");
                    $capacityCheck->execute([(int) $lockedRegistration['session_id']]);
                    if ((int) $capacityCheck->fetchColumn() >= (int) $lockedRegistration['capacity']) throw new RuntimeException('This session has no remaining capacity.');
                }
                $update = $db->prepare('UPDATE workshop_registrations r JOIN class_sessions s ON s.id=r.class_session_id SET r.status=?, r.confirmed_at=IF(?=\'confirmed\',COALESCE(r.confirmed_at,UTC_TIMESTAMP()),NULL), r.confirmation_token_hash=NULL, r.confirmation_expires_at=NULL WHERE r.id=? AND s.course_id=?');
                $update->execute([$registrationStatus,$registrationStatus,(int) $registrationId,$courseId]);
                $db->commit();
                $notice = 'Registration status updated. The participant record was retained.';
            } else {
                throw new RuntimeException('Invalid action.');
            }
        } catch (Throwable $exception) {
            if ($db->inTransaction()) $db->rollBack();
            $error = $exception instanceof PDOException ? 'Could not save the change. Check for another session at the same date and time.' : $exception->getMessage();
        }
    }
}

if (($_GET['saved'] ?? '') === '1') $notice = 'Workshop saved.';
$where = ['s.course_id=?','s.session_date IS NOT NULL'];
$params = [$courseId];
if ($year) { $where[] = 's.session_year=?'; $params[] = $year; }
if ($month) { $where[] = 's.session_month=?'; $params[] = $month; }
$sessionsQuery = $db->prepare("SELECT s.*, (SELECT COUNT(*) FROM workshop_registrations r WHERE r.class_session_id=s.id AND r.status='confirmed') AS confirmed_count, (SELECT COUNT(*) FROM workshop_registrations r WHERE r.class_session_id=s.id AND r.status='pending') AS pending_count FROM class_sessions s WHERE " . implode(' AND ', $where) . ' ORDER BY s.session_date,s.start_time,s.id');
$sessionsQuery->execute($params);
$sessions = $sessionsQuery->fetchAll();
$editWorkshop = null;
foreach ($sessions as $session) if ((int) $session['id'] === $selectedWorkshopId) $editWorkshop = $session;
$participants = [];
if ($editWorkshop) {
    $participantQuery = $db->prepare("SELECT r.id AS registration_id,r.status,r.created_at,r.confirmed_at,u.name,u.email,COALESCE((SELECT GROUP_CONCAT(DISTINCT pc.code ORDER BY pc.code SEPARATOR ', ') FROM enrollments pe JOIN courses pc ON pc.id=pe.course_id WHERE pe.user_id=u.id),'Student') AS student_program FROM workshop_registrations r JOIN class_sessions s ON s.id=r.class_session_id JOIN users u ON u.id=r.user_id WHERE s.id=? ORDER BY r.created_at,u.name");
    $participantQuery->execute([$selectedWorkshopId]);
    $participants = $participantQuery->fetchAll();
}
$yearOptions = $db->prepare('SELECT DISTINCT session_year FROM class_sessions WHERE course_id=? AND session_year>=2027 ORDER BY session_year');
$yearOptions->execute([$courseId]);
$years = array_map('intval', $yearOptions->fetchAll(PDO::FETCH_COLUMN));
if (!in_array($year, $years, true)) $years[] = $year;
sort($years);

function adminWorkshopEscape($value): string { return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
?>
<!doctype html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Workshop Administration | SmartWills Academy</title><link rel="stylesheet" href="../assets/css/global.css"><link rel="stylesheet" href="../assets/css/workshops.css"><link rel="stylesheet" href="../assets/css/typography.css?v=1">
</head>
<body class="academy-page workshop-admin-page"><main class="workshop-admin-shell">
    <header class="workshop-admin-header"><a href="../workshops.php">← Student schedule</a><p class="eyebrow">SMARTWILLS ACADEMY · ADMIN</p><h1>Workshop management</h1><p>Update session details and registration status. Cancelling a workshop keeps its participant records.</p></header>
    <?php if ($notice !== ''): ?><p class="workshop-message is-success" role="status"><?= adminWorkshopEscape($notice) ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p class="workshop-message is-error" role="alert"><?= adminWorkshopEscape($error) ?></p><?php endif; ?>
    <form class="workshop-filters" method="get"><label>Year <select name="year"><?php foreach ($years as $optionYear): ?><option value="<?= $optionYear ?>" <?= $year === $optionYear ? 'selected' : '' ?>><?= $optionYear ?></option><?php endforeach; ?></select></label><label>Month <select name="month"><option value="0">All months</option><?php for ($m=1;$m<=12;$m++): ?><option value="<?= $m ?>" <?= $month === $m ? 'selected' : '' ?>><?= date('F',mktime(0,0,0,$m,1)) ?></option><?php endfor; ?></select></label><button class="learning-secondary" type="submit">Filter</button><a class="learning-secondary workshop-export" href="?year=<?= $year ?>&amp;month=<?= $month ?>&amp;<?= $selectedWorkshopId ? 'workshop_id=' . $selectedWorkshopId . '&amp;' : '' ?>export=csv">Export CSV</a></form>
    <section class="learning-card workshop-admin-form"><h2><?= $editWorkshop ? 'Edit workshop' : 'Add workshop' ?></h2><form method="post"><input type="hidden" name="csrf" value="<?= adminWorkshopEscape($_SESSION['csrf']) ?>"><input type="hidden" name="action" value="save_workshop"><input type="hidden" name="id" value="<?= (int) ($editWorkshop['id'] ?? 0) ?>">
        <label>Topic<input name="topic" maxlength="255" required value="<?= adminWorkshopEscape($editWorkshop['topic'] ?? '') ?>"></label><label>Speaker<input name="speaker" maxlength="255" required value="<?= adminWorkshopEscape($editWorkshop['trainer_name'] ?? '') ?>"></label>
        <label>Date<input type="date" name="session_date" min="2027-01-01" required value="<?= adminWorkshopEscape($editWorkshop['session_date'] ?? '') ?>"></label><label>Start time (SGT)<input type="time" name="start_time" required value="<?= adminWorkshopEscape(isset($editWorkshop['start_time']) ? substr($editWorkshop['start_time'],0,5) : '') ?>"></label>
        <label>Duration (minutes)<input type="number" name="duration_minutes" min="15" max="480" required value="<?= (int) ($editWorkshop['duration_minutes'] ?? 90) ?>"></label><label>Format<select name="session_format"><option <?= ($editWorkshop['session_format'] ?? 'Online') === 'Online' ? 'selected' : '' ?>>Online</option><option <?= ($editWorkshop['session_format'] ?? '') === 'Physical' ? 'selected' : '' ?>>Physical</option></select></label>
        <label>Category<select name="category"><option value="smartplanner" <?= ($editWorkshop['category'] ?? 'smartplanner') === 'smartplanner' ? 'selected' : '' ?>>White · Regular SmartPlanner (30 seats)</option><option value="basic" <?= ($editWorkshop['category'] ?? '') === 'basic' ? 'selected' : '' ?>>Red · Basic (unlimited)</option><option value="physical" <?= ($editWorkshop['category'] ?? '') === 'physical' ? 'selected' : '' ?>>Green · Physical SmartPlanner (10 seats)</option></select></label><label>Status<select name="status"><option value="scheduled" <?= ($editWorkshop['status'] ?? 'scheduled') === 'scheduled' ? 'selected' : '' ?>>Scheduled</option><option value="cancelled" <?= ($editWorkshop['status'] ?? '') === 'cancelled' ? 'selected' : '' ?>>Cancelled</option></select></label>
        <label class="workshop-admin-wide">Description<textarea name="description" rows="3"><?= adminWorkshopEscape($editWorkshop['description'] ?? '') ?></textarea></label><label class="workshop-admin-wide">Online meeting link (optional)<input type="url" name="zoom_url" value="<?= adminWorkshopEscape($editWorkshop['zoom_url'] ?? '') ?>"></label><label class="workshop-admin-wide">Recording link (optional)<input type="url" name="recording_url" value="<?= adminWorkshopEscape($editWorkshop['recording_url'] ?? '') ?>"></label>
        <div class="workshop-admin-wide"><button class="learning-primary" type="submit">Save workshop</button><?php if ($editWorkshop): ?> <a class="learning-secondary" href="?year=<?= $year ?>&amp;month=<?= $month ?>">Add another</a><?php endif; ?></div>
    </form></section>
    <section class="learning-card workshop-admin-list"><h2>Workshops · <?= $year ?><?= $month ? ' · ' . date('F',mktime(0,0,0,$month,1)) : '' ?></h2><div class="workshop-admin-table-wrap"><table><thead><tr><th>Date &amp; time (SGT)</th><th>Workshop</th><th>Category</th><th>Status</th><th>Confirmed</th><th>Pending</th><th>Seats left</th><th>Actions</th></tr></thead><tbody>
        <?php foreach ($sessions as $session): $cap=$session['capacity']===null?null:(int)$session['capacity']; $left=$cap===null?null:max(0,$cap-(int)$session['confirmed_count']); ?><tr><td><?= adminWorkshopEscape($session['session_date'] . ' ' . substr($session['start_time'],0,5)) ?></td><td><?= adminWorkshopEscape($session['topic']) ?><small><?= adminWorkshopEscape($session['trainer_name']) ?></small></td><td><?= adminWorkshopEscape($session['category']) ?></td><td><?= adminWorkshopEscape($session['status']) ?></td><td><?= (int)$session['confirmed_count'] ?></td><td><?= (int)$session['pending_count'] ?></td><td><?= $left===null?'Unlimited':$left ?></td><td><a href="?year=<?= $year ?>&amp;month=<?= $month ?>&amp;workshop_id=<?= (int)$session['id'] ?>">Edit / participants</a></td></tr><?php endforeach; ?>
        <?php if (!$sessions): ?><tr><td colspan="8">No workshops for this selection.</td></tr><?php endif; ?></tbody></table></div></section>
    <?php if ($editWorkshop): ?><section class="learning-card workshop-admin-list"><h2>Participants · <?= adminWorkshopEscape($editWorkshop['topic']) ?></h2><div class="workshop-admin-table-wrap"><table><thead><tr><th>Name</th><th>Email</th><th>Student program</th><th>Registered</th><th>Status</th><th>Update</th></tr></thead><tbody><?php foreach ($participants as $participant): ?><tr><td><?= adminWorkshopEscape($participant['name']) ?></td><td><?= adminWorkshopEscape($participant['email']) ?></td><td><?= adminWorkshopEscape($participant['student_program'] ?? 'Student') ?></td><td><?= adminWorkshopEscape($participant['created_at']) ?></td><td><?= adminWorkshopEscape($participant['status']) ?></td><td><form method="post" class="workshop-admin-status"><input type="hidden" name="csrf" value="<?= adminWorkshopEscape($_SESSION['csrf']) ?>"><input type="hidden" name="action" value="registration_status"><input type="hidden" name="registration_id" value="<?= (int)$participant['registration_id'] ?>"><input type="hidden" name="workshop_id" value="<?= (int)$editWorkshop['id'] ?>"><input type="hidden" name="year" value="<?= $year ?>"><input type="hidden" name="month" value="<?= $month ?>"><select name="registration_status"><option value="pending" <?= $participant['status']==='pending'?'selected':'' ?>>Pending</option><option value="confirmed" <?= $participant['status']==='confirmed'?'selected':'' ?>>Confirmed</option><option value="cancelled" <?= $participant['status']==='cancelled'?'selected':'' ?>>Cancelled</option></select><button class="learning-secondary" type="submit">Save</button></form></td></tr><?php endforeach; ?><?php if (!$participants): ?><tr><td colspan="6">No registrations yet.</td></tr><?php endif; ?></tbody></table></div></section><?php endif; ?>
</main></body></html>
