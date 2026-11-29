<?php
require_once __DIR__.'/AcademicHistory.php';
require_once __DIR__.'/PrerequisiteService.php';

final class StudentSubjectContext
{
    public static function semester(string $value): string
    {
        $aliases=['1st Semester'=>'First Semester','2nd Semester'=>'Second Semester','3rd Semester'=>'Third Semester'];
        return $aliases[trim($value)] ?? trim($value);
    }

    public static function semesterSql(string $column): string
    {
        return "CASE TRIM({$column}) WHEN '1st Semester' THEN 'First Semester' WHEN '2nd Semester' THEN 'Second Semester' WHEN '3rd Semester' THEN 'Third Semester' ELSE TRIM({$column}) END";
    }

    private static function rows(mysqli $db,string $sql,string $types,array $values): array
    {
        $stmt=$db->prepare($sql); $stmt->bind_param($types,...$values); $stmt->execute();
        $rows=$stmt->get_result()->fetch_all(MYSQLI_ASSOC); $stmt->close(); return $rows;
    }

    public static function resolve(mysqli $db,int $studentId,string $year='',string $semester=''): array
    {
        $student=self::rows($db,'SELECT * FROM student_list WHERE id=? AND delete_flag=0','i',[$studentId])[0] ?? null;
        if (!$student) throw new RuntimeException('Student record was not found.');
        $current=$db->query('SELECT school_year,semester FROM acad_info ORDER BY id DESC LIMIT 1')->fetch_assoc() ?: [];
        $year=preg_replace('/\s+/', '', $year !== '' ? $year : (string)($current['school_year'] ?? ''));
        $semester=self::semester($semester !== '' ? $semester : (string)($current['semester'] ?? ''));
        if ($year==='' || !in_array($semester,['First Semester','Second Semester','Third Semester','Summer'],true)) throw new RuntimeException('Select a valid academic year and semester.');
        $ay=AcademicHistory::ay('school_year'); $sem=self::semesterSql('semester');
        $history=self::rows($db,"SELECT * FROM academic_history WHERE student_id=? AND {$ay}=? ORDER BY ({$sem}=?) DESC,id DESC LIMIT 1",'iss',[$studentId,$year,$semester])[0] ?? null;
        $source='history'; $exactSnapshot=false;
        if ($history) {
            $course=$history['course']; $level=$history['year']; $standing=$history['status'];
        } else {
            $snapshot=self::rows($db,'SELECT c.name AS course,sfr.year_level AS year,sfr.semester FROM subject_for_report sfr
                JOIN subject_list sub ON sub.id=sfr.subject_code JOIN course_list c ON c.id=sub.course_id
                WHERE sfr.student_id=? AND '.AcademicHistory::ay('sfr.academic_year').'=?
                ORDER BY ('.self::semesterSql('sfr.semester').'=?) DESC,sfr.id DESC LIMIT 1','iss',[$studentId,$year,$semester])[0] ?? null;
            if ($snapshot) { $course=$snapshot['course']; $level=$snapshot['year']; $standing=null; $source='snapshot'; $exactSnapshot=self::semester($snapshot['semester'])===$semester; }
            elseif ($year===preg_replace('/\s+/', '', (string)($current['school_year'] ?? ''))) {
                $course=$student['course']; $level=$student['year']; $standing=$student['status']; $source='current';
            } else throw new RuntimeException('No academic snapshot exists for this student in the selected academic year.');
        }
        $curriculum=self::rows($db,'SELECT id FROM course_list WHERE TRIM(name)=TRIM(?) ORDER BY status DESC,id LIMIT 1','s',[$course])[0] ?? null;
        if (!$curriculum || trim((string)$level)==='') throw new RuntimeException('The selected academic curriculum could not be verified.');
        $requests=self::rows($db,'SELECT status,id FROM enrollment_requests WHERE student_id=? AND '.AcademicHistory::ay('academic_year').'=? AND '.self::semesterSql('semester')."=? ORDER BY (status='Approved') DESC,id DESC LIMIT 1",'iss',[$studentId,$year,$semester]);
        $exactHistory=$history && self::semester($history['semester'])===$semester;
        $writeError='';
        if ($exactHistory && (int)$history['end_status']!==0) $writeError='This academic period is completed or closed. Its subject records cannot be changed.';
        elseif ($requests && $requests[0]['status']!=='Approved') $writeError='Enrollment must be approved before subjects can be assigned for this period.';
        elseif (!$requests && !$exactHistory && !$exactSnapshot) $writeError='An approved enrollment or existing academic record is required for this period.';
        return ['student_id'=>$studentId,'academic_year'=>$year,'semester'=>$semester,'course'=>$course,
            'course_id'=>(int)$curriculum['id'],'year_level'=>$level,'student_status'=>$standing,
            'enrollment_request_id'=>$requests[0]['id'] ?? 0,'source'=>$source,'historical_context'=>true,'write_error'=>$writeError];
    }

    public static function available(mysqli $db,array $context): array
    {
        $ay=AcademicHistory::ay('academic_year'); $sem=self::semesterSql('semester');
        return self::rows($db,'SELECT sub.* FROM subject_list sub WHERE sub.course_id=? AND TRIM(sub.year_level)=TRIM(?)
            AND '.self::semesterSql('sub.semester').'= ? AND sub.status=1
            AND NOT EXISTS (SELECT 1 FROM subject_for_report WHERE student_id=? AND subject_code=sub.id AND '.$ay.'=? AND '.$sem.'=?)
            AND NOT EXISTS (SELECT 1 FROM subjects_history WHERE student_id=? AND CAST(subject_code AS UNSIGNED)=sub.id AND '.$ay.'=? AND '.$sem.'=?)
            ORDER BY sub.code,sub.id','issississ',[$context['course_id'],$context['year_level'],$context['semester'],
                $context['student_id'],$context['academic_year'],$context['semester'],$context['student_id'],$context['academic_year'],$context['semester']]);
    }
}
