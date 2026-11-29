-- Database migration: add grade_submission_deadlines table
-- Run this against the sis_db database

CREATE TABLE IF NOT EXISTS `grade_submission_deadlines` (
  `id` int(32) NOT NULL AUTO_INCREMENT,
  `academic_year` varchar(255) NOT NULL,
  `semester` varchar(255) NOT NULL,
  `grading_period` enum('Prelim','Midterm','Final') NOT NULL,
  `start_date` datetime NOT NULL,
  `deadline` datetime NOT NULL,
  `status` enum('Upcoming','Open','Closed') NOT NULL DEFAULT 'Upcoming',
  `date_created` datetime NOT NULL DEFAULT current_timestamp(),
  `date_updated` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_deadline_ay_sem_period` (`academic_year`, `semester`, `grading_period`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Add notification tracking columns
SET @dbname = DATABASE();
SET @tablename = 'grade_submission_deadlines';
SET @preparedStatement = (
  SELECT IF(
    (
      SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
      WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = @tablename AND COLUMN_NAME = 'closed_notified'
    ) = 0,
    'ALTER TABLE `grade_submission_deadlines` ADD COLUMN `closed_notified` tinyint(1) NOT NULL DEFAULT 0 AFTER `status`',
    'SELECT 1'
  )
);
PREPARE stmt FROM @preparedStatement;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Auto-update status for expired deadlines
SET @preparedStatement = (
  SELECT IF(
    (
      SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
      WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = @tablename AND COLUMN_NAME = 'status'
    ) > 0,
    'UPDATE `grade_submission_deadlines` SET `status` = ''Closed'' WHERE `status` != ''Closed'' AND `deadline` <= NOW() AND `start_date` <= NOW()',
    'SELECT 1'
  )
);
PREPARE stmt FROM @preparedStatement;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
