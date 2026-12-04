<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

$user = currentUser();
if (!$user) {
    header('Location: ../login.php', true, 303);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit;
}

$redirect = static function (string $message, bool $error = false): void {
    $_SESSION['password_message'] = [
        'type' => $error ? 'error' : 'success',
        'text' => $message,
    ];
    header('Location: ../profile.php', true, 303);
    exit;
};

if (!validCsrf()) $redirect('Your session expired. Please try again.', true);

$currentPassword = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';
$newPassword = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
$confirmation = is_string($_POST['password_confirmation'] ?? null) ? $_POST['password_confirmation'] : '';
$passwordLength = preg_match_all('/./us', $newPassword);

if ($currentPassword === '') $redirect('Enter your current password.', true);
if ($passwordLength === false || $passwordLength < 8 || $passwordLength > 12 || strlen($newPassword) > 72) {
    $redirect('Use a new password between 8 and 12 characters.', true);
}
if (!preg_match('/[A-Z]/', $newPassword) || !preg_match('/[a-z]/', $newPassword) || !preg_match('/[\p{P}\p{S}]/u', $newPassword)) {
    $redirect('The new password must include uppercase, lowercase, and a symbol.', true);
}
if (!hash_equals($newPassword, $confirmation)) $redirect('The new passwords do not match.', true);

try {
    $db = database();
    $query = $db->prepare('SELECT password_hash FROM users WHERE id = ? AND active = 1');
    $query->execute([(int) $user['id']]);
    $currentHash = $query->fetchColumn();
    if (!is_string($currentHash) || !password_verify($currentPassword, $currentHash)) {
        $redirect('Your current password is incorrect.', true);
    }
    if (password_verify($newPassword, $currentHash)) {
        $redirect('Choose a new password different from your current password.', true);
    }

    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
    if (!is_string($newHash)) throw new RuntimeException('Password hashing failed.');
    $nextCsrf = bin2hex(random_bytes(32));
    if (!session_regenerate_id(true)) throw new RuntimeException('Session ID could not be rotated.');
    $_SESSION['csrf'] = $nextCsrf;

    $update = $db->prepare('UPDATE users SET password_hash = ? WHERE id = ? AND active = 1');
    $update->execute([$newHash, (int) $user['id']]);
    if ($update->rowCount() !== 1) throw new RuntimeException('Password update did not affect an active account.');

    $redirect('Password changed successfully.');
} catch (Throwable $error) {
    error_log('Profile password change: ' . $error->getMessage());
    $redirect('Your password could not be changed. Please try again.', true);
}
