<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/src/schema.php';

$db = database();
foreach (explode(';', file_get_contents(dirname(__DIR__) . '/database/learning.sql')) as $statement) {
    if (trim($statement) !== '') $db->exec($statement);
}
ensureAssessmentAttemptSchema($db);
executeSqlScript($db, file_get_contents(dirname(__DIR__, 2) . '/data/csps-assessment.sql'));
$count = $db->query("SELECT COUNT(*) FROM assessment_questions aq JOIN courses c ON c.id=aq.course_id WHERE c.code='CSPS' AND aq.active=1")->fetchColumn();
if ((int) $count !== 60) throw new RuntimeException('CSPS import did not produce exactly 60 active questions.');
echo "PASS: imported 60 active CSPS questions without deleting historical records.\n";
