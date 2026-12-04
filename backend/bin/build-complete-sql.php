<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

// Rebuild the handoff file from the current schema and the newer table exports.
function sqlStatements(string $sql): array {
    $statements = []; $buffer = ''; $quote = null;
    $sql = preg_replace('/^--.*$/m', '', $sql);
    for ($i = 0, $length = strlen($sql); $i < $length; $i++) {
        $char = $sql[$i]; $buffer .= $char;
        if ($quote !== null) {
            if ($char === '\\') { if ($i + 1 < $length) $buffer .= $sql[++$i]; }
            elseif ($char === $quote) {
                if ($i + 1 < $length && $sql[$i + 1] === $quote) $buffer .= $sql[++$i];
                else $quote = null;
            }
        } elseif (in_array($char, ["'", '"', '`'], true)) $quote = $char;
        elseif ($char === ';') { $statements[] = trim($buffer); $buffer = ''; }
    }
    if ($quote !== null) throw new RuntimeException('Unterminated SQL string.');
    if (trim($buffer) !== '') $statements[] = trim($buffer);
    return $statements;
}

function sqlValues(string $row): array {
    $values = []; $buffer = ''; $quoted = false;
    for ($i = 0, $length = strlen($row); $i < $length; $i++) {
        $char = $row[$i];
        if ($quoted && $char === '\\') { $buffer .= $char . $row[++$i]; continue; }
        if ($char === "'") {
            if ($quoted && $i + 1 < $length && $row[$i + 1] === "'") { $buffer .= "''"; $i++; continue; }
            $quoted = !$quoted;
        }
        if (!$quoted && $char === ',') { $values[] = trim($buffer); $buffer = ''; }
        else $buffer .= $char;
    }
    $values[] = trim($buffer);
    return $values;
}

