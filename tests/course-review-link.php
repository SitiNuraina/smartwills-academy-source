<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
// Isolate card navigation from the database so link regressions are testable offline.
function courseDetails(array $course): array { return $course['details']; }
function courseIsFreeTraining(array $course): bool { return false; }
function hasImage(string $path): bool { return false; }
function escapeHtml(string $text): string { return htmlspecialchars($text, ENT_QUOTES, 'UTF-8'); }
function courseDisplayPrice(array $course): string { return 'SGD488.00'; }
$course = ['id'=>3, 'code'=>'CSPS', 'title'=>'CSPS', 'description'=>'Course', 'region'=>'Singapore', 'category'=>'Certification', 'cover'=>'', 'trainers'=>[], 'details'=>['duration'=>'8 hours','modules'=>[[],[]]]];
foreach ([
    ['completed'=>2, 'passed'=>true],
    ['completed'=>0, 'passed'=>true],
    ['completed'=>2, 'passed'=>false],
    ['completed'=>1, 'passed'=>false],
] as $test) {
    $academyStates = [3=>$test];
    ob_start();
    include dirname(__DIR__) . '/course/catalog-card.php';
    $html = ob_get_clean();
    if (!str_contains($html, 'href="course/course.php?id=3"') || !str_contains($html, '>View</a>')) throw new RuntimeException('Enrolled course cards must keep the View action.');
    $expectedStatus = $test['passed']
        ? 'course-enrollment-status is-completed">Completed</span>'
        : 'course-enrollment-status is-enrolled">Enrolled</span>';
    if (!str_contains($html, $expectedStatus)) throw new RuntimeException('Course status does not match enrollment and assessment state.');
    if (str_contains($html, 'aria-disabled="true"') || str_contains($html, ' disabled')) throw new RuntimeException('Course navigation must remain enabled.');
}
$academyStates = [];
ob_start();
include dirname(__DIR__) . '/course/catalog-card.php';
$html = ob_get_clean();
if (!str_contains($html, 'course-enrollment-status is-not-enrolled">Not enrolled</span>')) throw new RuntimeException('Unenrolled courses must display their enrollment status.');
echo "PASS: catalog cards always link to course details and show enrollment status.\n";
