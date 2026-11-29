-- Migration: Create missing tables for enrollment and notification systems
-- Run this against the sis_db database

-- 1. enrollment_requests (for student enrollment application workflow)
CREATE TABLE IF NOT EXISTS `enrollment_requests` (
  `id` int(32) NOT NULL AUTO_INCREMENT,
  `student_id` int(32) NOT NULL,
  `student_type` enum('regular','transferee') NOT NULL DEFAULT 'regular',
  `academic_year` varchar(255) NOT NULL,
  `semester` varchar(255) NOT NULL,
  `total_units` decimal(5,2) NOT NULL DEFAULT 0,
  `status` enum('Draft','Submitted','Under Review','Pending Review','Pending Evaluation','Evaluation in Progress','Evaluated','Forwarded to Enrollment Coordinator','Pending Approval','Returned to Evaluator','Approved','Rejected') NOT NULL DEFAULT 'Pending Review',
  `enrollment_source` varchar(255) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `reviewed_by` int(32) DEFAULT NULL,
  `date_reviewed` datetime DEFAULT NULL,
  `date_created` datetime NOT NULL DEFAULT current_timestamp(),
  `date_updated` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_student_status` (`student_id`, `status`),
  KEY `idx_status` (`status`),
  KEY `idx_reviewed_by` (`reviewed_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. enrollment_request_subjects (subjects selected in enrollment requests)
CREATE TABLE IF NOT EXISTS `enrollment_request_subjects` (
  `id` int(32) NOT NULL AUTO_INCREMENT,
  `request_id` int(32) NOT NULL,
  `subject_code` int(32) NOT NULL COMMENT 'FK to subject_list.id',
  `selection_stage` enum('evaluation','approval') NOT NULL DEFAULT 'approval',
  `selection_status` enum('eligible','confirmed','removed') NOT NULL DEFAULT 'eligible',
  `selected_by` int(32) DEFAULT NULL,
  `academic_year` varchar(255) DEFAULT NULL,
  `semester` varchar(255) DEFAULT NULL,
  `date_created` datetime NOT NULL DEFAULT current_timestamp(),
  `date_updated` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_request_subject_stage` (`request_id`, `subject_code`, `selection_stage`),
  KEY `idx_request` (`request_id`),
  KEY `idx_subject` (`subject_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. immutable subject snapshots for each evaluation/return event
CREATE TABLE IF NOT EXISTS `enrollment_evaluation_subjects` (
  `id` int(32) NOT NULL AUTO_INCREMENT,
  `event_id` int(32) NOT NULL,
  `subject_id` int(32) NOT NULL,
  `date_created` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_evaluation_event_subject` (`event_id`, `subject_id`),
  KEY `idx_evaluation_snapshot_subject` (`subject_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. student_notifications (notifications shown in the student portal)
CREATE TABLE IF NOT EXISTS `student_notifications` (
  `id` int(32) NOT NULL AUTO_INCREMENT,
  `student_id` int(32) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` varchar(100) NOT NULL DEFAULT 'system',
  `reference_id` int(32) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `date_created` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_student` (`student_id`),
  KEY `idx_is_read` (`is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
