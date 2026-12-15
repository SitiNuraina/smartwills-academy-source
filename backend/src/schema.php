<?php

declare(strict_types=1);

function executeSqlScript(PDO $db, string $sql): void
{
    $buffer = '';
    $quote = null;
    for ($index = 0, $length = strlen($sql); $index < $length; $index++) {
        $character = $sql[$index];
        $buffer .= $character;
        if ($quote !== null) {
            if ($character === '\\' && $index + 1 < $length) {
                $buffer .= $sql[++$index];
            } elseif ($character === $quote) {
                if ($index + 1 < $length && $sql[$index + 1] === $quote) {
                    $buffer .= $sql[++$index];
                } else {
                    $quote = null;
                }
            }
        } elseif (in_array($character, ["'", '"', '`'], true)) {
            $quote = $character;
        } elseif ($character === ';') {
            $statement = trim(substr($buffer, 0, -1));
            if ($statement !== '') $db->exec($statement);
            $buffer = '';
        }
    }

    if ($quote !== null) throw new RuntimeException('Unterminated SQL string in seed file.');
    if (trim($buffer) !== '') $db->exec(trim($buffer));
}

function ensureLessonVideoColumn(PDO $db): void
{
    $column = $db->query("SHOW COLUMNS FROM lessons LIKE 'video_url'");
    if (!$column->fetch()) {
        $db->exec("ALTER TABLE lessons ADD COLUMN video_url VARCHAR(512) NOT NULL DEFAULT 'assets/video/testvideo.mp4' AFTER content");
    }
}

function ensureAssessmentAttemptSchema(PDO $db): void
{
    foreach ([
        'assessment_questions' => ['active' => 'BOOLEAN NOT NULL DEFAULT TRUE'],
        'assessment_attempts' => [
            'question_ids' => 'JSON NULL',
            'status' => "ENUM('in_progress', 'submitted') NOT NULL DEFAULT 'submitted'",
        ],
    ] as $table => $columns) {
        foreach ($columns as $name => $definition) {
            $column = $db->query('SHOW COLUMNS FROM `' . $table . '` LIKE ' . $db->quote($name));
            if (!$column->fetch()) $db->exec("ALTER TABLE `{$table}` ADD COLUMN `{$name}` {$definition}");
        }
    }
}

function ensureDemoAccessSchema(PDO $db): void
{
    $userColumn = $db->query("SHOW COLUMNS FROM users LIKE 'demo_privileged'");
    if (!$userColumn->fetch()) $db->exec('ALTER TABLE users ADD COLUMN demo_privileged BOOLEAN NOT NULL DEFAULT FALSE AFTER role');
    $enrollmentColumn = $db->query("SHOW COLUMNS FROM enrollments LIKE 'access_type'");
    if (!$enrollmentColumn->fetch()) $db->exec("ALTER TABLE enrollments ADD COLUMN access_type ENUM('paid','demo') NOT NULL DEFAULT 'paid' AFTER intake_date");
    $certificateColumn = $db->query("SHOW COLUMNS FROM certificates LIKE 'is_demo'");
    if (!$certificateColumn->fetch()) $db->exec('ALTER TABLE certificates ADD COLUMN is_demo BOOLEAN NOT NULL DEFAULT FALSE AFTER reference');
}

