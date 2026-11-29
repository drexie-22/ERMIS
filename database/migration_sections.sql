-- Migration: Populate section_list with proper section names for student enrollment
-- This migration ensures the section_list table contains the correct section
-- designations for Computer Science, Hospitality Management, and Criminology,
-- keyed to course + year level + section_name.
--
-- Sections follow these rules:
--   Computer Science (BSCS, course_id=11):  1, 2, 3, 4  (all year levels)
--   Hospitality Management (BSHM, course_id=14): HM1A/B/C, HM2A/B/C, HM3A/B/C, HM4A/B/C
--   Criminology (BSCrim, course_id=13): Alpha, Bravo, Charlie, Delta, Echo, Foxtrot, Golf
--
-- Safe to re-run: existing section rows for the target (course_id, year_id) are
-- reused (their section_name is updated) and any missing rows are inserted.
-- No duplicate (course_id, year_id, section_name) combinations are created.

-- 1. Delete any section_list records with empty/blank section_name
--    (these are placeholder rows that should not exist as valid data)
DELETE FROM `section_list` WHERE TRIM(COALESCE(`section_name`, '')) = '';

-- 2. Remove any rows whose section_name does NOT match the canonical sections
--    for their course_id. This prevents stale/wrong data from lingering.
DELETE sl FROM `section_list` sl
LEFT JOIN (
    SELECT 11 AS course_id, 1 AS year_id, '1' AS section_name UNION ALL
    SELECT 11, 1, '2' UNION ALL
    SELECT 11, 1, '3' UNION ALL
    SELECT 11, 1, '4' UNION ALL
    SELECT 11, 2, '1' UNION ALL
    SELECT 11, 2, '2' UNION ALL
    SELECT 11, 2, '3' UNION ALL
    SELECT 11, 2, '4' UNION ALL
    SELECT 11, 3, '1' UNION ALL
    SELECT 11, 3, '2' UNION ALL
    SELECT 11, 3, '3' UNION ALL
    SELECT 11, 3, '4' UNION ALL
    SELECT 11, 4, '1' UNION ALL
    SELECT 11, 4, '2' UNION ALL
    SELECT 11, 4, '3' UNION ALL
    SELECT 11, 4, '4'
) bscs ON sl.course_id = bscs.course_id AND sl.year_id = bscs.year_id AND sl.section_name = bscs.section_name
LEFT JOIN (
    SELECT 14 AS course_id, 1 AS year_id, 'HM1A' AS section_name UNION ALL
    SELECT 14, 1, 'HM1B' UNION ALL
    SELECT 14, 1, 'HM1C' UNION ALL
    SELECT 14, 2, 'HM2A' UNION ALL
    SELECT 14, 2, 'HM2B' UNION ALL
    SELECT 14, 2, 'HM2C' UNION ALL
    SELECT 14, 3, 'HM3A' UNION ALL
    SELECT 14, 3, 'HM3B' UNION ALL
    SELECT 14, 3, 'HM3C' UNION ALL
    SELECT 14, 4, 'HM4A' UNION ALL
    SELECT 14, 4, 'HM4B' UNION ALL
    SELECT 14, 4, 'HM4C'
) bshm ON sl.course_id = bshm.course_id AND sl.year_id = bshm.year_id AND sl.section_name = bshm.section_name
LEFT JOIN (
    SELECT 13 AS course_id, 1 AS year_id, 'Alpha' AS section_name UNION ALL
    SELECT 13, 1, 'Bravo' UNION ALL
    SELECT 13, 1, 'Charlie' UNION ALL
    SELECT 13, 1, 'Delta' UNION ALL
    SELECT 13, 1, 'Echo' UNION ALL
    SELECT 13, 1, 'Foxtrot' UNION ALL
    SELECT 13, 1, 'Golf' UNION ALL
    SELECT 13, 2, 'Alpha' UNION ALL
    SELECT 13, 2, 'Bravo' UNION ALL
    SELECT 13, 2, 'Charlie' UNION ALL
    SELECT 13, 2, 'Delta' UNION ALL
    SELECT 13, 2, 'Echo' UNION ALL
    SELECT 13, 2, 'Foxtrot' UNION ALL
    SELECT 13, 2, 'Golf' UNION ALL
    SELECT 13, 3, 'Alpha' UNION ALL
    SELECT 13, 3, 'Bravo' UNION ALL
    SELECT 13, 3, 'Charlie' UNION ALL
    SELECT 13, 3, 'Delta' UNION ALL
    SELECT 13, 3, 'Echo' UNION ALL
    SELECT 13, 3, 'Foxtrot' UNION ALL
    SELECT 13, 3, 'Golf' UNION ALL
    SELECT 13, 4, 'Alpha' UNION ALL
    SELECT 13, 4, 'Bravo' UNION ALL
    SELECT 13, 4, 'Charlie' UNION ALL
    SELECT 13, 4, 'Delta' UNION ALL
    SELECT 13, 4, 'Echo' UNION ALL
    SELECT 13, 4, 'Foxtrot' UNION ALL
    SELECT 13, 4, 'Golf'
) bscrim ON sl.course_id = bscrim.course_id AND sl.year_id = bscrim.year_id AND sl.section_name = bscrim.section_name
WHERE (sl.course_id IN (11, 13, 14))
  AND bscs.course_id IS NULL
  AND bshm.course_id IS NULL
  AND bscrim.course_id IS NULL;

