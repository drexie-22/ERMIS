-- Migration: Update section naming to new standardized format
-- This migration updates existing section names to the new format:
--   BSCS: BSCS-1, BSCS-2, BSCS-3, BSCS-4
--   BSHM: HM1-A, HM1-B, HM1-C, HM2-A, etc.
--   Criminology: BSCRIM-1-ALPHA, BSCRIM-1-BRAVO, etc.
--
-- Safe to re-run: Uses UPDATE statements that only affect non-standard names

-- =====================================================
-- 1. Update BSCS sections
-- Current: '1', '2', '3', '4'
-- Target: 'BSCS-1', 'BSCS-2', 'BSCS-3', 'BSCS-4'
-- =====================================================
UPDATE section_list sl
JOIN course_list cl ON sl.course_id = cl.id
JOIN year_level yl ON sl.year_id = yl.id
SET sl.section_name = CONCAT('BSCS-', yl.year)
WHERE cl.description LIKE '%Computer Science%'
  AND sl.section_name IN ('1', '2', '3', '4');

-- =====================================================
-- 2. Update BSHM sections (with hyphen normalization)
-- Current: 'HM1A', 'HM1B', 'HM1C', 'HM2A', etc.
-- Target: 'HM1-A', 'HM1-B', 'HM1-C', 'HM2-A', etc.
-- Also normalizes: 'HM1A' → 'HM1-A' (old format without hyphen)
-- =====================================================

-- First, update sections without hyphen (HM1A → HM1-A)
UPDATE section_list sl
JOIN course_list cl ON sl.course_id = cl.id
JOIN year_level yl ON sl.year_id = yl.id
SET sl.section_name = CONCAT('HM', yl.year, '-', RIGHT(sl.section_name, 1))
WHERE cl.description LIKE '%Hospitality%'
  AND sl.section_name REGEXP '^HM[1-4][A-C]$';

-- Then, ensure all BSHM sections follow the pattern HM{year}-{letter}
-- This handles any edge cases
UPDATE section_list sl
JOIN course_list cl ON sl.course_id = cl.id
JOIN year_level yl ON sl.year_id = yl.id
SET sl.section_name = CONCAT('HM', yl.year, '-', SUBSTRING(sl.section_name, -1))
WHERE cl.description LIKE '%Hospitality%'
  AND sl.section_name NOT LIKE HM%
  AND sl.section_name REGEXP '^[A-C]$';

-- =====================================================
-- 3. Update Criminology sections
-- Current: 'Alpha', 'Bravo', 'Charlie', 'Delta', 'Echo', 'Foxtrot', 'Golf'
-- Target: 'BSCRIM-1-ALPHA', 'BSCRIM-1-BRAVO', etc.
-- =====================================================
UPDATE section_list sl
JOIN course_list cl ON sl.course_id = cl.id
JOIN year_level yl ON sl.year_id = yl.id
SET sl.section_name = CONCAT('BSCRIM-', yl.year, '-', UPPER(sl.section_name))
WHERE cl.description LIKE '%Criminology%'
  AND sl.section_name IN ('Alpha', 'Bravo', 'Charlie', 'Delta', 'Echo', 'Foxtrot', 'Golf');

-- =====================================================
-- 4. Handle any existing sections that already have the new format
-- (ensures idempotency - running multiple times is safe)
-- =====================================================

-- BSCS sections already in format BSCS-{year} - no update needed
-- BSHM sections already in format HM{year}-{letter} - no update needed
-- Criminology sections already in format BSCRIM-{year}-{SECTION} - no update needed

-- =====================================================
-- 5. Verify the migration
-- =====================================================
-- Uncomment to see results:
-- SELECT sl.id, cl.description, yl.year, sl.section_name
-- FROM section_list sl
-- JOIN course_list cl ON sl.course_id = cl.id
-- JOIN year_level yl ON sl.year_id = yl.id
-- WHERE cl.description LIKE '%Computer Science%'
--    OR cl.description LIKE '%Hospitality%'
--    OR cl.description LIKE '%Criminology%'
-- ORDER BY cl.description, yl.year, sl.section_name;
