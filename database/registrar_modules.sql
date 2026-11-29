-- ============================================================
-- ERMIS Registrar Modules Migration
-- ------------------------------------------------------------
-- Adds the database support required by the Registrar modules:
--   1. Activity Logs            (extends the existing `user_actions`)
--   2. Active Users             (adds `users.last_activity`)
--   3. Announcements            (extends the existing `announcements`)
--   4. Requirements             (`requirement_types`, `student_requirements`)
--
-- IMPORTANT
--   * `user_actions` and `announcements` already exist in ERMIS. This
--     migration EXTENDS them instead of creating duplicate tables.
--   * Statements are written with IF NOT EXISTS so the migration is
--     safe to re-run.
--   * No existing column, index or row is dropped or modified.
-- ============================================================

-- ------------------------------------------------------------
-- 1. ACTIVITY LOGS  (existing table: user_actions)
-- ------------------------------------------------------------
ALTER TABLE `user_actions`
    ADD COLUMN IF NOT EXISTS `role_label` VARCHAR(100) NULL AFTER `role`,
    ADD COLUMN IF NOT EXISTS `user_category` ENUM('student','faculty','staff','system') NOT NULL DEFAULT 'staff' AFTER `role_label`,
    ADD COLUMN IF NOT EXISTS `related_record_type` VARCHAR(100) NULL AFTER `affected_record`,
    ADD COLUMN IF NOT EXISTS `related_record_id` VARCHAR(100) NULL AFTER `related_record_type`,
    ADD COLUMN IF NOT EXISTS `status` VARCHAR(50) NULL AFTER `remarks`;

ALTER TABLE `user_actions`
    ADD INDEX IF NOT EXISTS `idx_user_actions_category_date` (`user_category`, `date_created`),
    ADD INDEX IF NOT EXISTS `idx_user_actions_role_label` (`role_label`);

-- Normalize legacy rows for the new organized views without changing the
-- internal role identifiers used by authentication.
UPDATE `user_actions` SET
    `role_label` = CASE
        WHEN `role` IN ('1','Admin','Administrator','Registrar') THEN 'Registrar'
        WHEN `role` IN ('2','Enrollment Coordinator') THEN 'Enrollment Coordinator'
        WHEN `role` IN ('3','Evaluator','Academic Evaluator') THEN 'Evaluator'
        WHEN `role` IN ('4','Faculty') THEN 'Faculty'
        WHEN `role` IN ('5','Student') THEN 'Student'
        ELSE 'System' END,
    `user_category` = CASE
        WHEN `role` IN ('5','Student') THEN 'student'
        WHEN `role` IN ('4','Faculty') THEN 'faculty'
        WHEN `role` IN ('1','2','3','Admin','Administrator','Registrar','Enrollment Coordinator','Evaluator','Academic Evaluator') THEN 'staff'
        ELSE 'system' END
WHERE `role_label` IS NULL OR `role_label` = '';

-- ------------------------------------------------------------
-- 2. ACTIVE USERS  (existing table: users)
-- ------------------------------------------------------------
ALTER TABLE `users`
    ADD COLUMN IF NOT EXISTS `last_activity` DATETIME NULL AFTER `last_login`;

ALTER TABLE `users`
    ADD INDEX IF NOT EXISTS `idx_users_last_activity` (`last_activity`);

-- ------------------------------------------------------------
-- 3. ANNOUNCEMENTS  (existing table: announcements)
-- ------------------------------------------------------------
ALTER TABLE `announcements`
    ADD COLUMN IF NOT EXISTS `category` VARCHAR(50) NOT NULL DEFAULT 'General' AFTER `content`,
    ADD COLUMN IF NOT EXISTS `audience` VARCHAR(50) NOT NULL DEFAULT 'All Users' AFTER `category`,
    ADD COLUMN IF NOT EXISTS `publish_date` DATE NULL AFTER `audience`,
    ADD COLUMN IF NOT EXISTS `expiration_date` DATE NULL AFTER `publish_date`,
    ADD COLUMN IF NOT EXISTS `source_type` VARCHAR(50) NULL AFTER `status`,
    ADD COLUMN IF NOT EXISTS `source_id` INT(32) NULL AFTER `source_type`,
    ADD COLUMN IF NOT EXISTS `archived` TINYINT(1) NOT NULL DEFAULT 0 AFTER `source_id`;

-- Links an automatic announcement to its source record (e.g. a grade
-- submission deadline) so edits update the same row instead of creating
-- duplicates every time the deadline is saved.
ALTER TABLE `announcements`
    ADD UNIQUE INDEX IF NOT EXISTS `uq_announcements_source` (`source_type`, `source_id`);

-- ------------------------------------------------------------
-- 4. REQUIREMENT TYPES
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `requirement_types` (
    `id` INT(32) NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(255) NOT NULL,
    `description` TEXT NULL,
    `applicable_student_type` VARCHAR(50) NOT NULL DEFAULT 'All Students',
    `is_required` TINYINT(1) NOT NULL DEFAULT 1,
    `academic_year_id` VARCHAR(255) NULL,
    `semester` VARCHAR(100) NULL,
	`archived` TINYINT(1) NOT NULL DEFAULT 0,
    `deadline` DATE NULL,
    `status` TINYINT(1) NOT NULL DEFAULT 1,
    `delete_flag` TINYINT(1) NOT NULL DEFAULT 0,
    `created_by` INT(32) NULL,
    `date_created` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `date_updated` DATETIME NULL,
    PRIMARY KEY (`id`),
    KEY `idx_requirement_types_status` (`status`, `delete_flag`),
    KEY `idx_requirement_types_student_type` (`applicable_student_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE `student_requirements`
    ADD COLUMN IF NOT EXISTS `archived` TINYINT(1) NOT NULL DEFAULT 0 AFTER `semester`,
    ADD INDEX IF NOT EXISTS `idx_student_requirements_archived` (`archived`);

-- ------------------------------------------------------------
-- 5. STUDENT REQUIREMENTS
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `student_requirements` (
    `id` INT(32) NOT NULL AUTO_INCREMENT,
    `student_id` INT(32) NOT NULL,
    `requirement_type_id` INT(32) NOT NULL,
    `file_path` VARCHAR(255) NULL,
    `original_filename` VARCHAR(255) NULL,
    `status` ENUM('Not Submitted','Submitted','Under Review','Verified','Rejected','Needs Resubmission','Not Applicable')
        NOT NULL DEFAULT 'Not Submitted',
    `remarks` TEXT NULL,
    `submitted_at` DATETIME NULL,
    `verified_by` INT(32) NULL,
    `verified_at` DATETIME NULL,
    `uploaded_by` INT(32) NULL,
    `academic_year` VARCHAR(255) NULL,
    `semester` VARCHAR(100) NULL,
    `date_created` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `date_updated` DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_student_requirement` (`student_id`, `requirement_type_id`),
    KEY `idx_student_requirements_status` (`status`),
    KEY `idx_student_requirements_type` (`requirement_type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
