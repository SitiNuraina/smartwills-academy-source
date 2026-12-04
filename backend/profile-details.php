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

$returnTo = ($_POST['return_to'] ?? '') === 'cart' ? '../cart.php' : '../profile.php';
$redirect = static function (string $message, bool $error = false) use ($returnTo): void {
    $_SESSION[$returnTo === '../cart.php' ? 'cart_message' : 'profile_message'] = [
        'type' => $error ? 'error' : 'success',
        'text' => $message,
    ];
    header('Location: ' . $returnTo, true, 303);
    exit;
};

if (!validCsrf()) $redirect('Your session expired. Please try again.', true);
$name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
$email = is_string($_POST['email'] ?? null) ? strtolower(trim($_POST['email'])) : '';
$username = array_key_exists('username', $_POST)
    ? (is_string($_POST['username']) ? trim($_POST['username']) : null)
    : (is_string($user['username'] ?? null) ? $user['username'] : '');
$region = array_key_exists('region', $_POST)
    ? (is_string($_POST['region']) ? trim($_POST['region']) : null)
    : (is_string($user['region'] ?? null) ? $user['region'] : '');
if ($name === '' || strlen($name) > 150) $redirect('Enter your name using no more than 150 bytes.', true);
if (strlen($email) > 254 || ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL))) {
    $redirect('Enter a valid email address.', true);
}
if ($username === null || strlen($username) > 100) $redirect('Username must be no more than 100 bytes.', true);
if ($region === null || strlen($region) > 100 || (!in_array($region, ['', 'Singapore', 'Malaysia', 'Thailand'], true) && $region !== ($user['region'] ?? ''))) {
    $redirect('Choose a valid region.', true);
}

try {
    $query = database()->prepare('UPDATE users SET name = ?, email = ?, username = ?, region = ? WHERE id = ? AND active = 1');
    $query->execute([
        $name,
        $email === '' ? null : $email,
        $username === '' ? null : $username,
        $region === '' ? null : $region,
        (int) $user['id'],
    ]);
    $redirect('Profile details updated.');
} catch (PDOException $error) {
    if (($error->errorInfo[1] ?? null) === 1062) {
        $redirect('That email address or username is already in use.', true);
    }
    error_log('Profile details: ' . $error->getMessage());
    $redirect('Your learner details could not be updated. Please try again.', true);
}
