<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') { 
    http_response_code(404); exit; 
    }

require dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/schema.php';

try {
    $config = databaseConfig();

    if (!preg_match('/^[a-zA-Z0-9_-]+$/', $config['database'])) throw new RuntimeException('Invalid database name.');
    $pdo = new PDO("mysql:host={$config['host']};port={$config['port']};charset=utf8mb4", $config['username'], $config['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . $config['database'] . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $pdo->exec('USE `' . $config['database'] . '`');
    $sql = file_get_contents(dirname(__DIR__) . '/database/schema.sql') . "\n" . file_get_contents(dirname(__DIR__) . '/database/learning.sql');

    foreach (explode(';', $sql) as $statement) {
        if (trim($statement) !== '') $pdo->exec($statement);
    }

    $regionColumn = $pdo->query("SHOW COLUMNS FROM users LIKE 'region'");
    if (!$regionColumn->fetch()) $pdo->exec('ALTER TABLE users ADD COLUMN region VARCHAR(100) NULL AFTER role');
    ensureUserSignupMethodColumns($pdo);
    ensureProfilePhotoColumn($pdo);
    ensureBillingAddressColumns($pdo);
    ensureDemoAccessSchema($pdo);
    ensureDemoCourseSessionSchema($pdo);
    ensureClassSessionsSchema($pdo);
    ensureWorkshopRegistrationsSchema($pdo);
    ensureLessonVideoColumn($pdo);
    ensureCourseBenefitsColumn($pdo);
    ensureCourseContentCardsColumn($pdo);
    foreach (['csps-benefits.sql', 'cspm-content-cards.sql'] as $seedFile) {
        $seedSql = file_get_contents(dirname(__DIR__) . '/database/' . $seedFile);
        if ($seedSql === false) throw new RuntimeException('Unable to read database seed: ' . $seedFile);
        foreach (explode(';', $seedSql) as $statement) {
            if (trim($statement) !== '') $pdo->exec($statement);
        }
    }
    $cspsScheduleCount = syncCspsWorkshopSchedule($pdo);
    $assessmentSeed = file_get_contents(dirname(__DIR__, 2) . '/data/csps-assessment.sql');
    if ($assessmentSeed === false) throw new RuntimeException('Unable to read the CSPS assessment seed.');
    executeSqlScript($pdo, $assessmentSeed);
    syncCspsLessons($pdo);
    $seededLessonContent = addDemoContentToEmptyLessons($pdo);
    $seededAssessments = addDemoAssessmentsToCoursesWithoutQuestions($pdo);

    echo "Database and tables ready. Existing data preserved. The CSPS workshop schedule has {$cspsScheduleCount} 2027 sessions. Profile photo storage and lesson video storage are ready; {$seededLessonContent} empty lessons received demo content and {$seededAssessments} courses received a demo assessment.\n";
    
} catch (Throwable $error) {
    fwrite(STDERR, "Setup failed: " . $error->getMessage() . "\n");
    exit(1);
}
