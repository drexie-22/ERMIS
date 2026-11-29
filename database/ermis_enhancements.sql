-- ERMIS Enhancements Migration
-- Run this against sis_db

-- 1. Audit Trail / User History
CREATE TABLE IF NOT EXISTS `user_actions` (
  `id` int(32) NOT NULL AUTO_INCREMENT,
  `user_id` int(32) NOT NULL,
  `role` varchar(100) NOT NULL,
  `module` varchar(100) NOT NULL,
  `action` varchar(100) NOT NULL,
  `affected_record` varchar(255) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `date_created` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `module` (`module`),
  KEY `date_created` (`date_created`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Enhanced notifications types
ALTER TABLE `user_notifications` MODIFY COLUMN `type` enum('grade_verification','grade_approval','grade_deadline','enrollment','add_drop','registration','system') NOT NULL DEFAULT 'system';

-- 3. position_list unique name constraint (idempotent)
SET @dbname = DATABASE();
SET @tablename = 'position_list';

-- Drop the index first if it exists (separate PREPARE because MariaDB can't execute multiple statements in one PREPARE)
SET @preparedStatement = (
  SELECT IF(
    (
      SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
      WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = @tablename AND INDEX_NAME = 'uk_position_name'
    ) > 0,
    CONCAT('DROP INDEX `uk_position_name` ON `', @tablename, '`'),
    'SELECT 1'
  )
);
PREPARE stmt FROM @preparedStatement;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add the unique key
SET @preparedStatement2 = (
  SELECT IF(
    (
      SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
      WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = @tablename AND COLUMN_NAME = 'name'
    ) > 0,
    'ALTER TABLE `position_list` ADD UNIQUE KEY `uk_position_name` (`name`(255))',
    'SELECT 1'
  )
);
PREPARE stmt2 FROM @preparedStatement2;
EXECUTE stmt2;
DEALLOCATE PREPARE stmt2;

-- 4. Student status sync: update academic_history when student status changes
SET @dbname = DATABASE();
SET @tablename = 'student_list';
SET @columnname = 'status';
SET @preparedStatement = (
  SELECT IF(
    (
      SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
      WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = @tablename AND COLUMN_NAME = @columnname
    ) > 0,
    CONCAT('ALTER TABLE `', @tablename, '` MODIFY COLUMN `', @columnname, '` int(10) NOT NULL DEFAULT 0 COMMENT ''0=New,1=Regular,2=Irregular,3=Returnee,4=Transferred In,5=Failed,6=Transferred Out,7=Drop out,8=Graduated'''),
    'SELECT 1'
  )
);
PREPARE stmt FROM @preparedStatement;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
