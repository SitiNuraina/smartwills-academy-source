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
    session_format VARCHAR(32) NOT NULL DEFAULT 'Online',
    zoom_url VARCHAR(2048) NULL,
    recording_url VARCHAR(2048) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY course_schedule_time (course_id, session_year, session_date, start_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- Provisional CSPM monthly topics. Trainer, date, time and Zoom link await confirmation.
INSERT INTO class_sessions(course_id,session_year,session_month,topic,trainer_name,duration_minutes,timezone)
SELECT c.id,2027,s.month_number,s.topic,'TBA',90,'Asia/Kuala_Lumpur' FROM courses c CROSS JOIN (
SELECT 1 AS month_number, 'Estate Planning Perspective' AS topic
UNION ALL
SELECT 2 AS month_number, 'SmartWills Pro' AS topic
UNION ALL
SELECT 3 AS month_number, 'SmartCare' AS topic
UNION ALL
SELECT 4 AS month_number, 'SmartExec' AS topic
UNION ALL
SELECT 5 AS month_number, 'SmartWills Cross-Border' AS topic
UNION ALL
SELECT 6 AS month_number, 'SmartPlanner Application' AS topic
UNION ALL
SELECT 7 AS month_number, 'Estate Planning Perspective' AS topic
UNION ALL
SELECT 8 AS month_number, 'SmartWills Pro' AS topic
UNION ALL
SELECT 9 AS month_number, 'SmartCare' AS topic
UNION ALL
SELECT 10 AS month_number, 'SmartExec' AS topic
UNION ALL
SELECT 11 AS month_number, 'SmartWills Cross-Border' AS topic
UNION ALL
SELECT 12 AS month_number, 'SmartPlanner Application' AS topic
) s WHERE c.code='CSPM'
  AND NOT EXISTS (
      SELECT 1 FROM class_sessions existing
      WHERE existing.course_id=c.id AND existing.session_year=2027 AND existing.session_month=s.month_number
  );
