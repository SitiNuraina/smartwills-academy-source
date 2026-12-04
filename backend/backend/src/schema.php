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
