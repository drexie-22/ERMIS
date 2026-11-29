<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
ob_start();require_once __DIR__.'/../initialize.php';
$liveDb=new mysqli(DB_SERVER,DB_USERNAME,DB_PASSWORD,DB_NAME,DB_PORT);
$checks=0;$check=function($ok,$label)use(&$checks){if(!$ok)throw new RuntimeException($label);$checks++;};
$hash=function($table)use($liveDb){return hash('sha256',json_encode($liveDb->query("SELECT * FROM `$table` ORDER BY id")->fetch_all(MYSQLI_ASSOC)));};
$protected=[];
foreach(['student_list','academic_history','student_progression','subject_list','section_list','subject_for_report','subjects_history','faculty_subject','faculty_student_subject','enrollment_requests','enrollment_request_subjects','credited_units'] as $table)$protected[$table]=$hash($table);
$snapshot=$liveDb->query("SELECT ah.student_id,ah.school_year FROM academic_history ah JOIN student_list st ON st.id=ah.student_id AND st.delete_flag=0 ORDER BY ah.id LIMIT 1")->fetch_assoc();
session_save_path('C:/xampp/tmp');session_id(bin2hex(random_bytes(24)));session_start();$session=session_id();session_write_close();
$request=function($path,$post=null,$authenticated=true)use($session,$check){
 $c=curl_init('http://localhost/rmis/'.$path);$options=[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>15];
 if($authenticated)$options[CURLOPT_COOKIE]='PHPSESSID='.$session;
 if($post!==null){$options[CURLOPT_POST]=true;$options[CURLOPT_POSTFIELDS]=http_build_query($post);}
 curl_setopt_array($c,$options);$body=curl_exec($c);$code=curl_getinfo($c,CURLINFO_HTTP_CODE);curl_close($c);
 $check($body!==false&&!preg_match('/(?:Warning|Notice|Fatal error|Deprecated):/',strip_tags($body)),'Clean response '.$path);
 return [$code,$body];
};
$retired=['classroom','classroom/index','classroom/view_classroom','classroom/manage_classroom','classroom/new_manage_classroom','class','classes','class/view_class','./classroom/index','CLASSROOM/index.php'];
$direct=['admin/classroom/','admin/classroom/index.php','admin/classroom/view_classroom.php?id=1','admin/classroom/manage_classroom.php?id=1','admin/classroom/new_manage_classroom.php?id=1'];
try{
 [$code,$body]=$request('admin/login.php',null,false);$check($code===200,'Login page remains available');
 foreach([1,2,3,4,5] as $type){
  $extra=$type===4?' AND EXISTS(SELECT 1 FROM faculty_subject fs WHERE fs.faculty_id=users.id)':($type===5?' AND student_list_id IS NOT NULL':'');
  $user=$liveDb->query("SELECT id,firstname,lastname,username,type,status,student_list_id FROM users WHERE type=$type AND status=1 $extra ORDER BY id LIMIT 1")->fetch_assoc();
  $check((bool)$user,'Active user for role '.$type);
  session_id($session);session_start();$_SESSION=['userdata'=>$user,'_presence_heartbeat'=>time(),'_dl_announcement_sync'=>time()];$_SESSION['userdata']['login_type']=$type;session_write_close();
  $page=$type===5?'student/?page=subjects':($type===4?'admin/?page=faculty':'admin/?page=students');
  [$code,$html]=$request($page);$check($code===200,'Role '.$type.' existing workflow opens');
  $doc=new DOMDocument();@$doc->loadHTML($html);$x=new DOMXPath($doc);
  $check($x->query('//a[contains(@href,"page=classroom") or contains(@href,"classroom/")]')->length===0,'Role '.$type.' no Class navigation');
  $check($x->query('//a[normalize-space(.)="Class" or normalize-space(.)="Classes"]')->length===0,'Role '.$type.' no Class tab');
  foreach($retired as $old){[$code,$body]=$request('admin/?'.http_build_query(['page'=>$old]));$check($code===403&&strpos($body,'Class module is no longer available')!==false,'Role '.$type.' retired route denied '.$old);}
  foreach($direct as $old){[$code,$body]=$request($old);$check($code===403,'Role '.$type.' direct Class PHP denied '.$old);}
  foreach(['save_student_classroom','delete_student_classroom','delete_classroom'] as $action){
   [$code,$body]=$request('classes/Master.php?f='.$action,['id'=>1,'section_id'=>1]);
   $check($code===403&&(json_decode($body,true)['status']??'')==='failed','Role '.$type.' retired AJAX denied '.$action);
  }
  $paths=[];
  if(in_array($type,[1,2],true)){
   $paths=['admin/?page=students/view_student&id='.(int)$snapshot['student_id'].'&year='.rawurlencode($snapshot['school_year']),
    'admin/?page=report/student_profile','admin/?page=progression','admin/?page=requirements/students'];
   if($type===1)$paths[]='admin/?page=grade/for_verification';
  }
  if($type===3)$paths=['admin/?page=evaluate/eval_student_new&id='.(int)$snapshot['student_id']];
  if($type===4){
   $assignment=(int)$liveDb->query('SELECT id FROM faculty_subject WHERE faculty_id='.(int)$user['id'].' ORDER BY id LIMIT 1')->fetch_assoc()['id'];
   $paths=['admin/?page=faculty/manage_students&id='.$assignment,'admin/?page=grade','admin/?page=grade/manage_grade&id='.$assignment];
  }
  if($type===5)$paths=['student/?page=grades'];
  foreach($paths as $path){[$code,$body]=$request($path);$check($code===200,'Role '.$type.' preserved feature '.$path);}
 }
 foreach($direct as $old){[$code]=$request($old,null,false);$check($code===403,'Anonymous direct Class page denied '.$old);}
 foreach($protected as $table=>$before)$check($hash($table)===$before,'Shared academic data unchanged: '.$table);
 echo "PASS $checks authenticated role, removed menu, retired route/AJAX, preserved feature and data checks.\n";
}finally{session_id($session);session_start();$_SESSION=[];session_destroy();}
