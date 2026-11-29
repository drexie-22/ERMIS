<?php
if(PHP_SAPI!=='cli')exit(2);
mysqli_report(MYSQLI_REPORT_ERROR|MYSQLI_REPORT_STRICT);
$dir=__DIR__.'/.runtime';$env=json_decode(file_get_contents($dir.'/environment.json'),true);
if($env['database']!=='sis_db_manual')exit(2);
$db=new mysqli($env['host'],$env['username'],$env['password'],$env['database']);
if($db->query('SELECT DATABASE() db')->fetch_assoc()['db']!=='sis_db_manual')exit(2);
$marker=$dir.'/workflow-samples.json';if(is_file($marker)){echo "Workflow samples already prepared.\n";exit;}
$distribution=$db->query('SELECT student_type,status,COUNT(*) n FROM enrollment_requests GROUP BY student_type,status')->fetch_all(MYSQLI_ASSOC);
if(($argv[1]??'')!=='create'){echo json_encode($distribution,JSON_PRETTY_PRINT);exit;}
$template=$db->query("SELECT * FROM student_list WHERE student_type='transferee' ORDER BY id LIMIT 1")->fetch_assoc();
if(!$template){echo "No transferee template; no changes made.\n";exit(2);}
$period=$db->query('SELECT school_year,semester FROM acad_info ORDER BY id DESC LIMIT 1')->fetch_assoc();
function insert_row($db,$table,$row){unset($row['id']);$cols=array_map(fn($k)=>'`'.$k.'`',array_keys($row));$stmt=$db->prepare('INSERT INTO `'.$table.'` ('.implode(',',$cols).') VALUES ('.implode(',',array_fill(0,count($row),'?')).')');$values=array_values($row);$stmt->bind_param(str_repeat('s',count($values)),...$values);$stmt->execute();return $db->insert_id;}
$cases=[['transferee','Pending Evaluation'],['transferee','Evaluation in Progress'],['transferee','Returned to Evaluator'],['transferee','Forwarded to Enrollment Coordinator'],['regular','Pending Review']];
$audit=[];$db->begin_transaction();
try{foreach($cases as $i=>[$type,$status]){
  $has=$db->prepare('SELECT COUNT(*) n FROM enrollment_requests WHERE student_type=? AND status=?');$has->bind_param('ss',$type,$status);$has->execute();if((int)$has->get_result()->fetch_assoc()['n']>0)continue;
  $student=$template;$student['firstname']='Demo';$student['lastname']='Workflow '.($i+1);$student['student_id']='DOC-FLOW-'.($i+1);$student['student_type']=$type;$student['email']='workflow'.($i+1).'@example.invalid';$student['remarks']='Disposable screenshot workflow fixture';$student['date_created']=date('Y-m-d H:i:s');$student['date_updated']=date('Y-m-d H:i:s');
  $sid=insert_row($db,'student_list',$student);
  $request=['student_id'=>$sid,'student_type'=>$type,'academic_year'=>$period['school_year'],'semester'=>$period['semester'],'total_units'=>0,'status'=>$status,'enrollment_source'=>'NEW_STUDENT_PORTAL','remarks'=>'Disposable sample used only for documentation; no approval or rejection performed.'];
  $rid=insert_row($db,'enrollment_requests',$request);
  $audit[]=['studentId'=>$sid,'requestId'=>$rid,'type'=>$type,'status'=>$status];
} $db->commit();}catch(Throwable $e){$db->rollback();echo "Sample preparation failed; all fixture inserts rolled back.\n";exit(2);}
$report=['database'=>'sis_db_manual','createdAt'=>date(DATE_ATOM),'productionModified'=>false,'originalRecordsModified'=>false,'fixtures'=>$audit];file_put_contents($marker,json_encode($report,JSON_PRETTY_PRINT));file_put_contents(__DIR__.'/../../user_manual_screenshots/workflow_sample_audit.json',json_encode($report,JSON_PRETTY_PRINT));echo json_encode($report,JSON_PRETTY_PRINT);
