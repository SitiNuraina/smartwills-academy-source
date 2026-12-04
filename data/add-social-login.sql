-- Add original sign-up method and stable OAuth identity to an existing users table.
-- Existing accounts are marked local and no account data is deleted.
ALTER TABLE `users`
  ADD COLUMN `signup_method` ENUM('local', 'google', 'facebook') NOT NULL DEFAULT 'local' AFTER `password_hash`,
  ADD COLUMN `oauth_subject` VARCHAR(255) NULL AFTER `signup_method`,
  ADD UNIQUE KEY `oauth_identity` (`signup_method`, `oauth_subject`);
