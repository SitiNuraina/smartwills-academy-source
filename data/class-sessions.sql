-- CSPS workshop schedule 2027 (all times Asia/Singapore).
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
    UNIQUE KEY course_schedule_time (course_id, session_year, session_date, start_time),
    KEY class_schedule_year (course_id, session_year, session_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO class_sessions
    (course_id, session_year, session_month, session_date, start_time, duration_minutes, timezone, session_format, topic, trainer_name, category, capacity, eligibility, status, seed_key, zoom_url)
SELECT c.id, 2027, s.month_number, s.session_date, s.start_time, 90, 'Asia/Singapore', s.session_format, s.topic, s.trainer,
       CASE WHEN s.session_format = 'Physical' THEN 'physical' WHEN s.topic = 'Basic Will knowledge and Portal Training' THEN 'basic' ELSE 'smartplanner' END,
       CASE WHEN s.session_format = 'Physical' THEN 10 WHEN s.topic = 'Basic Will knowledge and Portal Training' THEN NULL ELSE 30 END,
       CASE WHEN s.topic = 'Basic Will knowledge and Portal Training' THEN 'all' ELSE 'smartplanner' END,
       'scheduled', CONCAT('CSPS-2027-',DATE_FORMAT(s.session_date,'%m-%d'),'-',DATE_FORMAT(s.start_time,'%H%i')),
       CASE WHEN s.session_format = 'Online' THEN 'https://us02web.zoom.us/meeting/register/_wEvjJgFT5mhX5tdLWWJGw' ELSE NULL END
FROM courses c
CROSS JOIN (
    SELECT 1 AS month_number, '2027-01-14' AS session_date, '10:00:00' AS start_time, 'Online' AS session_format, 'Basic trust planning with testamentary trusts' AS topic, 'Keon' AS trainer
    UNION ALL SELECT 1, '2027-01-23', '09:00:00', 'Online', 'Basic Will knowledge and Portal Training', 'Mae'
    UNION ALL SELECT 2, '2027-02-11', '10:00:00', 'Online', 'SmartWills PRO Training', 'Mindy'
    UNION ALL SELECT 2, '2027-02-27', '09:00:00', 'Online', 'Basic Will knowledge and Portal Training', 'Mae'
    UNION ALL SELECT 3, '2027-03-02', '16:00:00', 'Physical', 'CSPS Gathering and Case Study Sharing', 'To be confirmed'
    UNION ALL SELECT 3, '2027-03-11', '10:00:00', 'Online', 'Insurance trust planning for foreigners, SME owners and HNW families', 'Keon'
    UNION ALL SELECT 3, '2027-03-27', '09:00:00', 'Online', 'Basic Will knowledge and Portal Training', 'Mae'
    UNION ALL SELECT 4, '2027-04-08', '10:00:00', 'Online', 'Will Execution and SmartGP/SmartLA', 'Seow Ling / Sara'
    UNION ALL SELECT 4, '2027-04-24', '09:00:00', 'Online', 'Basic Will knowledge and Portal Training', 'Mae'
    UNION ALL SELECT 5, '2027-05-04', '16:00:00', 'Physical', 'CSPS Gathering and Case Study Sharing', 'To be confirmed'
    UNION ALL SELECT 5, '2027-05-13', '10:00:00', 'Online', 'Estate planning for Persons with Special Needs', 'Keon'
    UNION ALL SELECT 5, '2027-05-22', '09:00:00', 'Online', 'Basic Will knowledge and Portal Training', 'Mae'
    UNION ALL SELECT 6, '2027-06-10', '10:00:00', 'Online', 'Singapore-Malaysia Cross Border Will Planning', 'Lisun'
    UNION ALL SELECT 6, '2027-06-26', '09:00:00', 'Online', 'Basic Will knowledge and Portal Training', 'Mae'
    UNION ALL SELECT 7, '2027-07-06', '16:00:00', 'Physical', 'CSPS Gathering and Case Study Sharing', 'To be confirmed'
    UNION ALL SELECT 7, '2027-07-08', '10:00:00', 'Online', 'Estate planning for Muslims', 'Keon'
    UNION ALL SELECT 7, '2027-07-24', '09:00:00', 'Online', 'Basic Will knowledge and Portal Training', 'Mae'
    UNION ALL SELECT 8, '2027-08-12', '10:00:00', 'Online', 'SmartWills: Basic/Advanced Training', 'Mindy'
    UNION ALL SELECT 8, '2027-08-28', '09:00:00', 'Online', 'Basic Will knowledge and Portal Training', 'Mae'
    UNION ALL SELECT 9, '2027-09-09', '10:00:00', 'Online', 'Ensuring sufficient estate liquidity', 'Keon'
    UNION ALL SELECT 9, '2027-09-25', '09:00:00', 'Online', 'Basic Will knowledge and Portal Training', 'Mae'
    UNION ALL SELECT 10, '2027-10-14', '10:00:00', 'Online', 'When to use LPA Form 2', 'Seow Ling / Sara'
    UNION ALL SELECT 10, '2027-10-23', '09:00:00', 'Online', 'Basic Will knowledge and Portal Training', 'Mae'
    UNION ALL SELECT 11, '2027-11-11', '10:00:00', 'Online', 'Trust planning and asset protection for SME owners', 'Keon'
    UNION ALL SELECT 11, '2027-11-27', '09:00:00', 'Online', 'Basic Will knowledge and Portal Training', 'Mae'
    UNION ALL SELECT 12, '2027-12-09', '10:00:00', 'Online', 'Will writing for foreigners who own assets in Singapore', 'Keon'
    UNION ALL SELECT 12, '2027-12-18', '09:00:00', 'Online', 'Basic Will knowledge and Portal Training', 'Mae'
) s
WHERE c.code = 'CSPS'
ON DUPLICATE KEY UPDATE id = class_sessions.id;
