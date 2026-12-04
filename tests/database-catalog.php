<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/backend/controller/course-catalog.php';
require_once dirname(__DIR__) . '/backend/src/schema.php';
function verify(bool $valid, string $message): void {
    if (!$valid) throw new RuntimeException($message);
}
$db = database();
ensureCourseBenefitsColumn($db);
ensureCourseContentCardsColumn($db);
$db->beginTransaction();
try {
    $testCode = 'CATALOG-' . bin2hex(random_bytes(6));
    $benefits = ['title' => 'Database benefits', 'items' => [['title' => 'A benefit', 'descriptions' => ['Database description']]]];
    $contentCards = [['brand' => 'Database brand', 'title' => 'Database title', 'description' => 'Database card description']];
    $db->prepare("INSERT INTO courses (code, title, price, status, category, pass_rate, position, benefits, content_cards) VALUES (?, 'Catalog test course', 0, 'published', 'Certification', 80, 9999, ?, ?)")->execute([$testCode, json_encode($benefits, JSON_THROW_ON_ERROR), json_encode($contentCards, JSON_THROW_ON_ERROR)]);
    $id = (int) $db->lastInsertId();
    $db->prepare("INSERT INTO modules (course_id, title, position) VALUES (?, 'Catalog test module', 1)")->execute([$id]);
    $moduleId = (int) $db->lastInsertId();
    $db->prepare("INSERT INTO lessons (module_id, title, content, video_url, estimated_minutes, position) VALUES (?, 'Catalog test lesson', NULL, 'assets/video/testvideo.mp4', 10, 1)")->execute([$moduleId]);
    verify(addDemoContentToEmptyLessons($db) > 0, 'Empty lesson should receive demo content');
    verify(addDemoAssessmentsToCoursesWithoutQuestions($db) > 0, 'Courses without questions should receive demo assessments');
    $assessmentQuery = $db->prepare('SELECT question, options, correct_option, explanation FROM assessment_questions WHERE course_id = ?');
    $assessmentQuery->execute([$id]);
    $demoAssessment = $assessmentQuery->fetch();
    verify($demoAssessment && str_contains($demoAssessment['question'], 'Demo assessment'), 'Test course demo assessment not inserted');
    verify((int) $demoAssessment['correct_option'] === 0, 'Demo assessment correct option should be set');
    verify(addDemoAssessmentsToCoursesWithoutQuestions($db) === 0, 'Existing demo assessments must not be duplicated');
    $before = loadAcademyCatalog($db);
    verify(isset($before[$id]), 'Published test course not keyed by its database ID');
    $course = $before[$id];
    verify($course['benefits'] === $benefits, 'Course benefits should be loaded and decoded from the database');
    verify($course['content_cards'] === $contentCards, 'Course content cards should be loaded and decoded from the database');
    verify(str_contains($course['lesson_contents'][0], 'Course: Catalog test course'), 'Demo content must identify its course');
    verify(str_contains($course['lesson_contents'][0], 'Lesson: Catalog test lesson'), 'Demo content must identify its lesson');
    verify(addDemoContentToEmptyLessons($db) === 0, 'Existing lesson content must remain unchanged');
    $db->prepare('UPDATE courses SET title = ?, position = 9999, price = 42.50 WHERE id = ?')->execute(['Database test title', $id]);
    $moduleId = $course['player_modules'][0]['id'];
    $videoUrl = 'assets/video/catalog-test-' . $id . '.mp4';
    $db->prepare('UPDATE lessons SET title = ?, content = ?, video_url = ? WHERE module_id = ? AND position = 1')->execute(['Database lesson <title>', 'Database lesson body', $videoUrl, $moduleId]);
    $changed = loadAcademyCatalog($db);
    verify($changed[$id]['title'] === 'Database test title', 'Title not loaded from database');
    verify($changed[$id]['price'] === 'MYR42.50', 'Price not loaded from database');
    verify(array_key_last($changed) === $id, 'Catalog keys should be database course IDs');
    verify($changed[$id]['player_modules'][0]['lessons'][0] === 'Database lesson <title>', 'Lesson not loaded from database');
    verify($changed[$id]['lesson_contents'][0] === 'Database lesson body', 'Lesson content not loaded');
    verify($changed[$id]['lesson_videos'][0] === $videoUrl, 'Lesson video URL not loaded for the matching course lesson');
    $db->prepare("UPDATE courses SET status = 'draft' WHERE id = ?")->execute([$id]);
    verify(!isset(loadAcademyCatalog($db)[$id]), 'Draft course is public');
    $db->exec("UPDATE courses SET status = 'draft'");
    verify(loadAcademyCatalog($db) === [], 'Empty catalog failed');
    echo 'PASS: database edits, stable IDs after sorting, lesson content, draft filtering and empty catalog.' . PHP_EOL;
} finally {
    $db->rollBack();
}
