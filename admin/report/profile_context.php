<?php
require_once __DIR__.'/../../config.php';
require_once __DIR__.'/../../classes/StudentAcademicProfile.php';
require_once __DIR__.'/report_data.php';
if (!in_array((int)$_settings->userdata('type'),[1,2],true)) { http_response_code(403); exit('Access denied.'); }
$courseId=(int)($_GET['courseId'] ?? $_POST['courseId'] ?? 0);
$academicYear=preg_replace('/\s+/','',(string)($_GET['levelName'] ?? $_POST['academic_year'] ?? ''));
$course=rmis_report_course($conn,$courseId); $school=rmis_report_school($conn);
$selection=$course && $academicYear!=='' ? StudentAcademicProfile::selection($conn,$academicYear,$course['name'],'profile') : ['semester'=>'First Semester','year_level'=>'1st Year','rows'=>[]];
$semester=$selection['semester']; $yearLevel=$selection['year_level']; $rows=$selection['rows'];
$profileParams=['courseId'=>$courseId,'levelName'=>$academicYear,'semester'=>$semester,'year_level'=>$yearLevel];
