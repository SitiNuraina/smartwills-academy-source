<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') { 
    http_response_code(404); exit; 
    }

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/src/schema.php';

try {
    foreach (explode(';', file_get_contents(dirname(__DIR__) . '/database/learning.sql')) as $sql) {
        if (trim($sql) !== '') database()->exec($sql);
    }
    ensureLessonVideoColumn(database());
    $seededLessonContent = addDemoContentToEmptyLessons(database());
    $seededAssessments = addDemoAssessmentsToCoursesWithoutQuestions(database());
    echo 'Learning tables ready. ' . $seededLessonContent . ' empty lessons received demo content and ' . $seededAssessments . ' courses received a demo assessment.' . PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
