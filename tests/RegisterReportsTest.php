<?php
// Real read-only HTTP reports/downloads; no academic records are changed.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
ob_start();
set_error_handler(function ($severity,$message,$file,$line) { if (error_reporting() & $severity) throw new ErrorException($message,0,$severity,$file,$line); return false; });
$_SERVER['HTTP_HOST']='localhost';
require __DIR__.'/../initialize.php';
require __DIR__.'/../vendor/autoload.php';
$db=new mysqli(DB_SERVER,DB_USERNAME,DB_PASSWORD,DB_NAME);
$checks=0;
$check=function($ok,$message)use(&$checks){if(!$ok)throw new RuntimeException($message);$checks++;};
$hash=function($table)use($db){return hash('sha256',json_encode($db->query('SELECT * FROM '.$table.' ORDER BY id')->fetch_all(MYSQLI_ASSOC)));};
$baseline=[];foreach(['student_list','academic_history','student_progression','enrollment_requests','subjects_history','subject_for_report','academic_year_personnel','position_list'] as $table)$baseline[$table]=$hash($table);
$user=$db->query('SELECT id,firstname,lastname,username,type,status FROM users WHERE type=1 AND status=1 LIMIT 1')->fetch_assoc();
session_id(bin2hex(random_bytes(24)));session_start();$session=session_id();
$_SESSION=['userdata'=>$user,'_presence_heartbeat'=>time(),'_dl_announcement_sync'=>time()];$_SESSION['userdata']['login_type']=1;session_write_close();
$request=function($path,$cookie=true)use($session){$c=curl_init('http://localhost/rmis/'.$path);curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>30]);if($cookie)curl_setopt($c,CURLOPT_COOKIE,'PHPSESSID='.$session);$body=curl_exec($c);$status=curl_getinfo($c,CURLINFO_HTTP_CODE);curl_close($c);return [$status,$body];};
$temporary=tempnam(sys_get_temp_dir(),'ermis_xlsx_');
$keepSession=false;
try {
 foreach([1,2] as $role) {
 session_id($session);session_start();
 $user=$db->query('SELECT id,firstname,lastname,username,type,status FROM users WHERE type='.$role.' AND status=1 LIMIT 1')->fetch_assoc();
 $check((bool)$user,'Role account exists');
 $_SESSION=['userdata'=>$user,'_presence_heartbeat'=>time(),'_dl_announcement_sync'=>time()];$_SESSION['userdata']['login_type']=$role;session_write_close();
 foreach(['students','students/manage_student','students/studentPerEntry&year=2024-2025','report/student_selection&reportId=2&courseId=11'] as $pagePath) {
  [$status,$html]=$request('admin/?page='.$pagePath);
  $check($status===200&&!preg_match('/(?:Warning|Notice|Fatal error|Deprecated):/',strip_tags($html)),'Affected page opens for role '.$role);
 }
 foreach(['promotion'=>'promotional_report','enrollment'=>'enrollment_report'] as $kind=>$page){
  if($role===2 && $kind==='promotion') {
   [$status,$denied]=$request('admin/?page=report/promotional_report&courseId=11&levelName=2024-2025');
   $check(strpos($denied,'Access denied.')!==false && strpos($denied,'class="report-grid"')===false,'Coordinator promotional permission retained');
   [$status]=$request('admin/report/register_excel.php?kind=promotion&courseId=11&levelName=2024-2025'); $check($status===403,'Coordinator promotional export denied'); continue;
  }
  foreach(['2024-2025','2025-2026','2026-2027'] as $ay)foreach(['First Semester','Second Semester'] as $sem)foreach(['','1st Year'] as $year){
   $params=['kind'=>$kind,'courseId'=>11,'levelName'=>$ay,'semester'=>$sem,'year_level'=>$year];
   [$status,$html]=$request('admin/?'.http_build_query(array_merge($params,['page'=>'report/'.$page])));
   $check($status===200&&!preg_match('/(?:Warning|Notice|Fatal error|Deprecated):/',strip_tags($html)),'Report opens without PHP errors');
   $dom=new DOMDocument();@$dom->loadHTML($html);$xpath=new DOMXPath($dom);
   $headers=$xpath->query('//table[@class="report-grid"]/thead/tr/th');
   $records=$xpath->query('//table[@class="report-grid"]/tbody/tr[not(@class="empty-row")]');
   $check($xpath->query('//div[@class="report-scroll"]')->length===1,'Scrollable container');
   $check(strpos($html,'School Administrator')===false && $xpath->query('//div[@class="signature-block"]')->length===2,'Administrator removed and two signatures aligned');
   foreach($xpath->query('//th[@class="subject"]') as $slot=>$header) $check(trim($header->textContent)==='Subject '.($slot+1),'Subject headers numbered dynamically');
   if(in_array('--visual-fixtures',$argv,true) && $ay==='2025-2026' && $sem==='First Semester' && $year==='') file_put_contents(__DIR__.'/../tmp/revision-'.$role.'-'.$kind.'.html',$html);
   $link=$xpath->query('//a[contains(@class,"export-excel")]/@href')->item(0)->value;
   [$status,$binary]=$request('admin/'.$link);
   $check($status===200&&substr($binary,0,2)==='PK','XLSX downloads successfully');
   file_put_contents($temporary,$binary);
   $book=\PhpOffice\PhpSpreadsheet\IOFactory::load($temporary);$sheet=$book->getActiveSheet();
   $check(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($sheet->getHighestColumn())===$headers->length,'All report columns exported');
   $names=[];
   foreach($records as $index=>$tr){
    $cells=$xpath->query('./td',$tr);
    foreach($cells as $column=>$cell){
     $address=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($column+1).($index+7);
     $check((string)$sheet->getCell($address)->getValue()===trim($cell->textContent),'Screen and Excel match at '.$address);
    }
    $names[]=$cells->item(1)->textContent;
   }
   $check(count(array_unique($names))===count($names),'No duplicate students in current data');
   $check($sheet->getCell('A'.(8+$records->length))->getValue()==='Student count: '.$records->length,'Student total matches');
   $check(strpos($sheet->getCell('A4')->getValue(),$ay.' | '.$sem)!==false,'Export period metadata');
   echo "role $role $kind $ay $sem ".($year?:'All').": {$records->length} students, {$headers->length} columns\n";
   $book->disconnectWorksheets();
  }
 }
 }
 [$status]=$request('admin/report/register_excel.php?kind=enrollment',false);$check($status===403,'Anonymous export denied');
 [$status,$html]=$request('admin/info/manage_acad_info.php');$check(stripos($html,'scholar')===false,'No active Scholarship fields');
 foreach($baseline as $table=>$before)$check($before===$hash($table),$table.' historical data unchanged');
 if(in_array('--browser-session',$argv,true)){
  file_put_contents(sys_get_temp_dir().'/ermis-register-cookies.txt',"curl 'http://localhost/rmis/' -H 'Cookie: PHPSESSID=$session'\n");
  $keepSession=true;
  echo 'Browser session retained in temporary cookie file.'.PHP_EOL;
 }
} finally {
 unlink($temporary);
 if(!$keepSession){session_id($session);session_start();$_SESSION=[];session_destroy();}
}
echo "PASS: $checks report/export/preservation checks.\n";
