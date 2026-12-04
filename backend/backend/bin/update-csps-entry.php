<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/src/bootstrap.php';
$query = database()->prepare("UPDATE courses SET prerequisite_course_id = NULL, audience = ? WHERE code = 'CSPS'");
$query->execute(['Learners pursuing Certified SmartPlanner Singapore (CSPS).']);
echo "CSPS direct entry updated. Other courses unchanged.\n";
