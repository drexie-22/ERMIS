<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
ob_start();$_SERVER['HTTP_HOST']='localhost';require __DIR__.'/../initialize.php';
$db=new mysqli(DB_SERVER,DB_USERNAME,DB_PASSWORD,DB_NAME,DB_PORT);
$user=$db->query('SELECT id,firstname,lastname,username,type,status FROM users WHERE type=3 AND status=1 LIMIT 1')->fetch_assoc();
$course=$db->query("SELECT id FROM course_list WHERE name LIKE '%Computer Science%' ORDER BY id LIMIT 1")->fetch_assoc();
session_id(bin2hex(random_bytes(24)));session_start();$session=session_id();$_SESSION=['userdata'=>$user,'_presence_heartbeat'=>time(),'_dl_announcement_sync'=>time()];$_SESSION['userdata']['login_type']=3;session_write_close();
try{
 foreach(['students','students/studentPerEntry','students/studentperyear'] as $page){
  $c=curl_init('http://localhost/rmis/admin/?'.http_build_query(['page'=>$page,'courseId'=>$course['id'],'yearId'=>'2024-2025','year'=>'2024-2025','semester'=>'First Semester']));curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIE=>'PHPSESSID='.$session]);$html=curl_exec($c);$code=curl_getinfo($c,CURLINFO_HTTP_CODE);curl_close($c);
  $dom=new DOMDocument();@$dom->loadHTML($html);$x=new DOMXPath($dom);$count=$x->query('//table/thead/tr/th')->length;
  if($code!==200 || $count!==9 || !str_contains(urldecode($html),'evaluate/eval_student_new'))throw new RuntimeException(json_encode(['page'=>$page,'http'=>$code,'columns'=>$count,'errors'=>preg_match('/(?:Warning|Notice|Fatal error|Deprecated):.*?(?:<br|<\/b>)/s',$html,$errors)?$errors[0]:'none','access_denied'=>str_contains($html,'Access denied') ]));
 }
}finally{session_id($session);session_start();$_SESSION=[];session_destroy();}
echo "PASS: Evaluator's three existing shared list routes retain their previous columns and evaluation destination.\n";
