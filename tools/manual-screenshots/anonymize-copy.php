<?php
// Pseudonymize the documentation copy only. IDs, relationships, grades, workflow
// statuses, subject assignments, academic years, and settings are preserved.
if(PHP_SAPI!=='cli')exit(2);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$runtime=__DIR__.'/.runtime';
$env=json_decode(file_get_contents($runtime.'/environment.json'),true);
if($env['database']!=='sis_db_manual')exit(2);
$db=new mysqli($env['host'],$env['username'],$env['password'],$env['database']);
if($db->query('SELECT DATABASE() db')->fetch_assoc()['db']!=='sis_db_manual')exit(2);
$marker=$runtime.'/anonymized.json';
if(is_file($marker)){echo "Documentation copy already anonymized.\n";exit;}
// Usernames remain usable for the user's local credentials; mask them in images.
$usernames=array_column($db->query('SELECT username FROM users')->fetch_all(MYSQLI_ASSOC),'username');
file_put_contents($runtime.'/privacy-values.json',json_encode(['usernames'=>$usernames]));
$queries=[];
$run=function($sql)use($db,&$queries){$db->query($sql);$queries[]=['table'=>preg_match('/UPDATE `?(\w+)/',$sql,$m)?$m[1]:'unknown','affected'=>$db->affected_rows];};
$db->begin_transaction();
try {
    $run("UPDATE student_list SET firstname='Demo',middlename='',lastname=CONCAT('Student ',LPAD(id,3,'0')),student_id=CONCAT('DEMO-',LPAD(id,5,'0')),email=CONCAT('student',id,'@example.invalid'),avatar='',fb_name='',contact='00000000000',birthplace='Sample City',present_address='123 Sample Street',permanent_address='123 Sample Street',dob='2005-01-01',religion='Not specified',civil_status='Single',nationality='Filipino',admission_cred='Sample documentation record',nstp_number='',remarks='Documentation sample'");
    foreach(['father','mother','guardian'] as $person) $run("UPDATE student_list SET {$person}_name='Demo Guardian',{$person}_address='123 Sample Street',{$person}_occupation='Sample occupation',{$person}_number='00000000000'");
    foreach(['elem','hs','shs','vocational','college'] as $school) $run("UPDATE student_list SET {$school}_name='Sample School',{$school}_address='Sample City'");
    // Use consistent anonymous names for linked student accounts.
    $run("UPDATE users u LEFT JOIN student_list s ON s.id=u.student_list_id SET u.firstname='Demo',u.middlename='',u.lastname=IF(s.id IS NOT NULL,s.lastname,CONCAT(CASE u.type WHEN 1 THEN 'Registrar' WHEN 2 THEN 'Enrollment' WHEN 3 THEN 'Evaluator' WHEN 4 THEN 'Faculty' ELSE 'Student' END,' ',LPAD(u.id,3,'0'))),u.email=CONCAT('user',u.id,'@example.invalid'),u.avatar=''");
    $run("UPDATE employee_list SET firstname='Demo',middlename='',lastname=CONCAT('Employee ',id),email=CONCAT('employee',id,'@example.invalid'),avatar=''");
    $run("UPDATE student_registrations SET firstname='Demo',middlename='',lastname=CONCAT('Applicant ',id),suffix='',dob='2005-01-01',email=CONCAT('applicant',id,'@example.invalid'),contact='00000000000',present_address='123 Sample Street',permanent_address='123 Sample Street',parent_name='Demo Guardian',parent_contact='00000000000',remarks='Documentation sample',documents='[]',student_id=CONCAT('DEMO-REG-',id),reference_number=CONCAT('DEMO-REF-',id)");
    foreach(['enrollment_requests','enrollment_evaluation_events','student_requirements'] as $table) $run("UPDATE `$table` SET remarks=IF(remarks IS NULL,NULL,'Sample documentation note')");
    $run("UPDATE add_drop_requests SET reason='Sample documentation request',remarks=IF(remarks IS NULL,NULL,'Sample documentation note')");
    $run("UPDATE user_actions SET remarks=CONCAT('Sample ',module,' event: ',action),affected_record=IF(affected_record IS NULL,NULL,'Demo record'),ip_address='127.0.0.1'");
    foreach(['student_notifications','user_notifications'] as $table) $run("UPDATE `$table` SET title=CONCAT('Sample ',type,' notification'),message='Sample notification for user manual documentation.'");
    $run("UPDATE announcements SET title=CONCAT('Sample ',category,' announcement'),content='This sample announcement demonstrates the current announcement interface.'");
    $run("UPDATE transfer_history SET previous_school='Sample College'");
    $run("UPDATE student_requirements SET file_path=IF(file_path IS NULL OR file_path='',file_path,'uploads/requirements/manual-demo-document.svg'),original_filename=IF(original_filename IS NULL OR original_filename='',original_filename,'Sample requirement.svg')");
    $db->commit();
}catch(Throwable $e){$db->rollback();fwrite(STDERR,"Anonymization failed; transaction rolled back.\n");exit(2);}
file_put_contents($runtime.'/app/uploads/requirements/manual-demo-document.svg','<svg xmlns="http://www.w3.org/2000/svg" width="900" height="1200"><rect width="900" height="1200" fill="white"/><rect x="60" y="60" width="780" height="1080" fill="none" stroke="#64748b"/><text x="450" y="180" text-anchor="middle" font-family="sans-serif" font-size="36">SAMPLE REQUIREMENT</text><text x="450" y="260" text-anchor="middle" font-family="sans-serif" font-size="22">ERMIS documentation only</text><text x="450" y="600" text-anchor="middle" font-family="sans-serif" font-size="30" fill="#94a3b8">NO PERSONAL INFORMATION</text></svg>');
$audit=['database'=>'sis_db_manual','createdAt'=>date(DATE_ATOM),'changes'=>$queries,'preserved'=>['primary IDs','foreign keys','passwords','login usernames','grades','workflow statuses','subjects','academic years','semesters','system settings'],'screenshotMasksRequired'=>['login usernames','password fields','unreviewed attachments'],'productionModified'=>false];
file_put_contents($marker,json_encode($audit,JSON_PRETTY_PRINT));
file_put_contents(__DIR__.'/../../user_manual_screenshots/privacy_audit.json',json_encode($audit,JSON_PRETTY_PRINT));
$configuration=__DIR__.'/config.local.json';
if(is_file($configuration)){$cfg=json_decode(file_get_contents($configuration),true);if(($cfg['expectedDatabase']??'')==='sis_db_manual'){$cfg['demoDataConfirmed']=true;file_put_contents($configuration,json_encode($cfg,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));}}
echo json_encode(['database'=>'sis_db_manual','anonymized'=>true,'productionModified'=>false]);
