<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/backend/src/learning.php';

$questions = array_fill(0, 50, ['options' => ['Correct', 'Incorrect'], 'answer' => 0, 'explanation' => '']);
$answers = array_fill(0, 50, 1);
for ($index = 0; $index < 40; $index++) $answers[$index] = 0;
$atThreshold = academyGradeAssessment($questions, $answers, 80);
if (($atThreshold['passed'] ?? false) !== true || $atThreshold['score'] !== 40 || $atThreshold['total'] !== 50) {
    throw new RuntimeException('Exactly 40 correct answers out of 50 should pass at 80%.');
}
$answers[39] = 1;
$belowThreshold = academyGradeAssessment($questions, $answers, 80);
if (($belowThreshold['passed'] ?? true) !== false || $belowThreshold['score'] !== 39) {
    throw new RuntimeException('39 correct answers out of 50 should fail at 80%.');
}

echo "PASS: CSPS 50-question 80% assessment threshold.\n";
