<?php
declare(strict_types=1);

function signupValidationError(string $name, string $email, string $region, string $password, string $confirmation): ?string
{
    $passwordLength = preg_match_all('/./us', $password);
    if ($name === '' || strlen($name) > 150) {
        return 'Enter your full name using no more than 150 bytes.';
    }
    if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Enter a valid email address.';
    }
    if (!in_array($region, ['Singapore', 'Malaysia', 'Thailand'], true)) {
        return 'Choose a valid region.';
    }
    if ($passwordLength === false || $passwordLength < 8 || $passwordLength > 12) {
        return 'Use a password between 8 and 12 characters.';
    }
    if (!preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/[\p{P}\p{S}]/u', $password)) {
        return 'Include an uppercase letter, a lowercase letter, and a symbol in your password.';
    }
    if ($password !== $confirmation) {
        return 'Your passwords do not match.';
    }
    return null;
}

function signupRateLimitExceeded(PDO $db, string $ipAddress): bool
{
    $key = hash('sha256', 'signup-ip:' . $ipAddress);
    $limit = $db->prepare('INSERT INTO login_limits (identity_hash, attempts, window_started) VALUES (?, 1, UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE attempts = IF(window_started < UTC_TIMESTAMP() - INTERVAL 15 MINUTE, 1, attempts + 1), window_started = IF(window_started < UTC_TIMESTAMP() - INTERVAL 15 MINUTE, UTC_TIMESTAMP(), window_started)');
    $limit->execute([$key]);
    $read = $db->prepare('SELECT attempts FROM login_limits WHERE identity_hash = ?');
    $read->execute([$key]);
    return (int) $read->fetchColumn() > 10;
}

function createLocalStudent(PDO $db, string $name, string $email, string $region, string $password): int
{
    ensureUserRegionColumn($db);
    ensureUserSignupMethodColumns($db);
    $insert = $db->prepare("INSERT INTO users (name, email, password_hash, role, region) VALUES (?, ?, ?, 'student', ?)");
    $insert->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $region]);
    return (int) $db->lastInsertId();
}
