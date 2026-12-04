<?php
declare(strict_types=1);
header('Cache-Control: no-store');
if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
    http_response_code(410);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'The cart is no longer available. Enrol from the course page to proceed directly to payment.']);
    exit;
}
header('Location: ../courses-page.php', true, 303);
exit;
