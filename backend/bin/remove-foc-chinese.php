<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/src/bootstrap.php';
$db = database();
$db->beginTransaction();
try {
    $q = $db->query("SELECT * FROM courses WHERE code='FOC' FOR UPDATE");
    $course = $q->fetch();
    if (!$course) { $db->rollBack(); echo "FOC is already absent.\n"; exit; }
    $id = (int) $course['id'];
    $filters = [
        'courses' => "id=$id OR prerequisite_course_id=$id",
        'modules' => "course_id=$id",
        'lessons' => "module_id IN (SELECT id FROM modules WHERE course_id=$id)",
        'enrollments' => "course_id=$id",
        'lesson_progress' => "enrollment_id IN (SELECT id FROM enrollments WHERE course_id=$id) OR lesson_id IN (SELECT l.id FROM lessons l JOIN modules m ON m.id=l.module_id WHERE m.course_id=$id)",
        'assessment_attempts' => "enrollment_id IN (SELECT id FROM enrollments WHERE course_id=$id)",
        'certificates' => "enrollment_id IN (SELECT id FROM enrollments WHERE course_id=$id)",
    ];
    foreach (['assessment_questions', 'course_instructors', 'course_intakes', 'course_trainers_legacy', 'demo_payments', 'academy_cart_items', 'pending_checkouts'] as $table) $filters[$table] = "course_id=$id";
    $backup = [];
    foreach ($filters as $table => $where) $backup[$table] = $db->query("SELECT * FROM `$table` WHERE $where")->fetchAll();
    $path = dirname(__DIR__) . '/private-backups/foc-chinese-removed-' . gmdate('Ymd-His') . '.php';
    if (file_put_contents($path, "<?php\nif (PHP_SAPI !== 'cli') { http_response_code(404); exit; }\nreturn " . var_export($backup, true) . ";\n", LOCK_EX) === false) throw new RuntimeException('Backup failed.');
    foreach (['lesson_progress', 'assessment_attempts', 'certificates', 'assessment_questions', 'course_instructors', 'course_intakes', 'course_trainers_legacy', 'demo_payments', 'academy_cart_items', 'pending_checkouts', 'enrollments', 'lessons', 'modules'] as $table) $db->exec("DELETE FROM `$table` WHERE " . $filters[$table]);
    $db->exec("UPDATE courses SET prerequisite_course_id=NULL WHERE prerequisite_course_id=$id");
    $q = $db->prepare("DELETE FROM courses WHERE id=? AND code='FOC'");
    $q->execute([$id]);
    $db->commit();
    echo "FOC removed, related records cleaned, prerequisite references cleared.\nBackup: $path\n";
} catch (Throwable $error) {
    if ($db->inTransaction()) $db->rollBack();
    throw $error;
}
