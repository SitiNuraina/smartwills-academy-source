CREATE TABLE IF NOT EXISTS demo_payments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 course_id BIGINT UNSIGNED NOT NULL,
 reference VARCHAR(50) NOT NULL UNIQUE,
 amount DECIMAL(10,2) UNSIGNED NOT NULL,
 currency CHAR(3) NOT NULL,
 method ENUM('fpx','card','ewallet') NOT NULL,
 provider VARCHAR(80) NOT NULL,
 status ENUM('succeeded') NOT NULL DEFAULT 'succeeded',
 created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY learner_course_payment (user_id, course_id),
 FOREIGN KEY (user_id) REFERENCES users(id),
 FOREIGN KEY (course_id) REFERENCES courses(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
