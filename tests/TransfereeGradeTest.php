<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
$_SERVER['HTTP_HOST']='localhost';$_SERVER['REQUEST_METHOD']='GET';session_save_path(sys_get_temp_dir());
require_once(__DIR__.'/../config.php');
set_error_handler(function($severity,$message,$file,$line){if(error_reporting() & $severity)throw new ErrorException($message,0,$severity,$file,$line);return false;});
class TransferTestConnection extends mysqli {
 public function begin_transaction(int $flags=0,?string $name=null):bool{return true;}
 public function commit(int $flags=0,?string $name=null):bool{return true;}
 public function rollback(int $flags=0,?string $name=null):bool{return true;}
 public function start():void{parent::begin_transaction();}
 public function finish():void{parent::rollback();}
}
$dbTest=new TransferTestConnection(DB_SERVER,DB_USERNAME,DB_PASSWORD,DB_NAME);$dbTest->start();
$master=new Master();$master->conn=$dbTest;
$hash=function($table)use($dbTest){return hash('sha256',json_encode($dbTest->query('SELECT * FROM '.$table.' ORDER BY id')->fetch_all(MYSQLI_ASSOC)));};
$gradesBefore=$hash('subjects_history');$creditsBefore=$hash('credited_units');$logsBefore=$hash('user_actions');
$checks=0;$check=function($value,$label)use(&$checks){if(!$value)throw new RuntimeException($label);$checks++;};
$_SESSION['userdata']=array('id'=>9,'type'=>3,'login_type'=>3);$_SESSION['transferee_grade_token']=bin2hex(random_bytes(32));
$save=function($overrides=array())use($master){$_POST=array_merge(array('student_id'=>115,'subject_id'=>2,'id'=>0,'final_grade'=>'86','credit_status'=>'Pending','token'=>$_SESSION['transferee_grade_token']),$overrides);return json_decode($master->save_transferee_grade(),true);};
$eligible=function($student=115)use($dbTest){return (new PrerequisiteService($dbTest))->check($student,18)['eligible'];};
try{
 $check(!$eligible(),'Initial prerequisite missing');
 foreach(array(0,1,2,4,5)as$role){$_SESSION['userdata']['type']=$role;$_SESSION['userdata']['login_type']=$role;$check($save()['status']==='failed','Reject role '.$role);}
 $_SESSION['userdata']['type']=3;$_SESSION['userdata']['login_type']=3;
 $check($save(array('token'=>'bad'))['status']==='failed','CSRF validation');
 $check($save(array('final_grade'=>array('90')))['status']==='failed','Malformed array rejected');
 $check($save(array('student_id'=>117))['status']==='failed','Regular student rejected');
 $check($save(array('student_id'=>999999))['status']==='failed','Missing student rejected');
 $check($save(array('subject_id'=>999999))['status']==='failed','Missing subject rejected');
 foreach(array('','49','101','NaN','1e2','86x','86.123','<script>')as$grade)$check($save(array('final_grade'=>$grade))['status']==='failed','Invalid grade '.$grade);
 $check($save(array('final_grade'=>'74','credit_status'=>'Credited'))['status']==='failed','Failed grade cannot be credited');
 $check($save()['status']==='success','Encode pending grade');
 $id=(int)$dbTest->query('SELECT id FROM credited_units WHERE student_id=115 AND subject_id=2')->fetch_assoc()['id'];
 $check(!$eligible(),'Pending credit cannot satisfy prerequisite');
 $check($save()['status']==='failed','Duplicate prevented');
 $check($save(array('id'=>$id,'student_id'=>116))['status']==='failed','Cross-student edit rejected');
 $check($save(array('id'=>$id,'credit_status'=>'Credited'))['status']==='success','Credit accepted');
 $check($eligible(),'Credited passing subject satisfies prerequisite');
 $check(!$eligible(116),'Other transferee unaffected');
 $check($save(array('id'=>$id,'credit_status'=>'Not Credited'))['status']==='success','Credit can be revoked');
 $check(!$eligible(),'Revoked credit no longer satisfies prerequisite');
 $check($save(array('id'=>$id,'final_grade'=>'91.50','credit_status'=>'Credited'))['status']==='success','Grade edit');
 $row=$dbTest->query('SELECT * FROM credited_units WHERE id='.$id)->fetch_assoc();
 $check($row['final_grade']==='91.50' && (int)$row['student_id']===115 && (int)$row['subject_id']===2,'Correct grade/student/subject');
 $check((int)$row['updated_by']===9 && $row['updated_at']!==null,'Updated by and time');
 $check($dbTest->query("SELECT id FROM user_actions WHERE related_record_type='credited_unit' AND related_record_id={$id} AND remarks LIKE '%91.50%'")->num_rows>0,'Audit before and after');
 $_POST=array('id'=>1,'final_grade_1'=>'99');$check(json_decode($master->save_grade(),true)['status']==='failed','Evaluator cannot save institutional grades');
 $_SERVER['REQUEST_METHOD']='POST';$_POST=array('final_grades'=>array('99'));
 $conn=$dbTest;ob_start();include(__DIR__.'/../admin/evaluate/manage_eval.php');$html=ob_get_clean();
 $check(strpos($html,'Institutional grades cannot be edited')!==false,'Legacy evaluation route rejects grade tampering');
 $check($gradesBefore===$hash('subjects_history'),'All faculty and approved grades unchanged');
 $check($master->_calculated_final_grade('80','90','100')==='90.00','Existing final computation');
 $check($master->_calculated_final_grade('80','','100')===null,'Incomplete final remains uncomputed');
}finally{$dbTest->finish();$_SESSION=array();session_destroy();}
$check($gradesBefore===$hash('subjects_history') && $creditsBefore===$hash('credited_units') && $logsBefore===$hash('user_actions'),'Test rollback preserves records');
echo "PASS: {$checks} transferred-grade checks; test writes rolled back.\n";
