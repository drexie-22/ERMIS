<?php
/**
 * Read-only data helpers shared by the Registrar reports.
 *
 * Academic years are compared without whitespace because older records store
 * values such as "2025 - 2026", while newer workflows use "2025-2026".
 */

if (!function_exists('rmis_report_h')) {
    function rmis_report_h($value)
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('rmis_report_ay_sql')) {
    function rmis_report_ay_sql($column)
    {
        return "REPLACE(REPLACE(REPLACE({$column}, ' ', ''), CHAR(10), ''), CHAR(13), '')";
    }
}

if (!function_exists('rmis_report_query')) {
    function rmis_report_query($conn, $sql, $types = '', $params = array())
    {
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            error_log('Report query preparation failed: ' . $conn->error);
            return false;
        }

        if ($types !== '' && !empty($params)) {
            $bind = array($types);
            foreach ($params as $key => $value) {
                $bind[] = &$params[$key];
            }
            if (!call_user_func_array(array($stmt, 'bind_param'), $bind)) {
                error_log('Report query binding failed: ' . $stmt->error);
                $stmt->close();
                return false;
            }
        }

        if (!$stmt->execute()) {
            error_log('Report query execution failed: ' . $stmt->error);
            $stmt->close();
            return false;
        }

        $result = $stmt->get_result();
        if ($result === false) {
            error_log('Report result retrieval failed: ' . $stmt->error);
            $stmt->close();
            return false;
        }

        $rows = array();
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
        $stmt->close();
        return $rows;
    }
}

if (!function_exists('rmis_report_course')) {
    function rmis_report_course($conn, $courseId)
    {
        $rows = rmis_report_query(
            $conn,
            'SELECT id, name, description FROM course_list WHERE id = ? LIMIT 1',
            'i',
            array((int)$courseId)
        );
        return $rows && isset($rows[0]) ? $rows[0] : null;
    }
}

if (!function_exists('rmis_report_school')) {
    function rmis_report_school($conn)
    {
        $rows = rmis_report_query(
            $conn,
            'SELECT school_name, address, email_ad, telephone_number, cp_number FROM school_info LIMIT 1'
        );
        return $rows && isset($rows[0]) ? $rows[0] : array();
    }
}

if (!function_exists('rmis_report_signatories')) {
    function rmis_report_signatories($conn, $type)
    {
        return rmis_report_query(
            $conn,
            "SELECT UPPER(TRIM(CONCAT(firstname, ' ', IFNULL(CONCAT(UPPER(LEFT(middlename, 1)), '. '), ''), lastname))) AS whole_name
             FROM users
             WHERE type = ?
             ORDER BY id ASC",
            'i',
            array((int)$type)
        );
    }
}

if (!function_exists('rmis_report_sections')) {
    function rmis_report_sections($conn, $courseId)
    {
        return rmis_report_query(
            $conn,
            'SELECT id, TRIM(section_name) AS section_name FROM section_list WHERE course_id = ? ORDER BY year_id, section_name, id',
            'i',
            array((int)$courseId)
        );
    }
}

