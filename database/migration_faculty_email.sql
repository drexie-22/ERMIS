-- ERMIS upgrade: optional email address for Faculty accounts.
-- Run once against an existing database. Existing accounts remain valid.
ALTER TABLE `users`
    ADD COLUMN IF NOT EXISTS `email` VARCHAR(254) NULL AFTER `username`;

CREATE INDEX IF NOT EXISTS `idx_users_faculty_email` ON `users` (`type`, `email`);
