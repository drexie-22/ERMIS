<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_METHOD'] = 'GET';
require_once __DIR__.'/../config.php';
ob_start();
require_once __DIR__.'/../classes/Login.php';
ob_end_clean();
set_error_handler(function ($severity, $message, $file, $line) {
    if (error_reporting() & $severity) throw new ErrorException($message,0,$severity,$file,$line);
    return false;
});
$checks=0;
$check=function($condition,$label)use(&$checks){if(!$condition)throw new RuntimeException($label);$checks++;};
$testDb=new mysqli(DB_SERVER,DB_USERNAME,DB_PASSWORD,DB_NAME);
$user=$testDb->query('SELECT id,username FROM users WHERE type=3 AND status=1 ORDER BY id LIMIT 1')->fetch_assoc();
if(!$user)throw new RuntimeException('An active Evaluator is needed.');
// Exercise the real Login class using an uncommitted temporary password.
// No real credential is read, printed, or permanently changed.
$login=new Login();$login->conn=$testDb;
$testDb->begin_transaction();
try{
    $temporaryPassword=bin2hex(random_bytes(24));$pw=md5($temporaryPassword);
    $stmt=$testDb->prepare('UPDATE users SET password=? WHERE id=?');$stmt->bind_param('si',$pw,$user['id']);$stmt->execute();
    $_POST=array('username'=>$user['username'],'password'=>$temporaryPassword);
    $response=json_decode($login->login(),true);
    $check($response['status']==='success' && (int)$_SESSION['userdata']['login_type']===3,'Evaluator login works');
}finally{$testDb->rollback();unset($temporaryPassword,$pw,$_POST);}
$_SESSION['_presence_heartbeat']=time();
$session=session_id();session_write_close();
$request=function($path,$post=null,$cookie=null)use($session){
    $ch=curl_init('http://localhost/rmis/'.$path);
    curl_setopt_array($ch,array(CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIE=>'PHPSESSID='.($cookie??$session),CURLOPT_TIMEOUT=>20));
    if($post!==null){curl_setopt($ch,CURLOPT_POST,true);curl_setopt($ch,CURLOPT_POSTFIELDS,http_build_query($post));}
    $body=curl_exec($ch);$code=curl_getinfo($ch,CURLINFO_HTTP_CODE);$error=curl_error($ch);curl_close($ch);
    if($body===false)throw new RuntimeException($error);
    if(preg_match('/(?:PHP )?(?:Warning|Fatal error|Notice):/',$body))throw new RuntimeException('PHP error in HTTP response');
    return array($code,$body);
};
$student=$conn->query("SELECT * FROM student_list WHERE student_type='regular' AND delete_flag=0 ORDER BY id DESC LIMIT 1")->fetch_assoc();
$id=(int)$student['id'];
$hash=function($table)use($conn){return hash('sha256',json_encode($conn->query('SELECT * FROM '.$table.' ORDER BY id')->fetch_all(MYSQLI_ASSOC)));};
$protected=array();foreach(array('subjects_history','credited_units','subject_list','academic_history')as$table)$protected[$table]=$hash($table);
$restore=function()use($conn,$student,$id){
    $stmt=$conn->prepare('UPDATE student_list SET admission_cred=?,nstp_number=?,date_updated=? WHERE id=?');
    $stmt->bind_param('sssi',$student['admission_cred'],$student['nstp_number'],$student['date_updated'],$id);$stmt->execute();
};
try{
    list($code,$html)=$request('admin/?page=students');
    $check($code===200 && strpos($html,'evaluate/eval_student_new')!==false,'Student Lists links directly to form');
    list($code,$html)=$request('admin/?page=evaluate/eval_student_new&id='.$id);
    $check($code===200 && strpos($html,'Course Description')!==false,'Authenticated Evaluation Form');
    list($code,$html)=$request('admin/evaluate/student_credentials.php?student_id='.$id);
    preg_match('/name="token" value="([^"]+)"/',$html,$match);
    $check($code===200 && !empty($match[1]),'Credentials modal opens');
    $post=array('student_id'=>$id,'token'=>$match[1],'nstp_number'=>'NSTP-TEST-SAVE','admission_cred'=>'Form 138 – Test & <school>');
    list($code,$body)=$request('admin/evaluate/student_credentials.php',array_merge($post,array('token'=>'invalid')));
    $check(json_decode($body,true)['status']==='failed','Bad CSRF rejected');
    list($code,$body)=$request('admin/evaluate/student_credentials.php',array_merge($post,array('final_grades'=>array('99'))));
    $check(json_decode($body,true)['status']==='failed','Grade tampering rejected');
    list($code,$body)=$request('admin/evaluate/student_credentials.php',array_merge($post,array('nstp_number'=>array('bad'))));
    $check(json_decode($body,true)['status']==='failed','Array input rejected');
    list($code,$body)=$request('admin/evaluate/student_credentials.php',$post);
    $check($code===200 && json_decode($body,true)['status']==='success','Evaluator saves both fields');
    list($code,$html)=$request('admin/?page=evaluate/eval_student_new&id='.$id);
    $check(strpos($html,'NSTP-TEST-SAVE')!==false && strpos($html,'Form 138 – Test &amp; &lt;school&gt;')!==false,'Saved fields reopen and are escaped');
    $row=$conn->query('SELECT nstp_number,admission_cred FROM student_list WHERE id='.$id)->fetch_assoc();
    $check($row['nstp_number']===$post['nstp_number'] && $row['admission_cred']===$post['admission_cred'],'Existing fields updated');
    list($code,$body)=$request('admin/evaluate/student_credentials.php',$post,bin2hex(random_bytes(16)));
    $check($code===403,'Unauthenticated save rejected');
    foreach($protected as$table=>$before)$check($hash($table)===$before,$table.' unchanged');
}finally{$restore();}
$restored=$conn->query('SELECT * FROM student_list WHERE id='.$id)->fetch_assoc();
$check($restored===$student,'Student information restored after testing');
if(in_array('--browser-session',$_SERVER['argv'],true)){
    file_put_contents(sys_get_temp_dir().'/ermis-evaluation-browser-session.txt',$session);
}else{session_id($session);session_start();$_SESSION=array();session_destroy();}
echo "PASS: {$checks} login, direct workflow, credentials persistence and authorization checks; test changes restored.\n";
