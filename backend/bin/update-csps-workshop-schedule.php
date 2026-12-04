<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/src/bootstrap.php';

try {
    $config = databaseConfig();
    if (!in_array(strtolower((string)($config['environment'] ?? 'production')), ['development', 'staging'], true)) {
        throw new RuntimeException('Refusing to replace the workshop schedule unless the database is explicitly development or staging.');
    }
    $count = syncCspsWorkshopSchedule(database());
    fwrite(STDOUT, "CSPS 2027 workshop schedule updated: {$count} sessions.\n");
} catch (Throwable $error) {
    fwrite(STDERR, 'CSPS workshop schedule update failed: ' . $error->getMessage() . "\n");
    exit(1);
}
