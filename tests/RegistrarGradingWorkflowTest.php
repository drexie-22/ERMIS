<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
$_SERVER['HTTP_HOST']='localhost';$_SERVER['REQUEST_METHOD']='GET';session_save_path(sys_get_temp_dir());
require_once __DIR__.'/../config.php';
require_once __DIR__.'/../classes/Master.php';
ob_start();require_once __DIR__.'/../classes/Ajax.php';ob_end_clean();
set_error_handler(function($severity,$message,$file,$line){if(error_reporting()&$severity)throw new ErrorException($message,0,$severity,$file,$line);return false;});
$checks=0;
function gradingCheck($ok,$label){global $checks;if(!$ok)throw new RuntimeException($label);$checks++;}
$master=new Master();$fixtureDb=$master->conn;
$tables=['student_list','faculty_subject','faculty_student_subject','subject_list','subjects_history','subject_for_report','users','user_actions','acad_info','grading_restriction','grade_submission_deadlines','announcements','student_notifications','academic_history','enrollment_requests','enrollment_request_subjects'];
$original=[];
foreach($tables as $table){
 $rows=$conn->query("SELECT * FROM `$table` ORDER BY id")->fetch_all(MYSQLI_ASSOC);$original[$table]=hash('sha256',json_encode($rows));
 $ddl=$conn->query("SHOW CREATE TABLE `$table`")->fetch_assoc()['Create Table'];
 $ddl=preg_replace('/^\s*CONSTRAINT[^\n]+\n/m','',$ddl);$ddl=str_replace(",\n)","\n)",$ddl);
 $fixtureDb->query(str_replace('CREATE TABLE','CREATE TEMPORARY TABLE',$ddl));
}
$_SESSION['_dl_announcement_sync']=time();
$fixtureDb->query("INSERT INTO acad_info(school_year,semester) VALUES('2097-2098','First Semester')");
$fixtureDb->query("INSERT INTO grading_restriction(id,prelim,midterm,final,finalgrade) VALUES(1,0,0,0,0)");
$fixtureDb->query("INSERT INTO users(id,firstname,lastname,type,status) VALUES(9001,'Test','Faculty',4,1)");
$fixtureDb->query("INSERT INTO subject_list(id,code,title,unit,course_id,semester,year_level) VALUES(9001,'TEST','Grading',3,1,'First Semester','1st Year')");
$fixtureDb->query("INSERT INTO faculty_subject(id,faculty_id,subject_id,section_id) VALUES(9001,9001,9001,0)");
foreach([9001,9002,9003,9004] as $id){
 $fixtureDb->query("INSERT INTO student_list(id,student_id,firstname,lastname,course,year,status) VALUES($id,'TEST-$id','Test','Student $id','Test','1st Year',1)");
 $fixtureDb->query("INSERT INTO subjects_history(id,student_id,subject_code,academic_year,semester,year_level) VALUES($id,$id,9001,'2097-2098','First Semester','1st Year')");
 $fixtureDb->query("INSERT INTO subject_for_report(student_id,subject_code,academic_year,semester,year_level) VALUES($id,9001,'2097-2098','First Semester','1st Year')");
 $fixtureDb->query("INSERT INTO faculty_student_subject(faculty_subject_id,faculty_id,student_id,subject_id,academic_year,semester) VALUES(9001,9001,$id,9001,'2097-2098','First Semester')");
}
function gradingRole($type){$_SESSION['userdata']=['id'=>$type===4?9001:1,'type'=>$type,'login_type'=>$type];}
function gradingCall($method,$post){global $master;$_POST=$post;return json_decode($master->$method(),true);}
function gradingRow($id){global $fixtureDb;return $fixtureDb->query("SELECT * FROM subjects_history WHERE id=$id")->fetch_assoc();}
function gradingWindow($period){
 gradingRole(1);
 $r=gradingCall('save_deadline',['academic_year'=>'2097-2098','semester'=>'First Semester','grading_periods'=>[$period],'start_date'=>date('Y-m-d H:i:s',time()-3600),'deadline'=>date('Y-m-d H:i:s',time()+3600)]);
 gradingCheck($r['status']==='success',"Registrar saves $period window");
}
gradingRole(4);
gradingCheck(gradingCall('save_grade',['id'=>9001,'prelim_grade'=>'1.75'])['status']==='failed','Closed Prelim blocks actual save');
gradingWindow('Prelim');
foreach([1,2] as $iteration){$state=$master->evaluateGradingStatus();gradingCheck($state['grading_period']==='Prelim' && $state['submission_allowed'],'Prelim stays open on repeated evaluation');}
gradingCheck((int)$fixtureDb->query('SELECT midterm+final n FROM grading_restriction')->fetch_assoc()['n']===0,'Opening Prelim preserves closed future periods');
gradingRole(4);
foreach([9001,9002,9003] as $id){$r=gradingCall('save_grade',['id'=>$id,'prelim_grade'=>'1.75','final_grade_1'=>'99']);gradingCheck($r['status']==='success' && $r['final_grade']==='','Only Prelim saved; forged final ignored');}
gradingCheck(gradingCall('save_grade',['id'=>9001,'midterm_grade'=>'2.00'])['status']==='failed','Closed Midterm blocks direct save');
gradingCheck(gradingCall('submit_for_verification',['subject_id'=>9001])['status']==='success','Faculty submits decimal Prelim');
foreach([9001,9002,9003] as $id)gradingCheck(gradingRow($id)['prelim_verification_status']==='submitted','Decimal Prelim is actually submitted');
gradingCheck(gradingRow(9004)['prelim_verification_status']==='pending','Blank row not submitted');
gradingCheck(gradingCall('approve_grade',['id'=>9001,'period'=>'prelim'])['status']==='failed','Faculty cannot approve');
gradingRole(1);
foreach([9001,9002,9003] as $id){gradingCheck(gradingCall('approve_grade',['id'=>$id,'period'=>'prelim'])['status']==='success','Registrar approves Prelim alone');gradingCheck(gradingRow($id)['prelim_verification_status']==='verified' && gradingRow($id)['final_grade_1']==='','Prelim approval persisted with blank future periods');}
gradingCheck(gradingCall('approve_grade',['id'=>9004,'period'=>'prelim'])['status']==='failed','No submission cannot be approved');
gradingRole(4);gradingCheck(gradingCall('save_grade',['id'=>9001,'prelim_grade'=>'2'])['status']==='failed','Approved Prelim locked even while open');
// Expiry transitions according to existing sequence, independent of grade approvals.
$fixtureDb->query("UPDATE grade_submission_deadlines SET start_date=DATE_SUB(NOW(),INTERVAL 2 HOUR),deadline=DATE_SUB(NOW(),INTERVAL 1 HOUR) WHERE grading_period='Prelim'");
$state=$master->evaluateGradingStatus();gradingCheck($state['grading_period']==='Midterm' && !$state['submission_allowed'],'Prelim expiry advances to Midterm but requires its window');
gradingRole(1);gradingCheck(gradingCall('save_grade_act',['id'=>1,'prelim'=>'1'])['status']==='failed','Expired Prelim cannot report false reopening success');
gradingWindow('Prelim');gradingCheck($master->evaluateGradingStatus()['grading_period']==='Prelim','Replacement deadline reopens previously expired Prelim');
gradingRole(1);gradingCheck(gradingCall('save_grade_act',['id'=>1,'prelim'=>'0'])['status']==='success','Explicit Prelim closure works');
gradingWindow('Midterm');gradingRole(4);
foreach([9002,9003] as $id)gradingCheck(gradingCall('save_grade',['id'=>$id,'midterm_grade'=>'2.00'])['status']==='success','Faculty enters Midterm independently');
gradingCall('submit_for_verification',['subject_id'=>9001]);gradingRole(1);
foreach([9002,9003] as $id){gradingCheck(gradingCall('approve_grade',['id'=>$id,'period'=>'midterm'])['status']==='success','Registrar independently approves Midterm');$row=gradingRow($id);gradingCheck($row['prelim_verification_status']==='verified' && $row['midterm_verification_status']==='verified' && $row['final_grade_1']==='','Earlier approval preserved and missing Final stays blank');}
$fixtureDb->query("UPDATE grade_submission_deadlines SET start_date=DATE_SUB(NOW(),INTERVAL 2 HOUR),deadline=DATE_SUB(NOW(),INTERVAL 1 HOUR) WHERE grading_period='Midterm'");
gradingCheck($master->evaluateGradingStatus()['grading_period']==='Final','Midterm expiry advances to Final');
gradingWindow('Final');gradingRole(4);
gradingCheck(gradingCall('save_grade',['id'=>9003,'initial_grade'=>'1.50'])['final_grade']==='1.75','Complete grades calculate exact equal average');
gradingCheck(gradingRow(9003)['final_approval_status']==='pending','Computed grade waits only for period approval');
gradingCall('submit_for_verification',['subject_id'=>9001]);gradingRole(1);
gradingCheck(gradingCall('approve_grade',['id'=>9003,'period'=>'final'])['status']==='success','Final period independently approved');
$row=gradingRow(9003);gradingCheck($row['final_approval_status']==='approved' && $row['final_grade_1']==='1.75' && $row['verification_status']==='approved','All approved periods automatically release calculated grade');
foreach(['prelim_verification_status','midterm_verification_status','finals_verification_status'] as $field)gradingCheck($row[$field]==='verified','All earlier approvals intact');
gradingCheck(gradingCall('final_approve_grade',['id'=>9003])['status']==='failed','Removed manual aggregate approval cannot be called');
gradingCheck(trim((string)gradingRow(9001)['midterm_grade'])==='' && trim((string)gradingRow(9002)['initial_grade'])==='' && trim((string)gradingRow(9004)['prelim_grade'])==='','Four students maintain independent completeness states');
// Bulk approval paths also release automatically and never approve empty future periods.
$fixtureDb->query("UPDATE subjects_history SET prelim_grade='80',midterm_grade='85',initial_grade='90',final_grade_1='',prelim_verification_status='submitted',midterm_verification_status='submitted',finals_verification_status='submitted',prelim_submitted_by=9001,midterm_submitted_by=9001,finals_submitted_by=9001 WHERE id=9004");
gradingCheck(gradingCall('approve_subject',['subject_code'=>9001,'faculty_id'=>9001,'academic_year'=>'2097-2098','semester'=>'First Semester','period'=>'prelim'])['status']==='success','Bulk selected Prelim approval');
gradingCheck(gradingRow(9004)['midterm_verification_status']==='submitted','Bulk Prelim does not approve Midterm');
gradingCheck(gradingCall('approve_all_grades',[])['status']==='success','Bulk all submitted approval');
gradingCheck(gradingRow(9004)['final_approval_status']==='approved' && gradingRow(9004)['final_grade_1']==='85.00','Bulk approval automatically releases percentage average');
// Independent manual controls and overlapping windows cannot reset other periods.
gradingWindow('Prelim');
$restrictions=$fixtureDb->query('SELECT * FROM grading_restriction')->fetch_assoc();
gradingCheck((int)$restrictions['prelim']===1 && (int)$restrictions['final']===1,'Reopening Prelim preserves existing Final control');
gradingCheck(gradingCall('save_grade_act',['id'=>1,'prelim'=>'0'])['status']==='success','Changing only Prelim succeeds');
gradingCheck((int)$fixtureDb->query('SELECT final FROM grading_restriction')->fetch_assoc()['final']===1,'Partial control request does not reset Final');
gradingWindow('Prelim');
$fixtureDb->query("UPDATE grade_submission_deadlines SET start_date=DATE_ADD(NOW(),INTERVAL 1 HOUR),deadline=DATE_ADD(NOW(),INTERVAL 2 HOUR) WHERE grading_period='Prelim'");
gradingCheck($master->evaluateGradingStatus()['grading_period']==='Final','Upcoming Prelim does not block independently open Final');
gradingRole(4);gradingCheck(gradingCall('submit_for_verification',['subject_id'=>9001,'period'=>'Prelim'])['status']==='failed','Explicit upcoming period submission denied');
gradingRole(1);
$beforeFlags=$fixtureDb->query('SELECT prelim,midterm,final FROM grading_restriction')->fetch_assoc();
gradingCheck(gradingCall('save_deadline',['academic_year'=>'2096-2097','semester'=>'First Semester','grading_periods'=>['Prelim'],'start_date'=>date('Y-m-d H:i:s',time()-3600),'deadline'=>date('Y-m-d H:i:s',time()+3600)])['status']==='success','Historical-year deadline can be saved without touching active flags');
gradingCheck($beforeFlags===$fixtureDb->query('SELECT prelim,midterm,final FROM grading_restriction')->fetch_assoc(),'Historical deadline does not open active Prelim');
gradingRole(2);gradingCheck(gradingCall('approve_grade',['id'=>9001,'period'=>'prelim'])['status']==='failed','Coordinator cannot approve grades');
gradingCheck(gradingCall('save_deadline',['academic_year'=>'2097-2098','semester'=>'First Semester'])['status']==='failed','Coordinator cannot manage windows');
gradingRole(4);$fixtureDb->query("UPDATE acad_info SET semester='Second Semester'");
gradingCheck(gradingCall('save_grade',['id'=>9002,'initial_grade'=>'90'])['status']==='failed','Historical semester protected');
// Render the actual Registrar table against isolated submitted-period rows.
$fixtureDb->query("UPDATE subjects_history SET prelim_verification_status='submitted',midterm_verification_status='pending',finals_verification_status='pending' WHERE id=9001");
$fixtureDb->query("UPDATE subjects_history SET midterm_verification_status='submitted',finals_verification_status='pending' WHERE id=9002");
gradingRole(1);$_GET=['studentId'=>9001,'trueYear'=>'2097-2098'];
$liveConnection=$conn;$conn=$fixtureDb;
ob_start();include __DIR__.'/../admin/grade/admin_grade.php';$html=ob_get_clean();
$conn=$liveConnection;
gradingCheck(!preg_match('/(?:Warning|Notice|Fatal error):/',strip_tags($html)),'Registrar table renders without warnings');
$doc=new DOMDocument();@$doc->loadHTML($html);$xpath=new DOMXPath($doc);
gradingCheck($xpath->query('//button[contains(@class,"period_approve_grade") and @data-period="prelim"]')->length===1,'Prelim-only row actually renders its approval control');
gradingCheck($xpath->query('//button[contains(@class,"period_approve_grade") and @data-period="midterm"]')->length===0,'Future blank period has no approval control');
gradingCheck($xpath->query('//button[contains(@class,"final_approve_grade")]')->length===0,'No calculated-grade approval button');
gradingCheck($xpath->query('//table[1]/thead/tr/th')->length===8,'Original eight Registrar columns retained');
$_GET=['studentId'=>9002,'trueYear'=>'2097-2098'];$conn=$fixtureDb;
ob_start();include __DIR__.'/../admin/grade/admin_grade.php';$html=ob_get_clean();$conn=$liveConnection;
$doc=new DOMDocument();@$doc->loadHTML($html);$xpath=new DOMXPath($doc);
gradingCheck($xpath->query('//button[contains(@class,"period_approve_grade") and @data-period="midterm"]')->length===1,'Midterm action rendered after earlier Prelim approval');
gradingCheck(strpos($html,'Prelim: <span')!==false && strpos($html,'>Approved</span>')!==false,'Registrar row shows earlier approval');
foreach($original as $table=>$hash)gradingCheck(hash('sha256',json_encode($conn->query("SELECT * FROM `$table` ORDER BY id")->fetch_all(MYSQLI_ASSOC)))===$hash,'Persistent '.$table.' unchanged');
echo "Registrar grading workflow: $checks checks passed; persistent data unchanged.\n";
