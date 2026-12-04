<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/src/bootstrap.php';
$db = database();
$data = json_decode(file_get_contents(dirname(__DIR__) . '/database/clpa-modules.json'), true, 512, JSON_THROW_ON_ERROR);
$query = $db->prepare('SELECT id FROM courses WHERE code = ?');
$query->execute(['CLPA']);
$courseId = $query->fetchColumn();
if (!$courseId) throw new RuntimeException('CLPA course not found');
$db->beginTransaction();
try {
    $statement = $db->prepare('INSERT INTO modules (course_id, position, title, player_title, duration, description) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE title=VALUES(title), player_title=VALUES(player_title), duration=VALUES(duration), description=VALUES(description)');
    foreach ($data as $i => $module) {
        $statement->execute([$courseId, $i + 1, $module['title'], $module['title'], $module['duration'], $module['description']]);
    }
    $verify = $db->prepare('SELECT title, duration, description FROM modules WHERE course_id = ? AND position BETWEEN 1 AND 7 ORDER BY position');
    $verify->execute([$courseId]);
    if ($verify->fetchAll() !== $data) throw new RuntimeException('CLPA module verification failed');
    $db->commit();
    echo "Saved and verified all seven CLPA modules.\n";
} catch (Throwable $error) {
    if ($db->inTransaction()) $db->rollBack();
    throw $error;
}
