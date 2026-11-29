-- Reuse transferred credits; do not alter institutional grade storage.
ALTER TABLE credited_units
 ADD COLUMN IF NOT EXISTS credit_status ENUM('Pending','Credited','Not Credited') NOT NULL DEFAULT 'Pending',
 ADD COLUMN IF NOT EXISTS updated_by INT NULL,
 ADD COLUMN IF NOT EXISTS updated_at DATETIME NULL;
-- Existing rows require explicit evaluation before satisfying prerequisites.
