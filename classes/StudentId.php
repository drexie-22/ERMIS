<?php
require_once __DIR__.'/EnrollmentWorkflow.php';

final class StudentId
{
    public static function acquire(mysqli $db, string $academicYear): string
    {
        if (!preg_match('/^(\d{4})-\d{4}$/', preg_replace('/\s+/', '', $academicYear), $match)) {
            throw new RuntimeException('Configure a valid academic year before creating a student.');
        }
        $lock = 'student_id_'.$match[1];
        $result = $db->query("SELECT GET_LOCK('{$lock}', 15) AS acquired")->fetch_assoc();
        if ((int)$result['acquired'] !== 1) throw new RuntimeException('Student ID assignment is busy. Please try again.');
        return $lock;
    }

    // Caller holds the same year lock through INSERT/UPDATE and transaction commit.
    public static function next(mysqli $db, string $academicYear): string
    {
        $prefix = EnrollmentWorkflow::formatStudentId($academicYear, 1);
        $prefix = substr($prefix, 0, 5);
        $safe = $db->real_escape_string($prefix);
        $row = $db->query("SELECT CAST(SUBSTRING(student_id, 6) AS UNSIGNED) AS sequence
            FROM student_list WHERE student_id REGEXP '^{$safe}[0-9]+$'
            ORDER BY sequence DESC LIMIT 1 FOR UPDATE")->fetch_assoc();
        $sequence = (int)($row['sequence'] ?? 0) + 1;
        do {
            $number = EnrollmentWorkflow::formatStudentId($academicYear, $sequence++);
            $safeNumber = $db->real_escape_string($number);
        } while ($db->query("SELECT id FROM student_list WHERE student_id='{$safeNumber}' LIMIT 1 FOR UPDATE")->num_rows);
        return $number;
    }

    public static function release(mysqli $db, string $lock): void
    {
        if ($lock !== '') $db->query("SELECT RELEASE_LOCK('".$db->real_escape_string($lock)."')");
    }
}
