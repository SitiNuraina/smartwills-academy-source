<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/src/bootstrap.php';

$db = database();
$column = $db->query("SHOW COLUMNS FROM courses LIKE 'parent_program_id'")->fetch();
if (!$column) {
    $db->exec('ALTER TABLE courses ADD COLUMN parent_program_id BIGINT UNSIGNED NULL AFTER prerequisite_course_id, ADD KEY courses_parent_program (parent_program_id), ADD CONSTRAINT courses_parent_program_fk FOREIGN KEY (parent_program_id) REFERENCES courses(id)');
}
$modules = json_decode(file_get_contents(dirname(__DIR__) . '/database/clpa-modules.json'), true, 512, JSON_THROW_ON_ERROR);
if (count($modules) !== 4) throw new RuntimeException('CLPA must contain exactly four modules.');
$db->beginTransaction();
try {
    $query = $db->prepare("SELECT * FROM courses WHERE code='CLPA' FOR UPDATE");
    $query->execute();
    $programme = $query->fetch();
    if (!$programme) throw new RuntimeException('CLPA programme course not found.');

    $insert = $db->prepare('INSERT INTO courses (code,title,description,price,currency,status,position,cover,style,region,category,parent_program_id,overview,content_cards,audience,duration,certificate_description,pass_rate) VALUES (?,?,?,?,?,\'published\',?,?,?,\'Singapore\',\'Professional\',?,?,?,\'CLPA learners. Register and pay for each course individually.\',?,NULL,80)');
    $update = $db->prepare("UPDATE courses SET code=?, title=?, description=?, price=?, currency=?, status='published', position=?, cover=?, style=?, region='Singapore', category='Professional', parent_program_id=?, overview=?, content_cards=?, audience='CLPA learners. Register and pay for each course individually.', duration=?, certificate_description=NULL WHERE id=?");
    $programmeInstructors = $db->prepare("SELECT i.id FROM course_instructors ci JOIN instructors i ON i.id=ci.instructor_id WHERE ci.course_id=? AND i.name LIKE '%KEON%' ORDER BY ci.position LIMIT 1");
    $programmeInstructors->execute([$programme['id']]);
    $keonId = $programmeInstructors->fetchColumn();
    if (!$keonId) throw new RuntimeException('Keon is not linked to the CLPA programme.');
    foreach ($modules as $module) {
        $number = (int) $module['position'];
        if ($number < 1 || $number > 4) throw new RuntimeException('Invalid CLPA module position.');
        $code = $module['course_code'];
        $title = $module['title'];
        $description = $module['overview'];
        $overview = $module['overview'];
        $contentCards = json_encode(['course_covers' => $module['course_covers'], 'sections' => $module['content'], 'instructor' => $module['instructor'], 'external_url' => $module['external_url']], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $existing = $db->prepare('SELECT id FROM courses WHERE parent_program_id=? AND position=? FOR UPDATE');
        $existing->execute([$programme['id'], $number]);
        $childId = $existing->fetchColumn();
        if (!$childId) {
            $legacy = $db->prepare('SELECT id FROM courses WHERE code=? FOR UPDATE');
            $legacy->execute(['CLPA-M' . $number]);
            $childId = $legacy->fetchColumn();
        }
        if ($childId) {
            $update->execute([$code, $title, $description, $module['fee'], $module['currency'], $number, $programme['cover'], $programme['style'], $programme['id'], $overview, $contentCards, $module['duration'], $childId]);
        } else {
            $insert->execute([$code, $title, $description, $module['fee'], $module['currency'], $number, $programme['cover'], $programme['style'], $programme['id'], $overview, $contentCards, $module['duration']]);
            $childId = $db->lastInsertId();
        }

        $findModule = $db->prepare('SELECT id FROM modules WHERE course_id=? AND position=?');
        $findModule->execute([$programme['id'], $module['position']]);
        $moduleId = $findModule->fetchColumn();
        if (!$moduleId) {
            $findModule = $db->prepare('SELECT id FROM modules WHERE course_id=? LIMIT 1');
            $findModule->execute([$childId]);
            $moduleId = $findModule->fetchColumn();
        }
        if ($moduleId) {
            $saveModule = $db->prepare('UPDATE modules SET course_id=?, position=1, title=?, player_title=?, description=?, duration=?, is_preview=0 WHERE id=?');
            $saveModule->execute([$childId, $title, $title, $description, $module['duration'], $moduleId]);
        } else {
            $saveModule = $db->prepare('INSERT INTO modules (course_id,position,title,player_title,description,duration,is_preview) VALUES (?,1,?,?,?,?,0)');
            $saveModule->execute([$childId, $title, $title, $description, $module['duration']]);
        }
        $linkInstructor = $db->prepare('INSERT INTO course_instructors (course_id,instructor_id,position) VALUES (?,?,1) ON DUPLICATE KEY UPDATE position=VALUES(position)');
        $linkInstructor->execute([$childId, $keonId]);
    }

    $db->prepare('UPDATE courses SET price=0 WHERE id=?')->execute([$programme['id']]);
    $verifyQuery = $db->prepare('SELECT code,price,currency,parent_program_id,position FROM courses WHERE parent_program_id=? ORDER BY position');
    $verifyQuery->execute([$programme['id']]);
    $verify = $verifyQuery->fetchAll();
    if (count($verify) !== 4 || array_filter($verify, static fn(array $row, int $index): bool => $row['code'] !== $modules[$index]['course_code'] || (float) $row['price'] !== 300.0 || $row['currency'] !== 'SGD', ARRAY_FILTER_USE_BOTH)) {
        throw new RuntimeException('CLPA module setup verification failed.');
    }
    $db->commit();
    echo "CLPA is set up as one programme with four independent SGD 300 course registrations.\n";
} catch (Throwable $error) {
    if ($db->inTransaction()) $db->rollBack();
    throw $error;
}
