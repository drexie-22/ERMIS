<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$private = $argv[1] ?? '';
if (!is_dir($private) || !is_file($private.'/verification.json')) exit("Provide the private verified transfer directory.\n");
$verification = json_decode(file_get_contents($private.'/verification.json'),true,512,JSON_THROW_ON_ERROR);
if ($verification['differences'] || $verification['target'] !== 'sis_db_portability_test') throw new RuntimeException('Restore verification required.');
require __DIR__.'/../initialize.php';
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$db = new mysqli(DB_SERVER,DB_USERNAME,DB_PASSWORD,'sis_db_portability_test',DB_PORT);
if ($db->query('SELECT DATABASE() d')->fetch_assoc()['d'] !== 'sis_db_portability_test') throw new RuntimeException('Wrong target.');
$db->set_charset('utf8mb4');
$base = 'http://127.0.0.1:18080/ermis-test/';
$results = array();
function request($role, $label, $path, $post = null) {
    global $base,$private,$results;
    $curl = curl_init($base.$path);
    curl_setopt_array($curl,array(CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>45,CURLOPT_COOKIEFILE=>$private.'/cookies-'.$role.'.txt',CURLOPT_COOKIEJAR=>$private.'/cookies-'.$role.'.txt',CURLOPT_FOLLOWLOCATION=>true));
    if ($post !== null) curl_setopt_array($curl,array(CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query($post)));
    $body=curl_exec($curl); $code=curl_getinfo($curl,CURLINFO_HTTP_CODE); $url=curl_getinfo($curl,CURLINFO_EFFECTIVE_URL); $error=curl_error($curl); curl_close($curl);
    $warning=(bool)preg_match('/(?:<b>)?(?:Warning|Notice|Deprecated|Fatal error|Parse error)(?:<\/b>)?:\s|Uncaught (?:Error|TypeError|mysqli_sql_exception)/',$body ?: '');
    $loginRedirect = strpos($body ?: '', 'location.href = "'.$base.'admin/login.php') !== false;
    $notFound = strpos($body ?: '', 'Oops! Page not found.') !== false;
    $json = json_decode($body ?: '',true);
    $results[]=array('role'=>$role,'test'=>$label,'path'=>$path,'http'=>$code,'php_output_error'=>$warning,'login_redirect'=>$loginRedirect,'not_found'=>$notFound,'json_status'=>is_array($json)?($json['status']??null):null,'bytes'=>strlen($body ?: ''),'transport_error'=>$error);
    file_put_contents($private.'/response-'.count($results).'.html',$body ?: '');
    return $body;
}
$runtime = json_decode(request(0,'Apache PHP runtime','transfer-runtime.php'),true,512,JSON_THROW_ON_ERROR);
if ($runtime['database'] !== 'sis_db_portability_test') throw new RuntimeException('HTTP database isolation failed.');
file_put_contents($private.'/apache-runtime.json',json_encode($runtime,JSON_PRETTY_PRINT));
request(0,'Public login','admin/login.php');
request(0,'Public entry','index.php');
request(0,'Public enrollment','student/apply_enrollment.php');
$period=$db->query('SELECT school_year,semester FROM acad_info ORDER BY id DESC LIMIT 1')->fetch_assoc();
$student=$db->query('SELECT st.id,st.course,st.year,cl.id course_id FROM student_list st JOIN course_list cl ON cl.name=st.course WHERE st.delete_flag=0 ORDER BY st.id LIMIT 1')->fetch_assoc();
$query=http_build_query(array('courseId'=>$student['course_id'],'levelName'=>$period['school_year'],'semester'=>$period['semester']));
$fixtures=array();
foreach (range(1,5) as $role) {
    $user=$db->query("SELECT id,username FROM users WHERE type=$role AND status=1 ".($role===5?'AND EXISTS (SELECT 1 FROM student_list st WHERE st.id=users.student_list_id AND st.delete_flag=0) ':'')."ORDER BY id LIMIT 1")->fetch_assoc();
    if (!$user) { $results[]=array('role'=>$role,'test'=>'Login','blocked'=>'No existing active account for this role'); continue; }
    $password=bin2hex(random_bytes(18)); $hash=md5($password);
    $db->query("UPDATE users SET password='$hash',must_change_password=0 WHERE id=".(int)$user['id']);
    $fixtures[$role]=array('id'=>$user['id'],'username'=>$user['username'],'password'=>$password);
    $login=json_decode(request($role,'Role login','classes/Login.php?f='.($role===5?'student_login':'login'),array('username'=>$user['username'],'password'=>$password)),true);
    if (($login['status']??'')!=='success') continue;
    $pages=array('Dashboard'=>'admin/index.php');
    if ($role===1) $pages+=array('Students'=>'admin/?page=students','Student batch list'=>'admin/?page=students/studentpercourse&courseId='.$student['course_id'],'Student profile'=>'admin/?page=students/view_student&id='.$student['id'],'Evaluation form'=>'admin/?page=evaluate/eval_student_new&id='.$student['id'],'Grades'=>'admin/?page=grade/admin_grade','Requirements'=>'admin/?page=requirements','Academic year'=>'admin/?page=acad_info','Deadlines'=>'admin/?page=deadline','Report selection'=>'admin/?page=report/student_selection&reportId=2&courseId='.$student['course_id'],'Enrollment report'=>'admin/?page=report/enrollment_report&'.$query,'System settings'=>'admin/?page=system_info');
    if ($role===2) $pages+=array('Students'=>'admin/?page=students','Enrollment requests'=>'admin/?page=enrollment','Statistics'=>'admin/?page=enrollment/statistics','Report statistics'=>'admin/?page=enrollment/report_statistics','Enrollment report'=>'admin/?page=report/enrollment_report&'.$query,'Tally'=>'admin/?page=enrollment/tally');
    if ($role===3) $pages+=array('Students'=>'admin/?page=students','Evaluation form'=>'admin/?page=evaluate/eval_student_new&id='.$student['id'],'Evaluation enrollment'=>'admin/?page=evaluate/enrollment');
    if ($role===4) {
        $pages+=array('Subjects'=>'admin/?page=faculty','Grades'=>'admin/?page=grade');
        $assignment=$db->query('SELECT id FROM faculty_subject WHERE faculty_id='.(int)$user['id'].' LIMIT 1')->fetch_assoc();
        if ($assignment) $pages+=array('Assigned students'=>'admin/?page=faculty/manage_students&id='.$assignment['id'],'Assigned grades'=>'admin/?page=grade/manage_grade&id='.$assignment['id']);
    }
    if ($role===5) $pages=array('Student dashboard'=>'student/index.php','My Subjects'=>'student/?page=subjects','My Grades'=>'student/?page=grades','Profile'=>'student/?page=profile');
    if ($role===1) $pages['Academic year']='admin/info/manage_acad_info.php';
    foreach ($pages as $label=>$path) request($role,$label,$path);
    request($role,'AJAX dashboard success','classes/Ajax.php?f=get_dashboard_stats');
}
file_put_contents($private.'/login-fixtures.json',json_encode($fixtures,JSON_PRETTY_PRINT));
request(0,'Malformed login','classes/Login.php?f=login',array('username'=>array('bad')));
request(1,'Malformed Master request','classes/Master.php?f=save_department',array());
request(1,'Malformed Users request','classes/Users.php?f=save',array());
$suffix=bin2hex(random_bytes(4));
request(1,'Master create success','classes/Master.php?f=save_department',array('name'=>'PORTABILITY TEST '.$suffix,'description'=>'Isolated test database only','status'=>1));
request(1,'Users create success','classes/Users.php?f=save',array('username'=>'portability_'.$suffix,'firstname'=>'Portability','lastname'=>'Test','password'=>bin2hex(random_bytes(16)),'type'=>2,'status'=>1));
$setting=$db->query("SELECT meta_value FROM system_info WHERE meta_field='name' LIMIT 1")->fetch_assoc();
if ($setting) request(1,'SystemSettings same-value save','classes/SystemSettings.php?f=update_settings',array('name'=>$setting['meta_value']));
$credit=$db->query("SELECT cu.id,cu.student_id,cu.subject_id,cu.final_grade,cu.credit_status FROM credited_units cu JOIN student_list st ON st.id=cu.student_id JOIN subject_list sl ON sl.id=cu.subject_id JOIN course_list cl ON cl.id=sl.course_id AND cl.name=st.course WHERE st.student_type='transferee' AND st.delete_flag=0 AND cu.final_grade REGEXP '^[0-9]+(\\.[0-9]+)?$' AND cu.final_grade BETWEEN 50 AND 100 LIMIT 1")->fetch_assoc();
if (!$credit) $credit=$db->query("SELECT 0 id,st.id student_id,sl.id subject_id,'85.00' final_grade,'Pending' credit_status FROM student_list st JOIN course_list cl ON cl.name=st.course JOIN subject_list sl ON sl.course_id=cl.id WHERE st.student_type='transferee' AND st.delete_flag=0 AND NOT EXISTS (SELECT 1 FROM credited_units cu WHERE cu.student_id=st.id AND cu.subject_id=sl.id) LIMIT 1")->fetch_assoc();
if ($credit) {
    $form=request(3,'Evaluator permitted edit form','admin/evaluate/transferee_grades.php?student_id='.$credit['student_id']);
    if (preg_match('/name="token" value="([a-f0-9]+)"/',$form,$token)) {
        $credit['token']=$token[1];
        request(3,'Evaluator permitted grade save','classes/Master.php?f=save_transferee_grade',$credit);
    }
}
foreach (array('enrollment','promotion') as $kind) {
    $export=request(1,ucfirst($kind).' XLSX export','admin/report/register_excel.php?kind='.$kind.'&'.$query);
    $path=$private.'/'.$kind.'-report.xlsx';file_put_contents($path,$export);
    $zip=new ZipArchive(); $valid=$zip->open($path)===true;
    if ($valid) { $valid=$zip->locateName('xl/workbook.xml')!==false; $zip->close(); }
    $results[count($results)-1]['valid_xlsx']=$valid;
}
$export=request(2,'Statistics XLSX export','admin/enrollment/export_statistics.php?'.http_build_query(array('academic_year'=>$period['school_year'],'semester'=>$period['semester'],'course'=>$student['course_id'])));
file_put_contents($private.'/statistics.xlsx',$export);
$zip=new ZipArchive(); $valid=$zip->open($private.'/statistics.xlsx')===true;
if ($valid) { $valid=$zip->locateName('xl/workbook.xml')!==false; $zip->close(); }
$results[count($results)-1]['valid_xlsx']=$valid;
$backup=request(1,'Registrar database backup','backup_db.php');
foreach ($results as &$result) {
    $result['passed']=isset($result['http']) && $result['http']===200 && !$result['php_output_error'] && !$result['login_redirect'] && !$result['not_found'];
    if (strpos($result['test'],'Malformed')===0) $result['passed']=$result['passed'] && $result['json_status']==='failed';
    if (in_array($result['test'],array('Role login','AJAX dashboard success','Master create success','Users create success','Evaluator permitted grade save'),true)) $result['passed']=$result['passed'] && $result['json_status']==='success';
    if (isset($result['valid_xlsx'])) $result['passed']=$result['passed'] && $result['valid_xlsx'];
    if ($result['test']==='Registrar database backup') $result['passed']=$result['passed'] && strpos($backup,'CREATE TABLE')!==false;
}
unset($result);
file_put_contents($private.'/http-test-results.json',json_encode($results,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));
$failures=array_values(array_filter($results,fn($r)=>!$r['passed']));
echo json_encode(array('requests'=>count($results),'role_login_successes'=>count(array_filter($results,fn($r)=>$r['test']==='Role login'&&($r['json_status']??'')==='success')),'failures'=>$failures,'backup_has_create'=>strpos($backup,'CREATE TABLE')!==false),JSON_PRETTY_PRINT)."\n";
exit($failures?1:0);
