<?php
declare(strict_types=1);

function workshopCategory(array $session): string
{
    $category = $session['category'] ?? '';
    if (in_array($category, ['smartplanner', 'basic', 'physical'], true)) return $category;
    if (($session['session_format'] ?? '') === 'Physical') return 'physical';
    return ($session['topic'] ?? '') === 'Basic Will knowledge and Portal Training' ? 'basic' : 'smartplanner';
}

function workshopMatchesType(array $session, string $filter): bool
{
    $category = workshopCategory($session);
    return match ($filter) {
        'exclusive' => $category === 'smartplanner',
        'basic' => $category === 'basic',
        'physical' => $category === 'physical',
        'online' => ($session['session_format'] ?? '') !== 'Physical',
        default => true,
    };
}

function workshopCapacity(array $session): ?int
{
    if (array_key_exists('capacity', $session) && $session['capacity'] !== null) {
        $capacity = max(0, (int) $session['capacity']);
        return $capacity === 0 ? null : $capacity;
    }
    if (array_key_exists('capacity', $session) && $session['capacity'] === null && workshopCategory($session) === 'basic') return null;
    return match (workshopCategory($session)) {
        'basic' => null,
        'physical' => 10,
        default => 30,
    };
}

function workshopStudentEligible(PDO $db, int $userId, string $role, array $session): bool
{
    if ($role !== 'student') return false;
    if (workshopCategory($session) === 'basic') return true;
    $query = $db->prepare("SELECT 1 FROM enrollments e JOIN courses c ON c.id=e.course_id WHERE e.user_id=? AND e.access_type='paid' AND c.code IN ('CSPS','CSPM') LIMIT 1");
    $query->execute([$userId]);
    return (bool) $query->fetchColumn();
}

function workshopConfirmedCount(PDO $db, int $sessionId): int
{
    $query = $db->prepare("SELECT COUNT(*) FROM workshop_registrations WHERE class_session_id=? AND status='confirmed'");
    $query->execute([$sessionId]);
    return (int) $query->fetchColumn();
}

function workshopHasCapacity(PDO $db, int $sessionId, array $session): bool
{
    $capacity = workshopCapacity($session);
    return $capacity === null || workshopConfirmedCount($db, $sessionId) < $capacity;
}
