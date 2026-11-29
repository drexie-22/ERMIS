-- ERMIS: Student Year-Level Progression tracking
-- Run against sis_db. Tracks eligibility evaluation per student per target
-- academic year, stores structured reason codes, and guards double promotion.
CREATE TABLE IF NOT EXISTS `student_progression` (
  `id` int(32) NOT NULL AUTO_INCREMENT,
  `student_id` int(32) NOT NULL,
  `academic_year` varchar(255) NOT NULL,
  `semester` varchar(255) NOT NULL DEFAULT 'First Semester',
  `course` varchar(255) DEFAULT NULL,
  `from_year_level` varchar(100) DEFAULT NULL,
  `to_year_level` varchar(100) DEFAULT NULL,
  `eligibility` enum('eligible','not_eligible','already_processed','excluded','final_year') NOT NULL DEFAULT 'not_eligible',
  `reasons` text DEFAULT NULL,
  `failed_subjects` text DEFAULT NULL,
  `prereq_violations` text DEFAULT NULL,
  `processed` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1 = promotion actually applied',
  `date_processed` datetime DEFAULT NULL,
  `date_updated` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_student_progression` (`student_id`,`academic_year`),
  KEY `idx_prog_acad_year` (`academic_year`,`eligibility`,`processed`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;