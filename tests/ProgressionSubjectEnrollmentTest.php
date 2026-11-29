<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
$_SERVER['HTTP_HOST']='localhost';$_SERVER['REQUEST_METHOD']='GET';session_save_path(sys_get_temp_dir());
require_once __DIR__.'/../config.php';require_once __DIR__.'/../classes/FacultySubjectStudents.php';
set_error_handler(function($severity,$message,$file,$line){if(error_reporting()&$severity)throw new ErrorException($message,0,$severity,$file,$line);return false;});
$checks=0;$check=function($ok,$message)use(&$checks){if(!$ok)throw new RuntimeException($message);$checks++;};
class FailingProgressionEnrollment extends Master {
 protected function insert_enrollment_subject($student_id,$section_id,array $subject,$semester,$year_level,$academic_year){throw new RuntimeException('Injected enrollment-write failure for rollback test.');}
 public function __destruct(){}
}
$live=$conn;$tables=['student_list','academic_history','student_progression','subjects_history','subject_for_report','enrollment_requests','enrollment_request_subjects','subject_list','course_list','year_level','acad_info','user_actions','credited_units','faculty_subject','faculty_student_subject'];
$hash=function($db,$table,$where=''){return hash('sha256',json_encode($db->query("SELECT * FROM `$table` $where ORDER BY id")->fetch_all(MYSQLI_ASSOC)));};
$realBefore=[];foreach($tables as $table)$realBefore[$table]=$hash($live,$table);
$programs=$live->query("SELECT id,name,description FROM course_list WHERE description IN ('BSCS','BSHM','BSCrim') AND status=1 AND delete_flag=0 ORDER BY id")->fetch_all(MYSQLI_ASSOC);
$check(count($programs)===3,'Three existing program identities');$evidence=[];
foreach([1,2] as $role){
 $master=new Master();$fixtureDb=$master->conn;
 foreach($tables as $table){$ddl=$live->query("SHOW CREATE TABLE `$table`")->fetch_assoc()['Create Table'];$ddl=preg_replace('/^\s*CONSTRAINT[^\n]+\n/m','',$ddl);$ddl=str_replace(",\n)","\n)",$ddl);$fixtureDb->query(str_replace('CREATE TABLE','CREATE TEMPORARY TABLE',$ddl));}
 $fixtureDb->query("INSERT INTO year_level(year,alt) VALUES('1st Year',1),('2nd Year',2),('3rd Year',3)");
 $fixtureDb->query("INSERT INTO acad_info(school_year,semester) VALUES('2025-2026','First Semester'),('2026-2027','First Semester')");
 $subjectIds=[];$students=[];
 foreach($programs as $index=>$program){
  $course=(int)$program['id'];$name=$fixtureDb->real_escape_string($program['name']);$desc=$fixtureDb->real_escape_string($program['description']);$base=8100+$index*100;
  $fixtureDb->query("INSERT INTO course_list(id,name,description,status) VALUES($course,'$name','$desc',1)");
  foreach([
   1=>['PRE A','Programming 2','1st Year','Second Semester','None',1],
   2=>['PRE B','Discrete Mathematics','1st Year','First Semester','None',1],
   10=>['CORE','Normal Core','2nd Year','First Semester','None',1],
   11=>['DS','Data Structures','2nd Year','1st Semester','PRE A',1],
   12=>['COMBO','Combined Requirements','2nd Year','First Semester','PRE A and PRE B',1],
   13=>['DB','Database Systems','2nd Year','First Semester','PRE B',1],
   14=>['SECOND','Second Semester Only','2nd Year','Second Semester','None',1],
   15=>['INACTIVE','Inactive Subject','2nd Year','First Semester','None',0],
   16=>['THIRD','Third Year Only','3rd Year','First Semester','None',1]
  ] as $offset=>$sub){$id=$base+$offset;[$code,$title,$year,$sem,$pr,$active]=$sub;$fixtureDb->query("INSERT INTO subject_list(id,code,title,unit,course_id,year_level,semester,prerequisite,status) VALUES($id,'$code','$title',3,$course,'$year','$sem','$pr',$active)");}
  $subjectIds[$desc]=[$base+1,$base+2,$base+10,$base+11,$base+12,$base+13];
  $ids=$desc==='BSCS'?range(9001,9011):[$desc==='BSHM'?9101:9201];
  foreach($ids as $student){$students[$student]=['program'=>$desc,'base'=>$base,'course'=>$name];$fixtureDb->query("INSERT INTO student_list(id,student_id,firstname,lastname,course,year,status,student_type) VALUES($student,'PERM-$student','Fixture','Student $student','$name','1st Year',2,'regular')");$fixtureDb->query("INSERT INTO academic_history(student_id,dor,course,semester,year,school_year,status,end_status) VALUES($student,'2025-07-01','$name','First Semester','1st Year','2025 - 2026',2,1)");}
 }
 $grade=function($student,$subject,$value,$approval='approved',$ay='2025-2026',$sem='Second Semester')use($fixtureDb){$grade=$fixtureDb->real_escape_string($value);$fixtureDb->query("INSERT INTO subjects_history(student_id,subject_code,prelim_grade,midterm_grade,initial_grade,final_grade_1,final_approval_status,verification_status,semester,academic_year,year_level,remarks) VALUES($student,$subject,'80','85','90','$grade','$approval','pending','$sem','$ay','1st Year','')");};
 foreach($students as $student=>$info){$a=$info['base']+1;$b=$info['base']+2;
  if(!in_array($student,[9003,9010,9011],true))$grade($student,$a,$student===9002?'70':($student===9005?'':'85'),$student===9004?'pending':'approved',$student===9008?'2027-2028':'2025-2026');
  $grade($student,$b,$student===9006?'65':'88');
 }
 $grade(9009,8101,'65','approved','2024-2025'); // Passed retake remains authoritative.
 $grade(9011,$subjectIds['BSHM'][0],'95'); // Same code in another program cannot satisfy CS.
 $fixtureDb->query("INSERT INTO subject_for_report(student_id,subject_code,academic_year,semester,year_level) VALUES(9010,8101,'2025-2026','Second Semester','1st Year'),(9007,8110,'2026 - 2027','1st Semester','2nd Year')");
 $grade(9007,8110,'91','approved','2026 - 2027','1st Semester');$grade(9007,8113,'89','approved','2026 - 2027','1st Semester');
 $existingLedger=$hash($fixtureDb,'subject_for_report',"WHERE student_id=9007 AND academic_year='2026 - 2027'");$existingGrades=$hash($fixtureDb,'subjects_history',"WHERE student_id=9007 AND academic_year='2026 - 2027'");
 $oldHistory=$hash($fixtureDb,'academic_history');$oldGrades=$hash($fixtureDb,'subjects_history',"WHERE academic_year<>'2026 - 2027'");$oldLedger=$hash($fixtureDb,'subject_for_report',"WHERE academic_year<>'2026 - 2027'");
 $_SESSION['userdata']=['id'=>$role,'type'=>$role,'login_type'=>$role];$_POST=['academic_year'=>'2026-2027','semester'=>'1st Semester'];
 $secondSemester=(new ProgressionSubjectEnrollment($fixtureDb))->plan($fixtureDb->query('SELECT * FROM student_list WHERE id=9001')->fetch_assoc(),'2nd Year','2026-2027','2nd Semester');
 $check(array_column($secondSemester['eligible'],'id')===[8114],'Second-semester plan selects only its own catalog semester');
 $preview=json_decode($master->progress_preview(),true);$check($preview['status']==='success' && $preview['counts']['eligible']===13,'All prerequisite states still permit progression preview role '.$role);
 $response=json_decode($master->update_student_progression(),true);$check($response['status']==='success' && $response['applied']===13,'All students progress despite failed/missing prerequisites role '.$role);
 $outcomes=array_column($response['subject_enrollment']['students'],null,'student_id');
 foreach($students as $student=>$info){
  $base=$info['base'];$expected=[$base+10];
  if(!in_array($student,[9002,9003,9004,9005,9008,9010,9011],true))$expected[]=$base+11;
  if(!in_array($student,[9002,9003,9004,9005,9006,9008,9010,9011],true))$expected[]=$base+12;
  if($student!==9006)$expected[]=$base+13;
  $rows=$fixtureDb->query("SELECT subject_code FROM subject_for_report WHERE student_id=$student AND ".AcademicHistory::ay('academic_year')."='2026-2027'")->fetch_all(MYSQLI_ASSOC);
  $actual=array_map('intval',array_column($rows,'subject_code'));$ledgerExpected=$expected;
  if($student===9007)$ledgerExpected=array_values(array_diff($ledgerExpected,[8113])); // Existing grade-only row is left unchanged.
  sort($actual);sort($ledgerExpected);$check($actual===$ledgerExpected,"Exact eligible subject IDs for $student role $role");
  $check($fixtureDb->query("SELECT year FROM student_list WHERE id=$student")->fetch_assoc()['year']==='2nd Year',"Promoted master level $student");
  $check($fixtureDb->query("SELECT year,status FROM academic_history WHERE student_id=$student AND school_year='2026-2027'")->fetch_assoc()===['year'=>'2nd Year','status'=>'2'],"New target snapshot preserves standing $student");
  $check($fixtureDb->query("SELECT student_id FROM student_list WHERE id=$student")->fetch_assoc()['student_id']==='PERM-'.$student,"Permanent ID preserved $student");
  foreach($outcomes[$student]['added'] as $subject){$new=$fixtureDb->query("SELECT * FROM subjects_history WHERE student_id=$student AND subject_code=".(int)$subject['id']." AND academic_year='2026-2027'")->fetch_assoc();$check($new && trim((string)$new['final_grade_1'])==='' && $new['final_approval_status']==='pending','New academic subject starts blank and unapproved');$check((int)$subject['course_id']===(int)$programs[array_search($info['program'],array_column($programs,'description'))]['id'],'No unrelated program enrolled');}
  $check($outcomes[$student]['semester']==='First Semester','No premature second-semester enrollment');
 }
 $check($outcomes[9002]['blocked'][0]['status']==='failed','Failed prerequisite skipped with exact reason');
 $check($outcomes[9003]['blocked'][0]['status']==='missing','Missing prerequisite skipped');
 $check($outcomes[9004]['blocked'][0]['status']==='pending_approval','Unapproved prerequisite skipped');
 $check($outcomes[9005]['blocked'][0]['status']==='incomplete','Approved but missing final grade skipped');
 $check(count($outcomes[9006]['blocked'])===2,'Multiple prerequisites require every prerequisite');
 $check($outcomes[9008]['blocked'][0]['status']==='missing','Future-year passing grade cannot satisfy target-year prerequisite');
 $check($outcomes[9010]['blocked'][0]['status']==='missing','Previous enrollment alone cannot satisfy prerequisite');
 $check($outcomes[9011]['blocked'][0]['status']==='missing','Other program subject with same code cannot satisfy prerequisite');
 $check(count($outcomes[9007]['existing'])===2,'Ledger and grade-only duplicates both detected');
 $check($existingLedger===$hash($fixtureDb,'subject_for_report',"WHERE student_id=9007 AND academic_year='2026 - 2027'"),'Existing enrollment unchanged');
 $check($existingGrades===$hash($fixtureDb,'subjects_history',"WHERE student_id=9007 AND academic_year='2026 - 2027'"),'Existing grades unchanged');
 $check($oldHistory===$hash($fixtureDb,'academic_history',"WHERE school_year='2025 - 2026'"),'Old academic snapshots unchanged');
 $check($oldGrades===$hash($fixtureDb,'subjects_history',"WHERE academic_year<>'2026 - 2027' AND academic_year<>'2026-2027'"),'All historical grades unchanged');
 $check($oldLedger===$hash($fixtureDb,'subject_for_report',"WHERE academic_year<>'2026 - 2027' AND academic_year<>'2026-2027'"),'All historical subject enrollments unchanged');
 $check((int)$fixtureDb->query("SELECT COUNT(*) n FROM user_actions WHERE action='Progression subjects auto-enrolled'")->fetch_assoc()['n']===13,'Per-student outcomes audited');
 $_GET=['student_id'=>9002,'academic_year'=>'2026-2027','semester'=>'First Semester'];$details=json_decode($master->get_progression_details(),true);$check(count($details['data']['prereq_violations'])===2,'Skipped reasons remain available after processing');
 $after=[];foreach(['student_list','academic_history','subjects_history','subject_for_report','student_progression'] as $table)$after[$table]=$hash($fixtureDb,$table);
 $repeat=json_decode($master->update_student_progression(),true);$check($repeat['status']==='success' && $repeat['applied']===0 && $repeat['subject_enrollment']['added']===0,'Repeat is idempotent');foreach($after as $table=>$before)$check($hash($fixtureDb,$table)===$before,'Repeat preserves '.$table);
 $fixtureDb->query("INSERT INTO faculty_subject(id,faculty_id,subject_id,section_id) VALUES(990001,990001,8110,0)");$facultyService=new FacultySubjectStudents($fixtureDb);$check(count($facultyService->students(990001,990001,true))===11,'Progressed subject enrollment remains available to Faculty');
 foreach([3,4] as $denied){$_SESSION['userdata']['type']=$denied;$check(json_decode($master->update_student_progression(),true)['status']==='failed','Unauthorized progression role '.$denied);}
 $_SESSION['userdata']['type']=$role;$_POST['semester']='Winter';$check(json_decode($master->update_student_progression(),true)['status']==='failed','Invalid semester rejected');$_POST['semester']='Summer';$check(json_decode($master->update_student_progression(),true)['status']==='failed','Existing Summer progression exclusion retained');
 $fixtureDb->query("INSERT INTO acad_info(school_year,semester) VALUES('2027-2028','First Semester')");
 $rollbackHashes=[];foreach(['student_list','academic_history','subjects_history','subject_for_report','student_progression','user_actions'] as $table)$rollbackHashes[$table]=$hash($fixtureDb,$table);
 $failing=new FailingProgressionEnrollment();$failing->conn=$fixtureDb;$_POST=['academic_year'=>'2027-2028','semester'=>'First Semester'];
 $failed=json_decode($failing->update_student_progression(),true);$check($failed['status']==='failed','A database enrollment failure rolls back progression atomically');
 foreach($rollbackHashes as $table=>$before)$check($hash($fixtureDb,$table)===$before,'Failure rollback preserves '.$table);
 $check((int)$fixtureDb->query('SELECT @@autocommit n')->fetch_assoc()['n']===1,'Failure restores connection autocommit');
 $evidence[$role]=$response['subject_enrollment'];
}
foreach($realBefore as $table=>$before)$check($hash($live,$table)===$before,'Persistent '.$table.' unchanged');
file_put_contents(__DIR__.'/../docs/PROGRESSION_SUBJECT_ENROLLMENT_TEST_RESULTS.json',json_encode($evidence,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES)."\n");
echo "PASS $checks progression subject, prerequisite, role, duplicate, history and Faculty compatibility checks; temporary fixtures only.\n";
