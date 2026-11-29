<?php
if (PHP_SAPI!=='cli') { http_response_code(403); exit; }
$_SERVER['HTTP_HOST']='localhost'; $_SERVER['REQUEST_METHOD']='GET';
require_once __DIR__.'/../config.php';
set_error_handler(function($severity,$message,$file,$line) { if (error_reporting() & $severity) throw new ErrorException($message,0,$severity,$file,$line); return false; });
$master=new Master(); $conn=$master->conn;
foreach (['student_list','academic_history','acad_info','subject_list','course_list','subject_for_report','subjects_history','enrollment_requests','enrollment_request_subjects','credited_units','user_actions'] as $table) {
    $ddl=$conn->query("SHOW CREATE TABLE `$table`")->fetch_assoc()['Create Table'];
    $ddl=preg_replace('/^\s*CONSTRAINT[^\n]+\n/m','',$ddl); $ddl=str_replace(",\n)","\n)",$ddl);
    $conn->query(str_replace('CREATE TABLE','CREATE TEMPORARY TABLE',$ddl));
}
$conn->query("INSERT INTO acad_info (school_year,semester) VALUES ('2025-2026','1st Semester')");
$conn->query("INSERT INTO course_list (id,name) VALUES (1,'BSCS'),(2,'BSHM'),(3,'BSCrim')");
$conn->query("INSERT INTO student_list (id,student_id,firstname,lastname,course,year,status) VALUES
    (1,'2024-00001','Juan','Dela Cruz','BSCS','2nd Year',1),(2,'2024-00002','Maria','Santos','BSHM','1st Year',1)");
$conn->query("INSERT INTO academic_history (student_id,course,year,school_year,semester,status,end_status) VALUES
    (1,'BSCS','1st Year','2024 - 2025','1st Semester',1,0),
    (1,'BSCS','2nd Year','2025-2026','First Semester',1,0),
    (1,'BSCS','2nd Year','2025-2026','Second Semester',1,0),
    (2,'BSHM','1st Year','2025-2026','First Semester',1,0)");
$conn->query("INSERT INTO subject_list (id,course_id,year_level,semester,code,title,prerequisite,status,unit) VALUES
    (1,1,'1st Year','1st Semester','CS101','Intro','None',1,3),
    (2,1,'2nd Year','First Semester','CS201','Algorithms','None',1,3),
    (3,1,'2nd Year','Second Semester','CS202','Data','None',1,3),
    (4,1,'3rd Year','First Semester','CS301','Advanced','None',1,3),
    (5,2,'1st Year','First Semester','HM101','Hospitality','None',1,3),
    (6,3,'1st Year','First Semester','CR101','Criminology','None',1,3),
    (7,1,'2nd Year','First Semester','CS203','Prerequisite subject','CS101',1,3),
    (8,1,'2nd Year','First Semester','CS204','Standing','3rd Year Standing',1,3),
    (9,1,'2nd Year','First Semester','CS205','Inactive','None',0,3)");
$checks=0; $check=function($ok,$label) use (&$checks) { if (!$ok) throw new RuntimeException($label); $checks++; };
$context=function($student,$ay,$sem='First Semester') use($conn) { return StudentSubjectContext::resolve($conn,$student,$ay,$sem); };
$ids=function($ctx) use($conn) { $ids=array_map('intval',array_column(StudentSubjectContext::available($conn,$ctx),'id')); sort($ids); return $ids; };
$render=function($student,$ay,$sem='First Semester') { global $conn,$_settings; $_GET=['student_id'=>$student,'academic_year'=>$ay,'semester'=>$sem]; ob_start(); include __DIR__.'/../admin/students/manage_subject_history.php'; return ob_get_clean(); };
$xpath=function($html) { $doc=new DOMDocument(); @$doc->loadHTML($html); return new DOMXPath($doc); };
$save=function($student,$ay,$year,$subjects,$sem='First Semester') use($master) { $_POST=['student_id'=>$student,'academic_year'=>$ay,'year_level'=>$year,'semester'=>$sem,'subject_code'=>$subjects]; return json_decode($master->save_subject_for_report(),true); };
$historyBefore=$conn->query('SELECT * FROM academic_history ORDER BY id')->fetch_all(MYSQLI_ASSOC);
foreach ([1,2] as $role) {
    $_SESSION['userdata']=['id'=>1,'type'=>$role,'login_type'=>$role];
    foreach ([[1,'2024-2025','First Semester',[1]],[1,'2025-2026','First Semester',[2,7,8]],[1,'2025-2026','Second Semester',[3]],[2,'2025-2026','First Semester',[5]]] as [$student,$ay,$sem,$expected]) {
        $ctx=$context($student,$ay,$sem); $check($ids($ctx)===$expected,'Correct database curriculum for role '.$role.' '.$ay.' '.$sem);
        $html=$render($student,$ay,$sem); $dom=$xpath($html); $options=$dom->query('//select[@id="subject_code"]/option');
        $actual=[]; foreach($options as $option) $actual[]=(int)$option->getAttribute('value'); sort($actual);
        $check($actual===$expected,'Rendered options match query');
        if ($student===1 && $ay==='2025-2026' && $sem==='First Semester') $check($dom->query('//select[@id="subject_code"]/option[@disabled]')->length===2,'Prerequisite/standing options disabled');
        $check($dom->query('//input[@name="academic_year"]')->item(0)->getAttribute('value')===$ay,'Form retains selected batch');
    }
    $check($context(1,'2024-2025')['year_level']==='1st Year','Historical source stays first year');
    foreach ([[1,'2025-2026','2nd Year',[1]],[1,'2025-2026','2nd Year',[4]],[1,'2025-2026','2nd Year',[5]],[1,'2025-2026','2nd Year',[3]],[1,'2025-2026','1st Year',[2]],[1,'2025-2026','2nd Year',[7]],[1,'2025-2026','2nd Year',[8]]] as $bad) {
        $check($save(...$bad)['status']==='failed','Server rejects forged curriculum or prerequisite');
    }
    $check((int)$conn->query('SELECT COUNT(*) n FROM subject_for_report')->fetch_assoc()['n']===0,'Rejected requests make no enrollment writes');
}
$_SESSION['userdata']['type']=1;
$conn->query("INSERT INTO subjects_history (student_id,subject_code,year_level,semester,academic_year,final_grade_1,final_approval_status) VALUES (1,'1','1st Year','First Semester','2026-2027','90','approved')");
$check(!(new PrerequisiteService($conn))->check(1,7,$context(1,'2025-2026'))['eligible'],'Future passing grade cannot satisfy historical prerequisite');
$conn->query("UPDATE subjects_history SET academic_year='2024-2025' WHERE student_id=1 AND subject_code='1'");
$check((new PrerequisiteService($conn))->check(1,7,$context(1,'2025-2026'))['eligible'],'Prior approved passing grade enables prerequisite');
$result=$save(1,'2025-2026','2nd Year',[2,7]); $check($result['status']==='success' && $result['added']===2,'Valid curriculum assignment succeeds without section');
$gradeHash=hash('sha256',json_encode($conn->query('SELECT * FROM subjects_history ORDER BY id')->fetch_all(MYSQLI_ASSOC)));
$conn->query("UPDATE subject_for_report SET academic_year='2025 - 2026',semester='1st Semester' WHERE student_id=1");
foreach ([1,2] as $role) {
    $_SESSION['userdata']['type']=$role;
    $check($ids($context(1,'2025-2026'))===[8],'Already assigned subjects excluded for both roles');
    $result=$save(1,'2025-2026','2nd Year',[2,7]); $check($result['status']==='success' && $result['added']===0 && $result['skipped']===2,'Repeated request cannot duplicate subjects');
}
$check($gradeHash===hash('sha256',json_encode($conn->query('SELECT * FROM subjects_history ORDER BY id')->fetch_all(MYSQLI_ASSOC))),'Repeated assignments preserve all grades');
$result=$save(2,'2025-2026','1st Year',[5]); $check($result['status']==='success' && $result['added']===1,'Coordinator assignment succeeds for different program');
$conn->query("INSERT INTO enrollment_requests (student_id,academic_year,semester,status) VALUES (1,'2025-2026','Second Semester','Pending Review')");
$check($save(1,'2025-2026','2nd Year',[3],'Second Semester')['status']==='failed','Pending enrollment cannot bypass approval');
$conn->query("UPDATE enrollment_requests SET status='Approved' WHERE student_id=1");
$check($save(1,'2025-2026','2nd Year',[3],'2nd Semester')['status']==='success','Approved semester can receive valid subject');
$conn->query("UPDATE academic_history SET end_status=1 WHERE student_id=1 AND school_year='2024 - 2025'");
$check($save(1,'2024-2025','1st Year',[1])['status']==='failed','Completed historical term is protected');
$conn->query("UPDATE academic_history SET end_status=0 WHERE student_id=1 AND school_year='2024 - 2025'");
$_POST=['student_id'=>2,'academic_year'=>'2025-2026'];
$auto=json_decode($master->auto_enroll_subjects(),true);
$check($auto['status']==='success' && $auto['added']===0,'Auto-Enroll shares duplicate exclusions and context');
$_POST=['student_id'=>1,'academic_year'=>'2025-2026','semester'=>'Second Semester'];
$auto=json_decode($master->auto_enroll_subjects(),true);
$check($auto['status']==='success' && $auto['added']===0,'Auto-Enroll never leaks another semester');
$conn->query("INSERT INTO enrollment_requests (student_id,academic_year,semester,status) VALUES (2,'2025-2026','Second Semester','Pending Review')");
$_POST=['student_id'=>2,'academic_year'=>'2025-2026','semester'=>'Second Semester'];
$check(json_decode($master->auto_enroll_subjects(),true)['status']==='failed','Auto-Enroll also enforces approval');
try { $context(1,'2020-2021'); $check(false,'Missing historical snapshot cannot use master'); }
catch (RuntimeException $e) { $check(strpos($e->getMessage(),'No academic snapshot')!==false,'Missing historical snapshot cannot use master'); }
$conn->query("UPDATE student_list SET course='BSHM' WHERE id=1");
$check((new PrerequisiteService($conn))->check(1,7,$context(1,'2025-2026'))['eligible'],'Historical course determines prerequisite curriculum after program transfer');
$academicFields=static function($rows) { return array_map(static function($row) { unset($row['date_updated']); return $row; },$rows); };
$check($academicFields($historyBefore)===$academicFields($conn->query('SELECT * FROM academic_history ORDER BY id')->fetch_all(MYSQLI_ASSOC)),'Assignments never rewrite academic snapshots');
$check($conn->query("SELECT student_id FROM student_list WHERE id=1")->fetch_assoc()['student_id']==='2024-00001','Permanent Student ID unchanged');
$_SESSION['userdata']['type']=3;
$check($save(2,'2025-2026','1st Year',[5])['status']==='failed','Other roles cannot assign subjects');
echo "PASS: $checks Add Subjects curriculum, history, semester, role, approval, duplicate and prerequisite checks using temporary tables.\n";
