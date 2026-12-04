<?php
require_once __DIR__ . '/catalog.php';

function earnedCertificates() {
    global $courses;
    $certificates = [];
    $states = academyStates();
    foreach ($courses as $course) {
        $id = (int) $course['id'];
        $state = $states[$id] ?? null;
        if (!courseAwardsCertificate($course) || $state === null
            || empty($state['passed']) || empty($state['certificate_id']) || (int) $state['completed'] < count(academyLessons($course))) continue;
        $certificates[$id] = [
            'code' => $course['code'] ?? '',
            'title' => $course['title'],
            'date' => empty($state['completed_at']) ? 'Date unavailable' : (new DateTimeImmutable($state['completed_at']))->setTimezone(new DateTimeZone('Asia/Kuala_Lumpur'))->format('j F Y'),
            'reference' => $state['certificate_id'],
            'demo' => str_starts_with((string)$state['certificate_id'], 'DEMO-TEST-'),
        ];
    }
    return $certificates;
}
