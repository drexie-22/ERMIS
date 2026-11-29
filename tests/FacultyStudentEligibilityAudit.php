<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
require_once __DIR__.'/../initialize.php';require_once __DIR__.'/../classes/FacultySubjectStudents.php';require_once __DIR__.'/../classes/AcademicHistory.php';
$auditDb=new mysqli(DB_SERVER,DB_USERNAME,DB_PASSWORD,DB_NAME,DB_PORT);
$service=new FacultySubjectStudents($auditDb);$period=$service->period();$ay=$auditDb->real_escape_string($period['school_year']);
$audit=['period'=>$period,'assignments'=>[]];
foreach($auditDb->query('SELECT fs.id,fs.faculty_id,fs.section_id,s.id subject_id,s.code,s.title,s.year_level,s.semester,c.name course FROM faculty_subject fs JOIN subject_list s ON s.id=fs.subject_id JOIN course_list c ON c.id=s.course_id ORDER BY fs.id') as $fs){
 $sem=$auditDb->real_escape_string($fs['semester']);$subject=(int)$fs['subject_id'];
 $counts=$auditDb->query("SELECT (SELECT COUNT(DISTINCT student_id) FROM subject_for_report WHERE subject_code=$subject AND ".AcademicHistory::ay('academic_year')."='$ay' AND ".AcademicHistory::semesterSql('semester')."=".AcademicHistory::semesterSql("'$sem'").") ledger_students,(SELECT COUNT(DISTINCT student_id) FROM enrollment_requests WHERE ".AcademicHistory::ay('academic_year')."='$ay' AND status='Approved') approved_requests")->fetch_assoc();
 $matching=array_values(array_filter(AcademicHistory::students($auditDb,$period['school_year'],$fs['semester']==='1st Semester'?'First Semester':($fs['semester']==='2nd Semester'?'Second Semester':$fs['semester'])),fn($st)=>trim($st['course'])===trim($fs['course']) && trim($st['year'])===trim($fs['year_level'])));
 $fs['matching_academic_students']=count($matching);$fs['counts']=$counts;$fs['available']=$service->students((int)$fs['id'],(int)$fs['faculty_id'],true);$audit['assignments'][]=$fs;
}
$audit['ownership_indexes']=$auditDb->query('SHOW INDEX FROM faculty_student_subject')->fetch_all(MYSQLI_ASSOC);
if(in_array('--save',$argv,true))file_put_contents(__DIR__.'/../docs/FACULTY_STUDENT_ELIGIBILITY_BEFORE.json',json_encode($audit,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES)."\n");
if(in_array('--save-after',$argv,true))file_put_contents(__DIR__.'/../docs/FACULTY_STUDENT_ELIGIBILITY_AFTER.json',json_encode($audit,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES)."\n");
foreach($audit['assignments'] as $fs)echo json_encode(array_diff_key($fs,['available'=>true])).' available='.count($fs['available'])."\n";
