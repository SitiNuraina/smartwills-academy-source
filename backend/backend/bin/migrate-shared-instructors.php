<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/src/bootstrap.php';
$db = database();
$db->exec(file_get_contents(dirname(__DIR__) . '/database/trainers.sql'));
$legacyExists = (bool) $db->query("SHOW TABLES LIKE 'course_trainers'")->fetchColumn();
$db->beginTransaction();
try {
    if ($legacyExists) {
        $find = $db->prepare('SELECT id FROM instructors WHERE name = ? AND role = ? AND photo <=> ? LIMIT 1');
        $insert = $db->prepare('INSERT INTO instructors (name, role, label, photo, biography) VALUES (?, ?, ?, ?, ?)');
        $link = $db->prepare('INSERT INTO course_instructors (course_id, instructor_id, position) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE position=VALUES(position)');
        foreach ($db->query('SELECT * FROM course_trainers ORDER BY id')->fetchAll() as $row) {
            $find->execute([$row['name'], $row['role'], $row['photo']]);
            $instructorId = $find->fetchColumn();
            if (!$instructorId) {
                $insert->execute([$row['name'], $row['role'], $row['label'], $row['photo'], $row['biography']]);
                $instructorId = $db->lastInsertId();
            }
            $link->execute([$row['course_id'], $instructorId, $row['position']]);
        }
    }
    $keon = $db->query("SELECT id FROM instructors WHERE name = 'MR KEON CHEE' LIMIT 1")->fetchColumn();
    $clpa = $db->query("SELECT id FROM courses WHERE code = 'CLPA'")->fetchColumn();
    if (!$keon || !$clpa) throw new RuntimeException('Keon Chee or CLPA not found');
    $linkClpa = $db->prepare('INSERT INTO course_instructors (course_id, instructor_id, position) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE instructor_id=VALUES(instructor_id)');
    $linkClpa->execute([$clpa, $keon]);
    $db->commit();
} catch (Throwable $error) {
    if ($db->inTransaction()) $db->rollBack();
    throw $error;
}
if ($legacyExists) $db->exec('RENAME TABLE course_trainers TO course_trainers_legacy');
echo "Shared instructor profiles migrated; Keon Chee linked to CLPA. Original profiles retained in course_trainers_legacy.\n";
