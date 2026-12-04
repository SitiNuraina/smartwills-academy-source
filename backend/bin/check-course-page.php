<?php
// Read-only deployment check. Run in the hosting terminal, never in a browser.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
echo 'PHP: ', PHP_VERSION, PHP_EOL;
if (PHP_VERSION_ID < 80100) {
    echo "FAIL: This application requires PHP 8.1 or newer.\n";
    exit(1);
}
if (!extension_loaded('pdo_mysql')) {
    echo "FAIL: Enable the pdo_mysql PHP extension.\n";
    exit(1);
}
require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/controller/course-catalog.php';
$required = [
    'courses' => ['id','code','title','status','position','prerequisite_course_id','price','currency','category','region'],
    'modules' => ['id','course_id','title','position','is_preview'],
    'lessons' => ['id','module_id','title','content','position','estimated_minutes'],
    'course_instructors' => ['course_id','instructor_id','position'],
    'instructors' => ['id','name'],
    'users' => ['id','name','email','username','password_hash','active','role','region','signup_method','oauth_subject','profile_photo','created_at','billing_address_line1','billing_address_line2','billing_city','billing_state','billing_postcode','billing_country'],
    'enrollments' => ['id','user_id','course_id','enrolled_at'],
    'lesson_progress' => ['enrollment_id','lesson_id','completed_at'],
    'assessment_attempts' => ['id','enrollment_id','result','passed'],
    'certificates' => ['enrollment_id','reference','issued_at'],
    'pending_checkouts' => ['user_id','course_id','intake_date'],
    'login_limits' => ['identity_hash','attempts','window_started'],
];
$failures = 0;
try {
    $db = database();
    echo "PASS: Database connection.\n";
    $query = $db->prepare('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?');
    foreach ($required as $table => $columns) {
        $query->execute([$table]);
        $existing = $query->fetchAll(PDO::FETCH_COLUMN);
        $missing = array_diff($columns, $existing);
        if ($missing) {
            echo 'FAIL: ', $table, ' missing: ', implode(', ', $missing), PHP_EOL;
            $failures++;
        } else echo 'PASS: ', $table, PHP_EOL;
    }
    if ($failures === 0) {
        set_error_handler(function ($severity, $message, $file, $line) {
            if (!(error_reporting() & $severity)) return false;
            throw new ErrorException($message, 0, $severity, $file, $line);
        });
        try {
            $catalog = loadAcademyCatalog($db);
            echo 'PASS: Catalog loaded (', count($catalog), " courses).\n";
        } finally { restore_error_handler(); }
    }
    // Examine format only; never print user records or assessment answers.
    foreach (['courses' => ['benefits','content_cards'], 'assessment_attempts' => ['result','answers']] as $table => $columns) {
        $query->execute([$table]);
        $existing = $query->fetchAll(PDO::FETCH_COLUMN);
        foreach ($columns as $column) {
            if (!in_array($column, $existing, true)) continue;
            $invalid = (int) $db->query("SELECT COUNT(*) FROM `$table` WHERE `$column` IS NOT NULL AND NOT JSON_VALID(`$column`)")->fetchColumn();
            echo $invalid ? 'FAIL: ' : 'PASS: ', $table, '.', $column, ' JSON (invalid rows: ', $invalid, ')', PHP_EOL;
            if ($invalid) $failures++;
        }
    }
    echo $failures ? "Database checks found issues listed above.\n" : "No issue reproduced in the database/catalog checks. Check the live PHP error log for the failing request.\n";
    exit($failures ? 1 : 0);
} catch (Throwable $error) {
    echo 'FAIL: ', get_class($error), ' [', $error->getCode(), '] ', $error->getMessage(), PHP_EOL;
    echo 'Source: ', basename($error->getFile()), ':', $error->getLine(), PHP_EOL;
    exit(1);
}
