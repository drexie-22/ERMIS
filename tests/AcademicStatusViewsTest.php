<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
ob_start();$_SERVER['HTTP_HOST']='localhost';require __DIR__.'/../initialize.php';require __DIR__.'/../classes/StudentAcademicProfile.php';
require __DIR__.'/../classes/CoordinatorAcademicPopulation.php';
$db=new mysqli(DB_SERVER,DB_USERNAME,DB_PASSWORD,DB_NAME,DB_PORT);
$checks=0;$check=function($ok,$label)use(&$checks){if(!$ok)throw new RuntimeException($label);$checks++;};
$tables=['student_list','academic_history','enrollment_requests','subject_for_report','subjects_history','student_progression'];
$hash=function()use($db,$tables){$r=[];foreach($tables as $t)$r[$t]=hash('sha256',json_encode($db->query("SELECT * FROM `$t` ORDER BY id")->fetch_all(MYSQLI_ASSOC)));return $r;};$before=$hash();
$uiFiles=['admin/home.php','admin/students/index.php','admin/students/studentperyear.php','admin/students/studentPerEntry.php','classes/AcademicHistory.php'];$uiHashes=[];foreach($uiFiles as $f)$uiHashes[$f]=hash_file('sha256',__DIR__.'/../'.$f);
session_id(bin2hex(random_bytes(24)));session_start();$session=session_id();session_write_close();
$user=$db->query('SELECT id,firstname,lastname,username,type,status FROM users WHERE type=2 AND status=1 LIMIT 1')->fetch_assoc();
session_id($session);session_start();$_SESSION=['userdata'=>$user,'_presence_heartbeat'=>time(),'_dl_announcement_sync'=>time()];$_SESSION['userdata']['login_type']=2;session_write_close();
$request=function($params)use($session){$c=curl_init('http://localhost/rmis/admin/?'.http_build_query($params));curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIE=>'PHPSESSID='.$session,CURLOPT_TIMEOUT=>20]);$html=curl_exec($c);$code=curl_getinfo($c,CURLINFO_HTTP_CODE);curl_close($c);if($code!==200)throw new RuntimeException('HTTP '.$code);$d=new DOMDocument();@$d->loadHTML($html);return new DOMXPath($d);};
$readRows=function($x){$r=[];foreach($x->query('//table[contains(@class,"table-striped")]/tbody/tr') as $tr){$cells=$x->query('td',$tr);if(count($cells)!==7)throw new RuntimeException('Original seven columns changed');$r[trim($cells[1]->textContent)]=['year'=>trim($cells[4]->textContent),'status'=>trim($cells[5]->textContent)];}return $r;};
try {
 $master=array_column($db->query('SELECT id,student_id,year,status FROM student_list')->fetch_all(MYSQLI_ASSOC),null,'student_id');
 $all=$readRows($request(['page'=>'students']));$check(count($all)===count($master),'All Students count');
 foreach($master as $number=>$student)$check($all[$number]['status']===StudentAcademicProfile::status($student['status']),'All Students uses master standing '.$number);
 $period=$db->query('SELECT school_year,semester FROM acad_info ORDER BY id DESC LIMIT 1')->fetch_assoc();$ay=$db->real_escape_string($period['school_year']);$sem=$db->real_escape_string($period['semester']);
 $yearPopulation=CoordinatorAcademicPopulation::summary($db,$period['school_year']);
 $masterById=array_column(array_values($master),null,'id');$dashboardStudents=[];
 foreach($yearPopulation['rows'] as $student)if($student['student_type']==='regular')$dashboardStudents[]=['student_id'=>$masterById[$student['id']]['student_id'],'master_academic_status'=>$masterById[$student['id']]['status']];
 $dashboard=$request(['page'=>'home']);$card=$dashboard->query('//div[contains(@class,"info-box-content")][span[@class="info-box-text" and text()="Regular"]]/span[contains(@class,"info-box-number")]');
 $check($card->length===1&&(int)$card[0]->textContent===count($dashboardStudents),'Dashboard matches current-year regular admission-type population');
 foreach($dashboardStudents as $s)$check(isset($all[$s['student_id']])&&$all[$s['student_id']]['status']===StudentAcademicProfile::status($s['master_academic_status']),'Dashboard counted student appears with master status');
 $summary=[];
 foreach(['2024-2025'=>'1st Year','2025-2026'=>'2nd Year'] as $year=>$level){
  foreach($db->query('SELECT id,name FROM course_list WHERE status=1 AND delete_flag=0') as $course){
   $rows=$readRows($request(['page'=>'students/studentperyear','courseId'=>$course['id'],'yearId'=>$year,'semester'=>'First Semester','year_level'=>$level]));
   $expected=StudentAcademicProfile::students($db,$year,'First Semester',$course['name'],$level);$check(count($rows)===count($expected),'Course/year roster count');
   foreach($expected as $s){
    $id=(int)$s['id'];$historical=$db->query("SELECT status,year FROM academic_history WHERE student_id=$id AND ".AcademicHistory::ay('school_year')."='$year' AND ".AcademicHistory::semesterSql('semester')."='First Semester' ORDER BY id DESC LIMIT 1")->fetch_assoc();
    $expectedStatus=$historical?StudentAcademicProfile::status($historical['status']):'Not recorded';
    $check($rows[$s['student_id']]['status']===$expectedStatus,'Batch status is exact stored period status '.$s['student_id']);
    $check($rows[$s['student_id']]['year']===($historical['year']??$s['year']),'Historical year level unchanged');
    $summary[$year][$expectedStatus]=($summary[$year][$expectedStatus]??0)+1;
   }
  }
 }
 $check($before===$hash(),'All real records unchanged');foreach($uiHashes as $f=>$value)$check($value===hash_file('sha256',__DIR__.'/../'.$f),'Layout/retrieval source unchanged');
}finally{session_id($session);session_start();$_SESSION=[];session_destroy();}
echo "PASS: $checks live Coordinator Dashboard/All Students/batch status, year-level and data-integrity checks. Batch results: ".json_encode($summary)."\n";
