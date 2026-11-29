<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
ob_start();$_SERVER['HTTP_HOST']='localhost';require __DIR__.'/../initialize.php';require __DIR__.'/../classes/CoordinatorAcademicPopulation.php';
$liveDb=new mysqli(DB_SERVER,DB_USERNAME,DB_PASSWORD,DB_NAME,DB_PORT);$checks=0;$check=function($ok,$label)use(&$checks){if(!$ok)throw new RuntimeException($label);$checks++;};
$tables=['student_list','academic_history','student_progression','enrollment_requests','subjects_history','subject_for_report'];$hash=function()use($liveDb,$tables){$r=[];foreach($tables as $t)$r[$t]=hash('sha256',json_encode($liveDb->query("SELECT * FROM `$t` ORDER BY id")->fetch_all(MYSQLI_ASSOC)));return $r;};$baseline=$hash();
$protectedFiles=['admin/students/index.php','admin/students/studentperyear.php','classes/AcademicHistory.php','classes/StudentAcademicProfile.php','classes/Master.php','admin/report/student_profile.php'];$fileHashes=[];foreach($protectedFiles as $file)$fileHashes[$file]=hash_file('sha256',__DIR__.'/../'.$file);
$period=$liveDb->query('SELECT school_year,semester FROM acad_info ORDER BY id DESC LIMIT 1')->fetch_assoc();$expected=CoordinatorAcademicPopulation::summary($liveDb,$period['school_year'],['semester'=>$period['semester']]);
session_id(bin2hex(random_bytes(24)));session_start();$session=session_id();session_write_close();
$request=function($params)use($session){$c=curl_init('http://localhost/rmis/admin/?'.http_build_query($params));curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIE=>'PHPSESSID='.$session,CURLOPT_TIMEOUT=>20]);$body=curl_exec($c);$code=curl_getinfo($c,CURLINFO_HTTP_CODE);curl_close($c);if($code!==200)throw new RuntimeException('HTTP '.$code);$d=new DOMDocument();@$d->loadHTML($body);return [$body,new DOMXPath($d)];};
$cards=function($x){$r=[];foreach($x->query('//div[contains(@class,"info-box-content")]') as $box){$label=$x->query('.//span[contains(@class,"info-box-text")]',$box);$value=$x->query('.//span[contains(@class,"info-box-number")]',$box);if($label->length&&$value->length)$r[trim($label[0]->textContent)]=(int)$value[0]->textContent;}return $r;};
try{
 $user=$liveDb->query('SELECT id,firstname,lastname,username,type,status FROM users WHERE type=2 AND status=1 LIMIT 1')->fetch_assoc();session_id($session);session_start();$_SESSION=['userdata'=>$user,'_presence_heartbeat'=>time(),'_dl_announcement_sync'=>time()];$_SESSION['userdata']['login_type']=2;session_write_close();
 [$html,$x]=$request(['page'=>'home']);$home=$cards($x);$check(!preg_match('/(?:Warning|Notice|Fatal error|Deprecated):/',strip_tags($html)),'Dashboard clean render');$check(array_keys($home)===['Total Enrolled','Male','Female','Pending Requests','Regular','Transferee'],'Same six dashboard cards and order');
 foreach(['Total Enrolled'=>'total','Male'=>'male','Female'=>'female','Regular'=>'regular','Transferee'=>'transferee','Pending Requests'=>'pending'] as $label=>$key)$check($home[$label]===$expected[$key],'Live dashboard '.$label);
 foreach([[],['course'=>$expected['courseRows'][0]['label']],['sex'=>'female'],['student_type'=>'transferee'],['year_level'=>$expected['yearRows'][0]['label']]] as $filter){
  $summary=CoordinatorAcademicPopulation::summary($liveDb,$period['school_year'],array_merge(['semester'=>$period['semester']],$filter));
  [$html,$x]=$request(array_merge(['page'=>'enrollment/statistics','academic_year'=>$period['school_year'],'semester'=>$period['semester']],$filter));$statistics=$cards($x);
  $check(!preg_match('/(?:Warning|Notice|Fatal error|Deprecated):/',strip_tags($html)),'Statistics clean render');$check(count($statistics)===8,'Same eight Statistics cards');
  foreach(['Total Enrolled'=>'total','Male'=>'male','Female'=>'female','Regular'=>'regular','Transferee'=>'transferee','Pending Requests'=>'pending','Approved This Semester'=>'approved_semester','Rejected'=>'rejected'] as $label=>$key)$check($statistics[$label]===$summary[$key],'Statistics '.$label);
  foreach(['Enrollment by Course'=>'courseRows','Enrollment by Year Level'=>'yearRows','Student Type Distribution'=>'typeRows','Students by Course / Year Level'=>'groupRows'] as $heading=>$key){
   $panels=$x->query('//div[contains(@class,"card") and not(contains(@class,"card-"))]');
   $headingNodes=$x->query('//h3[text()="'.$heading.'"]');$check($headingNodes->length===1,'Original section '.$heading);
   $cardBody=$headingNodes[0]->parentNode->parentNode;$items=$x->query('.//div[contains(@class,"statistics-item")]',$cardBody);$rendered=[];
   foreach($items as $item){$label=$x->query('.//span',$item);$count=$x->query('.//strong',$item);if($label->length&&$count->length)$rendered[trim($label[0]->textContent)]=(int)$count[0]->textContent;}
   foreach($summary[$key] as $row){$label=$key==='typeRows'?ucfirst($row['label']):$row['label'];$check(($rendered[$label]??null)===$row['total'],'Live group '.$heading.' '.$row['label']);}
  }
  foreach($x->query('//table/tbody/tr') as $tr){$td=$x->query('td',$tr);if(count($td)===2&&array_key_exists(trim($td[0]->textContent),$summary['provinceCounts']))$check((int)$td[1]->textContent===$summary['provinceCounts'][trim($td[0]->textContent)],'Live province count');}
 }
 // Compare all literal HTML and CSS with the captured pre-change source.
 $inline=function($source){$s='';foreach(token_get_all($source) as $t)if(is_array($t)&&$t[0]===T_INLINE_HTML)$s.=$t[1];return $s;};
 foreach(['admin/home.php'=>'ermis-dashboard-before.php','admin/enrollment/statistics.php'=>'ermis-statistics-before.php'] as $file=>$snapshot){$path=sys_get_temp_dir().'/'.$snapshot;if(is_file($path))$check($inline(file_get_contents($path))===$inline(file_get_contents(__DIR__.'/../'.$file)),'Exact original literal HTML/CSS preserved '.$file);}
 $check($baseline===$hash(),'Real academic/student data unchanged');foreach($fileHashes as $file=>$fingerprint)$check($fingerprint===hash_file('sha256',__DIR__.'/../'.$file),'Protected batch/profile/progression source unchanged');
}finally{session_id($session);session_start();$_SESSION=[];session_destroy();}
echo "PASS: $checks live Coordinator cards, course/year/type/province/filter, layout and real-data preservation checks. Active year ".$period['school_year'].': '.json_encode(array_intersect_key($expected,array_flip(['total','male','female','regular','transferee'])))."\n";
