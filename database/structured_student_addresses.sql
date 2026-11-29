-- Nullable codes retain legacy full-text addresses until explicitly edited.
ALTER TABLE student_list
 ADD COLUMN IF NOT EXISTS present_province_code varchar(10) NULL,
 ADD COLUMN IF NOT EXISTS present_municipality_code varchar(10) NULL,
 ADD COLUMN IF NOT EXISTS present_barangay_code varchar(10) NULL,
 ADD COLUMN IF NOT EXISTS permanent_province_code varchar(10) NULL,
 ADD COLUMN IF NOT EXISTS permanent_municipality_code varchar(10) NULL,
 ADD COLUMN IF NOT EXISTS permanent_barangay_code varchar(10) NULL;
