<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once dirname(__DIR__) . '/src/bootstrap.php';
$db = database();
$db->exec(file_get_contents(dirname(__DIR__) . '/database/trainers.sql'));
if (!$db->query("SHOW COLUMNS FROM modules LIKE 'description'")->fetch()) {
    $db->exec('ALTER TABLE modules ADD COLUMN description TEXT NULL');
}
$data = json_decode(file_get_contents(dirname(__DIR__) . '/database/csps-profiles.json'), true, 512, JSON_THROW_ON_ERROR);
$q = $db->prepare('SELECT id FROM courses WHERE code = ?');
$q->execute(['CSPS']);
$courseId = $q->fetchColumn();
if (!$courseId) throw new RuntimeException('CSPS course not found');
$db->beginTransaction();
try {
    $findTrainer = $db->prepare('SELECT id FROM instructors WHERE name = ? AND role = ? LIMIT 1');
    $insertTrainer = $db->prepare('INSERT INTO instructors (name, role, label, photo, biography) VALUES (?, ?, ?, ?, ?)');
    $updateTrainer = $db->prepare('UPDATE instructors SET name=?, role=?, label=?, photo=?, biography=? WHERE id=?');
    $trainerLink = $db->prepare('INSERT INTO course_instructors (course_id, instructor_id, position) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE position=VALUES(position)');
    foreach ($data['trainers'] as $i => $row) {
        $findTrainer->execute([$row['name'], $row['role']]);
        $trainerId = $findTrainer->fetchColumn();
        $values = [$row['name'], $row['role'], $row['label'] ?? null, $row['photo'], $row['bio']];
        if ($trainerId) $updateTrainer->execute([...$values, $trainerId]);
        else { $insertTrainer->execute($values); $trainerId = $db->lastInsertId(); }
        $trainerLink->execute([$courseId, $trainerId, $i + 1]);
    }
    $module = $db->prepare('INSERT INTO modules (course_id, position, title, player_title, description) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE title=VALUES(title), player_title=VALUES(player_title), description=VALUES(description)');
    foreach ($data['modules'] as $i => $row) {
        $module->execute([$courseId, $i + 1, $row['title'], $row['title'], $row['description']]);
    }
    $db->commit();
    echo "CSPS trainer profiles and three module descriptions imported.\n";
} catch (Throwable $error) {
    if ($db->inTransaction()) $db->rollBack();
    throw $error;
}
