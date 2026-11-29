<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
$_SERVER['HTTP_HOST']='localhost';$_SERVER['REQUEST_METHOD']='GET';session_save_path(sys_get_temp_dir());
require_once __DIR__.'/../config.php';
require_once __DIR__.'/../classes/Master.php';
set_error_handler(function($severity,$message,$file,$line){if(error_reporting()&$severity)throw new ErrorException($message,0,$severity,$file,$line);return false;});
$checks=0;$check=function($ok,$label)use(&$checks){if(!$ok)throw new RuntimeException($label);$checks++;};
$master=new Master();$fixtureDb=$master->conn;$live=$conn;
$tables=['subjects_history','student_list','subject_list','subject_for_report','users','user_actions','student_notifications','course_list','year_level'];$original=[];
foreach($tables as $table){
 $original[$table]=hash('sha256',json_encode($live->query("SELECT * FROM `$table` ORDER BY id")->fetch_all(MYSQLI_ASSOC)));
 $ddl=$live->query("SHOW CREATE TABLE `$table`")->fetch_assoc()['Create Table'];
 $ddl=preg_replace('/^\s*CONSTRAINT[^\n]+\n/m','',$ddl);$ddl=str_replace(",\n)","\n)",$ddl);
 $fixtureDb->query(str_replace('CREATE TABLE','CREATE TEMPORARY TABLE',$ddl));
}
$_SESSION['userdata']=['id'=>1,'type'=>1,'login_type'=>1];
$fixtureDb->query("INSERT INTO users(id,firstname,lastname,type,status) VALUES(9001,'Fixture','Faculty',4,1)");
$fixtureDb->query("INSERT INTO course_list(id,name,description,status) VALUES(9001,'BSCS','Computer Science',1)");
$fixtureDb->query("INSERT INTO year_level(id,year,alt) VALUES(9001,'1st Year','1')");
$fixtureDb->query("INSERT INTO subject_list(id,code,title,unit,course_id,semester,year_level) VALUES(9001,'TEST','Approval',3,9001,'First Semester','1st Year')");
foreach([9001,9002,9003] as $id){
 $fixtureDb->query("INSERT INTO student_list(id,student_id,firstname,lastname,course,year,status) VALUES($id,'FIXTURE-$id','Student','$id','BSCS','1st Year',1)");
 $fixtureDb->query("INSERT INTO subjects_history(id,student_id,subject_code,academic_year,semester,year_level) VALUES($id,$id,9001,'2097-2098','First Semester','1st Year')");
 $fixtureDb->query("INSERT INTO subject_for_report(student_id,subject_code,academic_year,semester,year_level) VALUES($id,9001,'2097-2098','First Semester','1st Year')");
}
$row=function($id)use($fixtureDb){return $fixtureDb->query("SELECT * FROM subjects_history WHERE id=$id")->fetch_assoc();};
$call=function($post)use($master){$_POST=$post;return json_decode($master->approve_grade(),true);};
$render=function($file,$get=[])use($fixtureDb){global $conn,$_settings; $previous=$conn;$conn=$fixtureDb;$_GET=$get;ob_start();try{include __DIR__.'/../'.$file;return ob_get_contents();}finally{ob_end_clean();$conn=$previous;}};
$xpath=function($html){$doc=new DOMDocument();@$doc->loadHTML($html);return new DOMXPath($doc);};
$pending=function($expected)use($render,$xpath,$check){
 $nav=$xpath($render('admin/inc/navigation.php'));
 $badges=$nav->query('//a[contains(@href,"page=grade/for_verification")]/p/span[contains(@class,"badge")]');
 $check($expected ? $badges->length===1 && (int)$badges->item(0)->textContent===$expected : $badges->length===0,"Sidebar pending count $expected");
 $html=$render('admin/grade/for_verification.php');$list=$xpath($html);
 $check($list->query('//button[contains(@class,"approve_grade")]')->length===$expected,"Verification list count $expected");
 $check(strpos($html,">$expected pending</span>")!==false,"Verification header count $expected");
};
$logs=function()use($fixtureDb){return (int)$fixtureDb->query("SELECT COUNT(*) n FROM user_actions WHERE module='Grade Verification'")->fetch_assoc()['n'];};
// Already-approved C never contributes; pending A Prelim and B Midterm do.
$fixtureDb->query("UPDATE subjects_history SET prelim_grade='80',prelim_verification_status='submitted',prelim_submitted_by=9001,verification_status='verified' WHERE id=9001");
$fixtureDb->query("UPDATE subjects_history SET prelim_grade='80',prelim_verification_status='verified',midterm_grade='85',midterm_verification_status='submitted',midterm_submitted_by=9001,verification_status='verified' WHERE id=9002");
$fixtureDb->query("UPDATE subjects_history SET prelim_grade='90',prelim_verification_status='verified',verification_status='verified' WHERE id=9003");
$pending(2);
$check($call(['id'=>9001])['msg']==='Invalid grade verification request.','Reproduces original Grades View missing-period failure');
$payloads=json_decode(file_get_contents(__DIR__.'/../tmp/grade-approval-request-payloads.json'),true);
$payload=function($source,$period,$id)use($payloads){foreach($payloads as $p)if($p['source']===$source && $p['period']===$period)return ['id'=>$id,'period'=>$p['period']];throw new RuntimeException('Missing actual JS payload');};
$check($call($payload('for_verification.php','prelim',9001))['status']==='success','Approve A Prelim via verification payload');$pending(1);
$check($row(9001)['prelim_verification_status']==='verified' && trim((string)$row(9001)['midterm_grade'])==='' && trim((string)$row(9001)['initial_grade'])==='','Prelim alone approved, future periods untouched');
$view=$xpath($render('admin/grade/admin_grade.php',['studentId'=>9001,'trueYear'=>'2097-2098']));
$check($view->query('//button[contains(@class,"period_approve_grade")]')->length===0,'Grades View removes approved Prelim action');
$check($view->query('//span[contains(@class,"badge-success") and text()="Approved"]')->length===1,'Grades View shows same approved Prelim');
$check($call($payload('admin_grade.php','midterm',9002))['status']==='success','Approve B Midterm via Grades View payload');$pending(0);
$check($row(9002)['prelim_verification_status']==='verified' && $row(9002)['midterm_verification_status']==='verified' && $row(9002)['finals_verification_status']==='pending','Mixed periods remain independent');
$check($logs()===2,'Exactly one audit per actual approval');
$before=$logs();$notificationCount=$fixtureDb->query('SELECT COUNT(*) n FROM student_notifications')->fetch_assoc()['n'];
$check(strpos($call($payload('admin_grade.php','prelim',9001))['msg'],'already verified')!==false,'Second route clearly returns already-approved state');
$check($logs()===$before && $fixtureDb->query('SELECT COUNT(*) n FROM student_notifications')->fetch_assoc()['n']===$notificationCount,'Repeat approval creates no log or notification');$pending(0);
// Three pending periods on one row must count three, then two, one, zero.
$fixtureDb->query("UPDATE subjects_history SET prelim_grade='80',midterm_grade='85',initial_grade='90',prelim_verification_status='submitted',midterm_verification_status='submitted',finals_verification_status='submitted',prelim_submitted_by=9001,midterm_submitted_by=9001,finals_submitted_by=9001 WHERE id=9003");
$pending(3);
foreach(['prelim','midterm','final'] as $i=>$period){
 $source=$i===1?'admin_grade.php':'for_verification.php';
 $check($call($payload($source,$period,9003))['status']==='success',"Approve $period using actual $source payload");$pending(2-$i);
 $check($logs()===3+$i,'Audit increments only for changed period');
}
$check($row(9003)['final_grade_1']==='85.00' && $row(9003)['final_approval_status']==='approved','Existing calculated final grade release preserved');
$check($call(['id'=>9002,'period'=>'final'])['status']==='failed','Blank unsubmitted Final cannot be approved');
foreach([2,3,4,5] as $type){$_SESSION['userdata']['type']=$type;$check($call(['id'=>9002,'period'=>'final'])['status']==='failed',"Role $type cannot approve");}
$_SESSION['userdata']['type']=1;
$audit=$fixtureDb->query("SELECT * FROM user_actions WHERE module='Grade Verification' ORDER BY id LIMIT 1")->fetch_assoc();
$check(strpos(json_encode($audit),'Student: 9001')!==false && strpos(json_encode($audit),'AY: 2097-2098')!==false && strpos(json_encode($audit),'First Semester')!==false,'Audit retains exact student subject period and academic context');
foreach($original as $table=>$hash)$check(hash('sha256',json_encode($live->query("SELECT * FROM `$table` ORDER BY id")->fetch_all(MYSQLI_ASSOC)))===$hash,"Live $table unchanged");
echo "PASS $checks approval synchronization, rendered badge/list, period, audit and historical preservation checks; temporary tables only.\n";
