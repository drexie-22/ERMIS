<?php
// Read-only audit. No application bootstrap, write, repair or status inference.
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require __DIR__.'/../initialize.php';require __DIR__.'/../classes/StudentAcademicProfile.php';
$db=new mysqli(DB_SERVER,DB_USERNAME,DB_PASSWORD,DB_NAME,DB_PORT);
$query=fn($sql)=>$db->query($sql)->fetch_all(MYSQLI_ASSOC);
$period=$query('SELECT school_year,semester FROM acad_info ORDER BY id DESC LIMIT 1')[0];
$ay=$db->real_escape_string($period['school_year']);$sem=$db->real_escape_string($period['semester']);
$dashboard=$query("SELECT DISTINCT st.id AS database_student_id,st.student_id AS student_number,st.status AS master_academic_status,er.student_type AS admission_type,er.status AS request_status FROM enrollment_requests er JOIN student_list st ON st.id=er.student_id WHERE er.academic_year='$ay' AND er.semester='$sem' AND er.status='Approved' AND COALESCE(NULLIF(er.student_type,''),st.student_type,'regular')='regular' ORDER BY st.id");
$audit=['database'=>$query('SELECT DATABASE() name')[0]['name'],'generated_at'=>date(DATE_ATOM),'read_only'=>true,'period'=>$period,'dashboard_regular_type_count'=>count($dashboard),'dashboard_regular_type_students'=>$dashboard,'status_columns'=>$query("SELECT TABLE_NAME,COLUMN_NAME,COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND COLUMN_NAME IN ('status','student_status','academic_status','enrollment_status','student_type') ORDER BY TABLE_NAME,COLUMN_NAME")];
$audit['master_counts']=$query('SELECT status,COUNT(*) students FROM student_list GROUP BY status');
foreach(['2024-2025','2025-2026'] as $year){
 $rows=StudentAcademicProfile::students($db,$year,'First Semester');$counts=[];
 foreach($rows as $row)$counts[$row['academic_status']]=($counts[$row['academic_status']]??0)+1;
 $audit['batch_counts'][$year]=$counts;
}
foreach([270,271,272,273,276,278,279] as $id){
 $student=$query("SELECT id,student_id,firstname,lastname,course,year,status,student_type FROM student_list WHERE id=$id");if(!$student)continue;
 $entry=['master'=>$student[0],'master_label'=>StudentAcademicProfile::status($student[0]['status'])];
 $entry['history']=$query("SELECT id,student_id,course,year,school_year,semester,status,end_status,date_created,date_updated FROM academic_history WHERE student_id=$id ORDER BY id");
 foreach($entry['history'] as &$row)$row['academic_status_label']=StudentAcademicProfile::status($row['status']);unset($row);
 $entry['requests']=$query("SELECT id,student_id,academic_year,semester,status AS request_status,student_type AS admission_type,remarks FROM enrollment_requests WHERE student_id=$id ORDER BY id");
 $entry['subjects']=$query("SELECT academic_year,semester,year_level,COUNT(*) subjects FROM subject_for_report WHERE student_id=$id GROUP BY academic_year,semester,year_level");
 $entry['grades']=$query("SELECT academic_year,semester,verification_status,final_approval_status,COUNT(*) grades FROM subjects_history WHERE student_id=$id GROUP BY academic_year,semester,verification_status,final_approval_status");
 $entry['progression']=$query("SELECT academic_year,semester,from_year_level,to_year_level,eligibility,processed FROM student_progression WHERE student_id=$id ORDER BY id");
 $audit['samples'][]=$entry;
}
$json=json_encode($audit,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
if(in_array('--save',$_SERVER['argv'],true))file_put_contents(__DIR__.'/../docs/ACADEMIC_STATUS_DIAGNOSTIC.json',$json."\n");
echo $json."\n";
