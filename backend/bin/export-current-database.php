<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/src/bootstrap.php';
$config = databaseConfig();
$root = dirname(__DIR__, 2);
$destination = $root . '/data/Full database-clean.sql';
$temporary = $destination . '.tmp';
$environment = getenv();
$environment['MYSQL_PWD'] = $config['password'];
$connection = ['--host=' . $config['host'], '--port=' . $config['port'], '--user=' . $config['username'], '--default-character-set=utf8mb4'];
$command = array_merge(['C:/xampp/mysql/bin/mysqldump.exe'], $connection, [
    '--single-transaction', '--quick', '--add-drop-table', '--complete-insert',
    '--hex-blob', '--routines', '--events', '--triggers', '--skip-lock-tables', $config['database'],
]);
$process = proc_open($command, [0 => ['pipe', 'r'], 1 => ['file', $temporary, 'w'], 2 => ['pipe', 'w']], $pipes, $root, $environment);
if (!is_resource($process)) throw new RuntimeException('Could not start database export.');
fclose($pipes[0]);
$error = stream_get_contents($pipes[2]); fclose($pipes[2]);
if (proc_close($process) !== 0) { @unlink($temporary); throw new RuntimeException('Database export failed: ' . $error); }
$dump = file_get_contents($temporary);
$db = database();
$tables = $db->query('SHOW FULL TABLES WHERE Table_type="BASE TABLE"')->fetchAll(PDO::FETCH_COLUMN);
foreach ($tables as $table) {
    if (!str_contains($dump, 'DROP TABLE IF EXISTS `' . $table . '`') || !str_contains($dump, 'CREATE TABLE `' . $table . '`')) throw new RuntimeException('Missing table definition: ' . $table);
}
$scratch = 'academy_export_check_' . bin2hex(random_bytes(6));
try {
    $db->exec('CREATE DATABASE `' . $scratch . '` CHARACTER SET utf8mb4');
    // Restore into an isolated database, never the application database.
    $import = proc_open(array_merge(['C:/xampp/mysql/bin/mysql.exe'], $connection, [$scratch]), [0 => ['file', $temporary, 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root, $environment);
    if (!is_resource($import)) throw new RuntimeException('Could not start restore verification.');
    $output = stream_get_contents($pipes[1]); fclose($pipes[1]);
    $error = stream_get_contents($pipes[2]); fclose($pipes[2]);
    if (proc_close($import) !== 0) throw new RuntimeException('Restore verification failed: ' . $error);
    foreach ($tables as $table) {
        $quoted = str_replace('`', '``', $table);
        $originalCount = $db->query("SELECT COUNT(*) FROM `$quoted`")->fetchColumn();
        $restoredCount = $db->query("SELECT COUNT(*) FROM `$scratch`.`$quoted`")->fetchColumn();
        if ($originalCount !== $restoredCount) throw new RuntimeException('Row count mismatch: ' . $table);
    }
    $backup = $root . '/backend/private-backups/full-database-clean-' . gmdate('Ymd-His') . '.sql';
    if (is_file($destination) && !copy($destination, $backup)) throw new RuntimeException('Could not back up the original SQL file.');
    $header = "-- Current SmartWills Academy database export, " . gmdate('Y-m-d H:i:s') . " UTC\n"
        . "-- Select the destination database in phpMyAdmin before importing.\n"
        . "-- Includes DROP TABLE IF EXISTS, CREATE TABLE, and current data.\n"
        . "-- Import replaces tables with this snapshot.\n\n";
    if (file_put_contents($destination, $header . $dump, LOCK_EX) === false) throw new RuntimeException('Could not save SQL file.');
    echo 'Export saved and restored successfully: ' . count($tables) . " tables; all row counts match.\n";
    echo "File: $destination\n";
} finally {
    if (preg_match('/^academy_export_check_[a-f0-9]{12}$/', $scratch)) $db->exec('DROP DATABASE IF EXISTS `' . $scratch . '`');
    if (is_file($temporary)) unlink($temporary);
}
