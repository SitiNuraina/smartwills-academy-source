<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/src/billing.php';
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
    $_SESSION['billing_message'] = [
        'type' => $error ? 'error' : 'success',
        'text' => $message,
    ];
    header('Location: ../profile.php', true, 303);
    exit;
};

if (!validCsrf()) $redirect('Your session expired. Please try again.', true);

try {
    saveBillingAddress(database(), (int) $user['id'], $_POST);
    $redirect('Billing address updated.');
} catch (PDOException $error) {
    error_log('Billing address: ' . $error->getMessage());
    $redirect('Your billing address could not be saved. Please try again.', true);
} catch (RuntimeException $error) {
    $redirect($error->getMessage(), true);
}
