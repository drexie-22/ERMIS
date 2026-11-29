-- Period-safe staff Section assignment workflow.
-- This table relates existing students to existing sections; it does not
-- duplicate section definitions or replace the current-section cache.

CREATE TABLE IF NOT EXISTS `student_section_assignments` (
  `id` int(32) NOT NULL AUTO_INCREMENT,
  `student_id` int(30) NOT NULL,
  `section_id` int(32) NOT NULL,
  `academic_year` varchar(100) NOT NULL,
  `semester` varchar(100) NOT NULL,
  `assigned_by` int(32) DEFAULT NULL,
  `date_created` datetime NOT NULL DEFAULT current_timestamp(),
  `date_updated` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_student_section_period` (`student_id`, `academic_year`, `semester`),
  KEY `idx_section_assignment_period` (`section_id`, `academic_year`, `semester`),
  KEY `idx_section_assignment_staff` (`assigned_by`),
  CONSTRAINT `student_section_assignments_student_fk`
    FOREIGN KEY (`student_id`) REFERENCES `student_list` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `student_section_assignments_section_fk`
    FOREIGN KEY (`section_id`) REFERENCES `section_list` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `student_section_assignments_staff_fk`
    FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Preserve the current cache as an initial snapshot for the configured active
-- period. INSERT IGNORE makes this safe to run repeatedly.
INSERT IGNORE INTO `student_section_assignments`
  (`student_id`, `section_id`, `academic_year`, `semester`, `assigned_by`)
SELECT st.id, st.section_id, ai.school_year, ai.semester, NULL
FROM `student_list` st
CROSS JOIN (SELECT school_year, semester FROM `acad_info` ORDER BY id DESC LIMIT 1) ai
WHERE st.delete_flag = 0
  AND st.section_id IS NOT NULL
  AND TRIM(ai.school_year) <> ''
  AND TRIM(ai.semester) <> '';
