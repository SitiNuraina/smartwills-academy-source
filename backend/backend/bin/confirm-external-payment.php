<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/external-payment.php';
if (count($argv) !== 3) {
    fwrite(STDERR, "After verifying the actual MySmartWills payment, run:\nphp backend/bin/confirm-external-payment.php account@example.com PAYMENT_REFERENCE\n");
    exit(1);
}
try {
    confirmExternalCspsPayment(database(), $argv[1], $argv[2]);
    echo "External payment verified. CSPS enrolled; account can sign in to My Learning.\n";
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
