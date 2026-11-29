<?php
// Read-only HTTP smoke checks with temporary authenticated sessions.
if (PHP_SAPI!=='cli') { http_response_code(403); exit; }
ob_start();
set_error_handler(function($severity,$message,$file,$line){if(error_reporting()&$severity)throw new ErrorException($message,0,$severity,$file,$line);return false;});
$_SERVER['HTTP_HOST']='localhost';require_once __DIR__.'/../initialize.php';
$db=new mysqli(DB_SERVER,DB_USERNAME,DB_PASSWORD,DB_NAME);
$checks=0;$sessions=[];$keep=null;
$check=function($ok,$msg)use(&$checks){if(!$ok)throw new RuntimeException($msg);$checks++;};
$get=function($path,$session,$post=null)use($check){
 $ch=curl_init('http://localhost/rmis/'.$path);
 curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIE=>'PHPSESSID='.$session,CURLOPT_TIMEOUT=>30]);
 if($post!==null){curl_setopt($ch,CURLOPT_POST,true);curl_setopt($ch,CURLOPT_POSTFIELDS,http_build_query($post));}
 $body=curl_exec($ch);$status=curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);
 $check($body!==false && !preg_match('/(?:Fatal error|Warning|Notice|Deprecated):/',$body),'No PHP errors: '.$path);
 return [$status,$body];
};
$hash=function($table)use($db){return hash('sha256',json_encode($db->query('SELECT * FROM '.$table.' ORDER BY id')->fetch_all(MYSQLI_ASSOC)));};
$baseline=[];foreach(['student_list','subjects_history','subject_for_report','enrollment_requests','credited_units'] as $table)$baseline[$table]=$hash($table);
try {
 foreach([1,2,3,4,5] as $role){
  $extra=$role===4?' AND EXISTS (SELECT 1 FROM faculty_subject fs WHERE fs.faculty_id=users.id)':($role===5?' AND student_list_id IS NOT NULL':'');
  $user=$db->query("SELECT id,firstname,lastname,username,type,status,student_list_id FROM users WHERE type=$role AND status=1 $extra ORDER BY id LIMIT 1")->fetch_assoc();
  if(!$user)throw new RuntimeException('An active user is needed for role '.$role);
  session_id(bin2hex(random_bytes(24)));session_start();$session=session_id();$sessions[]=$session;
  $_SESSION=['userdata'=>$user,'_presence_heartbeat'=>time(),'_dl_announcement_sync'=>time()];$_SESSION['userdata']['login_type']=$role;session_write_close();
  $paths=$role===5?['student/?page=enrollment','student/?page=academic_status','student/?page=subjects']:['admin/'];
  if(in_array($role,[1,2],true))$paths=array_merge($paths,['admin/?page=students','admin/?page=students/manage_student','admin/?page=enrollment','admin/?page=enrollment/statistics','admin/?page=progression','admin/?page=requirements/students']);
  if($role===1)$paths=array_merge($paths,['admin/?page=grade/for_verification','admin/?page=report']);
  if($role===3)$paths[]='admin/?page=evaluate';
  if($role===4){
   $assignment=$db->query('SELECT id FROM faculty_subject WHERE faculty_id='.(int)$user['id'].' ORDER BY id LIMIT 1')->fetch_assoc()['id'];
   $paths=array_merge($paths,['admin/?page=faculty','admin/?page=faculty/manage_students&id='.$assignment,'admin/?page=grade','admin/?page=grade/manage_grade&id='.$assignment]);
  }
  foreach($paths as $path){[$status,$body]=$get($path,$session);$check($status===200,'Page opens: '.$path);}
  if($role===4){
   [$status]=$get('admin/?page=grade/admin_grade&studentId=1',$session);$check($status===403,'Faculty cannot open unrestricted grade list');
   $other=$db->query('SELECT id FROM faculty_subject WHERE faculty_id!='.(int)$user['id'].' ORDER BY id LIMIT 1')->fetch_assoc();
   if($other){foreach(['admin/faculty/manage_students.php?id=','admin/?page=grade/manage_grade&id='] as $prefix){[$status]=$get($prefix.$other['id'],$session);$check($status===403,'Other faculty assignment denied: '.$prefix.' status '.$status);}}
   [$status,$body]=$get('admin/faculty/manage_students.php',$session,['assignment_id'=>$assignment,'action'=>'add','students'=>['1'],'token'=>'invalid']);$check((json_decode($body,true)['status']??'')==='failed','Assignment CSRF bypass rejected');
   if(in_array('--browser-session',$_SERVER['argv'],true)){
    $keep=$session;$file=sys_get_temp_dir().'/ermis-course-year-cookies.txt';
    file_put_contents($file,"curl 'http://localhost/rmis/' -H 'Cookie: PHPSESSID=$session'\n");
    echo 'Browser cookie file: '.$file.PHP_EOL;
   }
  }
 }
 foreach($baseline as $table=>$before)$check($before===$hash($table),$table.' preserved');
} finally {
 foreach($sessions as $session){if($session===$keep)continue;session_id($session);session_start();$_SESSION=[];session_destroy();}
}
echo "PASS: $checks authenticated page, authorization and data-preservation checks.\n";
