-- Database migration: add missing tables and columns for RMIS enhancements
-- Run this against the sis_db database

-- 1. grading_restriction (required for grade period activation)
CREATE TABLE IF NOT EXISTS `grading_restriction` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `prelim` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1=Open, 0=Close',
  `midterm` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1=Open, 0=Close',
  `final` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1=Open, 0=Close',
  `finalgrade` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1=Open, 0=Close',
  `date_updated` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Add date_updated column if missing (for existing tables)
SET @dbname = DATABASE();
SET @tablename = 'grading_restriction';
SET @columnname = 'date_updated';
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = @tablename AND COLUMN_NAME = @columnname
  ) = 0,
  CONCAT('ALTER TABLE ', @tablename, ' ADD COLUMN ', @columnname, ' datetime DEFAULT NULL ON UPDATE current_timestamp()'),
  'SELECT 1'
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

INSERT IGNORE INTO `grading_restriction` (`id`, `prelim`, `midterm`, `final`, `finalgrade`, `date_updated`) VALUES
(1, 1, 1, 1, 1, '2025-03-16 21:00:00')
ON DUPLICATE KEY UPDATE `prelim`=VALUES(`prelim`), `midterm`=VALUES(`midterm`), `final`=VALUES(`final`), `finalgrade`=VALUES(`finalgrade`);

-- 2. employee_list (required for faculty/employee self-service portal)
CREATE TABLE IF NOT EXISTS `employee_list` (
  `id` int(32) NOT NULL AUTO_INCREMENT,
  `code` varchar(100) DEFAULT NULL,
  `firstname` text NOT NULL,
  `middlename` text DEFAULT NULL,
  `lastname` text NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` text NOT NULL,
  `avatar` text DEFAULT NULL,
  `position` varchar(255) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `delete_flag` tinyint(1) NOT NULL DEFAULT 0,
  `date_created` datetime NOT NULL DEFAULT current_timestamp(),
  `date_updated` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. position_list (for Position Designation Management)
CREATE TABLE IF NOT EXISTS `position_list` (
  `id` int(32) NOT NULL AUTO_INCREMENT,
  `name` text NOT NULL,
  `description` text DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `delete_flag` tinyint(1) NOT NULL DEFAULT 0,
  `date_created` datetime NOT NULL DEFAULT current_timestamp(),
  `date_updated` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `position_list` (`name`, `description`) VALUES
('Registrar', 'Head of Registrar Office'),
('Enrollment Coordinator', 'Handles student enrollment'),
('Academic Evaluator', 'Evaluates academic records'),
('Faculty', 'Teaching staff'),
('Student', 'Enrolled learner');

-- 4. academic_year_personnel (for per-year personnel assignment with designations)
CREATE TABLE IF NOT EXISTS `academic_year_personnel` (
  `id` int(32) NOT NULL AUTO_INCREMENT,
  `academic_year` varchar(255) NOT NULL,
  `semester` varchar(255) NOT NULL,
  `enrollment_coordinator_id` int(32) DEFAULT NULL,
  `enrollment_coordinator_designation` varchar(255) DEFAULT 'Enrollment Coordinator',
  `records_staff_id` int(32) DEFAULT NULL,
  `records_staff_designation` varchar(255) DEFAULT 'Records Staff',
  `scholarship_coordinator_id` int(32) DEFAULT NULL,
  `scholarship_coordinator_designation` varchar(255) DEFAULT 'Scholarship Coordinator',
  `date_assigned` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_acad_year_sem` (`academic_year`, `semester`),
  KEY `enrollment_coordinator_id` (`enrollment_coordinator_id`),
  KEY `records_staff_id` (`records_staff_id`),
  KEY `scholarship_coordinator_id` (`scholarship_coordinator_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. subjects_history verification_status (for grade verification workflow)
-- Dynamically add if missing
SET @dbname = DATABASE();
SET @tablename = 'subjects_history';
SET @columnname = 'verification_status';
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = @tablename AND COLUMN_NAME = @columnname
  ) = 0,
  CONCAT("ALTER TABLE `", @tablename, "` ADD COLUMN `", @columnname, "` enum('pending','verified','approved') NOT NULL DEFAULT 'pending' COMMENT 'pending=Faculty saved, verified=Registrar reviewed, approved=Official' AFTER `remarks`"),
  'SELECT 1'
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- 6. student_list preferred_contact (if missing from sis_db.sql)
SET @tablename2 = 'student_list';
SET @columnname2 = 'preferred_contact';
SET @preparedStatement2 = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = @tablename2 AND COLUMN_NAME = @columnname2
  ) = 0,
  CONCAT('ALTER TABLE `', @tablename2, '` ADD COLUMN `', @columnname2, '` int(10) NOT NULL DEFAULT 1 AFTER `guardian_number`'),
  'SELECT 1'
));
PREPARE alterIfNotExists2 FROM @preparedStatement2;
EXECUTE alterIfNotExists2;
DEALLOCATE PREPARE alterIfNotExists2;

-- 8. Remove obsolete student_registrations table (superseded by enrollment_requests)
-- The old standalone registration system has been replaced by the
-- enrollment_requests table which is integrated with the Student Portal.
DROP TABLE IF EXISTS `student_registrations`;

-- 9. Fix AUTO_INCREMENT on id columns (critical for inserting new records)
-- Check if they already have AUTO_INCREMENT before modifying
ALTER TABLE `student_list` 
  MODIFY `id` int(30) NOT NULL AUTO_INCREMENT;

ALTER TABLE `academic_history` 
  MODIFY `id` int(30) NOT NULL AUTO_INCREMENT;

ALTER TABLE `subjects_history` 
  MODIFY `id` int(32) NOT NULL AUTO_INCREMENT;

ALTER TABLE `year_level` 
  MODIFY `id` int(30) NOT NULL AUTO_INCREMENT;
