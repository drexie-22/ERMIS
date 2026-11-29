<?php
if (PHP_SAPI!=='cli') { http_response_code(403); exit; }
$_SERVER['HTTP_HOST']='localhost'; $_SERVER['REQUEST_METHOD']='GET';
require __DIR__.'/../config.php';
require_once __DIR__.'/../classes/StudentAcademicProfile.php';
require_once __DIR__.'/../admin/report/report_data.php';
set_error_handler(function($severity,$message,$file,$line) { if (error_reporting() & $severity) throw new ErrorException($message,0,$severity,$file,$line); return false; });
$checks=0; $check=function($ok,$label)use(&$checks){if(!$ok)throw new RuntimeException($label);$checks++;};
$hash=function()use($conn){$hash=[];foreach(['student_list','academic_history','subject_for_report','subjects_history','enrollment_requests','student_progression'] as $table)$hash[$table]=hash('sha256',json_encode($conn->query("SELECT * FROM `$table` ORDER BY id")->fetch_all(MYSQLI_ASSOC)));return $hash;};
$before=$hash();
$summary=[];
foreach (['2024-2025','2025-2026'] as $ay) {
    $rows=StudentAcademicProfile::students($conn,$ay);
    $changed=0; $missing=0; $gradeCount=0;
    foreach($rows as $row) {
        $master=$conn->query('SELECT course,year,status FROM student_list WHERE id='.(int)$row['id'])->fetch_assoc();
        if ($master['course']!==$row['course'] || $master['year']!==$row['year'] || $master['status']!==$row['sl_status']) $changed++;
        if ($row['sl_status']===null) $missing++;
        foreach(StudentAcademicProfile::subjects($conn,(int)$row['id'],$ay) as $subject) {
            $check(preg_replace('/\s+/','',$subject['academic_year'])===$ay,'Existing subjects are year scoped');
            if ($subject['grade']!==null) $gradeCount++;
        }
    }
    $summary[$ay]=['students'=>count($rows),'historical_standing_differs_from_master'=>$changed,'missing_historical_status'=>$missing,'approved_grades'=> $gradeCount];
}
$juan=$conn->query("SELECT id,student_id,firstname,lastname FROM student_list WHERE student_id='2024-00001'")->fetch_all(MYSQLI_ASSOC);
$sample=[];
foreach (['2024-2025','2025-2026'] as $ay) {
    foreach (StudentAcademicProfile::students($conn,$ay,'First Semester') as $row) {
        if ($row['student_id']==='2024-00001') $sample[$ay]=array_intersect_key($row,array_flip(['student_id','course','year','academic_status','enrollment_status','semester']));
    }
}
$check($hash()===$before,'Existing dataset is unchanged by retrieval');
// Shadow live tables with connection-local fixtures; permanent records remain untouched.
foreach(['student_list','academic_history','enrollment_requests','subject_for_report','subjects_history','subject_list','course_list','acad_info','student_progression'] as $table) {
    $ddl=$conn->query("SHOW CREATE TABLE `$table`")->fetch_assoc()['Create Table'];
    $ddl=preg_replace('/^\s*CONSTRAINT[^\n]+\n/m','',$ddl); $ddl=str_replace(",\n)","\n)",$ddl);
    $conn->query(str_replace('CREATE TABLE','CREATE TEMPORARY TABLE',$ddl));
}
$conn->query("INSERT INTO course_list(id,name,description) VALUES(1,'BSCS','Computer Science'),(2,'BSIT','Information Technology')");
$conn->query("INSERT INTO acad_info(school_year,semester) VALUES('2026-2027','First Semester')");
$conn->query("INSERT INTO student_list(id,student_id,firstname,lastname,course,year,status,gender,dob) VALUES(1,'2024-00001','Juan','Dela Cruz','BSIT','3rd Year',2,'Male','2000-01-01'),(2,'2024-00002','Legacy','Student','BSIT','4th Year',8,'Female','2000-02-01')");
$conn->query("INSERT INTO academic_history(student_id,dor,course,year,status,end_status,semester,school_year) VALUES
 (1,'2024-06-01','BSCS','1st Year',1,0,'First Semester','2024 - 2025'),
 (1,'2025-06-01','BSCS','2nd Year',1,0,'First Semester','2025-2026'),
 (1,'2024-11-01','BSCS','1st Year',2,1,'2nd Semester','2024-2025'),
 (1,'2024-06-01','BSCS','1st Year',1,0,'First Semester','2024-2025')");
$conn->query("INSERT INTO subject_list(id,course_id,code,title,unit,year_level,semester) VALUES(1,1,'CS101','First year',3,'1st Year','First Semester'),(2,1,'CS201','Second year',3,'2nd Year','First Semester')");
$conn->query("INSERT INTO subject_for_report(student_id,subject_code,academic_year,semester,year_level) VALUES(1,1,'2024-2025','First Semester','1st Year'),(1,1,'2024-2025','Second Semester','1st Year'),(1,2,'2025-2026','First Semester','2nd Year'),(2,1,'2024-2025','First Semester','1st Year')");
$conn->query("INSERT INTO subjects_history(student_id,subject_code,academic_year,semester,year_level,final_grade_1,final_approval_status) VALUES(1,'1','2024 - 2025','1st Semester','1st Year','91','approved'),(1,'1','2024-2025','Second Semester','1st Year','77','approved'),(1,'2','2025-2026','First Semester','2nd Year','88','approved'),(1,'1','2024-2025','First Semester','1st Year','99','pending')");
$conn->query("INSERT INTO enrollment_requests(student_id,academic_year,semester,status) VALUES(1,'2024-2025','First Semester','Approved'),(1,'2025-2026','First Semester','Approved')");
$fixtureHash=$hash();
$render=function($file,$params)use($conn){global $_settings;$_GET=$params;$_POST=[];ob_start();include __DIR__.'/../'.$file;return ob_get_clean();};
$domFor=function($html){$dom=new DOMDocument();@$dom->loadHTML($html);return new DOMXPath($dom);};
foreach([1,2] as $role) {
    $_settings->set_userdata('type',$role);
    foreach([['2024-2025','1st Year','CS101','91'],['2025-2026','2nd Year','CS201','88'],['2024-2025','1st Year','CS101','91']] as [$ay,$level,$subjectCode,$grade]) {
        $rows=StudentAcademicProfile::students($conn,$ay,'First Semester','BSCS');
        $check(count($rows)===2-($ay==='2025-2026'?1:0),'One snapshot per student despite duplicate history');
        $row=array_column($rows,null,'id')[1];
        $check($row['student_id']==='2024-00001' && $row['firstname']==='Juan' && $row['lastname']==='Dela Cruz','Permanent identity across switches');
        $check($row['course']==='BSCS' && $row['year']===$level && $row['academic_status']==='Regular' && $row['enrollment_status']==='Enrolled','Historical standing instead of master for role '.$role);
        $check($row['entry_semester']==='First Semester','Entry semester is selected-year scoped');
        $subjects=StudentAcademicProfile::subjects($conn,1,$ay,'First Semester');
        $check(count($subjects)===1 && $subjects[0]['code']===$subjectCode && $subjects[0]['grade']===$grade,'Subjects and approved grades match year, semester and subject');
        foreach(['admin/students/studentperyear.php','admin/report/student_profile.php','admin/students/view_student.php'] as $file) {
            $html=$render($file,['courseId'=>1,'yearId'=>$ay,'levelName'=>$ay,'year'=>$ay,'semester'=>'First Semester','id'=>1]);
            $check(strpos($html,$level)!==false && strpos($html,'2024-00001')!==false,'Page displays selected snapshot '.$file);
            if (strpos($file,'view_student')!==false) {
                $dom=$domFor($html);
                $subjectRows=$dom->query('//table[@id="subject-history"]/tbody/tr');
                $check(count($subjectRows)===1 && strpos($subjectRows[0]->textContent,$subjectCode)!==false && $dom->query('td',$subjectRows[0])->length===7,'Details subjects filtered in original seven-column layout');
                foreach($dom->query('//table[@id="academic-history"]/tbody/tr') as $history) $check(strpos($history->textContent,'2nd Semester')===false,'Semester filters history rows');
            }
        }
        $check($fixtureHash===$hash(),'Viewing and switching batches does not write history');
    }
}
$latest=array_column(StudentAcademicProfile::students($conn,'2024-2025'),null,'id')[1];
$check($latest['semester']==='Second Semester' && $latest['enrollment_status']==='Completed' && $latest['academic_status']==='Irregular','Annual overview chooses latest semester including aliases');
$legacy=array_column(StudentAcademicProfile::students($conn,'2024-2025','First Semester'),null,'id')[2];
$check($legacy['academic_status']==='Not recorded' && $legacy['enrollment_status']==='Not recorded','Missing snapshot status never falls back to current master');
$html=$render('admin/students/view_student.php',['id'=>1,'year'=>'2023-2024','semester'=>'First Semester']);
$check(strpos($html,'Not recorded')!==false && $domFor($html)->query('//table[@id="subject-history"]/tbody/tr')->length===0,'Missing period does not show current standing or subjects');
$years=rmis_report_batch_years($conn,3,1,'BSCS');
$check(isset($years['2024-2025'],$years['2025-2026']),'Profile selector retains both years for same student');
echo 'PASS: '.$checks.' historical profile/list checks, both roles, temporary fixtures only. Existing dataset: '.json_encode($summary).'. Existing 2024-00001: '.json_encode($juan).'. Period sample: '.json_encode($sample)."\n";
