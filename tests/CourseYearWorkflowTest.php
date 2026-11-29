<?php
if (PHP_SAPI!=='cli') { http_response_code(403); exit; }
$_SERVER['HTTP_HOST']='localhost';$_SERVER['REQUEST_METHOD']='GET';session_save_path(sys_get_temp_dir());
require_once __DIR__.'/../config.php';
ob_start();require_once __DIR__.'/../classes/Ajax.php';ob_end_clean();
set_error_handler(function($severity,$message,$file,$line){if(error_reporting()&$severity)throw new ErrorException($message,0,$severity,$file,$line);return false;});
$checks=0;
function cyCheck($ok,$label){global $checks;if(!$ok)throw new RuntimeException($label);$checks++;}
function cyReject($call,$label){try{$call();}catch(RuntimeException $e){cyCheck(true,$label);return;}throw new RuntimeException($label);}
$master=new Master();$dbTest=$master->conn;
$tables=['student_list','faculty_subject','faculty_student_subject','subject_list','subjects_history','subject_for_report','enrollment_requests','enrollment_request_subjects','users','user_actions','acad_info','grading_restriction','grade_submission_deadlines','announcements','student_notifications','academic_history'];
foreach($tables as $table){$ddl=$conn->query("SHOW CREATE TABLE `$table`")->fetch_assoc()['Create Table'];$ddl=preg_replace('/^\s*CONSTRAINT[^\n]+\n/m','',$ddl);$ddl=str_replace(",\n)","\n)",$ddl);$dbTest->query(str_replace('CREATE TABLE','CREATE TEMPORARY TABLE',$ddl));}
$dbTest->query("INSERT INTO acad_info (school_year,semester) VALUES ('2098-2099','1st Semester')");
$course=$conn->query('SELECT id,name,description FROM course_list WHERE status=1 AND delete_flag=0 ORDER BY id LIMIT 1')->fetch_assoc();
$year=$conn->query('SELECT year FROM year_level WHERE delete_flag=0 ORDER BY id LIMIT 1')->fetch_assoc()['year'];
$courseName=$dbTest->real_escape_string($course['name']);$yearEsc=$dbTest->real_escape_string($year);
foreach([900001,900002,900003] as $id)$dbTest->query("INSERT INTO student_list (id,student_id,firstname,lastname,course,year,status,student_type,section_id) VALUES ($id,'TEST-$id','Test','Student $id','$courseName','$yearEsc',1,'regular',NULL)");
foreach([910001,910002] as $id)$dbTest->query("INSERT INTO users (id,firstname,lastname,type,status) VALUES ($id,'Test','Faculty',4,1)");
foreach([920001,920002,920003] as $id)$dbTest->query("INSERT INTO subject_list (id,code,title,course_id,year_level,semester,prerequisite,status,unit) VALUES ($id,'TEST-$id','Test Subject',{$course['id']},'$yearEsc','1st Semester','',1,3)");
$dbTest->query("INSERT INTO faculty_subject (id,faculty_id,subject_id,section_id) VALUES (930001,910001,920001,0),(930002,910002,920001,0),(930003,910002,920002,0),(930004,910001,920003,0)");
foreach([900001,900002] as $id){
 $dbTest->query("INSERT INTO enrollment_requests (student_id,academic_year,semester,status) VALUES ($id,'2098-2099','1st Semester','Approved')");
 foreach([920001,920002,920003] as $subject)$dbTest->query("INSERT INTO subject_for_report (student_id,subject_code,semester,year_level,academic_year,section_id) VALUES ($id,$subject,'1st Semester','$yearEsc','2098-2099',NULL)");
}
$service=new FacultySubjectStudents($dbTest);
cyCheck(count($service->students(930001,910001,true))===2,'Only approved subject enrollees are available');
$historyCount=(int)$dbTest->query('SELECT COUNT(*) n FROM subjects_history')->fetch_assoc()['n'];
$service->change(930001,910001,[900001]);
cyCheck($service->owns(910001,900001,920001,'2098-2099','1st Semester'),'Owner persisted without section');
cyCheck(count($service->students(930002,910002,true))===1,'Claimed student hidden from another faculty');
cyReject(fn()=>$service->change(930002,910002,[900001]),'Duplicate direct request rejected');
cyReject(fn()=>$service->change(930002,910001,[900002]),'Another faculty assignment rejected');
cyReject(fn()=>$service->change(930001,910001,[900003]),'Unapproved student rejected');
cyReject(fn()=>$service->change(930001,910001,[['900001']]),'Malformed student array rejected');
$dbTest->query('UPDATE student_list SET status=7 WHERE id=900002');
cyReject(fn()=>$service->change(930001,910001,[900002]),'Withdrawn student cannot be newly assigned');
$dbTest->query('UPDATE student_list SET status=1 WHERE id=900002');
$service->change(930003,910002,[900001]);
cyCheck($service->owns(910002,900001,920002,'2098-2099','1st Semester'),'Different subject can have different faculty');
cyCheck((int)$dbTest->query('SELECT COUNT(*) n FROM subjects_history')->fetch_assoc()['n']===$historyCount,'Assignment does not duplicate subject history');
$service->change(930001,910001,[900001],true);$service->change(930002,910002,[900001]);
cyCheck(!$service->owns(910001,900001,920001,'2098-2099','1st Semester'),'Removal releases ownership only');
cyCheck(count($service->students(930001,910001))===0,'Another faculty students not visible');
$dbTest->query("UPDATE subject_list SET prerequisite='TEST-920002' WHERE id=920003");
cyReject(fn()=>$service->change(930004,910001,[900002]),'Prerequisite enforced');
$dbTest->query("INSERT INTO subjects_history (id,student_id,subject_code,semester,year_level,academic_year) VALUES (940001,900001,920001,'1st Semester','$yearEsc','2098-2099')");
$_SESSION['userdata']=['id'=>910001,'type'=>4,'login_type'=>4];$_POST=['id'=>940001,'prelim_grade'=>'80'];
cyCheck(json_decode($master->save_grade(),true)['status']==='failed','Nonowner cannot save grade');
cyCheck(json_decode($master->save_subjects_history(),true)['status']==='failed','Faculty cannot bypass ownership through legacy history save');
cyCheck(json_decode($master->delete_subject_history(),true)['status']==='failed','Faculty cannot delete academic history');
$_SESSION['userdata']['id']=910002;
$dbTest->query("INSERT INTO grading_restriction (id,prelim,midterm,final,finalgrade) VALUES (1,1,1,1,0)");
foreach(['Prelim','Midterm','Final'] as $period)$dbTest->query("INSERT INTO grade_submission_deadlines (academic_year,semester,grading_period,start_date,deadline,status) VALUES ('2098-2099','1st Semester','$period',DATE_SUB(NOW(),INTERVAL 1 DAY),DATE_ADD(NOW(),INTERVAL 1 DAY),'Open')");
$_SESSION['_dl_announcement_sync']=time();
foreach([['prelim_grade'=>'80'],['midterm_grade'=>'85'],['initial_grade'=>'90']] as $change){$_POST=array_merge(['id'=>940001],$change);$r=json_decode($master->save_grade(),true);cyCheck($r['status']==='success','Owned grading period save');if(!isset($change['initial_grade']))cyCheck($r['final_grade']==='','No final grade with missing periods');}
cyCheck($r['final_grade']==='85.00','Final computation unchanged');
$dbTest->query("UPDATE grading_restriction SET midterm=0,final=0");
$_SESSION['_dl_announcement_sync']=time();$_POST=['subject_id'=>930002];
cyCheck(json_decode($master->submit_for_verification(),true)['status']==='success','Subject-based submission');
cyCheck($dbTest->query('SELECT prelim_verification_status FROM subjects_history WHERE id=940001')->fetch_assoc()['prelim_verification_status']==='submitted','Owned grade submitted');
$_SESSION['userdata']=['id'=>1,'type'=>1,'login_type'=>1];$_POST=['id'=>940001,'period'=>'prelim'];
cyCheck(json_decode($master->approve_grade(),true)['status']==='success','Registrar verification unchanged');
$dbTest->query("UPDATE subjects_history SET midterm_verification_status='verified',finals_verification_status='submitted' WHERE id=940001");
$_POST=['id'=>940001,'period'=>'final'];cyCheck(json_decode($master->approve_grade(),true)['status']==='success','Registrar approves Final period');
cyCheck($dbTest->query('SELECT final_approval_status FROM subjects_history WHERE id=940001')->fetch_assoc()['final_approval_status']==='approved','Period approvals automatically release calculated grade');
$dbTest->query("UPDATE grade_submission_deadlines SET deadline=DATE_SUB(NOW(),INTERVAL 1 HOUR)");
$_SESSION['userdata']=['id'=>910002,'type'=>4,'login_type'=>4];$_POST=['subject_id'=>930002];
cyCheck(json_decode($master->submit_for_verification(),true)['status']==='failed','Closed deadline blocks submission');
$dbTest->query("UPDATE acad_info SET school_year='2099-2100'");
$dbTest->query("INSERT INTO enrollment_requests (student_id,academic_year,semester,status) VALUES (900001,'2099-2100','1st Semester','Approved')");
$dbTest->query("INSERT INTO subject_for_report (student_id,subject_code,semester,year_level,academic_year) VALUES (900001,920001,'1st Semester','$yearEsc','2099-2100')");
$service->change(930001,910001,[900001]);
cyCheck($service->owns(910001,900001,920001,'2099-2100','1st Semester'),'New academic year permits different ownership');
cyCheck(!$service->owns(910001,900001,920001,'2098-2099','1st Semester'),'Historical ownership remains private');
$dbTest->query("UPDATE acad_info SET semester='2nd Semester'");
$dbTest->query("UPDATE subject_list SET semester='2nd Semester' WHERE id=920001");
$dbTest->query("INSERT INTO enrollment_requests (student_id,academic_year,semester,status) VALUES (900001,'2099-2100','2nd Semester','Approved')");
$dbTest->query("INSERT INTO subject_for_report (student_id,subject_code,semester,year_level,academic_year) VALUES (900001,920001,'2nd Semester','$yearEsc','2099-2100')");
$service->change(930002,910002,[900001]);
cyCheck($service->owns(910002,900001,920001,'2099-2100','2nd Semester'),'New semester permits different faculty');
$dbTest->query("UPDATE acad_info SET semester='1st Semester'");
$dbTest->query("UPDATE subject_list SET semester='1st Semester' WHERE id=920001");
// A missing historical section must not change progression eligibility.
$progressStudent=$dbTest->query('SELECT * FROM student_list WHERE id=900002')->fetch_assoc();
$withNoSection=$master->_evaluate_progression($progressStudent,'2100-2101','1st Semester');
$progressStudent['section_id']=999999;
cyCheck($withNoSection===$master->_evaluate_progression($progressStudent,'2100-2101','1st Semester'),'Progression independent of section');
cyCheck($withNoSection['course']===$course['name'],'Progression retains course');
// Real enrollment approval with no section, including subject ledger and ID generation.
class CourseYearTestAjax extends Ajax { public function __destruct(){} }
$ajaxTest=new CourseYearTestAjax();$ajaxTest->conn=$dbTest;
$_SESSION['userdata']=['id'=>1,'type'=>1,'login_type'=>1];
$dbTest->query("INSERT INTO enrollment_requests (id,student_id,academic_year,semester,status,student_type,enrollment_source) VALUES (950001,900003,'2099-2100','1st Semester','Pending Review','regular','NEW_STUDENT_PORTAL')");
$dbTest->query("UPDATE student_list SET student_id=NULL WHERE id=900003");
$_POST=['request_id'=>950001,'subject_ids'=>[920001],'remarks'=>''];
$r=json_decode($ajaxTest->approve_enrollment(),true);cyCheck($r['status']==='success','Approval without section: '.json_encode($r));
$saved=$dbTest->query('SELECT student_id,section_id FROM student_list WHERE id=900003')->fetch_assoc();
cyCheck(strpos($saved['student_id'],'2099-')===0 && $saved['section_id']===null,'ID generated and section not required');
cyCheck($dbTest->query('SELECT id FROM subject_for_report WHERE student_id=900003 AND subject_code=920001')->num_rows===1,'Approval writes one real subject enrollment');
cyCheck($dbTest->query("SELECT id FROM academic_history WHERE student_id=900003 AND school_year='2099-2100' AND year='$yearEsc'")->num_rows===1,'Approval creates a permanent period snapshot');
// Enrollment approval must not replace established Irregular standing with
// Regular merely because the application has student_type=regular.
$dbTest->query("INSERT INTO academic_history (student_id,dor,course,semester,year,school_year,status,end_status) VALUES (900002,'2097-01-01','$courseName','1st Semester','$yearEsc','2097-2098',2,1)");
$olderStanding=$dbTest->query("SELECT * FROM academic_history WHERE student_id=900002 AND school_year='2097-2098'")->fetch_all(MYSQLI_ASSOC);
foreach ([1,2] as $approvalRole) {
    $_SESSION['userdata']=['id'=>1,'type'=>$approvalRole,'login_type'=>$approvalRole];
    $requestId=950001+$approvalRole; $approvalAy=(2100+$approvalRole).'-'.(2101+$approvalRole);
    $dbTest->query('UPDATE student_list SET status=2 WHERE id=900002');
    $dbTest->query("INSERT INTO enrollment_requests (id,student_id,academic_year,semester,status,student_type,enrollment_source) VALUES ($requestId,900002,'$approvalAy','1st Semester','Pending Review','regular','STUDENT_PORTAL')");
    $_POST=['request_id'=>$requestId,'subject_ids'=>[920001],'remarks'=>''];
    $r=json_decode($ajaxTest->approve_enrollment(),true);
    cyCheck($r['status']==='success','Irregular student can be approved by role '.$approvalRole.': '.json_encode($r));
    cyCheck((int)$dbTest->query('SELECT status FROM student_list WHERE id=900002')->fetch_assoc()['status']===2,'Approval preserves established academic standing');
    cyCheck((int)$dbTest->query("SELECT status FROM academic_history WHERE student_id=900002 AND school_year='$approvalAy'")->fetch_assoc()['status']===2,'New period snapshot preserves Irregular standing');
    cyCheck($olderStanding===$dbTest->query("SELECT * FROM academic_history WHERE student_id=900002 AND school_year='2097-2098'")->fetch_all(MYSQLI_ASSOC),'Older academic standing remains unchanged');
}
foreach ([['regular',0,1,'Pending Review'],['transferee',0,4,'Pending Approval'],['transferee',2,2,'Pending Approval']] as $caseIndex=>[$admissionType,$standing,$expectedStanding,$requestStatus]) {
    $studentId=900010+$caseIndex; $requestId=950010+$caseIndex;
    $_SESSION['userdata']=['id'=>1,'type'=>2,'login_type'=>2];
    $dbTest->query("INSERT INTO student_list (id,student_id,firstname,lastname,course,year,status,student_type) VALUES ($studentId,'TEST-$studentId','Academic','Fixture $caseIndex','$courseName','$yearEsc',$standing,'$admissionType')");
    $dbTest->query("INSERT INTO enrollment_requests (id,student_id,academic_year,semester,status,student_type,enrollment_source) VALUES ($requestId,$studentId,'2103-2104','1st Semester','$requestStatus','$admissionType','NEW_STUDENT_PORTAL')");
    if ($admissionType==='transferee') $dbTest->query("INSERT INTO enrollment_request_subjects (request_id,subject_code,selection_stage,selection_status) VALUES ($requestId,920001,'evaluation','eligible')");
    $_POST=['request_id'=>$requestId,'subject_ids'=>[920001],'remarks'=>''];
    $r=json_decode($ajaxTest->approve_enrollment(),true);
    cyCheck($r['status']==='success','Initial/transferee academic standing approval: '.json_encode($r));
    cyCheck((int)$dbTest->query("SELECT status FROM student_list WHERE id=$studentId")->fetch_assoc()['status']===$expectedStanding,'New defaults retained; admission type cannot overwrite existing Irregular');
    cyCheck((int)$dbTest->query("SELECT status FROM academic_history WHERE student_id=$studentId AND school_year='2103-2104'")->fetch_assoc()['status']===$expectedStanding,'Approved snapshot has established academic standing');
}
// Structured address hierarchy, same-as-present, tampering, and legacy prefill.
$geo=StudentAddress::data();$p=$geo['provinces'][0];$c=array_values(array_filter($geo['municipalities'],fn($r)=>$r['province']===$p['id']))[0];$b=array_values(array_filter($geo['barangays'],fn($r)=>$r['municipality']===$c['id']))[0];
$post=['present_province_code'=>$p['id'],'present_municipality_code'=>$c['id'],'present_barangay_code'=>$b['id'],'same_as_present'=>'1'];
$address=StudentAddress::validate($post);cyCheck($address['present_address']===$address['permanent_address'],'Server copies same-as-present');
cyCheck(StudentAddress::prefill($address)['present_barangay_code']===$b['id'],'Saved address reconstructs');
cyCheck(StudentAddress::prefill(['present_address'=>$address['present_address']])['present_barangay_code']===$b['id'],'Exact legacy address reconstructs');
foreach(['present_province_code','present_municipality_code','present_barangay_code'] as $field){try{StudentAddress::validate(array_merge($post,[$field=>'9999999999']));throw new RuntimeException('Invalid code accepted');}catch(InvalidArgumentException $e){cyCheck(true,'Invalid code rejected');}}
$otherCity=array_values(array_filter($geo['municipalities'],fn($r)=>$r['province']!==$p['id']))[0];
try{StudentAddress::validate(array_merge($post,['present_municipality_code'=>$otherCity['id']]));throw new RuntimeException('Wrong parent accepted');}catch(InvalidArgumentException $e){cyCheck(true,'Valid IDs with wrong parent rejected');}
$otherBarangay=array_values(array_filter($geo['barangays'],fn($r)=>$r['municipality']===$otherCity['id']))[0];
$independent=array_merge($post,['same_as_present'=>'','permanent_province_code'=>$otherCity['province'],'permanent_municipality_code'=>$otherCity['id'],'permanent_barangay_code'=>$otherBarangay['id']]);
$independentAddress=StudentAddress::validate($independent);
cyCheck($independentAddress['present_address']!==$independentAddress['permanent_address'],'Independent permanent address accepted');
require_once __DIR__.'/../classes/EnrollmentFields.php';
$httpFields=array_fill_keys(EnrollmentFields::required(true),'Test information');
$httpFields=array_merge($httpFields,['id'=>'900003','contact'=>'09171234567','guardian_number'=>'09981234567','guardian_relationship'=>'Aunt','email'=>'fixture@example.com','gender'=>'Male','civil_status'=>'Single','preferred_contact'=>'3','student_type'=>'regular','dob'=>'2001-02-03']);
foreach(['classes/Login.php?f=submit_enrollment_form','classes/Master.php?f=save_student'] as $endpoint){
 $ch=curl_init('http://localhost/rmis/'.$endpoint);
 curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query(array_merge($httpFields,$post,['contact'=>'09171234567','present_municipality_code'=>$otherCity['id'],'firstname'=>'Validation','lastname'=>'Test','course'=>$course['name'],'year'=>$year])),CURLOPT_TIMEOUT=>15]);
 $response=json_decode(curl_exec($ch),true);curl_close($ch);
 cyCheck(($response['status']??'')==='failed' && strpos($response['msg'],'geographic combination')!==false,'HTTP geographic tampering rejected');
}
$_SESSION=[];session_destroy();echo "PASS: $checks course/year, assignment, privacy, grades, deadline, approval and address checks using temporary tables.\n";