require_once __DIR__.'/../../classes/AcademicHistory.php';
function rmis_report_batch_years($conn, $reportId, $courseId, $courseName)
{
    // Every recorded year is selectable for the same permanent student identity.
    if ((int)$reportId === 3) {
        $rows = rmis_report_query($conn, 'SELECT DISTINCT '.AcademicHistory::ay('school_year').' AS academic_year FROM academic_history WHERE TRIM(course)=TRIM(?) UNION SELECT DISTINCT '.AcademicHistory::ay('sfr.academic_year').' FROM subject_for_report sfr JOIN subject_list sub ON sub.id=sfr.subject_code WHERE sub.course_id=?', 'si', [$courseName,(int)$courseId]);
        $years = [];
        foreach ($rows ?: [] as $row) {
            $year = preg_replace('/\s+/', '', (string)$row['academic_year']);
            if ($year !== '') $years[$year] = trim($row['academic_year']);
        }
        krsort($years, SORT_NATURAL);
        return $years;
    }
    return AcademicHistory::years($conn);
}
if (!function_exists('rmis_report_enrollment_rows')) {
    function rmis_report_enrollment_rows($conn, $courseId, $courseName, $academicYear, $semester, $yearLevel, $sectionId, $statusFilter = 'official')
    {
        $sectionId = 0; // Legacy signature; student reports no longer filter sections.
        $modernStatuses = array(
            'submitted' => 'Submitted',
            'under_review' => 'Under Review',
            'approved' => 'Approved',
            'rejected' => 'Rejected'
        );
        $legacyStatuses = array(
            'legacy_enrolled' => 0,
            'legacy_completed' => 1,
            'legacy_dropout' => 2,
            'legacy_failed' => 3,
            'legacy_transferred_out' => 4,
            'legacy_graduated' => 5
        );
        if ($statusFilter !== 'official' && $statusFilter !== 'all_submitted'
            && !isset($modernStatuses[$statusFilter]) && !isset($legacyStatuses[$statusFilter])) {
            $statusFilter = 'official';
        }

        $erAy = rmis_report_ay_sql('er.academic_year');
        $er2Ay = rmis_report_ay_sql('er2.academic_year');
        $sfrAy = rmis_report_ay_sql('sfr.academic_year');
        $ahAy = rmis_report_ay_sql('ah.school_year');
        $ah2Ay = rmis_report_ay_sql('ah2.school_year');

        $snapshot = "SELECT sfr.student_id, {$sfrAy} AS ay_normalized, sfr.semester,
                            MAX(NULLIF(TRIM(sfr.year_level), '')) AS year_level,
                            MAX(sfr.section_id) AS section_id,
                            MAX(sub.course_id) AS course_id
                     FROM subject_for_report sfr
                     LEFT JOIN subject_list sub ON sub.id = sfr.subject_code
                     GROUP BY sfr.student_id, {$sfrAy}, sfr.semester";

        $history = "SELECT ah.*
                    FROM academic_history ah
                    LEFT JOIN academic_history ah2
                      ON ah2.student_id = ah.student_id
                     AND {$ah2Ay} = {$ahAy}
                     AND ah2.semester = ah.semester
                     AND ah2.id > ah.id
                    WHERE ah2.id IS NULL";

        $modernStatusCondition = "er.status = 'Approved'";
        $modernDedupCondition = "er2.status = 'Approved'";
        if ($statusFilter === 'all_submitted') {
            $modernStatusCondition = "er.status IN ('Submitted', 'Under Review', 'Approved', 'Rejected')";
            $modernDedupCondition = "er2.status IN ('Submitted', 'Under Review', 'Approved', 'Rejected')";
        } elseif (isset($modernStatuses[$statusFilter])) {
            $safeStatus = $modernStatuses[$statusFilter];
            $modernStatusCondition = "er.status = '{$safeStatus}'";
            $modernDedupCondition = "er2.status = '{$safeStatus}'";
        }

        $modern = "SELECT er.student_id AS internal_id, st.student_id, st.lastname, st.firstname, st.middlename,
                            st.present_address, st.gender, NULL AS remarks,
                            COALESCE(NULLIF(TRIM(ah.course), ''), sc.name) AS course_name,
                            COALESCE(NULLIF(TRIM(ah.year), ''), snap.year_level) AS year_level,
                            snap.section_id AS section_id,
                            NULLIF(TRIM(sec.section_name), '') AS section_name,
                            er.academic_year, er.semester, er.status AS enrollment_status,
                            er.id AS source_id, 'request' AS source_kind
                     FROM enrollment_requests er
                     INNER JOIN student_list st ON st.id = er.student_id
                     LEFT JOIN ({$snapshot}) snap
                       ON snap.student_id = er.student_id
                      AND snap.ay_normalized = {$erAy}
                      AND snap.semester = er.semester
                     LEFT JOIN ({$history}) ah
                       ON ah.student_id = er.student_id
                      AND " . rmis_report_ay_sql('ah.school_year') . " = {$erAy}
                      AND ah.semester = er.semester
                     LEFT JOIN course_list sc ON sc.id = snap.course_id
                     LEFT JOIN course_list ahc ON ahc.name = ah.course
                     LEFT JOIN course_list stc ON stc.name = st.course
                     LEFT JOIN section_list sec ON sec.id = snap.section_id
                     WHERE {$modernStatusCondition}
                       AND {$erAy} = ?
                       AND er.semester = ?
                       AND COALESCE(ahc.id, snap.course_id) = ?
                       AND NOT EXISTS (
                           SELECT 1 FROM enrollment_requests er2
                           WHERE er2.student_id = er.student_id
                             AND {$modernDedupCondition}
                             AND {$er2Ay} = {$erAy}
                             AND er2.semester = er.semester
                             AND er2.id > er.id
                       )";

        $legacy = "SELECT ah.student_id AS internal_id, st.student_id, st.lastname, st.firstname, st.middlename,
                          st.present_address, st.gender, NULL AS remarks,
                          COALESCE(NULLIF(TRIM(ah.course), ''), sc.name) AS course_name,
                          COALESCE(NULLIF(TRIM(ah.year), ''), snap.year_level) AS year_level,
                          snap.section_id AS section_id,
                          NULLIF(TRIM(sec.section_name), '') AS section_name,
                          ah.school_year AS academic_year, ah.semester,
                          CASE ah.end_status
                              WHEN 0 THEN 'Enrolled'
                              WHEN 1 THEN 'Completed'
                              WHEN 2 THEN 'Dropout'
                              WHEN 3 THEN 'Failed'
                              WHEN 4 THEN 'Transferred Out'
                              WHEN 5 THEN 'Graduated'
                              ELSE 'Enrolled'
                          END AS enrollment_status,
                          ah.id AS source_id, 'history' AS source_kind
                   FROM ({$history}) ah
                   INNER JOIN student_list st ON st.id = ah.student_id
                   LEFT JOIN ({$snapshot}) snap
                     ON snap.student_id = ah.student_id
                    AND snap.ay_normalized = " . rmis_report_ay_sql('ah.school_year') . "
                    AND snap.semester = ah.semester
                   LEFT JOIN course_list sc ON sc.id = snap.course_id
                   LEFT JOIN course_list ahc ON ahc.name = ah.course
                   LEFT JOIN course_list stc ON stc.name = st.course
                   LEFT JOIN section_list sec ON sec.id = snap.section_id
                   WHERE " . rmis_report_ay_sql('ah.school_year') . " = ?
                     AND ah.semester = ?
                     AND COALESCE(ahc.id, snap.course_id) = ?
                     AND NOT EXISTS (
                         SELECT 1 FROM enrollment_requests er
                         WHERE er.student_id = ah.student_id
                           AND er.status = 'Approved'
                           AND {$erAy} = " . rmis_report_ay_sql('ah.school_year') . "
                           AND er.semester = ah.semester
                     )";

        if (isset($legacyStatuses[$statusFilter])) {
            $legacy .= ' AND ah.end_status = ' . (int)$legacyStatuses[$statusFilter];
            $sourceSql = "({$legacy})";
            $types = 'ssissii';
            $params = array($academicYear, $semester, $courseId, $yearLevel, $yearLevel, $sectionId, $sectionId);
        } elseif ($statusFilter === 'official') {
            // Imported enrollment ledgers can exist without requests/history.
            $snapshotOnly = "SELECT snap.student_id AS internal_id, st.student_id, st.lastname, st.firstname, st.middlename,
                st.present_address, st.gender, NULL AS remarks, sc.name AS course_name, snap.year_level,
                snap.section_id, NULLIF(TRIM(sec.section_name), '') AS section_name,
                snap.ay_normalized AS academic_year, snap.semester, 'Recorded' AS enrollment_status,
                NULL AS source_id, 'snapshot' AS source_kind
                FROM ({$snapshot}) snap JOIN student_list st ON st.id=snap.student_id
                LEFT JOIN course_list sc ON sc.id=snap.course_id
                LEFT JOIN section_list sec ON sec.id=snap.section_id
                WHERE snap.ay_normalized=? AND snap.semester=? AND snap.course_id=?
                AND NOT EXISTS (SELECT 1 FROM academic_history ah WHERE ah.student_id=snap.student_id
                    AND {$ahAy}=snap.ay_normalized AND ah.semester=snap.semester)
                AND NOT EXISTS (SELECT 1 FROM enrollment_requests er WHERE er.student_id=snap.student_id
                    AND {$erAy}=snap.ay_normalized AND er.semester=snap.semester AND er.status='Approved')";
            $sourceSql = "(({$modern}) UNION ALL ({$legacy}) UNION ALL ({$snapshotOnly}))";
            $types = 'ssissississii';
            $params = array($academicYear, $semester, $courseId, $academicYear, $semester, $courseId, $academicYear, $semester, $courseId, $yearLevel, $yearLevel, $sectionId, $sectionId);
        } else {
            $sourceSql = "({$modern})";
            $types = 'ssissii';
            $params = array($academicYear, $semester, $courseId, $yearLevel, $yearLevel, $sectionId, $sectionId);
        }

        $sql = "SELECT * FROM {$sourceSql} report_rows
                WHERE (? = '' OR year_level = ?)
                  AND (? = 0 OR section_id = ?)
                ORDER BY lastname, firstname, middlename, internal_id";

        return rmis_report_query($conn, $sql, $types, $params);
    }
}

