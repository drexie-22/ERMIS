-- ERMIS enrollment workflow revision (idempotent; MySQL/MariaDB)
-- Apply to sis_db after taking a backup. Existing records are preserved.

SET @db := DATABASE();

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='student_list' AND COLUMN_NAME='student_type')=0,
  "ALTER TABLE student_list ADD COLUMN student_type ENUM('regular','transferee') NOT NULL DEFAULT 'regular' AFTER year", 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='student_list' AND COLUMN_NAME='father_address')=0,
  'ALTER TABLE student_list ADD COLUMN father_address TEXT NULL AFTER father_name', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='student_list' AND COLUMN_NAME='mother_address')=0,
  'ALTER TABLE student_list ADD COLUMN mother_address TEXT NULL AFTER mother_name', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='student_list' AND COLUMN_NAME='guardian_address')=0,
  'ALTER TABLE student_list ADD COLUMN guardian_address TEXT NULL AFTER guardian_name', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='student_list' AND COLUMN_NAME='guardian_relationship')=0,
  'ALTER TABLE student_list ADD COLUMN guardian_relationship VARCHAR(100) NULL AFTER guardian_address', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='enrollment_requests' AND COLUMN_NAME='student_type')=0,
  "ALTER TABLE enrollment_requests ADD COLUMN student_type ENUM('regular','transferee') NOT NULL DEFAULT 'regular' AFTER student_id", 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
ALTER TABLE enrollment_requests MODIFY status ENUM('Draft','Submitted','Under Review','Pending Review','Pending Evaluation','Evaluation in Progress','Evaluated','Forwarded to Enrollment Coordinator','Pending Approval','Returned to Evaluator','Approved','Rejected') NOT NULL DEFAULT 'Pending Review';

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='enrollment_request_subjects' AND COLUMN_NAME='selection_stage')=0,
  "ALTER TABLE enrollment_request_subjects ADD COLUMN selection_stage ENUM('evaluation','approval') NOT NULL DEFAULT 'approval' AFTER subject_code", 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='enrollment_request_subjects' AND COLUMN_NAME='selection_status')=0,
  "ALTER TABLE enrollment_request_subjects ADD COLUMN selection_status ENUM('eligible','confirmed','removed') NOT NULL DEFAULT 'eligible' AFTER selection_stage", 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='enrollment_request_subjects' AND COLUMN_NAME='selected_by')=0,
  'ALTER TABLE enrollment_request_subjects ADD COLUMN selected_by INT(32) NULL AFTER selection_status', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='enrollment_request_subjects' AND COLUMN_NAME='date_created')=0,
  'ALTER TABLE enrollment_request_subjects ADD COLUMN date_created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='enrollment_request_subjects' AND COLUMN_NAME='date_updated')=0,
  'ALTER TABLE enrollment_request_subjects ADD COLUMN date_updated DATETIME NULL ON UPDATE CURRENT_TIMESTAMP', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;
SET @sql := IF((SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='enrollment_request_subjects' AND INDEX_NAME='uq_request_subject_stage')=0,
  'ALTER TABLE enrollment_request_subjects ADD UNIQUE KEY uq_request_subject_stage (request_id,subject_code,selection_stage)', 'SELECT 1'); PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

CREATE TABLE IF NOT EXISTS enrollment_evaluation_events (
  id INT(32) NOT NULL AUTO_INCREMENT, request_id INT(32) NOT NULL, event_type VARCHAR(80) NOT NULL,
  from_status VARCHAR(80) NULL, to_status VARCHAR(80) NOT NULL, remarks TEXT NULL, actor_id INT(32) NOT NULL,
  date_created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (id), KEY idx_request_date (request_id,date_created)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS enrollment_evaluation_subjects (
  id INT(32) NOT NULL AUTO_INCREMENT,
  event_id INT(32) NOT NULL,
  subject_id INT(32) NOT NULL,
  date_created DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_evaluation_event_subject (event_id, subject_id),
  KEY idx_evaluation_snapshot_subject (subject_id),
  CONSTRAINT enrollment_evaluation_subjects_event_fk FOREIGN KEY (event_id)
    REFERENCES enrollment_evaluation_events (id) ON DELETE CASCADE,
  CONSTRAINT enrollment_evaluation_subjects_subject_fk FOREIGN KEY (subject_id)
    REFERENCES subject_list (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Rows created by the legacy approval flow predate selection_status. Preserve
-- them as the confirmed subject set for finalized regular enrollments.
UPDATE enrollment_request_subjects ers
INNER JOIN enrollment_requests er ON er.id = ers.request_id
SET ers.selection_stage = 'approval', ers.selection_status = 'confirmed'
WHERE er.status = 'Approved' AND er.student_type = 'regular'
  AND ers.selection_stage = 'approval' AND ers.selection_status = 'eligible';

UPDATE student_list st INNER JOIN enrollment_requests er ON er.student_id=st.id
SET st.student_type=er.student_type WHERE st.student_type <> er.student_type;
