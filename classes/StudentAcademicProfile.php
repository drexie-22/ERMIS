<?php
require_once __DIR__.'/AcademicHistory.php';

/** Read-only snapshots shared by the two staff roles, screen and profile export. */
final class StudentAcademicProfile
{
    public const SEMESTERS = ['First Semester','Second Semester','Third Semester','Summer'];
    public const LEVELS = ['1st Year','2nd Year','3rd Year','4th Year'];

    public static function query(mysqli $db, string $sql, string $types, array $values): array
    {
        $stmt=$db->prepare($sql); $stmt->bind_param($types,...$values); $stmt->execute();
        $rows=$stmt->get_result()->fetch_all(MYSQLI_ASSOC); $stmt->close(); return $rows;
    }

    public static function status($value): string
    {
        return [0=>'New',1=>'Regular',2=>'Irregular',3=>'Returnee',4=>'Transferred-in',5=>'Failed',6=>'Transferred-out',7=>'Drop out',8=>'Graduated'][$value ?? -1] ?? 'Not recorded';
    }

    public static function students(mysqli $db, string $ay, string $semester='', string $course='', string $level=''): array
    {
        $ay=preg_replace('/\s+/', '', $ay);
        $identities=array_column($db->query('SELECT id,firstname,lastname,middlename,student_id,gender,dob,permanent_address,contact,email,fb_name,preferred_contact,father_name,father_number,mother_name,mother_number,guardian_name,guardian_number FROM student_list')->fetch_all(MYSQLI_ASSOC),null,'id');
        $requests=self::query($db,'SELECT student_id,semester,status FROM enrollment_requests WHERE '.AcademicHistory::ay('academic_year').'=? ORDER BY id DESC','s',[$ay]);
        $requestMap=[];
        foreach ($requests as $request) {
            $key=$request['student_id'].'|'.self::canonicalSemester($request['semester']);
            if (!isset($requestMap[$key])) $requestMap[$key]=$request['status'];
        }
        $entry=[];
        foreach (self::query($db,'SELECT student_id,semester FROM academic_history WHERE '.AcademicHistory::ay('school_year').'=? ORDER BY id','s',[$ay]) as $row) {
            $sem=self::canonicalSemester($row['semester']); $rank=array_search($sem,self::SEMESTERS,true);
            if ($rank!==false && (!isset($entry[$row['student_id']]) || $rank<$entry[$row['student_id']][0])) $entry[$row['student_id']]=[$rank,$sem];
        }
        $rows=[];
        foreach (AcademicHistory::students($db,$ay,$semester) as $snapshot) {
            if ($course!=='' && trim((string)$snapshot['course'])!==trim($course)) continue;
            if ($level!=='' && $snapshot['year']!==$level) continue;
            $row=array_merge($identities[$snapshot['id']] ?? [],$snapshot);
            $row['academic_year']=$ay; $row['semester']=self::canonicalSemester($snapshot['semester']);
            $row['academic_status']=self::status($snapshot['sl_status']);
            $row['entry_semester']=$entry[$row['id']][1] ?? 'Not recorded';
            $row['request_status']=$requestMap[$row['id'].'|'.$row['semester']] ?? 'Not recorded';
            $row['enrollment_status']=$snapshot['end_status']!==null
                ? ([0=>'Enrolled',1=>'Completed',2=>'Dropout',3=>'Failed',4=>'Transferred Out',5=>'Graduated'][(int)$snapshot['end_status']] ?? 'Not recorded')
                : ($row['request_status']==='Approved' ? 'Enrolled' : $row['request_status']);
            $rows[]=$row;
        }
        return $rows;
    }

    public static function canonicalSemester(string $value): string
    {
        return ['1st Semester'=>'First Semester','2nd Semester'=>'Second Semester','3rd Semester'=>'Third Semester'][trim($value)] ?? trim($value);
    }

