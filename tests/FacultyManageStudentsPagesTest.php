<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
ob_start();require_once __DIR__.'/../initialize.php';require_once __DIR__.'/../classes/FacultySubjectStudents.php';
$liveDb=new mysqli(DB_SERVER,DB_USERNAME,DB_PASSWORD,DB_NAME,DB_PORT);$service=new FacultySubjectStudents($liveDb);$checks=0;
$check=function($ok,$label)use(&$checks){if(!$ok)throw new RuntimeException($label);$checks++;};
$hash=function($table)use($liveDb){return hash('sha256',json_encode($liveDb->query("SELECT * FROM `$table` ORDER BY id")->fetch_all(MYSQLI_ASSOC)));};
$protected=[];foreach(['student_list','academic_history','subject_for_report','subjects_history','enrollment_requests','faculty_student_subject'] as $table)$protected[$table]=$hash($table);
$uiFile=__DIR__.'/../admin/faculty/index.php';$uiHash=hash_file('sha256',$uiFile);
session_save_path('C:/xampp/tmp');session_id(bin2hex(random_bytes(24)));session_start();$session=session_id();session_write_close();
$role=function($user)use($session){session_id($session);session_start();$_SESSION=['userdata'=>$user,'_presence_heartbeat'=>time(),'_dl_announcement_sync'=>time()];$_SESSION['userdata']['login_type']=$user['type'];session_write_close();};
$get=function($path)use($session){$c=curl_init('http://localhost/rmis/'.$path);curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIE=>'PHPSESSID='.$session,CURLOPT_TIMEOUT=>15]);$body=curl_exec($c);$code=curl_getinfo($c,CURLINFO_HTTP_CODE);curl_close($c);return [$body,$code];};
try{
 foreach(['BSCS','BSCrim'] as $program){
  $fs=$liveDb->query("SELECT fs.id,fs.faculty_id FROM faculty_subject fs JOIN subject_list s ON s.id=fs.subject_id JOIN course_list c ON c.id=s.course_id JOIN users u ON u.id=fs.faculty_id AND u.status=1 WHERE c.description='$program' AND s.year_level='3rd Year' AND s.semester='First Semester' AND (s.prerequisite='' OR s.prerequisite='None') ORDER BY fs.id LIMIT 1")->fetch_assoc();
  $check((bool)$fs,'Actual Faculty subject '.$program);
  $user=$liveDb->query('SELECT id,firstname,lastname,username,type,status FROM users WHERE id='.(int)$fs['faculty_id'])->fetch_assoc();$role($user);
  [$html,$code]=$get('admin/?page=faculty/manage_students&id='.(int)$fs['id']);
  $check($code===200,'Faculty Manage Students HTTP '.$program);$check(!preg_match('/(?:Warning|Notice|Fatal error|Deprecated):/',strip_tags($html)),'Clean Faculty page '.$program);
  $doc=new DOMDocument();@$doc->loadHTML($html);$x=new DOMXPath($doc);
  $check($x->query('//form[contains(@class,"faculty-students-form")]')->length===2,'Original add/remove controls '.$program);
  $check($x->query('//form[contains(@class,"faculty-students-form")][1]//thead/tr/th')->length===4,'Original four columns '.$program);
  $actual=[];foreach($x->query('//form[contains(@class,"faculty-students-form")][1]//input[@name="students[]"]') as $input)$actual[]=(int)$input->getAttribute('value');
  $expected=array_map('intval',array_column($service->students((int)$fs['id'],(int)$fs['faculty_id'],true),'id'));sort($actual);sort($expected);
  $check($actual===$expected,'Actual Faculty list reflects current eligible/unassigned '.$program.' students');
  $check($x->query('//form[contains(@class,"faculty-students-form")][1]//button[@disabled]')->length===(count($actual)?0:1),'Add Students enabled exactly when candidates exist '.$program);
  foreach($service->students((int)$fs['id'],(int)$fs['faculty_id'],true) as $row){$check($row['year']==='3rd Year','Period-specific year '.$program);$check(strpos($html,htmlspecialchars($row['student_id'],ENT_QUOTES,'UTF-8'))!==false,'Student number visible '.$program);}
 }
 $role(['id'=>1,'type'=>1,'status'=>1]);[$body,$code]=$get('admin/faculty/manage_students.php?id=28');$check($code===403,'Registrar cannot manage Faculty association');
 foreach($protected as $table=>$before)$check($hash($table)===$before,'Live page preserves '.$table);
 $check(hash_file('sha256',$uiFile)===$uiHash,'Subject & Section table/menu unchanged');
 echo "PASS $checks live Faculty page, role, layout and data-preservation checks.\n";
}finally{session_id($session);session_start();$_SESSION=[];session_destroy();}
