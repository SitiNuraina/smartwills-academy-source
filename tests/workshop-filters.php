<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/backend/src/workshops.php';

function verifyWorkshopFilter(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}

$regularSmartPlanner = ['category' => 'smartplanner', 'session_format' => 'Online'];
$basic = ['category' => 'basic', 'session_format' => 'Online'];
$physicalSmartPlanner = ['category' => 'physical', 'session_format' => 'Physical'];

verifyWorkshopFilter(workshopMatchesType($regularSmartPlanner, 'exclusive'), 'Regular SmartPlanner filter should include regular workshops.');
verifyWorkshopFilter(!workshopMatchesType($physicalSmartPlanner, 'exclusive'), 'Regular SmartPlanner filter should exclude physical workshops.');
verifyWorkshopFilter(workshopMatchesType($basic, 'basic'), 'Basic filter should include basic workshops.');
verifyWorkshopFilter(workshopMatchesType($physicalSmartPlanner, 'physical'), 'Physical SmartPlanner filter should include physical workshops.');
verifyWorkshopFilter(!workshopMatchesType($regularSmartPlanner, 'physical'), 'Physical SmartPlanner filter should exclude online workshops.');
verifyWorkshopFilter(workshopMatchesType($physicalSmartPlanner, 'all'), 'All Workshops filter should include every category.');

echo "PASS: workshop type filters separate regular SmartPlanner, basic and physical SmartPlanner workshops.\n";
