-- Separate grading-period verification from final grade approval.
-- This migration is additive and keeps verification_status for legacy callers.

ALTER TABLE `subjects_history`
    ADD COLUMN IF NOT EXISTS `prelim_verification_status` ENUM('pending','submitted','verified') NOT NULL DEFAULT 'pending' AFTER `verification_status`,
	ADD COLUMN IF NOT EXISTS `prelim_submitted_by` INT(32) NULL AFTER `prelim_verification_status`,
    ADD COLUMN IF NOT EXISTS `midterm_verification_status` ENUM('pending','submitted','verified') NOT NULL DEFAULT 'pending' AFTER `prelim_submitted_by`,
	ADD COLUMN IF NOT EXISTS `midterm_submitted_by` INT(32) NULL AFTER `midterm_verification_status`,
    ADD COLUMN IF NOT EXISTS `finals_verification_status` ENUM('pending','submitted','verified') NOT NULL DEFAULT 'pending' AFTER `midterm_submitted_by`,
	ADD COLUMN IF NOT EXISTS `finals_submitted_by` INT(32) NULL AFTER `finals_verification_status`,
    ADD COLUMN IF NOT EXISTS `final_approval_status` ENUM('pending','approved') NOT NULL DEFAULT 'pending' AFTER `finals_verification_status`,
    ADD COLUMN IF NOT EXISTS `final_approved_by` INT(32) NULL AFTER `final_approval_status`,
    ADD COLUMN IF NOT EXISTS `final_approved_at` DATETIME NULL AFTER `final_approved_by`,
    ADD INDEX IF NOT EXISTS `idx_subjects_history_final_approval` (`final_approval_status`);

-- Preserve readable historical approvals. Legacy "verified" rows represented
-- submissions awaiting Registrar verification, so their populated periods are
-- migrated as submitted. Legacy approved rows are treated as already verified.
UPDATE `subjects_history`
SET `final_approval_status` = 'approved'
WHERE `verification_status` = 'approved'
  AND `final_approval_status` = 'pending'
  AND `prelim_verification_status` = 'pending'
  AND `midterm_verification_status` = 'pending'
  AND `finals_verification_status` = 'pending'
  AND NULLIF(TRIM(`final_grade_1`), '') IS NOT NULL;

UPDATE `subjects_history`
SET
    `prelim_verification_status` = CASE
        WHEN `prelim_verification_status` <> 'pending' THEN `prelim_verification_status`
        WHEN NULLIF(TRIM(`prelim_grade`), '') IS NULL THEN 'pending'
        WHEN `verification_status` = 'approved' THEN 'verified'
        WHEN `verification_status` = 'verified' THEN 'submitted'
        ELSE `prelim_verification_status`
    END,
    `midterm_verification_status` = CASE
        WHEN `midterm_verification_status` <> 'pending' THEN `midterm_verification_status`
        WHEN NULLIF(TRIM(`midterm_grade`), '') IS NULL THEN 'pending'
        WHEN `verification_status` = 'approved' THEN 'verified'
        WHEN `verification_status` = 'verified' THEN 'submitted'
        ELSE `midterm_verification_status`
    END,
    `finals_verification_status` = CASE
        WHEN `finals_verification_status` <> 'pending' THEN `finals_verification_status`
        WHEN NULLIF(TRIM(`initial_grade`), '') IS NULL THEN 'pending'
        WHEN `verification_status` = 'approved' THEN 'verified'
        WHEN `verification_status` = 'verified' THEN 'submitted'
        ELSE `finals_verification_status`
    END;

-- Correct only unreleased rows. Historical final approvals are deliberately
-- left unchanged, while pending rows receive the strict three-period result.
UPDATE `subjects_history`
SET `final_grade_1` = CASE
    WHEN `prelim_grade` REGEXP '^[0-9]+(\\.[0-9]+)?$'
         AND `midterm_grade` REGEXP '^[0-9]+(\\.[0-9]+)?$'
         AND `initial_grade` REGEXP '^[0-9]+(\\.[0-9]+)?$'
         AND CAST(`prelim_grade` AS DECIMAL(6,2)) BETWEEN 50 AND 100
         AND CAST(`midterm_grade` AS DECIMAL(6,2)) BETWEEN 50 AND 100
         AND CAST(`initial_grade` AS DECIMAL(6,2)) BETWEEN 50 AND 100
    THEN FORMAT((CAST(`prelim_grade` AS DECIMAL(6,2)) + CAST(`midterm_grade` AS DECIMAL(6,2)) + CAST(`initial_grade` AS DECIMAL(6,2))) / 3, 2)
    ELSE ''
END
WHERE `final_approval_status` = 'pending';

-- Legacy submitted periods did not retain the submitting faculty. Associate
-- them deterministically with an existing matching faculty assignment only.
UPDATE `subjects_history` sh
JOIN `subject_for_report` sfr ON sfr.student_id = sh.student_id AND sfr.subject_code = sh.subject_code
    AND sfr.academic_year = sh.academic_year AND sfr.semester = sh.semester
SET
    sh.prelim_submitted_by = CASE WHEN sh.prelim_verification_status = 'submitted' AND sh.prelim_submitted_by IS NULL
        THEN (SELECT MIN(fs.faculty_id) FROM faculty_subject fs WHERE fs.subject_id = sh.subject_code AND fs.section_id = sfr.section_id) ELSE sh.prelim_submitted_by END,
    sh.midterm_submitted_by = CASE WHEN sh.midterm_verification_status = 'submitted' AND sh.midterm_submitted_by IS NULL
        THEN (SELECT MIN(fs.faculty_id) FROM faculty_subject fs WHERE fs.subject_id = sh.subject_code AND fs.section_id = sfr.section_id) ELSE sh.midterm_submitted_by END,
    sh.finals_submitted_by = CASE WHEN sh.finals_verification_status = 'submitted' AND sh.finals_submitted_by IS NULL
        THEN (SELECT MIN(fs.faculty_id) FROM faculty_subject fs WHERE fs.subject_id = sh.subject_code AND fs.section_id = sfr.section_id) ELSE sh.finals_submitted_by END;
