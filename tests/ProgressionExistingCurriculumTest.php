<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
$_SERVER['HTTP_HOST']='localhost';$_SERVER['REQUEST_METHOD']='GET';session_save_path(sys_get_temp_dir());require_once __DIR__.'/../config.php';
$master=new Master();$fixtureDb=$master->conn;$live=$conn;$checks=0;
$check=function($ok,$label)use(&$checks){if(!$ok)throw new RuntimeException($label);$checks++;};
$tables=['student_list','academic_history','student_progression','subject_for_report','subjects_history','enrollment_requests','enrollment_request_subjects','credited_units','user_actions','acad_info','course_list','subject_list','year_level'];
$hash=function($db,$table){return hash('sha256',json_encode($db->query("SELECT * FROM `$table` ORDER BY id")->fetch_all(MYSQLI_ASSOC)));};$before=[];
foreach($tables as $table){$before[$table]=$hash($live,$table);$ddl=$live->query("SHOW CREATE TABLE `$table`")->fetch_assoc()['Create Table'];$ddl=preg_replace('/^\s*CONSTRAINT[^\n]+\n/m','',$ddl);$ddl=str_replace(",\n)","\n)",$ddl);$fixtureDb->query(str_replace('CREATE TABLE','CREATE TEMPORARY TABLE',$ddl));
 if(in_array($table,['course_list','subject_list','year_level'],true))foreach($live->query("SELECT * FROM `$table`") as $row){$v=array_map(fn($v)=>$v===null?'NULL':"'".$fixtureDb->real_escape_string($v)."'",array_values($row));$fixtureDb->query("INSERT INTO `$table` (`".implode('`,`',array_keys($row))."`) VALUES(".implode(',',$v).")");}
}
$fixtureDb->query("INSERT INTO acad_info(school_year,semester) VALUES('2097-2098','First Semester'),('2098-2099','First Semester')");
$programs=$fixtureDb->query("SELECT id,name,description FROM course_list WHERE description IN ('BSCS','BSHM','BSCrim') AND status=1 AND delete_flag=0 ORDER BY id")->fetch_all(MYSQLI_ASSOC);$identities=[];
foreach($programs as $index=>$program){$student=970001+$index;$identities[$student]=$program;$name=$fixtureDb->real_escape_string($program['name']);$course=(int)$program['id'];
 $fixtureDb->query("INSERT INTO student_list(id,student_id,firstname,lastname,course,year,status) VALUES($student,'UNCHANGED-$student','Actual curriculum','Fixture $student','$name','1st Year',2)");
 $fixtureDb->query("INSERT INTO academic_history(student_id,dor,course,year,semester,school_year,status,end_status) VALUES($student,'2097-07-01','$name','1st Year','First Semester','2097-2098',2,1)");
 foreach($fixtureDb->query("SELECT * FROM subject_list WHERE course_id=$course AND year_level='1st Year' AND status=1") as $subject){$sem=$fixtureDb->real_escape_string($subject['semester']);$fixtureDb->query("INSERT INTO subjects_history(student_id,subject_code,prelim_grade,midterm_grade,initial_grade,final_grade_1,final_approval_status,semester,academic_year,year_level) VALUES($student,".(int)$subject['id'].",'85','85','85','85.00','approved','$sem','2097-2098','1st Year')");}
}
$_SESSION['userdata']=['id'=>1,'type'=>1,'login_type'=>1];$_POST=['academic_year'=>'2098-2099','semester'=>'First Semester'];$result=json_decode($master->update_student_progression(),true);
$check($result['status']==='success' && $result['applied']===3,'Three real curricula progress');$evidence=[];
foreach($result['subject_enrollment']['students'] as $outcome){$student=$outcome['student_id'];$program=$identities[$student];$course=(int)$program['id'];$ids=array_column($outcome['added'],'id');
 $catalog=$fixtureDb->query("SELECT * FROM subject_list WHERE course_id=$course AND year_level='2nd Year' AND ".StudentSubjectContext::semesterSql('semester')."='First Semester' AND status=1")->fetch_all(MYSQLI_ASSOC);
 $check(count($ids)>0,'Real '.$program['description'].' curriculum has auto-enrolled subjects');
 $check(count($ids)+count($outcome['blocked'])===count($catalog),'All applicable '.$program['description'].' subjects accounted for');
 foreach($catalog as $subject)if(trim((string)$subject['prerequisite'])==='' || strcasecmp(trim($subject['prerequisite']),'None')===0)$check(in_array($subject['id'],$ids),$program['description'].' no-prerequisite '.$subject['code'].' auto-enrolled');
 foreach($outcome['added'] as $subject){$check((int)$subject['course_id']===$course && $subject['year_level']==='2nd Year' && StudentSubjectContext::semester($subject['semester'])==='First Semester','Real subject matches new context');$check((int)$fixtureDb->query("SELECT COUNT(*) n FROM subject_for_report WHERE student_id=$student AND subject_code=".(int)$subject['id']." AND academic_year='2098-2099'")->fetch_assoc()['n']===1,'Actual curriculum subject enrollment exactly once');}
 $evidence[$program['description']]=['enrolled'=>array_map(fn($s)=>['id'=>$s['id'],'code'=>$s['code'],'title'=>$s['title']],$outcome['added']),'blocked'=>$outcome['blocked']];
 if($program['description']==='BSCrim'){$check(in_array(83,array_map('intval',$ids)),'LEA 1 is auto-enrolled');$check(count($outcome['blocked'])===1 && (int)$outcome['blocked'][0]['id']===88 && $outcome['blocked'][0]['status']==='missing','New LEA 1 enrollment cannot satisfy LEA 2 prerequisite without a completed grade');}
 echo $program['description'].': '.count($ids).' auto-enrolled; '.count($outcome['blocked'])." blocked.\n";
}
foreach($before as $table=>$expected)$check($hash($live,$table)===$expected,'Persistent '.$table.' preserved');
file_put_contents(__DIR__.'/../docs/PROGRESSION_EXISTING_CURRICULUM_TEST_RESULTS.json',json_encode($evidence,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES)."\n");
echo "PASS $checks actual BSCS, BSHM and BSCrim curriculum checks; temporary fixtures only.\n";
