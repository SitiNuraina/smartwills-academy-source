<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/schema.php';

try {
    $db = database();
    ensureClassSessionsSchema($db);
    ensureWorkshopRegistrationsSchema($db);
    $count = syncCspsWorkshopSchedule($db);
    echo "Workshop database ready. {$count} dated CSPS 2027 sessions are available; existing session and registration rows were preserved.\n";
} catch (Throwable $error) {
    fwrite(STDERR, 'Workshop setup failed: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
