-- SmartWills Academy incremental updates (2026-11-18)
-- Select the existing Academy database in phpMyAdmin, then import/run this file.
-- Existing schema is required. No DROP TABLE, no replacement of users or progress.
-- Section 4 removes ONLY CSPR and the Chinese FOC course and their related data.
SET NAMES utf8mb4;

-- 1. Pending registration and verified external payment records
CREATE TABLE IF NOT EXISTS pending_checkouts (
 user_id INT NOT NULL PRIMARY KEY,
 course_id INT NOT NULL,
 intake_date DATE NULL,
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS external_payment_confirmations (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 course_id BIGINT UNSIGNED NOT NULL,
 reference VARCHAR(190) NOT NULL UNIQUE,
 verified_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY learner_course (user_id, course_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

START TRANSACTION;

-- 2. Current CSPS overview, price, duration and assessment information
UPDATE courses SET
    `overview` = 'Build the knowledge and confidence to deliver wills, trusts and Lasting Powers of Attorney in Singapore through the Certified SmartPlanner Singapore (CSPS) online programme.',
    `duration` = '8-hour online course',
    `certificate_description` = 'Pass the 50-question assessment with 80% to become a Certified SmartPlanner Singapore.',
    `pass_rate` = '80',
    `price` = '488.00'
WHERE code = 'CSPS';

-- Direct entry to CSPS and CSPM
UPDATE courses SET prerequisite_course_id=NULL WHERE code IN ('CSPS','CSPM');

-- 3. Four CSPS module titles and descriptions; lessons and progress unchanged

UPDATE modules m JOIN courses c ON c.id=m.course_id
SET
    m.`title` = 'Practical Will Planning',
    m.`player_title` = 'Practical Will Planning',
    m.`description` = CONCAT('Build a sound foundation in will planning for Singapore clients.', CHAR(10), CHAR(10), '1. Valid Wills - What makes a will valid under Singapore law, and how each part works.', CHAR(10), CHAR(10), '2. Assets Outside the Will - Know which assets a will covers, and which it does not.', CHAR(10), CHAR(10), '3. Foreign and Muslim Clients - Advise foreigners with Singapore assets and Muslim clients on their wills.')
WHERE c.code='CSPS' AND m.position=1;

UPDATE modules m JOIN courses c ON c.id=m.course_id
SET
    m.`title` = 'Practical Trust Planning',
    m.`player_title` = 'Practical Trust Planning',
    m.`description` = CONCAT('Choose and structure the right trust for a client\'s family.', CHAR(10), CHAR(10), '1. How Trusts Work - Understand how trusts work in Singapore and why families use them.', CHAR(10), CHAR(10), '2. Choosing the Right Trust - Learn the main types of trust and when each one is suitable.', CHAR(10), CHAR(10), '3. Protecting Family Wealth - Gain practical insight into protecting and passing on family wealth.')
WHERE c.code='CSPS' AND m.position=2;

UPDATE modules m JOIN courses c ON c.id=m.course_id
SET
    m.`title` = 'Wills in Action: Probate and LPA',
    m.`player_title` = 'Wills in Action: Probate and LPA',
    m.`description` = CONCAT('Prepare clients for two key decisions: what happens if they lose mental capacity, and what happens after they pass away.', CHAR(10), CHAR(10), '1. Planning for Mental Incapacity - LPA Form 1 for basic situations, and Form 2 to customise wishes for clients with special needs.', CHAR(10), CHAR(10), '2. Professional Donees and Deputies - How independent parties can act for a client who has lost mental capacity.', CHAR(10), CHAR(10), '3. Probate and Letters of Administration - Understand the Singapore process after a death, with a will or without one.')
WHERE c.code='CSPS' AND m.position=3;

UPDATE modules m JOIN courses c ON c.id=m.course_id
SET
    m.`title` = 'Leveraging FinTech in Estate Planning',
    m.`player_title` = 'Leveraging FinTech in Estate Planning',
    m.`description` = CONCAT('Deliver estate planning efficiently on the SmartWills platform.', CHAR(10), CHAR(10), '1. The SmartWills Platform - Understand the SmartWills platform, how to use the portal and more.', CHAR(10), CHAR(10), '2. Choosing the Right Plan - Learn which SmartWills plan suits each type of client.', CHAR(10), CHAR(10), '3. Hands-On Practice - Gain hands-on experience preparing wills and trusts on the platform.')
WHERE c.code='CSPS' AND m.position=4;

-- 4. Remove retired CSPR and FOC Chinese only (other FOC courses remain)
DROP TEMPORARY TABLE IF EXISTS academy_retired_course_ids;
CREATE TEMPORARY TABLE academy_retired_course_ids (id BIGINT UNSIGNED PRIMARY KEY);
INSERT INTO academy_retired_course_ids (id)
SELECT id FROM courses
WHERE code='CSPR' OR (code='FOC' AND title='新人培训班（中文教学）');

DELETE lp FROM lesson_progress lp
JOIN enrollments e ON e.id=lp.enrollment_id
JOIN academy_retired_course_ids r ON r.id=e.course_id;

DELETE lp FROM lesson_progress lp
JOIN lessons l ON l.id=lp.lesson_id
JOIN modules m ON m.id=l.module_id
JOIN academy_retired_course_ids r ON r.id=m.course_id;

DELETE a FROM assessment_attempts a
JOIN enrollments e ON e.id=a.enrollment_id
JOIN academy_retired_course_ids r ON r.id=e.course_id;

DELETE cert FROM certificates cert
JOIN enrollments e ON e.id=cert.enrollment_id
JOIN academy_retired_course_ids r ON r.id=e.course_id;
DELETE t FROM `assessment_questions` t JOIN academy_retired_course_ids r ON r.id=t.course_id;

DELETE t FROM `course_instructors` t JOIN academy_retired_course_ids r ON r.id=t.course_id;

DELETE t FROM `course_intakes` t JOIN academy_retired_course_ids r ON r.id=t.course_id;

DELETE t FROM `course_trainers_legacy` t JOIN academy_retired_course_ids r ON r.id=t.course_id;

DELETE t FROM `demo_payments` t JOIN academy_retired_course_ids r ON r.id=t.course_id;

DELETE t FROM `academy_cart_items` t JOIN academy_retired_course_ids r ON r.id=t.course_id;

DELETE t FROM `pending_checkouts` t JOIN academy_retired_course_ids r ON r.id=t.course_id;

DELETE t FROM `external_payment_confirmations` t JOIN academy_retired_course_ids r ON r.id=t.course_id;

DELETE t FROM `enrollments` t JOIN academy_retired_course_ids r ON r.id=t.course_id;

DELETE l FROM lessons l
JOIN modules m ON m.id=l.module_id
JOIN academy_retired_course_ids r ON r.id=m.course_id;
DELETE m FROM modules m JOIN academy_retired_course_ids r ON r.id=m.course_id;
UPDATE courses c JOIN academy_retired_course_ids r ON r.id=c.prerequisite_course_id
SET c.prerequisite_course_id=NULL;
DELETE c FROM courses c JOIN academy_retired_course_ids r ON r.id=c.id;
DROP TEMPORARY TABLE academy_retired_course_ids;

COMMIT;

-- Check CSPS and updated modules
SELECT code, price, duration, pass_rate, overview, certificate_description
FROM courses WHERE code='CSPS';
SELECT m.position, m.title, m.description FROM modules m
JOIN courses c ON c.id=m.course_id WHERE c.code='CSPS' ORDER BY m.position;

-- Class & Recording layout and My Learning appearance require the latest PHP/CSS/JS.
-- Class & Recording schedule data is added in section 5 below.
-- This migration does not mark lessons complete or confirm any customer payment.


-- 5. Class & Recording database schedule
-- Class & Recording: select the Academy database before importing.
CREATE TABLE IF NOT EXISTS class_sessions (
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
    zoom_url VARCHAR(2048) NULL,
    recording_url VARCHAR(2048) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY course_month (course_id, session_year, session_month)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- NULL date/time means TBA. Existing session edits are preserved on reimport.
INSERT INTO class_sessions
    (course_id, session_year, session_month, topic, trainer_name, zoom_url)
SELECT c.id, 2027, s.month_number, s.topic, s.trainer,
    'https://us02web.zoom.us/meeting/register/_wEvjJgFT5mhX5tdLWWJGw'
FROM courses c
CROSS JOIN (
    SELECT 1 AS month_number, 'Will and Trust' AS topic, 'Mr Keon Chee' AS trainer
    UNION ALL SELECT 2, 'SmartWills FinTech', 'Ms Mindy Lim'
    UNION ALL SELECT 3, 'Will and Trust', 'Mr Keon Chee'
    UNION ALL SELECT 4, 'Probate, LOA and LPA', 'Ms Low Seow Ling / Sara'
    UNION ALL SELECT 5, 'Will and Trust', 'Mr Keon Chee'
    UNION ALL SELECT 6, 'SmartWills FinTech', 'Ms Mindy Lim'
    UNION ALL SELECT 7, 'Will and Trust', 'Mr Keon Chee'
    UNION ALL SELECT 8, 'Probate, LOA and LPA', 'Ms Low Seow Ling / Sara'
    UNION ALL SELECT 9, 'Will and Trust', 'Mr Keon Chee'
    UNION ALL SELECT 10, 'SmartWills FinTech', 'Ms Mindy Lim'
    UNION ALL SELECT 11, 'Will and Trust', 'Mr Keon Chee'
    UNION ALL SELECT 12, 'Probate, LOA and LPA', 'Ms Low Seow Ling / Sara'
) s
WHERE c.code = 'CSPS'
ON DUPLICATE KEY UPDATE id = class_sessions.id;
