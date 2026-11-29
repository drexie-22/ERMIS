<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$env=json_decode(file_get_contents(__DIR__.'/.runtime/environment.json'),true);
if($env['database']!=='sis_db_manual')exit(2);
$db=new mysqli($env['host'],$env['username'],$env['password'],$env['database']);
if($db->query('SELECT DATABASE() db')->fetch_assoc()['db']!=='sis_db_manual')exit(2);
$report=['database'=>'sis_db_manual','rows'=>[],'columns'=>[],'activeRoles'=>[],'privacyStatus'=>'Review required; copied names/contact information must not be assumed to be synthetic.'];
foreach(['users','student_list','faculty_subject','faculty_student_subject','student_requirements','enrollment_requests'] as $table){
    $report['rows'][$table]=(int)$db->query("SELECT COUNT(*) n FROM `$table`")->fetch_assoc()['n'];
    $report['columns'][$table]=array_column($db->query("SHOW COLUMNS FROM `$table`")->fetch_all(MYSQLI_ASSOC),'Field');
}
$report['activeRoles']=$db->query('SELECT type,COUNT(*) accounts FROM users WHERE status=1 GROUP BY type')->fetch_all(MYSQLI_ASSOC);
$report['demoNamedStudents']=(int)$db->query("SELECT COUNT(*) n FROM student_list WHERE CONCAT_WS(' ',firstname,lastname) REGEXP 'demo|sample|test'")->fetch_assoc()['n'];
$report['demoNamedUsers']=(int)$db->query("SELECT COUNT(*) n FROM users WHERE CONCAT_WS(' ',firstname,lastname,username) REGEXP 'demo|sample|test'")->fetch_assoc()['n'];
file_put_contents(__DIR__.'/../../user_manual_screenshots/copy_data_review.json',json_encode($report,JSON_PRETTY_PRINT));
echo json_encode($report,JSON_PRETTY_PRINT);
