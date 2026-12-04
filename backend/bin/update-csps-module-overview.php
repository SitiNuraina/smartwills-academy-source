<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/src/bootstrap.php';
$content = json_decode(file_get_contents(dirname(__DIR__) . '/database/csps-module-overview.json'), true, 512, JSON_THROW_ON_ERROR);
$db = database();
$db->beginTransaction();
try {
    $rows = $db->query("SELECT m.* FROM modules m JOIN courses c ON c.id=m.course_id WHERE c.code='CSPS' ORDER BY m.position,m.id FOR UPDATE")->fetchAll();
    if (count($rows) !== count($content)) throw new RuntimeException('Expected four existing CSPS modules.');
    $backup = dirname(__DIR__) . '/private-backups/csps-modules-' . gmdate('Ymd-His') . '.php';
    if (file_put_contents($backup, "<?php\nif (PHP_SAPI !== 'cli') { http_response_code(404); exit; }\nreturn " . var_export($rows, true) . ";\n") === false) throw new RuntimeException('Backup failed.');
    $update = $db->prepare('UPDATE modules SET title=?, player_title=?, description=? WHERE id=?');
    foreach ($content as $index => $module) {
        $description = $module['intro'];
        foreach ($module['outcomes'] as $number => $outcome) $description .= "\n\n" . ($number + 1) . '. ' . $outcome;
        $update->execute([$module['title'], $module['title'], $description, $rows[$index]['id']]);
    }
    $db->commit();
    echo "Updated four CSPS module headings, introductions and learning outcomes. Lesson records preserved.\n";
} catch (Throwable $error) {
    if ($db->inTransaction()) $db->rollBack();
    throw $error;
}
