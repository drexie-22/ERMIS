<?php
if (PHP_SAPI!=='cli') { http_response_code(403); exit; }
ob_start(); $_SERVER['HTTP_HOST']='localhost';
require __DIR__.'/../initialize.php'; require __DIR__.'/../vendor/autoload.php';
require __DIR__.'/../classes/StudentAcademicProfile.php';
$db=new mysqli(DB_SERVER,DB_USERNAME,DB_PASSWORD,DB_NAME,DB_PORT);
$checks=0; $check=function($ok,$label)use(&$checks){if(!$ok)throw new RuntimeException($label);$checks++;};
$tables=['student_list','academic_history','student_progression','enrollment_requests','subjects_history','subject_for_report'];
$hash=function()use($db,$tables){$hash=[];foreach($tables as $table)$hash[$table]=hash('sha256',json_encode($db->query("SELECT * FROM `$table` ORDER BY id")->fetch_all(MYSQLI_ASSOC)));return $hash;};
$baseline=$hash();
$domFor=function($html){$dom=new DOMDocument();@$dom->loadHTML($html);return new DOMXPath($dom);};
session_id(bin2hex(random_bytes(24)));session_start();$session=session_id();session_write_close();
$request=function($path,$post=null)use($session){$ch=curl_init('http://localhost/rmis/'.$path);curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIE=>'PHPSESSID='.$session,CURLOPT_TIMEOUT=>20]);if($post!==null)curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query($post)]);$html=curl_exec($ch);$code=curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);return [$code,$html];};
$tmp=tempnam(sys_get_temp_dir(),'ermis_profile_');
try {
    foreach([1,2] as $role) {
        $user=$db->query('SELECT id,firstname,lastname,username,type,status FROM users WHERE type='.$role.' AND status=1 LIMIT 1')->fetch_assoc();
        session_id($session);session_start();$_SESSION=['userdata'=>$user,'_presence_heartbeat'=>time(),'_dl_announcement_sync'=>time()];$_SESSION['userdata']['login_type']=$role;session_write_close();
        foreach(['2024-2025','2025-2026','2024-2025'] as $ay) {
            foreach (['','First Semester','Second Semester'] as $sem) {
                foreach($db->query('SELECT id,name FROM course_list WHERE delete_flag=0') as $course) {
                    $effectiveSem=$sem ?: 'First Semester'; $level=$ay==='2024-2025'?'1st Year':'2nd Year';
                    $expected=StudentAcademicProfile::students($db,$ay,$effectiveSem,$course['name'],$level);
                    $params=['page'=>'report/student_profile','courseId'=>$course['id'],'levelName'=>$ay,'semester'=>$effectiveSem,'year_level'=>$level,'reportId'=>3];
                    [$code,$html]=$request('admin/?'.http_build_query($params));
                    $check($code===200&&!preg_match('/(?:Warning|Notice|Fatal error|Deprecated):/',strip_tags($html)),'Profile opens for role '.$role);
                    $dom=$domFor($html); $nodes=$dom->query('//table[@id="myTable"]/tbody/tr');
                    $check(count($nodes)===count($expected),'Live profile count matches selected snapshot');
                    foreach($expected as $i=>$row) {
                        $cells=$dom->query('td',$nodes[$i]);
                        foreach(StudentAcademicProfile::cells($row) as $j=>$cell) $check(trim($cells[$j]->textContent)===trim((string)$cell),'Live profile master/academic separation');
                        $check(count($cells)===12,'Original twelve profile columns restored');
                    }
                    $params=['page'=>'students/studentperyear','courseId'=>$course['id'],'yearId'=>$ay,'semester'=>$effectiveSem,'year_level'=>$level];
                    [$code,$html]=$request('admin/?'.http_build_query($params));
                    $check($code===200&&!preg_match('/(?:Warning|Notice|Fatal error|Deprecated):/',strip_tags($html)),'Course batch list opens');
                    $dom=$domFor($html);$nodes=$dom->query('//table[contains(@class,"table-striped")]/tbody/tr');
                    $check(count($nodes)===count($expected),'Course list has one row per selected student');
                    foreach($expected as $i=>$row) {
                        $cells=$dom->query('td',$nodes[$i]);
                        foreach(['student_id','fullname','course','year','academic_status'] as $j=>$field) $check(trim($cells[$j+1]->textContent)===trim((string)$row[$field]),'Course list historical fields');
                        $check(count($cells)===7,'Original seven Student List columns restored');
                    }
                    [$code,$body]=$request('admin/report/excel_profile.php?'.http_build_query(['courseId'=>$course['id'],'levelName'=>$ay,'semester'=>$effectiveSem,'year_level'=>$level]));
                    $check($code===200&&substr($body,0,2)==='PK','Profile XLSX download for role '.$role.': HTTP '.$code.' '.substr(strip_tags($body),0,900));
                    file_put_contents($tmp,$body); $book=\PhpOffice\PhpSpreadsheet\IOFactory::load($tmp);$sheet=$book->getActiveSheet();
                    $archive=new ZipArchive();$archive->open($tmp);$template=new PharData(__DIR__.'/../admin/report/Format-of-Student-Profile.xlsx',0,null,Phar::ZIP);
                    $check($archive->getFromName('xl/styles.xml')===$template['xl/styles.xml']->getContent(),'Original workbook styles preserved exactly');$archive->close();
                    $check(strpos($sheet->getCell('A4')->getValue(),$ay)!==false,'Workbook selected-year heading');
                    foreach($expected as $i=>$row) foreach(StudentAcademicProfile::cells($row) as $j=>$cell) {
                        $coordinate=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($j+2).($i+9);
                        $check((string)$sheet->getCell($coordinate)->getValue()===(string)$cell,'Workbook uses same authoritative rows');
                    }
                    $check($sheet->getCell('E'.(count($expected)+9))->getValue()===null,'Workbook has no stale template students');
                    $check(count($sheet->getMergeCells())===5 && $sheet->getCell('A8')->getValue()==='NO.' && $sheet->getCell('M8')->getValue()==='CONTACT NO.','Original profile workbook structure restored');
                    $book->disconnectWorksheets();
                }
                // Verify actual individual history, subjects and grades, including semester aliases.
                $students=StudentAcademicProfile::students($db,$ay,$sem);
                foreach($students as $row) {
                    [$code,$html]=$request('admin/?'.http_build_query(['page'=>'students/view_student','id'=>$row['id'],'year'=>$ay,'semester'=>$sem]));
                    $check($code===200&&!preg_match('/(?:Warning|Notice|Fatal error|Deprecated):/',strip_tags($html)),'Period detail page opens');
                    $dom=$domFor($html);$nodes=$dom->query('//table[@id="subject-history"]/tbody/tr');
                    $subjects=StudentAcademicProfile::subjects($db,(int)$row['id'],$ay,$sem);
                    $check(count($nodes)===count($subjects),'Live details subject count follows selected period');
                    foreach($subjects as $i=>$subject) {
                        $cells=$dom->query('td',$nodes[$i]);
                        $check(trim($cells[1]->textContent)===trim($subject['code']) && trim($cells[3]->textContent)===trim($subject['pass_sem']),'Live details period subject match');
                        $check(count($cells)===7,'Original subject table has no added batch columns');
                    }
                    $check($dom->query('//table[@id="academic-history"]/tbody/tr')->length===count(StudentAcademicProfile::history($db,(int)$row['id'],$ay,$sem)),'Live academic history stays scoped');
                }
            }
        }
        $course=$db->query("SELECT id,name FROM course_list WHERE name LIKE '%Computer Science%' ORDER BY id LIMIT 1")->fetch_assoc();
        foreach(['2024-2025'=>'1st Year','2025-2026'=>'2nd Year'] as $ay=>$level) {
            foreach(['report/student_profile','students/studentperyear'] as $page) {
                [$code,$html]=$request('admin/?'.http_build_query(['page'=>$page,'courseId'=>$course['id'],'yearId'=>$ay,'levelName'=>$ay,'semester'=>'First Semester','reportId'=>3]));
                $dom=$domFor($html);$select=$dom->query('//select[@name="ddYearValue"]/option[@selected]')->item(0);
                $check($select && trim($select->textContent)===$level,'Live default level follows selected-year history');
                foreach(['1st Year','2nd Year','3rd Year','4th Year'] as $selectedLevel) {
                    [$code,$html]=$request('admin/?'.http_build_query(['page'=>$page,'courseId'=>$course['id'],'yearId'=>$ay,'levelName'=>$ay,'reportId'=>3]),['dropdownValue'=>'First Semester','ddYearValue'=>$selectedLevel]);
                    $expected=StudentAcademicProfile::students($db,$ay,'First Semester',$course['name'],$selectedLevel);
                    $table=$page==='report/student_profile'?'//table[@id="myTable"]':'//table[contains(@class,"table-striped")]';
                    $check($code===200 && !preg_match('/(?:Warning|Notice|Fatal error|Deprecated):/',strip_tags($html)) && $domFor($html)->query($table.'/tbody/tr')->length===count($expected),'Original POST year-level filter returns correct historical students');
                }
            }
        }
        [$code,$postBook]=$request('admin/report/excel_profile.php',['courseId'=>$course['id'],'academic_year'=>'2025-2026','semester'=>'First Semester','year_level'=>'2nd Year','tableData'=>'[["FAKE"]]','acadYear'=>'2099-2100']);
        $check($code===200 && substr($postBook,0,2)==='PK','Original profile form POST export still works');file_put_contents($tmp,$postBook);
        $book=\PhpOffice\PhpSpreadsheet\IOFactory::load($tmp);$check(strpos($book->getActiveSheet()->getCell('A4')->getValue(),'2025-2026')!==false && strpos(json_encode($book->getActiveSheet()->toArray()),'FAKE')===false,'Export ignores fabricated client table contents and latest-year metadata');$book->disconnectWorksheets();
    }
    $user=$db->query('SELECT id,firstname,lastname,username,type,status FROM users WHERE type=3 AND status=1 LIMIT 1')->fetch_assoc();
    session_id($session);session_start();$_SESSION=['userdata'=>$user,'_presence_heartbeat'=>time(),'_dl_announcement_sync'=>time()];$_SESSION['userdata']['login_type']=3;session_write_close();
    [$code,$html]=$request('admin/?'.http_build_query(['page'=>'students/studentperyear','courseId'=>$course['id'],'yearId'=>'2024-2025','semester'=>'First Semester']));
    $check($domFor($html)->query('//table[@id="batch-students"]/thead/tr/th')->length===9 && strpos(urldecode($html),'evaluate/eval_student_new')!==false,'Evaluator shared list keeps its previous layout and View route');
    [$code]=$request('admin/report/excel_profile.php?courseId='.$course['id'].'&levelName=2024-2025');$check($code===403,'Evaluator profile export permission unchanged');
    $check($baseline===$hash(),'All live academic/master tables unchanged by both roles and exports');
} finally { unlink($tmp); session_id($session);session_start();$_SESSION=[];session_destroy(); }
echo "PASS: $checks live profile, list, details, XLSX and database preservation checks for both roles, both academic years and semester filters.\n";