if (!function_exists('rmis_report_progression_rows')) {
    function rmis_report_progression_rows($conn, $courseId, $courseName, $academicYear, $semester, $yearLevel)
    {
        $spAy = rmis_report_ay_sql('sp.academic_year');
        $sp2Ay = rmis_report_ay_sql('sp2.academic_year');
        $shAy = rmis_report_ay_sql('sh.academic_year');
        $sql = "SELECT sp.student_id AS internal_id, st.student_id,
                       COALESCE(st.lastname, 'Student record') AS lastname,
                       COALESCE(st.firstname, CONCAT('#', sp.student_id)) AS firstname, st.middlename,
                       st.present_address, st.gender, st.remarks,
                       sp.course AS course_name, sp.from_year_level, sp.to_year_level,
                       sp.academic_year, sp.semester, sp.eligibility, sp.processed,
                       sp.date_processed, sp.id AS source_id, grades.gwa
                FROM student_progression sp
                LEFT JOIN student_list st ON st.id = sp.student_id
                LEFT JOIN (
                    SELECT sh.student_id,
                           SUM(CAST(sh.final_grade_1 AS DECIMAL(10, 4)) * sub.unit) / SUM(sub.unit) AS gwa
                    FROM subjects_history sh
                    INNER JOIN subject_list sub ON sub.id = CAST(sh.subject_code AS UNSIGNED)
                    WHERE sh.final_approval_status = 'approved'
                      AND {$shAy} = ?
                      AND sh.semester = ?
                      AND sub.course_id = ?
                      AND sub.unit > 0
                      AND TRIM(sh.final_grade_1) REGEXP '^[0-9]+([.][0-9]+)?$'
                      AND CAST(TRIM(sh.final_grade_1) AS DECIMAL(10, 4)) > 0
                    GROUP BY sh.student_id
                ) grades ON grades.student_id = sp.student_id
                WHERE {$spAy} = ?
                  AND sp.semester = ?
                  AND sp.course = ?
                  AND (? = '' OR sp.from_year_level = ?)
                  AND NOT EXISTS (
                      SELECT 1 FROM student_progression sp2
                      WHERE sp2.student_id = sp.student_id
                        AND {$sp2Ay} = {$spAy}
                        AND sp2.semester = sp.semester
                        AND sp2.course = sp.course
                        AND sp2.id > sp.id
                  )
                ORDER BY st.lastname, st.firstname, st.middlename, sp.student_id";

        return rmis_report_query(
            $conn,
            $sql,
            'ssisssss',
            array($academicYear, $semester, $courseId, $academicYear, $semester, $courseName, $yearLevel, $yearLevel)
        );
    }
}

