<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
$_SERVER['HTTP_HOST']='localhost';$_SERVER['REQUEST_METHOD']='GET';session_save_path(sys_get_temp_dir());require __DIR__.'/../config.php';require __DIR__.'/../classes/CoordinatorAcademicPopulation.php';require __DIR__.'/../classes/Ajax.php';
set_error_handler(function($severity,$message,$file,$line){if(error_reporting()&$severity)throw new ErrorException($message,0,$severity,$file,$line);return false;});
$checks=0;$check=function($ok,$label)use(&$checks){if(!$ok)throw new RuntimeException($label);$checks++;};
$real=$conn;$tables=['student_list','academic_history','enrollment_requests','student_progression','subject_for_report','subjects_history'];
$hash=function()use($real,$tables){$r=[];foreach($tables as $table)$r[$table]=hash('sha256',json_encode($real->query("SELECT * FROM `$table` ORDER BY id")->fetch_all(MYSQLI_ASSOC)));return $r;};$before=$hash();
$master=new Master();$fixtureDb=$master->conn;
foreach(['student_list','academic_history','enrollment_requests','student_progression','subject_for_report','subjects_history','subject_list','course_list','year_level','acad_info','user_actions','users','student_notifications','enrollment_request_subjects','credited_units'] as $table){$ddl=$real->query("SHOW CREATE TABLE `$table`")->fetch_assoc()['Create Table'];$ddl=preg_replace('/^\s*CONSTRAINT[^\n]+\n/m','',$ddl);$ddl=str_replace(",\n)","\n)",$ddl);$fixtureDb->query(str_replace('CREATE TABLE','CREATE TEMPORARY TABLE',$ddl));}
$fixtureDb->query("INSERT INTO year_level (year,alt) VALUES ('1st Year',1),('2nd Year',2),('3rd Year',3)");
$fixtureDb->query("INSERT INTO acad_info (school_year,semester) VALUES ('2025-2026','First Semester')");
$courses=['BSCS','BSCrim','BSHM'];$provinces=['Ilocos Norte','Ilocos Sur','La Union','Pangasinan'];
foreach($courses as $index=>$course){$id=$index+1;$fixtureDb->query("INSERT INTO course_list (id,name,description) VALUES ($id,'$course','$course')");$fixtureDb->query("INSERT INTO subject_list (id,code,title,course_id,year_level,semester,unit,status) VALUES ($id,'SUB$id','First-year subject',$id,'1st Year','First Semester',3,1),($id+10,'NEXT$id','Second-year subject',$id,'2nd Year','First Semester',3,1)");}
for($id=1;$id<=30;$id++){
 $course=$courses[intdiv($id-1,10)];$type=$id%5===0?'transferee':'regular';$standing=$type==='transferee'?4:($id%7===0?2:1);$sex=$id%2?'Male':'Female';$province=$provinces[($id-1)%4];
 $fixtureDb->query("INSERT INTO student_list (id,student_id,firstname,lastname,course,year,status,student_type,gender,present_address) VALUES ($id,'2025-".str_pad($id,5,'0',STR_PAD_LEFT)."','Progressed','Fixture $id','$course','1st Year',$standing,'$type','$sex','Town, $province')");
 $fixtureDb->query("INSERT INTO academic_history (student_id,dor,course,semester,year,school_year,status,end_status) VALUES ($id,'2025-07-01','$course','First Semester','1st Year','2025-2026',$standing,1)");
}
$old=$fixtureDb->query("SELECT * FROM academic_history WHERE school_year='2025-2026' ORDER BY id")->fetch_all(MYSQLI_ASSOC);
$fixtureDb->query("INSERT INTO acad_info (school_year,semester) VALUES ('2026-2027','First Semester')");
$_SESSION['userdata']=['id'=>1,'type'=>2,'login_type'=>2];$_POST=['academic_year'=>'2026-2027','semester'=>'First Semester'];
$progress=json_decode($master->update_student_progression(),true);$check($progress['status']==='success','Real progression service succeeds: '.json_encode($progress));
$legacyCount=$fixtureDb->query("SELECT COUNT(DISTINCT student_id) total FROM enrollment_requests WHERE academic_year='2026-2027' AND status='Approved'")->fetch_assoc()['total'];$check((int)$legacyCount===0,'Old request-only dashboard returns zero');
$enrollmentData=new EnrollmentStatisticsReport($fixtureDb);
$check(count($enrollmentData->enrollees('2026-2027','First Semester'))===30,'Enrollment Data recognizes real progression without requests');
$r=CoordinatorAcademicPopulation::summary($fixtureDb,'2026-2027',['semester'=>'First Semester']);$check($r['total']===30&&$r['male']===15&&$r['female']===15,'All thirty progressed students counted');$check($r['regular']===24&&$r['transferee']===6,'Regular retains admission-type meaning, including Irregular standing');
$check(array_sum(array_column($r['courseRows'],'total'))===30&&array_sum($r['provinceCounts'])===30,'Program and province summaries include progression');
class PopulationTestAjax extends Ajax {public function __destruct(){}}
$ajax=new PopulationTestAjax();$ajax->conn=$fixtureDb;
for($id=31;$id<=35;$id++){
 $sex=$id%2?'Male':'Female';$province=$provinces[($id-1)%4];
 $fixtureDb->query("INSERT INTO student_list (id,student_id,firstname,lastname,course,year,status,student_type,gender,present_address) VALUES ($id,NULL,'New','Fixture $id','BSCS','1st Year',0,'regular','$sex','Town, $province')");
 $fixtureDb->query("INSERT INTO enrollment_requests (id,student_id,student_type,academic_year,semester,status,enrollment_source) VALUES ($id,$id,'regular','2026-2027','First Semester','Pending Review','NEW_STUDENT_PORTAL')");
 $_POST=['request_id'=>$id,'subject_ids'=>[1],'remarks'=>''];$approval=json_decode($ajax->approve_enrollment(),true);$check($approval['status']==='success','New admission approved: '.json_encode($approval));
 $r=CoordinatorAcademicPopulation::summary($fixtureDb,'2026-2027');$check($r['total']===$id,'Each new approval increases population by one');
}
$r=CoordinatorAcademicPopulation::summary($fixtureDb,'2026-2027',['semester'=>'First Semester']);$check($r['total']===35&&$r['male']===18&&$r['female']===17,'Thirty progressed plus five new students');$check($r['regular']===29&&$r['transferee']===6,'Admission classification remains independent of standing');
$check($r['courseRows']===[['label'=>'BSCrim','total'=>10],['label'=>'BSCS','total'=>15],['label'=>'BSHM','total'=>10]],'Courses reconcile to thirty-five');$check(array_sum($r['provinceCounts'])===35,'Provinces reconcile to thirty-five');$check($r['approved_semester']===5,'Approved This Semester remains request-specific');
$check(count($enrollmentData->enrollees('2026-2027','First Semester'))===35,'Enrollment Data combines real progression and new approval once');
// Duplicate subjects, snapshots and approved requests cannot multiply students.
$fixtureDb->query("INSERT INTO academic_history (student_id,dor,course,semester,year,school_year,status) VALUES (1,'2026-07-01','BSCS','Second Semester','2nd Year','2026 - 2027',2),(1,'2026-08-01','BSCS','Second Semester','2nd Year','2026-2027',2)");
$fixtureDb->query("INSERT INTO enrollment_requests (student_id,student_type,academic_year,semester,status) VALUES (31,'regular','2026-2027','First Semester','Approved'),(31,'regular','2026-2027','Second Semester','Approved')");
$fixtureDb->query("INSERT INTO subject_for_report (student_id,subject_code,academic_year,semester,year_level) VALUES (1,11,'2026-2027','First Semester','2nd Year'),(1,11,'2026-2027','Second Semester','2nd Year')");
$duplicates=CoordinatorAcademicPopulation::summary($fixtureDb,'2026 - 2027',['semester'=>'Second Semester']);$check($duplicates['total']===35&&count($duplicates['rows'])===35,'Semester, snapshot, subject and request duplicates count once');$check($duplicates['approved_semester']===1,'Semester filter applies to request activity');
$check(CoordinatorAcademicPopulation::summary($fixtureDb,'2025-2026')['total']===30,'Previous academic-year population remains available');$check(CoordinatorAcademicPopulation::summary($fixtureDb,'2027-2028')['total']===0,'Previous-year-only identities excluded from another year');$check(CoordinatorAcademicPopulation::summary($fixtureDb,'')['total']===0,'Unconfigured year cannot count all students');
foreach(['course'=>'BSCS','year_level'=>'2nd Year','student_type'=>'transferee','sex'=>'female'] as $field=>$value){$f=CoordinatorAcademicPopulation::summary($fixtureDb,'2026-2027',[$field=>$value]);foreach($f['rows'] as $row)$check($row[$field]===$value,'Population filter '.$field);$check(array_sum(array_column($f['courseRows'],'total'))===$f['total'],'Filtered summaries reconcile');}
$fixtureDb->query("INSERT INTO student_list (id,firstname,lastname,course,year,status,student_type,gender,present_address,delete_flag) VALUES (40,'Old','Only','BSCS','3rd Year',1,'regular','Male','Unknown town',0),(41,'Archived','Student','BSCS','2nd Year',1,'regular','Female','La Union',1),(42,'Pending','Student','BSCS','1st Year',0,'regular','Male','La Union',0),(43,'Rejected','Student','BSCS','1st Year',0,'regular','Female','La Union',0)");
$fixtureDb->query("INSERT INTO academic_history (student_id,dor,course,semester,year,school_year,status) VALUES (40,'2025-07-01','BSCS','First Semester','1st Year','2025-2026',1),(41,'2026-07-01','BSCS','First Semester','2nd Year','2026-2027',1)");
$fixtureDb->query("INSERT INTO enrollment_requests (student_id,student_type,academic_year,semester,status) VALUES (42,'regular','2026-2027','First Semester','Pending Review'),(42,'regular','2026-2027','First Semester','Pending Review'),(43,'regular','2026-2027','First Semester','Rejected')");
$workflow=CoordinatorAcademicPopulation::summary($fixtureDb,'2026-2027',['semester'=>'First Semester']);
$check($workflow['total']===35&&!isset($workflow['rows'][40])&&!isset($workflow['rows'][41]),'Master-only, older-only and archived identities excluded');
$check($workflow['pending']===1&&$workflow['rejected']===1&&!isset($workflow['rows'][42]),'Pending/rejected remain distinct request counts and do not establish population');
$check($old===$fixtureDb->query("SELECT * FROM academic_history WHERE school_year='2025-2026' AND student_id<=30 ORDER BY id")->fetch_all(MYSQLI_ASSOC),'Previous-year rows byte-for-byte unchanged');$check($before===$hash(),'Real database unchanged by fixture testing');
$_SESSION=[];session_destroy();echo "PASS: $checks academic-year population, real progression/approval, sex/type/program/province, duplicate, filter and history-preservation checks; temporary tables only. Fixture before/after: 0 -> 30 -> 35.\n";