    /** Keep the original two filters, with defaults derived from the selected batch. */
    public static function selection(mysqli $db, string $ay, string $course, string $scope): array
    {
        $key=preg_replace('/\s+/','',$ay).'|'.$course;
        $previous=$_SESSION['batch_view_filters'][$scope] ?? [];
        $semester=self::canonicalSemester((string)($_POST['dropdownValue'] ?? $_POST['semester'] ?? $_GET['semester'] ?? $previous['semester'] ?? 'First Semester'));
        if (!in_array($semester,['First Semester','Second Semester','Summer'],true)) $semester='First Semester';
        $rows=self::students($db,$ay,$semester,$course);
        $level=(string)($_POST['ddYearValue'] ?? $_POST['year_level'] ?? $_GET['year_level'] ?? (($previous['key'] ?? '')===$key ? ($previous['year_level'] ?? '') : ''));
        if (!in_array($level,self::LEVELS,true)) {
            $counts=array_fill_keys(self::LEVELS,0);
            foreach ($rows as $row) if (isset($counts[$row['year']])) $counts[$row['year']]++;
            arsort($counts); $level=(string)array_key_first($counts);
        }
        $_SESSION['batch_view_filters'][$scope]=['key'=>$key,'semester'=>$semester,'year_level'=>$level];
        return ['semester'=>$semester,'year_level'=>$level,'rows'=>array_values(array_filter($rows,static function($row)use($level){return $row['year']===$level;}))];
    }

    public static function history(mysqli $db, int $id, string $ay='', string $sem=''): array
    {
        $sql='SELECT * FROM academic_history WHERE student_id=?'; $types='i'; $params=[$id];
        if ($ay!=='') { $sql.=' AND '.AcademicHistory::ay('school_year').'=?'; $types.='s'; $params[]=preg_replace('/\s+/','',$ay); }
        if ($sem!=='') { $sql.=' AND '.AcademicHistory::semesterSql('semester').'=?'; $types.='s'; $params[]=$sem; }
        return self::query($db,$sql.' ORDER BY school_year,semester,id',$types,$params);
    }

    public static function subjects(mysqli $db, int $id, string $ay='', string $sem=''): array
    {
        $sql='SELECT sfr.id AS sfr_id,sfr.id AS delete_id,sfr.year_level AS pass_year,sfr.semester AS pass_sem,sfr.academic_year,sub.code,sub.title,sub.unit,
            (SELECT NULLIF(TRIM(g.final_grade_1),\'\') FROM subjects_history g
             WHERE g.student_id=sfr.student_id AND g.subject_code=sfr.subject_code
             AND '.AcademicHistory::ay('g.academic_year').'='.AcademicHistory::ay('sfr.academic_year').'
             AND '.AcademicHistory::semesterSql('g.semester').'='.AcademicHistory::semesterSql('sfr.semester')."
             AND g.final_approval_status='approved' ORDER BY g.id DESC LIMIT 1) AS grade
            FROM subject_for_report sfr JOIN subject_list sub ON sub.id=sfr.subject_code WHERE sfr.student_id=?";
        $types='i'; $params=[$id];
        if ($ay!=='') { $sql.=' AND '.AcademicHistory::ay('sfr.academic_year').'=?'; $types.='s'; $params[]=preg_replace('/\s+/','',$ay); }
        if ($sem!=='') { $sql.=' AND '.AcademicHistory::semesterSql('sfr.semester').'=?'; $types.='s'; $params[]=$sem; }
        return self::query($db,$sql.' ORDER BY sfr.academic_year,sfr.semester,sub.code,sfr.id',$types,$params);
    }

    public static function columns(): array
    {
        return ['LAST NAME','FRIST NAME','MIDDLE NAME','STUDENT NO.','SEX','ADDRESS','CONTACT NO.','GMAIL ACCOUNT','FB NAME','BIRTHDATE','PARENT/GUARDIAN','CONTACT NO.'];
    }

    public static function cells(array $row): array
    {
        $parent=[1=>'father',2=>'mother',3=>'guardian'][(int)($row['preferred_contact'] ?? 0)] ?? '';
        $birthDate=!empty($row['dob']) && strtotime($row['dob'])!==false ? date('F d, Y',strtotime($row['dob'])) : '';
        return [$row['lastname'],$row['firstname'],$row['middlename'],$row['student_id'],strtoupper(substr((string)$row['gender'],0,1)),$row['permanent_address'],$row['contact'],$row['email'],$row['fb_name'],$birthDate,$row[$parent.'_name'] ?? '',$row[$parent.'_number'] ?? ''];
    }
}
