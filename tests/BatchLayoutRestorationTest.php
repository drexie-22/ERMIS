<?php
if (PHP_SAPI!=='cli') { http_response_code(403); exit; }
$_SERVER['HTTP_HOST']='localhost'; require __DIR__.'/../config.php';
require_once __DIR__.'/../classes/StudentAcademicProfile.php';
$checks=0; $check=function($ok,$label)use(&$checks){if(!$ok)throw new RuntimeException($label);$checks++;};
$reference='C:/xampp/htdocs/rmis - Copy/'; $backup='C:/xampp/htdocs/rmis-backup/';
$inline=function($path){$html='';foreach(token_get_all(file_get_contents($path)) as $token)if(is_array($token)&&$token[0]===T_INLINE_HTML)$html.=$token[1];return preg_replace('/<!--.*?-->/s','',$html);};
$domFor=function($html){$dom=new DOMDocument();@$dom->loadHTML($html);return new DOMXPath($dom);};
$signature=function($html)use($domFor){
    $dom=$domFor($html);$out=[];
    foreach(['//table/thead/tr/th','//select','//select/option','//label','//button','//div[contains(@class,"card-tools")]','//table/colgroup/col','//div[contains(@class,"card")]'] as $query) {
        $out[$query]=[];foreach($dom->query($query) as $node)$out[$query][]=[$node->nodeName,trim(preg_replace('/\s+/',' ',$node->textContent)), $node->getAttribute('class'),$node->getAttribute('style'),$node->getAttribute('width'),$node->getAttribute('name'),$node->getAttribute('id')];
    }
    // Container text includes changing data and is irrelevant to its layout.
    foreach(['//div[contains(@class,"card-tools")]','//div[contains(@class,"card")]'] as $query)foreach($out[$query] as &$node)$node[1]='';
    return $out;
};
foreach (['admin/students/index.php','admin/students/studentPerEntry.php','admin/students/studentperyear.php','admin/report/student_profile.php'] as $file) {
    $actual=$inline(__DIR__.'/../'.$file);$original=$inline($reference.$file);
    $a=$signature($actual);$b=$signature($original);
    foreach($b as $query=>$value)$check($a[$query]===$value,'Original markup restored for '.$file.' '.$query);
    preg_match_all('/<style[^>]*>(.*?)<\/style>/s',$actual,$a);preg_match_all('/<style[^>]*>(.*?)<\/style>/s',$original,$b);
    $check($a[1]===$b[1],'Original CSS preserved '.$file);
    $check(strpos($actual,'profile-controls')===false && strpos($actual,'profile-period')===false,'No batch-only controls remain '.$file);
}
$actual=$signature($inline(__DIR__.'/../admin/report/profile_selection.php'));$original=$signature($inline($backup.'admin/report/student_selection.php'));
foreach ($original as $query=>$value)$check($actual[$query]===$value,'Original profile batch selector '.$query);
// Session filter defaults follow selected-year history without introducing another control.
$course=$conn->query("SELECT id,name FROM course_list WHERE name LIKE '%Computer Science%' ORDER BY id LIMIT 1")->fetch_assoc();
$hash=function(){global $conn;$out=[];foreach(['student_list','academic_history','enrollment_requests','subject_for_report','subjects_history','student_progression'] as $table)$out[$table]=hash('sha256',json_encode($conn->query("SELECT * FROM `$table` ORDER BY id")->fetch_all(MYSQLI_ASSOC)));return $out;};
$baseline=$hash();
foreach ([1,2] as $role) {
    $_settings->set_userdata('type',$role);unset($_SESSION['batch_view_filters']);$_POST=[];
    foreach (['2024-2025'=>'1st Year','2025-2026'=>'2nd Year'] as $ay=>$level) {
        $_GET=['semester'=>'First Semester'];
        foreach(['student_list','profile'] as $scope) {
            $selection=StudentAcademicProfile::selection($conn,$ay,$course['name'],$scope);
            $check($selection['year_level']===$level,'Original filter defaults resolve real history for role '.$role);
            foreach($selection['rows'] as $row)$check($row['year']===$level,'Default filter only displays selected-year level');
        }
    }
    $_GET=[];$_POST=['dropdownValue'=>'Second Semester','ddYearValue'=>'2nd Year'];
    $selection=StudentAcademicProfile::selection($conn,'2025-2026',$course['name'],'student_list');
    $check($selection['semester']==='Second Semester' && $selection['year_level']==='2nd Year','Original POST filter controls remain functional');
    $_POST=[];$_GET=['semester'=>'First Semester'];
    $selection=StudentAcademicProfile::selection($conn,'2024-2025',$course['name'],'student_list');
    $check($selection['year_level']==='1st Year','Returning to older batch restores its default standing');
}
$check($baseline===$hash(),'Layout/default viewing tests never modify academic records');
echo "PASS: $checks original-source layout, CSS, filters, both role defaults and database preservation checks.\n";
