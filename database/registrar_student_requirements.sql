-- Extend the existing catalog; preserve Form 137 and all existing submissions.
-- No new tables, columns, status enum values, or student records are needed.
START TRANSACTION;
INSERT INTO requirement_types (name, applicable_student_type, is_required, created_by)
SELECT d.name,d.applicable,1,(SELECT id FROM users WHERE type=1 ORDER BY id LIMIT 1) FROM (
    SELECT 'FORM 138' name,'All Students' applicable
    UNION ALL SELECT 'FORM 137','All Students'
    UNION ALL SELECT 'PSA BIRTH CERTIFICATE','Regular Students'
    UNION ALL SELECT 'DIPLOMA','Regular Students'
    UNION ALL SELECT 'GOOD MORAL / BRGY. CLEARANCE','Regular Students'
    UNION ALL SELECT 'HONORABLE DISMISSAL','Transferees'
    UNION ALL SELECT 'OTR','Transferees'
) d WHERE NOT EXISTS (SELECT 1 FROM requirement_types rt WHERE UPPER(TRIM(rt.name))=d.name);

-- Confirmed existing Registrar account. Credentials and role are untouched.
UPDATE users SET firstname='Jezibel M.',lastname='Martinez'
WHERE id=65 AND type=1 AND TRIM(firstname) IN ('Jezibel Mendoza','Jezibel M.') AND lastname='Martinez';
COMMIT;
