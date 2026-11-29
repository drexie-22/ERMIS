<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
$_SERVER['HTTP_HOST']='localhost';$_SERVER['REQUEST_METHOD']='GET';session_save_path(sys_get_temp_dir());
require_once __DIR__.'/../config.php';require_once __DIR__.'/../classes/FacultySubjectStudents.php';
set_error_handler(function($severity,$message,$file,$line){if(error_reporting()&$severity)throw new ErrorException($message,0,$severity,$file,$line);return false;});
$fixtureDb=new mysqli(DB_SERVER,DB_USERNAME,DB_PASSWORD,DB_NAME,DB_PORT);$checks=0;
$check=function($ok,$label)use(&$checks){if(!$ok)throw new RuntimeException($label);$checks++;};
$reject=function($fn,$label)use($check){try{$fn();}catch(Throwable $e){$check(true,$label);return;}throw new RuntimeException($label);};
$tables=['student_list','subject_list','course_list','year_level','academic_history','subject_for_report','subjects_history','enrollment_requests','enrollment_request_subjects','faculty_subject','faculty_student_subject','acad_info','credited_units'];
$hash=function($db,$table){return hash('sha256',json_encode($db->query("SELECT * FROM `$table` ORDER BY id")->fetch_all(MYSQLI_ASSOC)));};
$realHashes=[];
foreach($tables as $table){
 $realHashes[$table]=$hash($conn,$table);
 $ddl=$conn->query("SHOW CREATE TABLE `$table`")->fetch_assoc()['Create Table'];$ddl=preg_replace('/^\s*CONSTRAINT[^\n]+\n/m','',$ddl);$ddl=str_replace(",\n)","\n)",$ddl);
 $fixtureDb->query(str_replace('CREATE TABLE','CREATE TEMPORARY TABLE',$ddl));
 // Assignment behavior is tested against an empty connection-local ownership
 // table so current real Faculty selections do not change the fixture baseline.
 if($table!=='faculty_student_subject')foreach($conn->query("SELECT * FROM `$table`") as $row){$values=array_map(fn($v)=>$v===null?'NULL':"'".$fixtureDb->real_escape_string($v)."'",array_values($row));$fixtureDb->query("INSERT INTO `$table` (`".implode('`,`',array_keys($row))."`) VALUES (".implode(',',$values).")");}
}
$service=new FacultySubjectStudents($fixtureDb);$period=$service->period();
$cs=$fixtureDb->query("SELECT fs.id,fs.faculty_id,fs.subject_id FROM faculty_subject fs JOIN subject_list s ON s.id=fs.subject_id JOIN course_list c ON c.id=s.course_id WHERE c.description='BSCS' AND s.year_level='3rd Year' AND s.semester='First Semester' AND (s.prerequisite='' OR s.prerequisite='None') ORDER BY fs.id LIMIT 1")->fetch_assoc();
if(!$cs)throw new RuntimeException('An existing active BSCS third-year Faculty subject is needed for the live-data-copy fixture.');
$assignment=(int)$cs['id'];$faculty=(int)$cs['faculty_id'];$subject=(int)$cs['subject_id'];$fs=$service->assignment($assignment,$faculty);
$available=$service->students($assignment,$faculty,true);$check(count($available)===10,'Actual existing BSCS assignment has ten valid progressed students');
$snapshotHashes=[];foreach($tables as $table)if($table!=='faculty_student_subject')$snapshotHashes[$table]=$hash($fixtureDb,$table);
$student=(int)$available[0]['id'];$second=(int)$available[1]['id'];
$service->change($assignment,$faculty,[$student]);
$check($service->owns($faculty,$student,$subject,$period['school_year'],$period['semester']),'Assign actual eligible student with no new Approved request');
$check(count($service->students($assignment,$faculty,true))===9,'Reopened list excludes selected student and keeps remaining nine');
$check(count($service->students($assignment,$faculty))===1,'Assigned list includes selected student');
foreach($snapshotHashes as $table=>$hashBefore)$check($hash($fixtureDb,$table)===$hashBefore,'Assignment leaves '.$table.' unchanged');
$reject(fn()=>$service->change($assignment,$faculty,[$student]),'Same Faculty duplicate rejected');
$fixtureDb->query("INSERT INTO faculty_subject(id,faculty_id,subject_id,section_id) VALUES(980001,980001,$subject,0)");
$check(count($service->students(980001,980001,true))===9,'Same subject under another Faculty excludes owned student');
$reject(fn()=>$service->change(980001,980001,[$student]),'Other Faculty cannot claim same subject and period');
$reject(fn()=>$service->change($assignment,980001,[$second]),'Wrong assignment owner rejected');
$reject(fn()=>$service->change($assignment,$faculty,[[$second]]),'Malformed student array rejected');
// A different subject remains assignable; no student section is required.
$otherSubject=$fixtureDb->query("SELECT id FROM subject_list WHERE course_id=".(int)$fs['course_id']." AND year_level='3rd Year' AND semester='First Semester' AND id<>$subject AND status=1 AND (prerequisite='' OR prerequisite='None') ORDER BY id LIMIT 1")->fetch_assoc()['id'];
$fixtureDb->query("INSERT INTO faculty_subject(id,faculty_id,subject_id,section_id) VALUES(980002,980001,$otherSubject,0)");
$check(in_array($student,array_column($service->students(980002,980001,true),'id')),'Different subject is not blocked by earlier ownership');
$service->change(980002,980001,[$student]);$check($service->owns(980001,$student,$otherSubject,$period['school_year'],$period['semester']),'Same student can belong to another subject');
$service->change($assignment,$faculty,[$student],true);$check(count($service->students($assignment,$faculty,true))===10,'Removing association releases only that subject');
$check($service->owns(980001,$student,$otherSubject,$period['school_year'],$period['semester']),'Removal preserves unrelated subject assignment');
// Legacy spellings cannot bypass ownership.
$fixtureDb->query("INSERT INTO faculty_student_subject(faculty_subject_id,faculty_id,student_id,subject_id,academic_year,semester) VALUES(980001,980001,$student,$subject,'2026 - 2027','1st Semester')");
$check(!in_array($student,array_column($service->students($assignment,$faculty,true),'id')),'Legacy year spaces and semester aliases excluded as duplicate');
$reject(fn()=>$service->change($assignment,$faculty,[$student]),'Direct request cannot bypass normalized duplicate prevention');
$service->change(980001,980001,[$student],true);$check(count($service->students($assignment,$faculty,true))===10,'Normalized removal releases legacy assignment');
// Source precedence: academic snapshot controls course/year; latest master cannot replace it.
$fixtureDb->query("UPDATE student_list SET course='Changed current master course',year='4th Year' WHERE id=$student");
$available=$service->students($assignment,$faculty,true);$row=array_values(array_filter($available,fn($r)=>(int)$r['id']===$student))[0]??null;
$expectedCourse=$fixtureDb->query('SELECT name FROM course_list WHERE id='.(int)$fs['course_id'])->fetch_assoc()['name'];
$check($row && $row['course']===$expectedCourse,'Historical course matches despite changed master course');
$check($row && $row['year']==='3rd Year','Display uses period year, not changed master year');
// Explicit lower-year enrollment remains valid for an irregular student.
$lower=$fixtureDb->query("SELECT id FROM subject_list WHERE course_id=".(int)$fs['course_id']." AND year_level='2nd Year' AND semester='First Semester' AND status=1 AND (prerequisite='' OR prerequisite='None') ORDER BY id LIMIT 1")->fetch_assoc()['id'];
$fixtureDb->query("INSERT INTO faculty_subject(id,faculty_id,subject_id,section_id) VALUES(980003,980001,$lower,0)");
$check(!in_array($student,array_column($service->students(980003,980001,true),'id')),'Higher-year snapshot excluded without lower-year enrollment');
$fixtureDb->query("INSERT INTO subject_for_report(student_id,subject_code,academic_year,semester,year_level) VALUES($student,$lower,'2026 - 2027','1st Semester','3rd Year')");
$check(in_array($student,array_column($service->students(980003,980001,true),'id')),'Explicit enrolled lower-year subject available without new request');
$service->change(980003,980001,[$student]);$check($service->owns(980001,$student,$lower,'2026-2027','First Semester'),'Explicit irregular enrollment can be assigned');
// Other programs resolve independently against the actual data copy.
foreach(['BSHM','BSCrim'] as $program){
 $p=$fixtureDb->query("SELECT fs.id,fs.faculty_id FROM faculty_subject fs JOIN subject_list s ON s.id=fs.subject_id JOIN course_list c ON c.id=s.course_id WHERE c.description='$program' AND s.year_level='3rd Year' AND s.semester='First Semester' AND (s.prerequisite='' OR s.prerequisite='None') ORDER BY fs.id LIMIT 1")->fetch_assoc();
 $check((bool)$p,'Existing Faculty subject for '.$program);$rows=$service->students((int)$p['id'],(int)$p['faculty_id'],true);
 $check(count($rows)===10,$program.' progressed population is eligible');
 $check(!in_array($student,array_column($rows,'id')),$program.' excludes BSCS student');
}
// A Faculty catalog semester is authoritative; do not substitute active semester.
$fixtureDb->query("UPDATE subject_list SET semester='Second Semester' WHERE id=$subject");
$check(count($service->students($assignment,$faculty,true))===0,'Wrong-semester history is excluded');
$fixtureDb->query("INSERT INTO academic_history(student_id,dor,course,semester,year,school_year,status,end_status) SELECT id,CURDATE(),'".$fixtureDb->real_escape_string($row['course'])."','2nd Semester','3rd Year','2026 - 2027',2,0 FROM student_list WHERE id=$second");
$check(count($service->students($assignment,$faculty,true))===1,'Subject semester with exact historical alias returns matching student');
$service->change($assignment,$faculty,[$second]);$check($service->owns($faculty,$second,$subject,'2026-2027','Second Semester'),'Subject-semester assignment persisted');
$fixtureDb->query("UPDATE subject_list SET semester='First Semester' WHERE id=$subject");
$check(in_array($second,array_column($service->students($assignment,$faculty,true),'id')),'Second-semester ownership does not block First Semester');
// Wrong master year must not override an exact snapshot; direct posts use the same rules.
$courseEsc=$fixtureDb->real_escape_string($expectedCourse);
$fixtureDb->query("INSERT INTO student_list(id,student_id,firstname,lastname,course,year,status) VALUES(980100,'FAC-980100','Fixture','Different year','$courseEsc','3rd Year',1),(980101,'FAC-980101','Fixture','Approved subject','$courseEsc','4th Year',1),(980102,'FAC-980102','Fixture','Pending subject','$courseEsc','3rd Year',1)");
$fixtureDb->query("INSERT INTO academic_history(student_id,dor,course,semester,year,school_year,status,end_status) VALUES(980100,CURDATE(),'$courseEsc','First Semester','2nd Year','2026-2027',1,0)");
$check(!in_array(980100,array_column($service->students($assignment,$faculty,true),'id')),'Snapshot second year excludes master third year');
$reject(fn()=>$service->change($assignment,$faculty,[980100]),'Direct wrong-year assignment rejected');
$fixtureDb->query("UPDATE academic_history SET year='3rd Year',course='Wrong academic program' WHERE student_id=980100");
$check(!in_array(980100,array_column($service->students($assignment,$faculty,true),'id')),'Wrong snapshot course excludes matching master course');
$reject(fn()=>$service->change($assignment,$faculty,[980100]),'Direct wrong-course assignment rejected');
$fixtureDb->query("INSERT INTO enrollment_requests(id,student_id,academic_year,semester,status) VALUES(980101,980101,'2026 - 2027','1st Semester','Approved'),(980102,980102,'2026-2027','First Semester','Pending Review')");
$fixtureDb->query("INSERT INTO enrollment_request_subjects(request_id,subject_code,selection_stage,selection_status) VALUES(980101,$subject,'approval','confirmed'),(980102,$subject,'approval','confirmed')");
$check(in_array(980101,array_column($service->students($assignment,$faculty,true),'id')),'Approved confirmed stable subject ID eligible without ledger/history');
$check(!in_array(980102,array_column($service->students($assignment,$faculty,true),'id')),'Pending subject selection alone not eligible');
$service->change($assignment,$faculty,[980101]);$check($service->owns($faculty,980101,$subject,'2026-2027','First Semester'),'Approved selection fallback can be assigned');
$fixtureDb->query("UPDATE subject_list SET status=0 WHERE id=$subject");
$check(count($service->students($assignment,$faculty,true))===0,'Inactive curriculum subject has no candidates');
$reject(fn()=>$service->change($assignment,$faculty,[980101]),'Inactive subject cannot be directly assigned');
$fixtureDb->query("UPDATE subject_list SET status=1 WHERE id=$subject");
$fixtureDb->query("UPDATE student_list SET delete_flag=1 WHERE id=$student");
$check(!in_array($student,array_column($service->students($assignment,$faculty,true),'id')),'Archived student excluded');
$reject(fn()=>$service->change($assignment,$faculty,[$student]),'Archived direct assignment rejected');
$fixtureDb->query("UPDATE student_list SET delete_flag=0 WHERE id=$student");
$reject(fn()=>$service->change($assignment,$faculty,[$second,980100]),'Mixed eligible/ineligible batch rejected atomically');
$check(!$service->owns($faculty,$second,$subject,'2026-2027','First Semester'),'Failed batch leaves no partial assignment');
// Restored snapshots: copy old-year matching records must not make a master-only current record eligible.
$fixtureDb->query("UPDATE acad_info SET school_year='2099-2100'");
$check(count($service->students($assignment,$faculty,true))===0,'Other academic year excludes previous-year snapshots and ownership');
$fixtureDb->query("INSERT INTO academic_history(student_id,dor,course,semester,year,school_year,status,end_status) VALUES($student,CURDATE(),'$courseEsc','First Semester','3rd Year','2099-2100',2,0)");
$check(in_array($student,array_column($service->students(980001,980001,true),'id')),'Earlier-year ownership does not block a valid new-year snapshot');
$service->change(980001,980001,[$student]);$check($service->owns(980001,$student,$subject,'2099-2100','First Semester'),'Different Faculty can own same subject in new year');
// No application writes except associations: compare before intentional fixture perturbations separately.
foreach($realHashes as $table=>$hashBefore)$check($hash($conn,$table)===$hashBefore,'Persistent '.$table.' unchanged');
echo "PASS $checks Faculty subject eligibility and ownership checks; real records unchanged.\n";
