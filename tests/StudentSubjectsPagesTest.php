<?php
if (PHP_SAPI!=='cli') { http_response_code(403); exit; }
ob_start(); $_SERVER['HTTP_HOST']='localhost';
require __DIR__.'/../initialize.php'; require __DIR__.'/../classes/StudentSubjectContext.php';
$db=new mysqli(DB_SERVER,DB_USERNAME,DB_PASSWORD,DB_NAME,DB_PORT);
$record=$db->query("SELECT ah.student_id,ah.school_year,ah.semester FROM academic_history ah
    JOIN student_list st ON st.id=ah.student_id AND st.delete_flag=0
    WHERE TRIM(ah.school_year)<>'' ORDER BY ah.id LIMIT 1")->fetch_assoc();
if (!$record) throw new RuntimeException('No existing academic snapshot for page smoke checks.');
$checks=0; $check=function($ok,$label)use(&$checks){if(!$ok)throw new RuntimeException($label);$checks++;};
$domFor=function($html){$dom=new DOMDocument();@$dom->loadHTML($html);return new DOMXPath($dom);};
session_id(bin2hex(random_bytes(24)));session_start();$session=session_id();session_write_close();
$request=function($path)use($session){$ch=curl_init('http://localhost/rmis/'.$path);curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIE=>'PHPSESSID='.$session,CURLOPT_TIMEOUT=>15]);$html=curl_exec($ch);$code=curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);return [$code,$html];};
try {
    foreach ([1,2] as $role) {
        $user=$db->query('SELECT id,firstname,lastname,username,type,status FROM users WHERE type='.$role.' AND status=1 LIMIT 1')->fetch_assoc();
        session_id($session);session_start();$_SESSION=['userdata'=>$user,'_presence_heartbeat'=>time(),'_dl_announcement_sync'=>time()];$_SESSION['userdata']['login_type']=$role;session_write_close();
        $params=['page'=>'students/view_student','id'=>$record['student_id'],'year'=>$record['school_year']];
        [$code,$html]=$request('admin/?'.http_build_query($params));
        $check($code===200&&!preg_match('/(?:Warning|Notice|Fatal error|Deprecated):/',strip_tags($html)),'Student Details opens for role '.$role);
        $dom=$domFor($html);
        $check($dom->query('//div[contains(@class,"card-tools")]//a[contains(@href,"report/promotional_report") or contains(@href,"report/enrollment_report")]')->length===0,'Only report shortcuts removed');
        $check(strpos($html,'Edit Details')!==false && strpos($html,'Subject History')!==false && strpos($html,'id="print"')!==false,'Other student actions retained');
        $check(strpos($html,'academic_year='.rawurlencode($record['school_year']))!==false,'Details passes historical year to Add Subjects');
        foreach (['First Semester','Second Semester'] as $semester) {
            $params=['student_id'=>$record['student_id'],'academic_year'=>$record['school_year'],'semester'=>$semester];
            [$code,$html]=$request('admin/students/manage_subject_history.php?'.http_build_query($params));
            $check($code===200&&!preg_match('/(?:Warning|Notice|Fatal error|Deprecated):/',strip_tags($html)),'Modal opens and semester reloads for role '.$role);
            $context=StudentSubjectContext::resolve($db,(int)$record['student_id'],$record['school_year'],$semester);
            $expected=array_map('intval',array_column(StudentSubjectContext::available($db,$context),'id'));sort($expected);
            $actual=[];foreach($domFor($html)->query('//select[@id="subject_code"]/option') as $option)$actual[]=(int)$option->getAttribute('value');sort($actual);
            $check($expected===$actual,'HTTP modal uses server-selected curriculum');
        }
        if (in_array('--visual-fixture',$argv,true)) {
            // Use an OS temporary directory: no rendered student page is published.
            file_put_contents(sys_get_temp_dir().'/ermis-subject-details-'.$role.'.html',$request('admin/?'.http_build_query(['page'=>'students/view_student','id'=>$record['student_id'],'year'=>$record['school_year']]))[1]);
        }
    }
} finally { session_id($session);session_start();$_SESSION=[];session_destroy(); }
echo "PASS: $checks live Student Details and Add Subjects checks across both roles.\n";
