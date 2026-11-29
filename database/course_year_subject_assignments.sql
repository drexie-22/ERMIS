-- Retain section columns/history. New assignments identify the faculty for an
-- existing subject enrollment; they never insert a second academic record.
CREATE TABLE IF NOT EXISTS faculty_student_subject (
  id bigint unsigned NOT NULL AUTO_INCREMENT,
  faculty_subject_id int NOT NULL,
  faculty_id int NOT NULL,
  student_id int NOT NULL,
  subject_id int NOT NULL,
  academic_year varchar(100) NOT NULL,
  semester varchar(100) NOT NULL,
  date_created datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY student_subject_period (student_id,subject_id,academic_year,semester),
  KEY faculty_period (faculty_id,subject_id,academic_year,semester),
  KEY assignment (faculty_subject_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Preserve unambiguous legacy ownership, including already graded students.
-- Ambiguous section assignments are intentionally left for explicit assignment.
CREATE TABLE IF NOT EXISTS ermis_migrations (
 name varchar(100) NOT NULL PRIMARY KEY,
 applied_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT INTO faculty_student_subject (faculty_subject_id,faculty_id,student_id,subject_id,academic_year,semester)
SELECT MIN(fs.id),MIN(fs.faculty_id),sfr.student_id,sfr.subject_code,sfr.academic_year,sfr.semester
FROM subject_for_report sfr JOIN faculty_subject fs
 ON fs.subject_id=sfr.subject_code AND fs.section_id=sfr.section_id
WHERE NOT EXISTS (SELECT 1 FROM ermis_migrations WHERE name='course_year_legacy_ownership')
 AND NOT EXISTS (SELECT 1 FROM faculty_student_subject a WHERE a.student_id=sfr.student_id
 AND a.subject_id=sfr.subject_code AND a.academic_year=sfr.academic_year AND a.semester=sfr.semester)
GROUP BY sfr.student_id,sfr.subject_code,sfr.academic_year,sfr.semester
HAVING COUNT(DISTINCT fs.faculty_id)=1;
INSERT IGNORE INTO ermis_migrations (name) VALUES ('course_year_legacy_ownership');
