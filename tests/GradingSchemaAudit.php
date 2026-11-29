<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require __DIR__.'/../initialize.php';
$auditDb=new mysqli(DB_SERVER,DB_USERNAME,DB_PASSWORD,DB_NAME,DB_PORT);
$audit=[];
foreach(['grading_restriction','grade_submission_deadlines','subjects_history'] as $table)$audit['columns'][$table]=$auditDb->query("SHOW COLUMNS FROM `$table`")->fetch_all(MYSQLI_ASSOC);
$audit['active_period']=$auditDb->query('SELECT school_year,semester FROM acad_info ORDER BY id DESC LIMIT 1')->fetch_assoc();
$audit['restrictions']=$auditDb->query('SELECT * FROM grading_restriction ORDER BY id')->fetch_all(MYSQLI_ASSOC);
$audit['deadlines']=$auditDb->query('SELECT * FROM grade_submission_deadlines ORDER BY id')->fetch_all(MYSQLI_ASSOC);
$audit['approval_counts']=$auditDb->query('SELECT prelim_verification_status,midterm_verification_status,finals_verification_status,final_approval_status,COUNT(*) records FROM subjects_history GROUP BY prelim_verification_status,midterm_verification_status,finals_verification_status,final_approval_status')->fetch_all(MYSQLI_ASSOC);
$audit['legacy_test_fixture_student_115']=$auditDb->query('SELECT id,status,student_type,delete_flag FROM student_list WHERE id=115')->fetch_all(MYSQLI_ASSOC);
$json=json_encode($audit,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES);
if(in_array('--save',$argv,true))file_put_contents(__DIR__.'/../docs/REGISTRAR_GRADING_SCHEMA_AUDIT.json',$json."\n");
echo json_encode(array_diff_key($audit,['columns'=>true]),JSON_PRETTY_PRINT),"\n";
