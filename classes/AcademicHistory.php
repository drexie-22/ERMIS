<?php

/** Read-only period sources. Never substitute the current master standing. */
final class AcademicHistory
{
    public static function ay(string $column): string
    {
        return "REPLACE(REPLACE(REPLACE({$column}, ' ', ''), CHAR(10), ''), CHAR(13), '')";
    }

    public static function years(mysqli $db): array
    {
        $sql = 'SELECT school_year AS academic_year FROM acad_info
            UNION SELECT school_year FROM academic_history
            UNION SELECT academic_year FROM subject_for_report
            UNION SELECT academic_year FROM enrollment_requests
            UNION SELECT academic_year FROM student_progression';
        $years = [];
        foreach ($db->query($sql) as $row) {
            $ay = preg_replace('/\s+/', '', (string)$row['academic_year']);
            if ($ay !== '') $years[$ay] = $ay;
        }
        krsort($years, SORT_NATURAL);
        return $years;
    }

    public static function semesterSql(string $column): string
    {
        return "CASE TRIM({$column}) WHEN '1st Semester' THEN 'First Semester' WHEN '2nd Semester' THEN 'Second Semester' WHEN '3rd Semester' THEN 'Third Semester' ELSE TRIM({$column}) END";
    }

    public static function students(mysqli $db, string $academicYear, string $semester = ''): array
    {
        $ay = self::ay('ah.school_year');
        $ay2 = self::ay('ah2.school_year');
        // One row per identity/year; latest semester snapshot wins within that year.
        $order1 = "CASE ".self::semesterSql('ah.semester')." WHEN 'Summer' THEN 4 WHEN 'Third Semester' THEN 3 WHEN 'Second Semester' THEN 2 ELSE 1 END";
        $order2 = "CASE ".self::semesterSql('ah2.semester')." WHEN 'Summer' THEN 4 WHEN 'Third Semester' THEN 3 WHEN 'Second Semester' THEN 2 ELSE 1 END";
        $filter = $semester !== '' ? ' AND '.self::semesterSql('ah.semester').'=?' : '';
        $otherFilter = $semester !== '' ? ' AND '.self::semesterSql('ah2.semester').'='.self::semesterSql('ah.semester') : '';
        $sql = "SELECT st.id, st.student_id, CONCAT(st.lastname, ', ', st.firstname, ' ', COALESCE(st.middlename,'')) AS fullname,
                       ah.course, ah.year, ah.status AS sl_status, ah.status AS ah_status, ah.school_year AS academic_year,
                       ah.semester, ah.end_status, 'history' AS source
                FROM academic_history ah JOIN student_list st ON st.id=ah.student_id
                WHERE {$ay}=? {$filter} AND NOT EXISTS (SELECT 1 FROM academic_history ah2
                    WHERE ah2.student_id=ah.student_id AND {$ay2}={$ay} {$otherFilter}
                    AND ({$order2}>{$order1} OR ({$order2}={$order1} AND ah2.id>ah.id)))";
        $stmt = $db->prepare($sql);
        $academicYear = preg_replace('/\s+/', '', $academicYear);
        if ($semester !== '') $stmt->bind_param('ss', $academicYear, $semester);
        else $stmt->bind_param('s', $academicYear);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC); $stmt->close();
        // Enrollment snapshots cover approved workflows that predate academic_history writes.
        $sfrAy = self::ay('sfr.academic_year');
        $sql = "SELECT st.id, st.student_id, CONCAT(st.lastname, ', ', st.firstname, ' ', COALESCE(st.middlename,'')) AS fullname,
                       c.name AS course, sfr.year_level AS year, NULL AS sl_status, NULL AS ah_status, sfr.academic_year,
                       sfr.semester, NULL AS end_status, 'subjects' AS source
                FROM subject_for_report sfr JOIN student_list st ON st.id=sfr.student_id
                LEFT JOIN subject_list sub ON sub.id=sfr.subject_code LEFT JOIN course_list c ON c.id=sub.course_id
                WHERE {$sfrAy}=?".($semester !== '' ? ' AND '.self::semesterSql('sfr.semester').'=?' : '')."
                ORDER BY CASE ".self::semesterSql('sfr.semester')." WHEN 'Summer' THEN 4 WHEN 'Third Semester' THEN 3 WHEN 'Second Semester' THEN 2 ELSE 1 END DESC,sfr.id DESC";
        $stmt = $db->prepare($sql);
        if ($semester !== '') $stmt->bind_param('ss', $academicYear, $semester);
        else $stmt->bind_param('s', $academicYear);
        $stmt->execute();
        $known = array_column($rows, null, 'id');
        foreach ($stmt->get_result() as $row) if (!isset($known[$row['id']])) $known[$row['id']]=$row;
        $stmt->close(); $rows = array_values($known);
        usort($rows, function ($a, $b) { return strcasecmp($a['fullname'], $b['fullname']); });
        return $rows;
    }
}
