<?php
require_once __DIR__ . '/../backend/src/workshops.php';
$classPage = max(1, min(2, (int) ($_GET['class_page'] ?? 1)));
$months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
$classZoomUrl = 'https://us02web.zoom.us/meeting/register/_wEvjJgFT5mhX5tdLWWJGw';
$classSchedule = [
    ['Singapore Wills: locals and foreigners', 'Module 1: Wills', 'Mr Keon Chee'],
    ['LPA Form 1 and Form 2', 'Module 1: LPA', 'Mr Keon Chee'],
    ['Professional Doneeship', 'Module 1', 'Lawyer'],
    ['Professional Deputyship', 'Module 1', 'Lawyer'],
    ['Testamentary Trusts', 'Module 2: Singapore families', 'Mr Keon Chee'],
    ['Standby Trusts and Insurance Trusts', 'Module 2: Singapore families', 'Mr Keon Chee'],
    ['Active Trusts and Private Trust Companies', 'Module 2: HNW and foreigners', 'Mr Keon Chee'],
    ['Family Offices', 'Module 2: UHNW and family businesses', 'Mr Keon Chee'],
    ['Introduction to SmartWills', 'Module 3', 'Ms Mindy Lim'],
    ['Basic and Advance Will case studies', 'Module 3', 'Lawyer'],
    ['Leveraging Time in Your Business', 'Module 3', 'Ms Mindy Lim'],
    ['Cross-border estate planning and career development', 'Module 3', 'Mr Keon Chee'],
];
$databaseSchedule2027 = in_array($course['code'] ?? '', ['CSPS', 'CSPM'], true);
$cspsWorkshopSchedule = in_array($course['code'] ?? '', ['CSPS', 'CSPM'], true);
$classSessionRows = [];
$classEventRows = [];
if ($databaseSchedule2027) {
    ensureClassSessionsSchema(database());
    $scheduleCourseId = $cspsWorkshopSchedule ? (int) courseIdByCode('CSPS') : (int) $course['id'];
    $yearQuery = database()->prepare('SELECT DISTINCT session_year FROM class_sessions WHERE course_id=? AND session_date IS NOT NULL ORDER BY session_year');
    $yearQuery->execute([$scheduleCourseId]);
    $availableWorkshopYears = array_map('intval', $yearQuery->fetchAll(PDO::FETCH_COLUMN));
    if (!$availableWorkshopYears) $availableWorkshopYears = [2027];
    $requestedWorkshopYear = filter_var($_GET['workshop_year'] ?? 2027, FILTER_VALIDATE_INT);
    $selectedWorkshopYear = in_array((int) $requestedWorkshopYear, $availableWorkshopYears, true) ? (int) $requestedWorkshopYear : (in_array(2027, $availableWorkshopYears, true) ? 2027 : $availableWorkshopYears[0]);
    $query = database()->prepare('SELECT * FROM class_sessions WHERE course_id=? AND session_year=? AND session_date IS NOT NULL ORDER BY session_date, start_time, id');
    $query->execute([$scheduleCourseId, $selectedWorkshopYear]);
    $rows = $query->fetchAll();
    if ($cspsWorkshopSchedule) {
        $classEventRows = $rows;
    } else {
        $classSchedule = [];
        foreach ($rows as $session) {
            $monthIndex = (int) $session['session_month'] - 1;
            if ($monthIndex < 0 || $monthIndex > 11) continue;
            $classSessionRows[$monthIndex] = $session;
            $classSchedule[$monthIndex] = [$session['topic'], 'Monthly online session', $session['trainer_name']];
        }
    }
}
?>
<section class="learning-card class-recording<?= $databaseSchedule2027 ? ' class-recording-2027' : '' ?><?= $cspsWorkshopSchedule ? ' class-recording-csps' : '' ?>" aria-labelledby="class-recording-title">
    <header class="class-recording-header">
        <div><p class="eyebrow"><?= escapeHtml($course['code']) ?> LEARNING HUB</p><h1 id="class-recording-title"><?= $cspsWorkshopSchedule ? 'CSPS Workshop Schedule ' . (int) $selectedWorkshopYear : 'Class &amp; Recording' ?></h1><?php if (!$cspsWorkshopSchedule): ?><p>Join your scheduled classes and access session links.</p><?php endif; ?></div>
    </header>
    <?php if (!$cspsWorkshopSchedule): ?><h2 class="class-schedule-title"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 2v6m10-6v6M3 11h18"/></svg>Zoom class schedules</h2><?php endif; ?>
    <?php if ($cspsWorkshopSchedule): ?>
    <?php
    ensureWorkshopRegistrationsSchema(database());
    $confirmedQuery = database()->prepare("SELECT class_session_id, COUNT(*) AS attendee_count FROM workshop_registrations WHERE status='confirmed' GROUP BY class_session_id");
    $confirmedQuery->execute();
    $confirmedCounts = array_column($confirmedQuery->fetchAll(), 'attendee_count', 'class_session_id');
    $myRegistrationQuery = database()->prepare('SELECT class_session_id, status FROM workshop_registrations WHERE user_id=?');
    $myRegistrationQuery->execute([(int) ($_SESSION['user_id'] ?? 0)]);
    $myRegistrations = array_column($myRegistrationQuery->fetchAll(), 'status', 'class_session_id');
    $workshopFilter = (string) ($_GET['workshop_type'] ?? 'all');
    $workshopMonth = (int) ($_GET['workshop_month'] ?? 0);
    if ($workshopMonth < 0 || $workshopMonth > 12) $workshopMonth = 0;
    $showWorkshopFilters = $cspsWorkshopSchedule;
    $isPublicWorkshopSchedule = !empty($showPublicWorkshopFilters);
    $workshopFilterAction = $isPublicWorkshopSchedule
        ? 'workshops.php'
        : 'course-player.php';
    $workshopResetUrl = $isPublicWorkshopSchedule
        ? 'workshops.php'
        : 'course-player.php?id=' . (int) ($id ?? 0) . '&view=classes';
    $workshopSearch = $showWorkshopFilters ? trim((string) ($_GET['workshop_search'] ?? '')) : '';
    $workshopTrainer = $showWorkshopFilters ? trim((string) ($_GET['workshop_trainer'] ?? '')) : '';
    $availableWorkshopTrainers = array_values(array_unique(array_filter(
        array_map(static fn(array $event): string => trim((string) ($event['trainer_name'] ?? '')), $classEventRows),
        static fn(string $trainer): bool => $trainer !== ''
    )));
    sort($availableWorkshopTrainers, SORT_NATURAL | SORT_FLAG_CASE);
    if (!in_array($workshopTrainer, $availableWorkshopTrainers, true)) $workshopTrainer = '';
    if (!in_array($workshopFilter, ['all', 'exclusive', 'basic', 'physical', 'online'], true)) $workshopFilter = 'all';
    $visibleEvents = array_values(array_filter($classEventRows, static function (array $event) use ($workshopFilter, $workshopMonth, $showWorkshopFilters, $workshopSearch, $workshopTrainer): bool {
        $basic = ($event['category'] ?? '') === 'basic' || $event['topic'] === 'Basic Will knowledge and Portal Training';
        $physical = $event['session_format'] === 'Physical';
        $matchesType = match ($workshopFilter) {
            'exclusive' => !$basic, 'basic' => $basic, 'physical' => $physical, 'online' => !$physical, default => true,
        };
        $matchesSearch = !$showWorkshopFilters || $workshopSearch === ''
            || stripos((string) $event['topic'], $workshopSearch) !== false
            || stripos((string) $event['trainer_name'], $workshopSearch) !== false;
        $matchesTrainer = !$showWorkshopFilters || $workshopTrainer === ''
            || (string) $event['trainer_name'] === $workshopTrainer;
        return $matchesType && ($workshopMonth === 0 || (int) $event['session_month'] === $workshopMonth)
            && $matchesSearch && $matchesTrainer;
    }));
    $eventsByMonth = [];
    foreach ($visibleEvents as $event) $eventsByMonth[(int) $event['session_month']][] = $event;
    $sgNow = new DateTimeImmutable('now', new DateTimeZone('Asia/Singapore'));
    $defaultOpenMonth = (int) $sgNow->format('Y') === $selectedWorkshopYear ? (int) $sgNow->format('n') : (int) (array_key_first($eventsByMonth) ?? 1);
    if (!isset($eventsByMonth[$defaultOpenMonth])) $defaultOpenMonth = (int) (array_key_first($eventsByMonth) ?? 1);
    if ($workshopMonth > 0) $defaultOpenMonth = $workshopMonth;
    ?>
    <?php if ($showWorkshopFilters): ?>
    <form class="class-recording-filters" method="get" action="<?= escapeHtml($workshopFilterAction) ?>">
        <?php if (!$isPublicWorkshopSchedule): ?><input type="hidden" name="id" value="<?= (int) ($id ?? 0) ?>"><input type="hidden" name="view" value="classes"><?php endif; ?>
        <label class="class-filter-search">
            <span class="class-filter-visually-hidden">Search workshop or trainer</span>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></svg>
            <input type="search" name="workshop_search" value="<?= escapeHtml($workshopSearch) ?>" placeholder="Search workshop or trainer...">
        </label>
        <div class="class-filter-options">
            <label><span class="class-filter-visually-hidden">Filter by month</span><select name="workshop_month"><option value="0">All Months</option><?php foreach ($months as $monthIndex => $monthName): ?><option value="<?= $monthIndex + 1 ?>" <?= $workshopMonth === $monthIndex + 1 ? 'selected' : '' ?>><?= escapeHtml(date('F', mktime(0, 0, 0, $monthIndex + 1, 1))) ?></option><?php endforeach; ?></select></label>
            <label><span class="class-filter-visually-hidden">Filter by trainer</span><select name="workshop_trainer"><option value="">All Trainers</option><?php foreach ($availableWorkshopTrainers as $trainer): ?><option value="<?= escapeHtml($trainer) ?>" <?= $workshopTrainer === $trainer ? 'selected' : '' ?>><?= escapeHtml($trainer) ?></option><?php endforeach; ?></select></label>
            <label><span class="class-filter-visually-hidden">Filter by workshop type</span><select name="workshop_type"><option value="all" <?= $workshopFilter === 'all' ? 'selected' : '' ?>>All Workshops</option><option value="exclusive" <?= $workshopFilter === 'exclusive' ? 'selected' : '' ?>>Regular SmartPlanner</option><option value="basic" <?= $workshopFilter === 'basic' ? 'selected' : '' ?>>Basic Online</option></select></label>
            <input type="hidden" name="workshop_year" value="<?= $selectedWorkshopYear ?>">
            <a class="class-filter-reset" href="<?= escapeHtml($workshopResetUrl) ?>">Reset</a>
        </div>
    </form>
    <?php endif; ?>
    <div class="workshop-month-list">
        <?php foreach ($eventsByMonth as $monthNumber => $monthEvents): ?>
        <details class="workshop-month" <?= (int) $monthNumber === $defaultOpenMonth ? 'open' : '' ?>><summary><span><?= escapeHtml(date('F', mktime(0, 0, 0, (int) $monthNumber, 1))) ?> <?= $selectedWorkshopYear ?></span><span class="workshop-month-count"><?= count($monthEvents) ?> workshop<?= count($monthEvents) === 1 ? '' : 's' ?></span></summary>
        <div class="workshop-card-grid">
        <?php foreach ($monthEvents as $event):
            $zone = new DateTimeZone('Asia/Singapore');
            $eventDate = new DateTimeImmutable($event['session_date'], $zone);
            $eventStart = new DateTimeImmutable($event['session_date'] . ' ' . $event['start_time'], $zone);
            $eventEnd = $eventStart->modify('+' . (int) $event['duration_minutes'] . ' minutes');
            $isPhysical = $event['session_format'] === 'Physical';
            $category = workshopCategory($event);
            $isBasic = $category === 'basic';
            $capacity = workshopCapacity($event);
            $confirmed = (int) ($confirmedCounts[$event['id']] ?? 0);
            $remaining = $capacity === null ? null : max(0, $capacity - $confirmed);
            $past = $eventStart < $sgNow;
            $registrationStatus = $myRegistrations[$event['id']] ?? null;
            $monthNumber = (int) $event['session_month'];
        ?>
        <article class="workshop-card is-<?= $category === 'smartplanner' ? 'exclusive' : escapeHtml($category) ?><?= $past ? ' is-past' : '' ?><?= ($event['status'] ?? 'scheduled') === 'cancelled' ? ' is-cancelled' : '' ?>">
            <div class="workshop-card-month"><strong><?= escapeHtml($months[$monthNumber - 1]) ?></strong><small><?= $selectedWorkshopYear ?></small></div>
            <div class="workshop-card-content">
                <span class="workshop-category-label"><?= $category === 'physical' ? 'Physical SmartPlanner Workshop' : ($isBasic ? 'Basic Online Workshop' : 'Regular SmartPlanner Workshop') ?></span>
                <h3><?= escapeHtml($event['topic']) ?></h3>
                <dl><div><dt>Date</dt><dd><?= escapeHtml($eventDate->format('l, j F Y')) ?></dd></div><div><dt>Time</dt><dd><?= escapeHtml($eventStart->format('g:i A') . ' – ' . $eventEnd->format('g:i A') . ' SGT') ?></dd></div><div><dt>Format</dt><dd><?= $isPhysical ? 'Physical' : 'Online' ?></dd></div><div><dt>Speaker</dt><dd><?= escapeHtml($event['trainer_name']) ?></dd></div><div><dt>Eligibility</dt><dd><?= $isBasic ? 'Open to SmartPlanner and SmartWriter members' : 'SmartPlanner members only' ?></dd></div><?php if ($capacity !== null): ?><div><dt>Seats remaining</dt><dd><?= $remaining === 0 ? 'Fully booked' : $remaining . ' of ' . $capacity ?></dd></div><?php endif; ?></dl>
            </div>
            <div class="workshop-card-action">
                <?php if (($event['status'] ?? 'scheduled') === 'cancelled'): ?><span class="workshop-status is-cancelled">Cancelled</span>
                <?php elseif ($past): ?><span class="workshop-status">Past workshop</span><?php if (!empty($event['recording_url'])): ?><a class="class-session-action" href="<?= escapeHtml($event['recording_url']) ?>" target="_blank" rel="noopener noreferrer">Watch recording ↗</a><?php endif; ?>
                <?php elseif ($registrationStatus === 'confirmed'): ?><span class="workshop-status is-confirmed">Registered</span>
                <?php elseif ($registrationStatus === 'pending'): ?><span class="workshop-status">Confirm by email</span>
                <?php elseif ($remaining === 0): ?><span class="workshop-status">Fully booked</span>
                <?php else: ?><a class="class-session-action" href="workshop-registration.php?session=<?= (int) $event['id'] ?>">View &amp; Register</a><?php endif; ?>
            </div>
        </article>
        <?php endforeach; ?>
        </div></details>
        <?php endforeach; ?>
        <?php if (!$visibleEvents): ?><p class="workshop-empty">No workshops match these filters.</p><?php endif; ?>
    </div>
    <p class="class-schedule-footnote">The December Saturday session is on 18 December for Christmas. Registration closes when a limited session is full.</p>
    <?php else: ?>
    <div class="class-schedule-grid">
        <?php foreach ($classPageEntries as $pageIndex => [$month, $classTopic, $classReference, $classTrainer]):
            if ($databaseSchedule2027) {
                $session = $classSessionRows[$month];
                $safeSessionUrl = static fn($url) => is_string($url) && filter_var($url, FILTER_VALIDATE_URL) && in_array(strtolower(parse_url($url, PHP_URL_SCHEME) ?? ''), ['https', 'http'], true) ? $url : '';
                $classZoomUrl = $safeSessionUrl($session['zoom_url']);
                $sessionDateText = $session['session_date'] ? (new DateTimeImmutable($session['session_date']))->format('D, j M Y') : 'TBA';
                $sessionTimeText = 'TBA';
                if ($session['start_time']) {
                    $start = new DateTimeImmutable($session['start_time']);
                    $sessionTimeText = $start->format('g:i A') . ' – ' . $start->modify('+' . (int) $session['duration_minutes'] . ' minutes')->format('g:i A');
                }
                $minutes = (int) $session['duration_minutes'];
                $sessionDurationText = trim(($minutes >= 60 ? intdiv($minutes, 60) . ' hour' . ($minutes >= 120 ? 's' : '') : '') . ($minutes % 60 ? ' ' . ($minutes % 60) . ' minutes' : ''));
                $sessionZoneText = match ($session['timezone']) { 'Asia/Singapore' => 'SGT', 'Asia/Kuala_Lumpur' => 'MYT', default => $session['timezone'] };
            }
        ?>
        <article class="class-session" style="--class-row: <?= $pageIndex % $columnRows + 1 ?>; --class-column: <?= intdiv($pageIndex, $columnRows) + 1 ?>">
            <div class="class-session-month"><div class="class-session-date<?= $databaseSchedule2027 ? ' class-session-date-year' : '' ?>"><strong><?= strtoupper($months[$month]) ?></strong><?php if ($databaseSchedule2027): ?><small>2027</small><?php endif; ?></div></div>
            <div class="class-session-copy"><h3><?= escapeHtml($classTopic) ?></h3><?php if (!$databaseSchedule2027): ?><p><?= escapeHtml($classReference) ?></p><?php endif; ?><?php if ($databaseSchedule2027): ?><dl class="class-pending-schedule"><div><dt>Date</dt><dd><?= escapeHtml($sessionDateText) ?></dd></div><div><dt>Time</dt><dd><?= escapeHtml($sessionTimeText) ?></dd></div><div><dt>Duration</dt><dd><?= escapeHtml($sessionDurationText . ' · ' . $sessionZoneText) ?></dd></div></dl><?php else: ?><p class="class-session-time">2:00 PM – 4:00 PM · MYT / SGT</p><?php endif; ?><div class="class-session-bottom"><span>Trainer: <strong><?= escapeHtml($classTrainer) ?></strong></span></div></div>
            <div class="class-session-controls"><?php if ($classZoomUrl): ?><a href="<?= escapeHtml($classZoomUrl) ?>" target="_blank" rel="noopener noreferrer" aria-label="Join class on Zoom: <?= escapeHtml($classTopic) ?> (opens in a new tab)"><?php endif; ?><svg class="class-video-icon" viewBox="0 0 32 32" role="img" aria-label="Zoom"><circle cx="16" cy="16" r="16" fill="#2D8CFF"/><path d="M7 10h12a2 2 0 0 1 2 2v10H9a2 2 0 0 1-2-2V10zm15 4 5-4v12l-5-4z" fill="#fff"/></svg><?php if ($classZoomUrl): ?></a><?php endif; ?><?php if ($classZoomUrl): ?><a class="class-session-action" href="<?= escapeHtml($classZoomUrl) ?>" target="_blank" rel="noopener noreferrer">Link class ↗</a><?php else: ?><button class="class-session-action" type="button" disabled>Link TBA</button><?php endif; ?></div>
        </article>
        <?php endforeach; ?>
    </div>
    <?php if (!$classPageEntries): ?><p class="class-filter-empty" role="status">No workshops found. Try changing your search or filters.</p><?php endif; ?>
    <?php if ($databaseSchedule2027): ?><p class="class-schedule-footnote">Topics, dates and times are provisional and subject to presenter confirmation.</p><?php endif; ?>
    <nav class="class-pagination" aria-label="Class schedule pages"><span>Page <?= $classPage ?> of 2</span><a class="learning-secondary" href="course-player.php?id=<?= $id ?>&amp;view=classes&amp;class_page=<?= $classPage === 1 ? 2 : 1 ?>"><?= $classPage === 1 ? 'Next →' : '← Previous' ?></a></nav>
    <?php endif; ?>
</section>
