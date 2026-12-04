<?php
declare(strict_types=1);
require_once __DIR__ . '/bootstrap.php';

function courseIntakes(string $code): array {
    if (in_array($code, ['CSPS', 'CSPM'], true)) return [];
    $query = database()->prepare("SELECT i.intake_date FROM course_intakes i JOIN courses c ON c.id = i.course_id WHERE c.code = ? AND i.status = 'open' ORDER BY i.intake_date");
    $query->execute([$code]);
    return $query->fetchAll(PDO::FETCH_COLUMN);
}

function intakeAvailable(string $date): bool {
    return $date >= (new DateTimeImmutable('now', new DateTimeZone('Asia/Kuala_Lumpur')))->format('Y-m-d');
}

function validateCourseIntake(string $code, $date): ?string {
    if (in_array($code, ['CSPS', 'CSPM'], true)) return null;
    $query = database()->prepare('SELECT COUNT(*) FROM course_intakes i JOIN courses c ON c.id = i.course_id WHERE c.code = ?');
    $query->execute([$code]);
    if (!(int)$query->fetchColumn()) return null;
    if (!is_string($date) || !in_array($date, courseIntakes($code), true) || !intakeAvailable($date)) {
        throw new RuntimeException('Select an available intake date before enrolling.', 400);
    }
    return $date;
}
