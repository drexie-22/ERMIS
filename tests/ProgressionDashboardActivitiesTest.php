<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
// Run successful progression, prerequisites and history checks in temporary tables.
$protected=[];
foreach(['classes/Master.php','classes/ProgressionSubjectEnrollment.php','classes/PrerequisiteService.php','admin/activity_logs/index.php'] as $file){
    $protected[$file]=hash_file('sha256',__DIR__.'/../'.$file);
}
require __DIR__.'/ProgressionSubjectEnrollmentTest.php';
$widgetChecks=0;
$widgetCheck=function($ok,$message)use(&$widgetChecks){if(!$ok)throw new RuntimeException($message);$widgetChecks++;};
$_SESSION['userdata']['type']=1;
// Use the real payload from a progressed student with a failed prerequisite.
$actual=null;
foreach($fixtureDb->query("SELECT * FROM user_actions WHERE action='Progression subjects auto-enrolled' ORDER BY id DESC") as $activity){
    if((json_decode($activity['remarks'],true)['student_id'] ?? null)===9002){$actual=$activity;break;}
}
$widgetCheck($actual!==null,'Progression audit found by payload student identity');
$outcome=json_decode($actual['remarks'],true);
$widgetCheck(count($outcome['added'])===2 && count($outcome['blocked'])===2,'Successful progression audited two additions and two blocked subjects');
$widgetCheck($fixtureDb->query("SELECT year FROM student_list WHERE id=9002")->fetch_assoc()['year']==='2nd Year','Student actually progressed');
$widgetCheck((int)$fixtureDb->query("SELECT COUNT(*) n FROM subject_for_report WHERE student_id=9002 AND academic_year='2026-2027'")->fetch_assoc()['n']===2,'Eligible subjects actually auto-enrolled');
$master->log_action('Student Progression','Progression subjects auto-enrolled',$actual['remarks']);
$master->log_action('Grade Verification','Approved Prelim grade','Ordinary activity remains readable.');
$master->log_action('Student Progression','Progression subjects auto-enrolled','{"failed_requirements": ["INTERNAL_DIAGNOSTIC"], broken');
$master->log_action('Student Progression','Progression subjects auto-enrolled',json_encode(['added'=>[],'blocked'=>[],'existing'=>[['id'=>123,'course_id'=>456]]]));
$before=[];foreach($tables as $table)$before[$table]=$hash($fixtureDb,$table);
// Render the exact Recent Activities / Active Users block from the dashboard.
// Avoid executing unrelated dashboard grading-deadline transitions on live data.
$source=file_get_contents(__DIR__.'/../admin/home.php');
$marker=strpos($source,'$dashboardActivitySummary=');
$start=strrpos(substr($source,0,$marker),'<?php');$end=strpos($source,'<script>',$marker);
$widgetCheck($start!==false && $end!==false,'Actual dashboard widget located');
$conn=$fixtureDb;ob_start();eval('?>'.substr($source,$start,$end-$start));$html=ob_get_clean();$conn=$live;
$doc=new DOMDocument();@$doc->loadHTML($html);$xpath=new DOMXPath($doc);
$items=$xpath->query('//div[contains(@class,"list-group-item")]');
$widgetCheck($items->length===7,'Existing seven-item Recent Activities layout preserved');
$widgetCheck(strpos($html,'2 subjects added, 2 skipped due to unmet prerequisites.')!==false,'Real progression displays readable subject summary');
$widgetCheck(strpos($html,'0 subjects added, 0 skipped due to unmet prerequisites, 1 already enrolled.')!==false,'Existing subjects summarized without IDs');
$widgetCheck(strpos($html,'Subject auto-enrollment completed.')!==false,'Malformed payload has safe human-readable fallback');
$widgetCheck(strpos($html,'Ordinary activity remains readable.')!==false,'Other activity remarks unchanged');
$widgetCheck(strpos($html,'Progression subjects auto-enrolled')!==false,'Progression event title retained');
foreach(['student_id','academic_year','subject_code','course_id','failed_requirements','INTERNAL_DIAGNOSTIC','pending_approval','"added"','"blocked"','{"'] as $technical){
    $widgetCheck(strpos($html,$technical)===false,'No technical payload shown: '.$technical);
}
foreach($before as $table=>$beforeHash)$widgetCheck($hash($fixtureDb,$table)===$beforeHash,'Rendering does not modify '.$table);
foreach($realBefore as $table=>$beforeHash)$widgetCheck($hash($live,$table)===$beforeHash,'Live '.$table.' unchanged');
foreach($protected as $file=>$beforeHash)$widgetCheck(hash_file('sha256',__DIR__.'/../'.$file)===$beforeHash,'Underlying implementation unchanged: '.$file);
$widgetCheck(strpos($actual['remarks'],'failed_requirements')!==false,'Detailed prerequisite audit remains available');
echo "PASS $widgetChecks dashboard display, audit preservation and progression integration checks.\n";