function rmis_report_promotion_rows($conn, $courseId, $courseName, $academicYear, $semester, $yearLevel)
{
    $rows = rmis_report_enrollment_rows($conn, $courseId, $courseName, $academicYear, $semester, '', 0);
    if ($rows === false) return false;
    $progression = rmis_report_progression_rows($conn, $courseId, $courseName, $academicYear, $semester, '');
    if ($progression === false) return false;
    $outcomes = array_column($progression, null, 'internal_id');
    foreach ($rows as &$row) {
        $outcome = $outcomes[$row['internal_id']] ?? [];
        $row['from_year_level'] = $row['year_level'];
        $row['to_year_level'] = $outcome['to_year_level'] ?? null;
        $row['eligibility'] = $outcome['eligibility'] ?? '';
        $row['processed'] = $outcome['processed'] ?? 0;
        $row['gwa'] = $outcome['gwa'] ?? null;
    }
    unset($row);
    // Progression-only records have a period snapshot in their own right.
    $periodSnapshots = rmis_report_query($conn, 'SELECT student_id FROM academic_history WHERE '.rmis_report_ay_sql('school_year').'=? AND semester=?
        UNION SELECT student_id FROM subject_for_report WHERE '.rmis_report_ay_sql('academic_year').'=? AND semester=?', 'ssss', [$academicYear,$semester,$academicYear,$semester]);
    if ($periodSnapshots === false) return false;
    $known = array_column($periodSnapshots, null, 'student_id');
    foreach ($progression as $row) {
        if (isset($known[$row['internal_id']])) continue;
        $row['from_year_level'] = (int)$row['processed'] === 1 ? $row['to_year_level'] : $row['from_year_level'];
        $rows[] = $row;
    }
    if ($yearLevel !== '') $rows = array_values(array_filter($rows, function ($row) use ($yearLevel) { return $row['from_year_level'] === $yearLevel; }));
    usort($rows, function ($a, $b) { return strcasecmp($a['lastname'].' '.$a['firstname'], $b['lastname'].' '.$b['firstname']); });
    return $rows;
}
/* Returns the personnel assigned to the selected reporting period.  The
 * assignment designations (and stored avatar/signature asset, when present)
 * remain the source of truth instead of being embedded in report templates. */
if (!function_exists('rmis_report_assigned_signatories')) {
    function rmis_report_assigned_signatories($conn, $academicYear, $semester, $reportKind)
    {
        $ay = preg_replace('/\s+/', '', (string)$academicYear);
        $assignmentSql = "SELECT a.enrollment_coordinator_designation, a.records_staff_designation,
                                  ec.firstname AS ec_firstname, ec.middlename AS ec_middlename, ec.lastname AS ec_lastname, ec.avatar AS ec_signature,
                                  rs.firstname AS rs_firstname, rs.middlename AS rs_middlename, rs.lastname AS rs_lastname, rs.avatar AS rs_signature
                           FROM academic_year_personnel a
                           LEFT JOIN employee_list ec ON ec.id = a.enrollment_coordinator_id
                           LEFT JOIN employee_list rs ON rs.id = a.records_staff_id
                           WHERE " . rmis_report_ay_sql('a.academic_year') . " = ? AND a.semester = ?
                           ORDER BY a.id DESC LIMIT 1";
        $assignment = rmis_report_query($conn, $assignmentSql, 'ss', array($ay, $semester));
        $assignment = is_array($assignment) && isset($assignment[0]) ? $assignment[0] : array();
        $formatName = function ($first, $middle, $last) {
            return trim($first . ' ' . ($middle !== '' ? strtoupper(substr($middle, 0, 1)) . '. ' : '') . $last);
        };
        $preparedKey = $reportKind === 'enrollment' ? 'ec' : 'rs';
        $preparedPosition = $reportKind === 'enrollment'
            ? ($assignment['enrollment_coordinator_designation'] ?? '')
            : ($assignment['records_staff_designation'] ?? '');
        $preparedName = !empty($assignment[$preparedKey . '_lastname'])
            ? $formatName($assignment[$preparedKey . '_firstname'], (string)$assignment[$preparedKey . '_middlename'], $assignment[$preparedKey . '_lastname'])
            : '';
        $preparedSignature = $assignment[$preparedKey . '_signature'] ?? '';

        $registrar = rmis_report_signatories($conn, 1);

        $userAssets = rmis_report_query(
            $conn,
            "SELECT type, UPPER(TRIM(CONCAT(firstname, ' ', IFNULL(CONCAT(UPPER(LEFT(middlename, 1)), '. '), ''), lastname))) AS whole_name, avatar
             FROM users WHERE type = 1 ORDER BY id ASC"
        );
        $registrarAsset = array('name' => '', 'signature' => '');
        if (is_array($userAssets)) {
            foreach ($userAssets as $userAsset) {
                if ((int)$userAsset['type'] === 1 && $registrarAsset['name'] === '') {
                    $registrarAsset = array('name' => $userAsset['whole_name'], 'signature' => $userAsset['avatar']);
                }
            }
        }
        $fallbackPrepared = rmis_report_signatories($conn, $reportKind === 'enrollment' ? 2 : 3);
        if ($preparedName === '' && !empty($fallbackPrepared[0]['whole_name'])) {
            $preparedName = $fallbackPrepared[0]['whole_name'];
        }
        return array(
            'prepared' => array('name' => $preparedName, 'position' => $preparedPosition, 'signature' => $preparedSignature),
            'checked' => array('name' => $registrarAsset['name'] !== '' ? $registrarAsset['name'] : ($registrar[0]['whole_name'] ?? ''), 'position' => 'College Registrar', 'signature' => $registrarAsset['signature'])
        );
    }
}

/*
 * Builds the subject columns used by the official landscape registers.  The
 * report snapshot is preferred because it is the enrollment-time subject
 * list; approved subject history supplies the final grade for promotion.
 */
if (!function_exists('rmis_report_subject_matrix')) {
    function rmis_report_subject_matrix($conn, array $rows, $academicYear, $semester, $includeGrades)
    {
        $studentIds = array();
        foreach ($rows as $row) {
            if (!empty($row['internal_id'])) {
                $studentIds[] = (int)$row['internal_id'];
            }
        }
        $studentIds = array_values(array_unique(array_filter($studentIds)));
        if (empty($studentIds)) {
            return array('subjects' => array(), 'by_student' => array(), 'remarks' => array());
        }

        $idList = implode(',', $studentIds);
        $sfrAy = rmis_report_ay_sql('sfr.academic_year');
        $shAy = rmis_report_ay_sql('sh.academic_year');
        $sql = "SELECT sfr.student_id, sfr.subject_code, COALESCE(NULLIF(TRIM(sl.code), ''), NULLIF(TRIM(sl.title), ''), CONCAT('Subject ', sfr.subject_code)) AS subject,
                       sl.unit, CASE WHEN sh.final_approval_status = 'approved' THEN NULLIF(TRIM(sh.final_grade_1), '') ELSE NULL END AS grade,
                       NULLIF(TRIM(sh.remarks), '') AS subject_remarks
                FROM subject_for_report sfr
                LEFT JOIN subject_list sl ON sl.id = sfr.subject_code
                LEFT JOIN subjects_history sh ON sh.student_id = sfr.student_id
                    AND CAST(sh.subject_code AS UNSIGNED) = sfr.subject_code
                    AND {$shAy} = {$sfrAy} AND sh.semester = sfr.semester
                WHERE sfr.student_id IN ({$idList}) AND {$sfrAy} = ? AND sfr.semester = ?
                ORDER BY sfr.student_id, sl.year_level, sl.semester, sl.code, sfr.id";
        $records = rmis_report_query($conn, $sql, 'ss', array($academicYear, $semester));
        if ($records === false) {
            return array('subjects' => array(), 'by_student' => array(), 'remarks' => array());
        }

        // Older records can have grades without a subject_for_report snapshot.
        $seen = array();
        foreach ($records as $record) {
            $seen[(int)$record['student_id'] . ':' . (int)$record['subject_code']] = true;
        }
        $fallbackSql = "SELECT sh.student_id, CAST(sh.subject_code AS UNSIGNED) AS subject_code,
                               COALESCE(NULLIF(TRIM(sl.code), ''), NULLIF(TRIM(sl.title), ''), CONCAT('Subject ', sh.subject_code)) AS subject,
                               sl.unit, CASE WHEN sh.final_approval_status = 'approved' THEN NULLIF(TRIM(sh.final_grade_1), '') ELSE NULL END AS grade,
                               NULLIF(TRIM(sh.remarks), '') AS subject_remarks
                        FROM subjects_history sh
                        LEFT JOIN subject_list sl ON sl.id = CAST(sh.subject_code AS UNSIGNED)
                        WHERE sh.student_id IN ({$idList}) AND {$shAy} = ? AND sh.semester = ?
                        ORDER BY sh.student_id, sl.year_level, sl.semester, sl.code, sh.id";
        $fallback = rmis_report_query($conn, $fallbackSql, 'ss', array($academicYear, $semester));
        if (is_array($fallback)) {
            foreach ($fallback as $record) {
                $key = (int)$record['student_id'] . ':' . (int)$record['subject_code'];
                if (!isset($seen[$key])) {
                    $records[] = $record;
                }
            }
        }

        $byStudent = array();
        $remarks = array();
        $maximum = 0;
        foreach ($records as $record) {
            $studentId = (int)$record['student_id'];
            if (!isset($byStudent[$studentId])) {
                $byStudent[$studentId] = array();
            }
            $byStudent[$studentId][] = array(
                'subject' => $record['subject'],
                'units' => $record['unit'] !== null && $record['unit'] !== '' ? $record['unit'] : '',
                'grade' => $includeGrades && $record['grade'] !== null ? $record['grade'] : ''
            );
            if (!isset($remarks[$studentId]) && !empty($record['subject_remarks'])) {
                $remarks[$studentId] = $record['subject_remarks'];
            }
            $maximum = max($maximum, count($byStudent[$studentId]));
        }
        return array('subjects' => ($maximum > 0 ? range(1, $maximum) : array()), 'by_student' => $byStudent, 'remarks' => $remarks);
    }
}

if (!function_exists('rmis_report_promotion_status')) {
    function rmis_report_promotion_status($eligibility, $processed)
    {
        if ($eligibility === 'eligible' && (int)$processed === 1) {
            return 'Promoted';
        }
        $labels = array(
            'eligible' => 'Eligible',
            'not_eligible' => 'Cannot Progress',
            'already_processed' => 'Already Processed',
            'excluded' => 'Excluded',
            'final_year' => 'Final Year'
        );
        return isset($labels[$eligibility]) ? $labels[$eligibility] : ucwords(str_replace('_', ' ', $eligibility));
    }
}