function ensureDemoCourseSessionSchema(PDO $db): void
{
    static $ready = false;
    if ($ready) return;
    $db->exec("CREATE TABLE IF NOT EXISTS academy_demo_course_sessions (
        user_id BIGINT UNSIGNED NOT NULL,
        course_id BIGINT UNSIGNED NOT NULL,
        session_started_at DATETIME NOT NULL,
        session_expires_at DATETIME NOT NULL,
        last_reset_at DATETIME NOT NULL,
        PRIMARY KEY (user_id, course_id),
        CONSTRAINT fk_demo_session_user FOREIGN KEY (user_id) REFERENCES users(id),
        CONSTRAINT fk_demo_session_course FOREIGN KEY (course_id) REFERENCES courses(id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $ready = true;
}

function ensureClassSessionsSchema(PDO $db): void
{
    if (!$db->query("SHOW TABLES LIKE 'class_sessions'")->fetchColumn()) {
        $db->exec("CREATE TABLE class_sessions (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            course_id BIGINT UNSIGNED NOT NULL,
            session_year SMALLINT UNSIGNED NOT NULL,
            session_month TINYINT UNSIGNED NOT NULL,
            topic VARCHAR(255) NOT NULL,
            trainer_name VARCHAR(255) NOT NULL,
            session_date DATE NULL,
            start_time TIME NULL,
            duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 90,
            timezone VARCHAR(64) NOT NULL DEFAULT 'Asia/Singapore',
            session_format VARCHAR(32) NOT NULL DEFAULT 'Online',
            category VARCHAR(32) NOT NULL DEFAULT 'smartplanner',
            capacity SMALLINT UNSIGNED NULL,
            eligibility VARCHAR(32) NOT NULL DEFAULT 'smartplanner',
            description TEXT NULL,
            status ENUM('scheduled','cancelled') NOT NULL DEFAULT 'scheduled',
            seed_key VARCHAR(80) NULL UNIQUE,
            zoom_url VARCHAR(2048) NULL,
            recording_url VARCHAR(2048) NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY course_schedule_time (course_id,session_year,session_date,start_time),
            KEY class_schedule_year (course_id,session_year,session_date)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        return;
    }
    $categoryWasMissing = !$db->query("SHOW COLUMNS FROM class_sessions LIKE 'category'")->fetch();
    foreach ([
        'session_format' => "VARCHAR(32) NOT NULL DEFAULT 'Online' AFTER timezone",
        'category' => "VARCHAR(32) NOT NULL DEFAULT 'smartplanner' AFTER session_format",
        'capacity' => 'SMALLINT UNSIGNED NULL AFTER category',
        'eligibility' => "VARCHAR(32) NOT NULL DEFAULT 'smartplanner' AFTER capacity",
        'description' => 'TEXT NULL AFTER eligibility',
        'status' => "ENUM('scheduled','cancelled') NOT NULL DEFAULT 'scheduled' AFTER description",
        'seed_key' => 'VARCHAR(80) NULL AFTER status',
        'zoom_url' => 'VARCHAR(2048) NULL AFTER seed_key',
        'recording_url' => 'VARCHAR(2048) NULL AFTER zoom_url',
    ] as $name => $definition) {
        $column = $db->query('SHOW COLUMNS FROM class_sessions LIKE ' . $db->quote($name));
        if (!$column->fetch()) $db->exec("ALTER TABLE class_sessions ADD COLUMN `{$name}` {$definition}");
    }
    if ($categoryWasMissing) {
        $db->exec("UPDATE class_sessions SET category='basic', capacity=NULL, eligibility='all' WHERE topic='Basic Will knowledge and Portal Training'");
        $db->exec("UPDATE class_sessions SET category='physical', capacity=10, eligibility='smartplanner' WHERE session_format='Physical'");
        $db->exec("UPDATE class_sessions SET category='smartplanner', capacity=30, eligibility='smartplanner' WHERE session_format='Online' AND topic<>'Basic Will knowledge and Portal Training' AND session_year=2027 AND session_date IS NOT NULL AND course_id=(SELECT id FROM courses WHERE code='CSPS' LIMIT 1)");
    }
    $oldIndex = $db->query("SHOW INDEX FROM class_sessions WHERE Key_name='course_month'");
    if ($oldIndex->fetch()) $db->exec('ALTER TABLE class_sessions DROP INDEX course_month');
    $newIndex = $db->query("SHOW INDEX FROM class_sessions WHERE Key_name='course_schedule_time'");
    if (!$newIndex->fetch()) $db->exec('ALTER TABLE class_sessions ADD UNIQUE KEY course_schedule_time (course_id,session_year,session_date,start_time)');
    $seedIndex = $db->query("SHOW INDEX FROM class_sessions WHERE Key_name='class_session_seed_key'");
    if (!$seedIndex->fetch()) $db->exec('ALTER TABLE class_sessions ADD UNIQUE KEY class_session_seed_key (seed_key)');
    $yearIndex = $db->query("SHOW INDEX FROM class_sessions WHERE Key_name='class_schedule_year'");
    if (!$yearIndex->fetch()) $db->exec('ALTER TABLE class_sessions ADD KEY class_schedule_year (course_id,session_year,session_date)');
}

function ensureWorkshopRegistrationsSchema(PDO $db): void
{
    $db->exec("CREATE TABLE IF NOT EXISTS workshop_registrations (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        class_session_id BIGINT UNSIGNED NOT NULL,
        user_id BIGINT UNSIGNED NOT NULL,
        status ENUM('pending','confirmed','cancelled') NOT NULL DEFAULT 'pending',
        confirmation_token_hash CHAR(64) NULL,
        confirmation_expires_at DATETIME NULL,
        confirmed_at DATETIME NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY workshop_session_user (class_session_id, user_id),
        KEY workshop_capacity (class_session_id, status),
        KEY workshop_user_lookup (user_id, class_session_id),
        CONSTRAINT fk_workshop_registration_session FOREIGN KEY (class_session_id) REFERENCES class_sessions(id) ON DELETE CASCADE,
        CONSTRAINT fk_workshop_registration_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    foreach ([
        'workshop_capacity' => 'class_session_id, status',
        'workshop_user_lookup' => 'user_id, class_session_id',
    ] as $index => $columns) {
        $exists = $db->query('SHOW INDEX FROM workshop_registrations WHERE Key_name=' . $db->quote($index));
        if (!$exists->fetch()) $db->exec("ALTER TABLE workshop_registrations ADD KEY `{$index}` ({$columns})");
    }
}

function syncCspsWorkshopSchedule(PDO $db): int
{
    ensureClassSessionsSchema($db);
    $root = dirname(__DIR__, 2);
    $scheduleSql = file_get_contents($root . '/data/class-sessions.sql');
    if ($scheduleSql === false) throw new RuntimeException('Unable to read the CSPS workshop schedule seed.');
    $dataStart = strpos($scheduleSql, 'INSERT INTO class_sessions');
    if ($dataStart === false) throw new RuntimeException('CSPS workshop schedule seed is incomplete.');
    $ownsTransaction = !$db->inTransaction();
    if ($ownsTransaction) $db->beginTransaction();
    try {
        executeSqlScript($db, substr($scheduleSql, $dataStart));
        $db->exec("UPDATE class_sessions s JOIN courses c ON c.id=s.course_id SET s.seed_key=CONCAT('CSPS-',s.session_year,'-',DATE_FORMAT(s.session_date,'%m-%d'),'-',DATE_FORMAT(s.start_time,'%H%i')) WHERE c.code='CSPS' AND s.session_year=2027 AND s.session_date IS NOT NULL AND s.start_time IS NOT NULL AND s.seed_key IS NULL");
        $query = $db->prepare("SELECT COUNT(*) FROM class_sessions s JOIN courses c ON c.id=s.course_id WHERE c.code='CSPS' AND s.session_year=2027 AND s.session_date IS NOT NULL");
        $query->execute();
        $count = (int)$query->fetchColumn();
        if ($ownsTransaction) $db->commit();
        return $count;
    } catch (Throwable $error) {
        if ($ownsTransaction && $db->inTransaction()) $db->rollBack();
        throw $error;
    }
}

function syncCspsLessons(PDO $db): void
{
    $root = dirname(__DIR__, 2);
    $manifestPath = $root . '/backend/database/csps-lesson-map.json';
    $manifest = json_decode((string) file_get_contents($manifestPath), true, 512, JSON_THROW_ON_ERROR);
    $moduleSpecs = $manifest['modules'] ?? [];
    if (count($moduleSpecs) !== 4) throw new RuntimeException('CSPS lesson map must contain exactly four modules.');

    $moduleQuery = $db->prepare('SELECT id, position FROM modules WHERE course_id = (SELECT id FROM courses WHERE code = ?) ORDER BY position, id');
    $moduleQuery->execute(['CSPS']);
    $modules = $moduleQuery->fetchAll(PDO::FETCH_ASSOC);
    if (count($modules) !== 4) throw new RuntimeException('CSPS course must have exactly four modules before its lesson videos can be assigned.');

    $lessonQuery = $db->prepare('SELECT l.id FROM lessons l JOIN modules m ON m.id = l.module_id WHERE m.course_id = (SELECT id FROM courses WHERE code = ?) ORDER BY m.position, l.position, l.id');
    $lessonQuery->execute(['CSPS']);
    $lessons = $lessonQuery->fetchAll(PDO::FETCH_COLUMN);
    $expectedCount = array_sum(array_map(static fn(array $module): int => count($module['lessons'] ?? []), $moduleSpecs));
    if (count($lessons) !== $expectedCount) throw new RuntimeException('CSPS must have exactly 12 lesson slots before its lesson titles and videos can be assigned.');

    foreach ($moduleSpecs as $index => $moduleSpec) {
        foreach ($moduleSpec['lessons'] as $lessonSpec) {
            $videoPath = $root . '/' . str_replace('/', DIRECTORY_SEPARATOR, $lessonSpec['video']);
            if (!is_file($videoPath)) throw new RuntimeException('CSPS lesson video is missing: ' . $lessonSpec['video']);
        }
    }

    $db->beginTransaction();
    try {
        $moduleUpdate = $db->prepare('UPDATE modules SET title = ?, player_title = ?, description = ? WHERE id = ?');
        foreach ($modules as $index => $module) {
            $title = $moduleSpecs[$index]['title'];
            $moduleUpdate->execute([$title, $title, $moduleSpecs[$index]['description'] ?? '', $module['id']]);
        }

        // Move all existing slots out of the way first, preserving their IDs and learner progress.
        $slotUpdate = $db->prepare('UPDATE lessons SET position = position + 1000 WHERE id = ?');
        foreach ($lessons as $lessonId) $slotUpdate->execute([$lessonId]);

        $lessonUpdate = $db->prepare('UPDATE lessons SET module_id = ?, title = ?, content = ?, video_url = ?, position = ? WHERE id = ?');
        $lessonIndex = 0;
        foreach ($moduleSpecs as $moduleIndex => $moduleSpec) {
            foreach ($moduleSpec['lessons'] as $partIndex => $lessonSpec) {
                $title = $lessonSpec['title'];
                $lessonUpdate->execute([
                    $modules[$moduleIndex]['id'],
                    $title,
                    'Lesson video: ' . $title,
                    $lessonSpec['video'],
                    $partIndex + 1,
                    $lessons[$lessonIndex++],
                ]);
            }
        }
        $db->commit();
    } catch (Throwable $error) {
        if ($db->inTransaction()) $db->rollBack();
        throw $error;
    }
}

function ensureCourseBenefitsColumn(PDO $db): void
{
    $column = $db->query("SHOW COLUMNS FROM courses LIKE 'benefits'");
    if (!$column->fetch()) {
        $db->exec('ALTER TABLE courses ADD COLUMN benefits JSON NULL AFTER overview');
    }
}

function ensureCourseContentCardsColumn(PDO $db): void
{
    $column = $db->query("SHOW COLUMNS FROM courses LIKE 'content_cards'");
    if (!$column->fetch()) {
        $db->exec('ALTER TABLE courses ADD COLUMN content_cards JSON NULL AFTER benefits');
    }
}

function ensureUserRegionColumn(PDO $db): void
{
    $column = $db->query("SHOW COLUMNS FROM users LIKE 'region'");
    if (!$column->fetch()) {
        $db->exec('ALTER TABLE users ADD COLUMN region VARCHAR(100) NULL AFTER role');
    }
}

function ensureUserSignupMethodColumns(PDO $db): void
{
    $column = $db->query("SHOW COLUMNS FROM users LIKE 'signup_method'");
    if (!$column->fetch()) {
        $db->exec("ALTER TABLE users ADD COLUMN signup_method ENUM('local', 'google', 'facebook') NOT NULL DEFAULT 'local' AFTER password_hash");
    }

    $column = $db->query("SHOW COLUMNS FROM users LIKE 'oauth_subject'");
    if (!$column->fetch()) {
        $db->exec('ALTER TABLE users ADD COLUMN oauth_subject VARCHAR(255) NULL AFTER signup_method');
    }

    $index = $db->query("SHOW INDEX FROM users WHERE Key_name = 'oauth_identity'");
    if (!$index->fetch()) {
        $db->exec('ALTER TABLE users ADD UNIQUE KEY oauth_identity (signup_method, oauth_subject)');
    }
}

function ensureProfilePhotoColumn(PDO $db): void
{
    ensureUserRegionColumn($db);
    $column = $db->query("SHOW COLUMNS FROM users LIKE 'profile_photo'");
    if (!$column->fetch()) {
        $db->exec('ALTER TABLE users ADD COLUMN profile_photo VARCHAR(255) NULL AFTER region');
    }

    $directory = dirname(__DIR__, 2) . '/uploads/profile';
    if (!is_dir($directory)) return;

    $update = $db->prepare('UPDATE users SET profile_photo = ? WHERE id = ? AND profile_photo IS NULL');
    foreach (glob($directory . '/*') ?: [] as $photoFile) {
        if (!is_file($photoFile) || !preg_match('/^([0-9]+)\.(jpg|png|webp)$/D', basename($photoFile), $match)) continue;
        $update->execute(['uploads/profile/' . basename($photoFile), (int) $match[1]]);
    }
}

function ensureBillingAddressColumns(PDO $db): void
{
    foreach ([
        'billing_address_line1' => 'VARCHAR(255) NULL',
        'billing_address_line2' => 'VARCHAR(255) NULL',
        'billing_city' => 'VARCHAR(100) NULL',
        'billing_state' => 'VARCHAR(100) NULL',
        'billing_postcode' => 'VARCHAR(20) NULL',
        'billing_country' => 'VARCHAR(100) NULL',
    ] as $columnName => $definition) {
        $column = $db->query("SHOW COLUMNS FROM users LIKE " . $db->quote($columnName));
        if (!$column->fetch()) {
            $db->exec("ALTER TABLE users ADD COLUMN {$columnName} {$definition}");
        }
    }
}

function ensureAcademyCartTable(PDO $db): void
{
    $db->exec(
        'CREATE TABLE IF NOT EXISTS academy_cart_items (
            user_id BIGINT UNSIGNED NOT NULL,
            course_id BIGINT UNSIGNED NOT NULL,
            intake_date DATE NULL,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (user_id, course_id),
            CONSTRAINT fk_academy_cart_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            CONSTRAINT fk_academy_cart_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );
}

function addDemoContentToEmptyLessons(PDO $db): int
{
    $statement = $db->prepare(
        "UPDATE lessons l
         JOIN modules m ON m.id = l.module_id
         JOIN courses c ON c.id = m.course_id
         SET l.content = CONCAT(
             'Demo lesson content for testing only.', CHAR(10), CHAR(10),
             'Course: ', c.title, CHAR(10),
             'Module: ', COALESCE(NULLIF(m.player_title, ''), m.title), CHAR(10),
             'Lesson: ', l.title, CHAR(10), CHAR(10),
             'This placeholder lets you test the lesson content area and completion flow. Replace it with approved learning material before publishing.'
         )
         WHERE l.content IS NULL OR TRIM(l.content) = ''"
    );
    $statement->execute();
    return $statement->rowCount();
}

function addDemoAssessmentsToCoursesWithoutQuestions(PDO $db): int
{
    $statement = $db->prepare(
        "INSERT INTO assessment_questions (course_id, question, options, correct_option, explanation, position)
         SELECT c.id,
                'Demo assessment: which option is marked correct for testing?',
                '[\"Correct demo answer\",\"Incorrect demo answer\"]',
                0,
                'This is a placeholder question for testing the assessment flow. Replace it with an approved course question before publishing.',
                1
         FROM courses c
         WHERE c.status = 'published'
           AND EXISTS (
               SELECT 1 FROM modules m
               JOIN lessons l ON l.module_id = m.id
               WHERE m.course_id = c.id
           )
           AND NOT EXISTS (
               SELECT 1 FROM assessment_questions aq WHERE aq.course_id = c.id
           )"
    );
    $statement->execute();
    return $statement->rowCount();
}