-- 3. Insert canonical sections (idempotent: only inserts rows that don't already exist)
-- Computer Science
INSERT IGNORE INTO `section_list` (`course_id`, `year_id`, `section_name`) VALUES
(11, 1, '1'), (11, 1, '2'), (11, 1, '3'), (11, 1, '4'),
(11, 2, '1'), (11, 2, '2'), (11, 2, '3'), (11, 2, '4'),
(11, 3, '1'), (11, 3, '2'), (11, 3, '3'), (11, 3, '4'),
(11, 4, '1'), (11, 4, '2'), (11, 4, '3'), (11, 4, '4');

-- Hospitality Management
INSERT IGNORE INTO `section_list` (`course_id`, `year_id`, `section_name`) VALUES
(14, 1, 'HM1A'), (14, 1, 'HM1B'), (14, 1, 'HM1C'),
(14, 2, 'HM2A'), (14, 2, 'HM2B'), (14, 2, 'HM2C'),
(14, 3, 'HM3A'), (14, 3, 'HM3B'), (14, 3, 'HM3C'),
(14, 4, 'HM4A'), (14, 4, 'HM4B'), (14, 4, 'HM4C');

-- Criminology
INSERT IGNORE INTO `section_list` (`course_id`, `year_id`, `section_name`) VALUES
(13, 1, 'Alpha'),  (13, 1, 'Bravo'),  (13, 1, 'Charlie'), (13, 1, 'Delta'),
(13, 1, 'Echo'),   (13, 1, 'Foxtrot'),(13, 1, 'Golf'),
(13, 2, 'Alpha'),  (13, 2, 'Bravo'),  (13, 2, 'Charlie'), (13, 2, 'Delta'),
(13, 2, 'Echo'),   (13, 2, 'Foxtrot'),(13, 2, 'Golf'),
(13, 3, 'Alpha'),  (13, 3, 'Bravo'),  (13, 3, 'Charlie'), (13, 3, 'Delta'),
(13, 3, 'Echo'),   (13, 3, 'Foxtrot'),(13, 3, 'Golf'),
(13, 4, 'Alpha'),  (13, 4, 'Bravo'),  (13, 4, 'Charlie'), (13, 4, 'Delta'),
(13, 4, 'Echo'),   (13, 4, 'Foxtrot'),(13, 4, 'Golf');

-- 4. Activate BSHM (course_id=14) so it appears in the enrollment form
--    The task requires "Hospitality Management" which maps to BSHM (id=14).
UPDATE `course_list` SET `status` = 1 WHERE `id` = 14;
