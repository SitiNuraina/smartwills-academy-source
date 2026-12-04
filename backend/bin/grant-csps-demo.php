<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/src/bootstrap.php';

try {
    $db = database();
    ensureDemoAccessSchema($db);
    $update = $db->prepare("UPDATE users SET demo_privileged=TRUE WHERE email='demo@smartwills.com' AND role='student' AND active=1");
    $update->execute();
    if ($update->rowCount() !== 1) throw new RuntimeException('Active student account demo@smartwills.com must exist before it can be privileged.');
    error_log('CSPS demo privilege assigned to demo@smartwills.com by CLI operator.');
    fwrite(STDOUT, "CSPS demo privilege assigned. Enable it only in development or staging config.\n");
} catch (Throwable $error) {
    fwrite(STDERR, "Could not grant CSPS demo privilege: {$error->getMessage()}\n");
    exit(1);
}