$root = dirname(__DIR__, 2);
$schema = file_get_contents($root . '/backend/database/schema.sql');
// Validate the self-reference after all courses exist, without disabling checks.
$schema = str_replace(",\n    FOREIGN KEY (prerequisite_course_id) REFERENCES courses(id)", '', str_replace("\r\n", "\n", $schema));
$schema = str_replace('CREATE TABLE IF NOT EXISTS', 'CREATE TABLE', $schema);
$learning = str_replace('CREATE TABLE IF NOT EXISTS', 'CREATE TABLE', file_get_contents($root . '/backend/database/learning.sql'));
$legacy = 'CREATE TABLE course_trainers_legacy (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    course_id BIGINT UNSIGNED NOT NULL,
    position INT UNSIGNED NOT NULL,
    name VARCHAR(150) NOT NULL,
    role VARCHAR(255) NOT NULL,
    label VARCHAR(150) NULL,
    photo VARCHAR(255) NULL,
    biography TEXT NOT NULL,
    UNIQUE KEY course_trainer_position (course_id, position),
    FOREIGN KEY (course_id) REFERENCES courses(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;';
$sources = [
    'users' => 'users (1).sql', 'courses' => 'courses.sql',
    'modules' => 'modules (1).sql', 'lessons' => 'lessons.sql',
    'assessment_questions' => 'assessment_questions.sql', 'instructors' => 'instructors.sql',
    'course_instructors' => 'course_instructors.sql', 'course_trainers_legacy' => 'course_trainers_legacy.sql',
];
$records = [];
$output = "-- SmartWills Academy: complete SQL handoff, 2026-10-09\n"
    . "-- Import once into an EMPTY selected database (MySQL/MariaDB).\n"
    . "-- Includes exported demo users and password hashes; original SQL files are unchanged.\n"
    . "-- Current schema + newer data/*.sql; duplicate/obsolete/recovery SQL excluded.\n"
    . "-- No database name, DROP commands, or disabled foreign key checks.\n\n"
    . "SET NAMES utf8mb4;\nSET time_zone = '+00:00';\n"
    . "SET @academy_old_sql_mode = @@SESSION.sql_mode;\n"
    . "SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_AUTO_VALUE_ON_ZERO,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';\n"
    . "SET SESSION FOREIGN_KEY_CHECKS = 1;\n\n"
    . $schema . "\n" . $learning . "\n" . $legacy . "\n\nSTART TRANSACTION;\n";
foreach ($sources as $table => $source) {
    $sql = file_get_contents($root . '/data/' . $source);
    $inserts = array_filter(sqlStatements($sql), fn($statement) => str_starts_with($statement, 'INSERT INTO `' . $table . '`'));
    if (!$inserts) throw new RuntimeException('Missing data for ' . $table);
    $normalizedInserts = [];
    foreach ($inserts as $insert) {
        preg_match('/INSERT INTO `\w+`\s*\((.*?)\)\s*VALUES\s*(.*);$/s', $insert, $parts);
        $columns = array_map(fn($column) => trim($column, " `\r\n"), explode(',', $parts[1]));
        preg_match_all('/^\((.*)\)[,;]?\s*$/m', trim($parts[2]), $rows);
        if (!$rows[1]) throw new RuntimeException('Cannot parse rows for ' . $table);
        $normalizedRows = [];
        foreach ($rows[1] as $row) {
            $values = sqlValues($row);
            if (count($columns) !== count($values)) throw new RuntimeException('Column/value mismatch: ' . $table);
            $record = array_combine($columns, $values);
            // Older course exports still contain this retired column.
            if ($table === 'courses') unset($record['objectives']);
            $normalizedRows[] = '(' . implode(', ', array_values($record)) . ')';
            if (isset($record['id']) && isset($records[$table][$record['id']])) throw new RuntimeException('Duplicate ID: ' . $table);
            $records[$table][$record['id'] ?? count($records[$table] ?? [])] = $record;
        }
        $normalizedInserts[] = 'INSERT INTO `' . $table . '` (`' . implode('`, `', array_keys($record)) . '`) VALUES' . "\n" . implode(",\n", $normalizedRows) . ';';
    }
    $output .= "\n-- Source: data/{$source}\n" . implode("\n", $normalizedInserts) . "\n";
}
foreach ([
    ['courses', 'prerequisite_course_id', 'courses'], ['modules', 'course_id', 'courses'],
    ['lessons', 'module_id', 'modules'], ['assessment_questions', 'course_id', 'courses'],
    ['course_instructors', 'course_id', 'courses'], ['course_instructors', 'instructor_id', 'instructors'],
    ['course_trainers_legacy', 'course_id', 'courses'],
] as [$child, $column, $parent]) {
    foreach ($records[$child] as $record) {
        $reference = $record[$column];
        if ($reference !== 'NULL' && !isset($records[$parent][$reference])) throw new RuntimeException("Missing dependency: {$child}.{$column}={$reference}");
    }
}
foreach (['csps-benefits.sql', 'cspm-content-cards.sql'] as $seedFile) {
    $output .= "\n-- Source: backend/database/{$seedFile}\n";
    foreach (sqlStatements(file_get_contents($root . '/backend/database/' . $seedFile)) as $statement) {
        $output .= $statement . "\n";
    }
}
$cspsLessonMap = json_decode((string) file_get_contents($root . '/backend/database/csps-lesson-map.json'), true, 512, JSON_THROW_ON_ERROR);
$cspsCourseId = null;
foreach ($records['courses'] as $record) if (($record['code'] ?? '') === "'CSPS'") $cspsCourseId = trim($record['id'], "'");
if ($cspsCourseId === null) throw new RuntimeException('CSPS course missing from export.');
$cspsModules = array_filter($records['modules'], fn($record) => trim($record['course_id'], "'") === $cspsCourseId);
usort($cspsModules, fn($left, $right) => (int) trim($left['position'], "'") <=> (int) trim($right['position'], "'"));
if (count($cspsModules) !== 4 || count($cspsLessonMap['modules'] ?? []) !== 4) throw new RuntimeException('CSPS must have four mapped modules.');
$cspsLessons = [];
foreach ($records['lessons'] as $record) {
    foreach ($cspsModules as $module) {
        if (trim($record['module_id'], "'") === trim($module['id'], "'")) $cspsLessons[] = $record;
    }
}
usort($cspsLessons, function ($left, $right) use ($cspsModules): int {
    $modulePositions = [];
    foreach ($cspsModules as $module) $modulePositions[trim($module['id'], "'")] = (int) trim($module['position'], "'");
    return [$modulePositions[trim($left['module_id'], "'")], (int) trim($left['position'], "'"), (int) trim($left['id'], "'")]
        <=> [$modulePositions[trim($right['module_id'], "'")], (int) trim($right['position'], "'"), (int) trim($right['id'], "'")];
});
$mappedLessonCount = array_sum(array_map(fn($module) => count($module['lessons'] ?? []), $cspsLessonMap['modules']));
if (count($cspsLessons) !== $mappedLessonCount) throw new RuntimeException('CSPS lesson export must contain exactly the mapped lesson count.');
$sqlString = fn(string $value): string => "'" . str_replace(["\\", "'"], ["\\\\", "\\'"], $value) . "'";
$output .= "\n-- Source: backend/database/csps-lesson-map.json\n";
foreach ($cspsModules as $index => $module) {
    $title = $cspsLessonMap['modules'][$index]['title'];
    $description = $cspsLessonMap['modules'][$index]['description'] ?? '';
    $output .= 'UPDATE modules SET title = ' . $sqlString($title) . ', player_title = ' . $sqlString($title)
        . ', description = ' . $sqlString($description)
        . ' WHERE id = ' . trim($module['id'], "'") . ";\n";
}
$lessonIds = array_map(fn($lesson) => trim($lesson['id'], "'"), $cspsLessons);
$output .= 'UPDATE lessons SET position = position + 1000 WHERE id IN (' . implode(', ', $lessonIds) . ");\n";
$lessonIndex = 0;
foreach ($cspsLessonMap['modules'] as $moduleIndex => $moduleSpec) {
    $moduleId = trim($cspsModules[$moduleIndex]['id'], "'");
    foreach ($moduleSpec['lessons'] as $partIndex => $lessonSpec) {
        $title = $lessonSpec['title'];
        $lessonId = $lessonIds[$lessonIndex++];
        $output .= 'UPDATE lessons SET module_id = ' . $moduleId . ', title = ' . $sqlString($title)
            . ', content = ' . $sqlString('Lesson video: ' . $title) . ', video_url = ' . $sqlString($lessonSpec['video'])
            . ', position = ' . ($partIndex + 1) . ' WHERE id = ' . $lessonId . ";\n";
    }
}
$output .= "\n-- Source: data/csps-assessment.sql\n";
foreach (sqlStatements(file_get_contents($root . '/data/csps-assessment.sql')) as $statement) {
    $output .= $statement . "\n";
}
echo "Static checks passed: column/value counts, unique IDs, and all exported foreign key references.\n";
$output .= "\nUPDATE lessons l\n"
    . "JOIN modules m ON m.id = l.module_id\n"
    . "JOIN courses c ON c.id = m.course_id\n"
    . "SET l.content = CONCAT('Demo lesson content for testing only.', CHAR(10), CHAR(10), 'Course: ', c.title, CHAR(10), 'Module: ', COALESCE(NULLIF(m.player_title, ''), m.title), CHAR(10), 'Lesson: ', l.title, CHAR(10), CHAR(10), 'This placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.')\n"
    . "WHERE l.content IS NULL OR TRIM(l.content) = '';\n"
    . "\nINSERT INTO assessment_questions (course_id, question, options, correct_option, explanation, position)\n"
    . "SELECT c.id, 'Demo assessment: which option is marked correct for testing?', '[\"Correct demo answer\",\"Incorrect demo answer\"]', 0, 'This is a placeholder question for testing the assessment flow. Replace it with an approved course question before publishing.', 1\n"
    . "FROM courses c\n"
    . "WHERE c.status = 'published'\n"
    . "AND EXISTS (SELECT 1 FROM modules m JOIN lessons l ON l.module_id = m.id WHERE m.course_id = c.id)\n"
    . "AND NOT EXISTS (SELECT 1 FROM assessment_questions aq WHERE aq.course_id = c.id);\n"
    . "\nCOMMIT;\nALTER TABLE courses ADD CONSTRAINT courses_prerequisite_fk FOREIGN KEY (prerequisite_course_id) REFERENCES courses(id);\n";
foreach ($sources as $table => $source) {
    $sql = file_get_contents($root . '/data/' . $source);
    if (preg_match('/AUTO_INCREMENT\s*=\s*(\d+)/', $sql, $match)) {
        $output .= "ALTER TABLE `{$table}` AUTO_INCREMENT = {$match[1]};\n";
    }
}
$intakeStatements = sqlStatements(file_get_contents($root . '/backend/database/intakes.sql'));
foreach ($intakeStatements as $statement) {
    if (str_starts_with($statement, 'INSERT INTO course_intakes')) $output .= $statement . "\n";
}
$output .= "SET SESSION sql_mode = @academy_old_sql_mode;\n";
$destination = $root . '/backend/database/smartwills-academy-complete.sql';
file_put_contents($destination, $output);
echo 'Built complete SQL (' . strlen($output) . " bytes).\n";

// Optional local-only import verification in a uniquely named scratch database.
if (in_array('--verify-local', $argv, true)) {
    $config = require $root . '/backend/config.local.php';
    if (!in_array($config['host'], ['127.0.0.1', 'localhost', '::1'], true)) throw new RuntimeException('Verification only supports a local database.');
    $db = new PDO("mysql:host={$config['host']};port={$config['port']};charset=utf8mb4", $config['username'], $config['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $scratch = 'academy_merge_check_' . bin2hex(random_bytes(6));
    $db->exec("CREATE DATABASE `{$scratch}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    try {
        $db->exec("USE `{$scratch}`");
        foreach (sqlStatements($output) as $statement) $db->exec($statement);
        $cspsBenefits = $db->query("SELECT benefits FROM courses WHERE code = 'CSPS'")->fetchColumn();
        $decodedBenefits = is_string($cspsBenefits) ? json_decode($cspsBenefits, true, 512, JSON_THROW_ON_ERROR) : null;
        if (!is_array($decodedBenefits) || ($decodedBenefits['title'] ?? null) !== 'Why Join Certified SmartPlanner Singapore?' || count($decodedBenefits['items'] ?? []) !== 3) {
            throw new RuntimeException('CSPS course benefits were not imported.');
        }
        $cspmContentCards = $db->query("SELECT content_cards FROM courses WHERE code = 'CSPM'")->fetchColumn();
        $decodedContentCards = is_string($cspmContentCards) ? json_decode($cspmContentCards, true, 512, JSON_THROW_ON_ERROR) : null;
        if (!is_array($decodedContentCards) || count($decodedContentCards) !== 4 || ($decodedContentCards[0]['brand'] ?? null) !== 'SmartWills Pro') {
            throw new RuntimeException('CSPM course content cards were not imported.');
        }
        $tables = $db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
        echo 'Local import passed: ' . count($tables) . " tables; foreign key checks enabled.\n";
        foreach (array_keys($sources) as $table) echo $table . ': ' . $db->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn() . " rows\n";
    } finally {
        $db->exec("DROP DATABASE `{$scratch}`");
    }
}
