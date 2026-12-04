<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/src/bootstrap.php';
$db = database();
foreach (explode(';', file_get_contents(dirname(__DIR__) . '/database/intakes.sql')) as $statement) {
    if (trim($statement) !== '') $db->exec($statement);
}
if (!$db->query("SHOW COLUMNS FROM enrollments LIKE 'intake_date'")->fetch()) {
    $db->exec('ALTER TABLE enrollments ADD COLUMN intake_date DATE NULL');
}
echo "Intake storage ready.\n";
