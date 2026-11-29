<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$_SERVER['HTTP_HOST']='localhost'; $_SERVER['REQUEST_METHOD']='GET';
session_save_path(sys_get_temp_dir());
require_once __DIR__.'/../config.php';
ob_start(); require_once __DIR__.'/../classes/Master.php'; require_once __DIR__.'/../classes/Login.php'; ob_end_clean();
set_error_handler(function($severity,$message,$file,$line){if(error_reporting()&$severity)throw new ErrorException($message,0,$severity,$file,$line);return false;});
$checks=0;
$check=function($ok,$label)use(&$checks){if(!$ok)throw new RuntimeException($label);$checks++;};
$schema=new mysqli(DB_SERVER,DB_USERNAME,DB_PASSWORD,DB_NAME);
$temporary=function($db,$table)use($schema){
    $ddl=$schema->query("SHOW CREATE TABLE `$table`")->fetch_assoc()['Create Table'];
    $db->query(str_replace('CREATE TABLE','CREATE TEMPORARY TABLE',$ddl));
};
$master=new Master(); $db=$master->conn;
$temporary($db,'academic_year_personnel');
$db->query("INSERT INTO academic_year_personnel (academic_year,semester,scholarship_coordinator_id,scholarship_coordinator_designation) VALUES ('2090-2091','First Semester',123,'Historical value')");
foreach(['2090-2091','2091-2092'] as $ay){
    $_POST=['academic_year'=>$ay,'semester'=>'First Semester','enrollment_coordinator_id'=>1,'records_staff_id'=>2,'scholarship_coordinator_id'=>999,'scholarship_coordinator_designation'=>'Tampered'];
    $check(json_decode($master->save_academic_year_personnel(),true)['status']==='success','Remaining personnel save succeeds');
}
$records=$db->query('SELECT * FROM academic_year_personnel ORDER BY id')->fetch_all(MYSQLI_ASSOC);
$check((int)$records[0]['scholarship_coordinator_id']===123 && $records[0]['scholarship_coordinator_designation']==='Historical value','Historical fields preserved despite posted retired fields');
$check($records[1]['scholarship_coordinator_id']===null && $records[1]['scholarship_coordinator_designation']===null,'New rows have no Scholarship data');
$login=new Login();$db=$login->conn;
$temporary($db,'users');$temporary($db,'user_actions');
foreach([1,2,3,4,5] as $role){
    $hash=md5('test-only-password');
    $db->query("INSERT INTO users (id,firstname,lastname,username,password,type,status) VALUES ($role,'Test','Role','test-$role','$hash',$role,1)");
    $_POST=['username'=>'test-'.$role,'password'=>'test-only-password'];
    $result=json_decode($role===5?$login->student_login():$login->login(),true);
    $check($result['status']==='success','Role '.$role.' authenticates');
    $check((int)$_SESSION['userdata']['login_type']===$role,'Role '.$role.' mapping unchanged');
}
echo "PASS: $checks retirement, historical preservation and login checks; temporary tables only.\n";
