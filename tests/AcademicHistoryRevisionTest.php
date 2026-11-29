<?php
// Connection-local fixtures exercise real queries and page/workbook rendering.
// No persistent student, enrollment, grade or staff record is written.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$_SERVER['HTTP_HOST']='localhost'; $_SERVER['REQUEST_METHOD']='GET';
require_once __DIR__.'/../config.php';
require_once __DIR__.'/../classes/AcademicHistory.php';
require_once __DIR__.'/../classes/StudentId.php';
require_once __DIR__.'/../admin/report/register_workbook.php';
set_error_handler(function($severity,$message,$file,$line) {
    if (error_reporting() & $severity) throw new ErrorException($message,0,$severity,$file,$line);
    return false;
});
$checks=0;
function revisionCheck($ok,$label) { global $checks; if (!$ok) throw new RuntimeException($label); $checks++; }
$master = new Master(); $conn = $master->conn;
foreach (['student_list','academic_history','acad_info','student_progression','enrollment_requests','subject_for_report','subjects_history','subject_list','course_list','user_actions'] as $table) {
    $ddl=$conn->query("SHOW CREATE TABLE `$table`")->fetch_assoc()['Create Table'];
    $ddl=preg_replace('/^\s*CONSTRAINT[^\n]+\n/m','',$ddl);
    $ddl=str_replace(",\n)","\n)",$ddl);
    $conn->query(str_replace('CREATE TABLE','CREATE TEMPORARY TABLE',$ddl));
}
$conn->query("INSERT INTO course_list (id,name,description) VALUES (1,'BSCS','Computer Science')");
$conn->query("INSERT INTO acad_info (school_year,semester) VALUES ('2024-2025','First Semester')");
$conn->query("INSERT INTO student_list (id,student_id,firstname,lastname,course,year,status,dob) VALUES
    (1,'2024-00001','Juan','Dela Cruz','BSCS','2nd Year',2,'2000-01-01'),
    (2,'2024-00030','Sequence','Fixture','BSCS','1st Year',0,'2000-02-02')");
$conn->query("INSERT INTO academic_history (student_id,dor,course,semester,year,school_year,status,end_status) VALUES
    (1,'2024-06-01','BSCS','First Semester','1st Year','2024 - 2025',0,0),
    (1,'2025-06-01','BSCS','First Semester','2nd Year','2025-2026',1,0)");
$conn->query("INSERT INTO student_progression (student_id,academic_year,semester,course,from_year_level,to_year_level,eligibility,processed)
    VALUES (1,'2025-2026','First Semester','BSCS','1st Year','2nd Year','eligible',1)");
$conn->query("INSERT INTO enrollment_requests (student_id,academic_year,semester,status) VALUES (1,'2024-2025','First Semester','Approved')");
$conn->query("INSERT INTO subject_list (id,code,title,unit,course_id,year_level,semester) VALUES
    (1,'CS101','Introduction',3,1,'1st Year','First Semester'),(2,'CS102','Programming',3,1,'1st Year','First Semester'),
    (3,'CS201','Algorithms',3,1,'2nd Year','First Semester')");
$conn->query("INSERT INTO subject_for_report (student_id,subject_code,semester,year_level,academic_year) VALUES
    (1,1,'First Semester','1st Year','2024-2025'),(1,2,'First Semester','1st Year','2024-2025'),
    (1,3,'First Semester','2nd Year','2025-2026')");
$historyHash = hash('sha256',json_encode($conn->query('SELECT * FROM academic_history ORDER BY id')->fetch_all(MYSQLI_ASSOC)));
$render = function($file,$params) {
    global $conn,$_settings;
    $_GET=$params; ob_start(); include __DIR__.'/../'.$file; return ob_get_clean();
};
$domFor = function($html) { $dom=new DOMDocument(); @$dom->loadHTML($html); return new DOMXPath($dom); };
foreach ([1,2] as $role) {
    $_settings->set_userdata('type',$role);
    $html=$render('admin/students/manage_student.php',[]);
    revisionCheck($domFor($html)->query('//input[@id="student_id"][@readonly]')->length===1,'Read-only Student ID for role '.$role);
    foreach ([['2024-2025','1st Year'],['2025-2026','2nd Year'],['2024-2025','1st Year']] as [$ay,$expected]) {
        $rows=AcademicHistory::students($conn,$ay);
        revisionCheck(count($rows)===1 && $rows[0]['student_id']==='2024-00001' && $rows[0]['year']===$expected,'Historical list query '.$ay);
        revisionCheck((int)$rows[0]['sl_status']===($ay==='2024-2025'?0:1),'Historical academic status');
        $html=$render('admin/students/index.php',['year'=>$ay]);
        revisionCheck(strpos($html,$expected)!==false && strpos($html,'2024-00001')!==false,'Batch page for role '.$role);
        $years=AcademicHistory::years($conn);
        foreach ([1,2] as $reportId) {
            revisionCheck(rmis_report_batch_years($conn,$reportId,1,'BSCS')===$years,'Synchronized batch sources');
            $html=$render('admin/report/student_selection.php',['courseId'=>1,'reportId'=>$reportId]);
            foreach ($years as $year) revisionCheck(strpos($html,$year)!==false,'Batch selector includes '.$year);
        }
        foreach ($role===1?['promotion','enrollment']:['enrollment'] as $kind) {
            $file=$kind==='promotion'?'promotional_report':'enrollment_report';
            $html=$render('admin/report/'.$file.'.php',['courseId'=>1,'levelName'=>$ay,'semester'=>'First Semester']);
            $xpath=$domFor($html); $cells=$xpath->query('//table[@class="report-grid"]/tbody/tr/td');
            revisionCheck(strpos($html,'School Administrator')===false && $xpath->query('//div[@class="signature-block"]')->length===2,'Two signatures on screen/print');
            $headers=$xpath->query('//table[@class="report-grid"]/thead/tr/th');
            revisionCheck($cells->length===$headers->length && strpos($html,$expected)!==false,'Report uses historical standing '.$kind.' '.$ay);
            $slots=$ay==='2024-2025'?2:1;
            revisionCheck($xpath->query('//th[@class="subject"]')->length===$slots,'Dynamic subject count');
            foreach ($xpath->query('//th[@class="subject"]') as $i=>$header) revisionCheck(trim($header->textContent)==='Subject '.($i+1),'Numbered subject header');
            $rows=$kind==='promotion'?rmis_report_promotion_rows($conn,1,'BSCS',$ay,'First Semester',''):rmis_report_enrollment_rows($conn,1,'BSCS',$ay,'First Semester','',0);
            $matrix=rmis_report_subject_matrix($conn,$rows,$ay,'First Semester',$kind==='promotion');
            $context=['school'=>rmis_report_school($conn),'course'=>['name'=>'BSCS'],'academic_year'=>$ay,'semester'=>'First Semester','year_level'=>'','institution_code'=>'TEST',
                'signatories'=>rmis_report_assigned_signatories($conn,$ay,'First Semester',$kind),'logo'=>$_settings->info('logo')];
            $book=rmis_register_workbook($kind,$rows,$matrix,$slots,$context); $sheet=$book->getActiveSheet();
            foreach ($cells as $index=>$cell) {
                $header=trim($headers->item($index)->textContent);
                if ($header==='Institution Code') continue;
                revisionCheck((string)$sheet->getCell(\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($index+1).'7')->getValue()===trim($cell->textContent),'Workbook matches selected report cell');
            }
            revisionCheck($sheet->getCell('E6')->getValue()==='Subject 1','Export numbered header');
            revisionCheck($sheet->getStyle('A6')->getBorders()->getLeft()->getBorderStyle()==='thin','Excel table borders');
            revisionCheck(count($sheet->getMergeCells())>=11 && $sheet->getPageSetup()->getOrientation()==='landscape','Merged official workbook and print layout');
            if (rmis_register_asset_path($context['logo'])) revisionCheck(count($sheet->getDrawingCollection())===1,'School logo embedded');
            revisionCheck(strpos(json_encode($sheet->toArray()),'School Administrator')===false,'No administrator in export');
            $book->disconnectWorksheets();
        }
    }
}
revisionCheck($historyHash===hash('sha256',json_encode($conn->query('SELECT * FROM academic_history ORDER BY id')->fetch_all(MYSQLI_ASSOC))),'Historical views never write snapshots');
$originalStudent=$conn->query('SELECT * FROM student_list WHERE id=1')->fetch_assoc();
revisionCheck($master->_evaluate_progression($originalStudent,'2024-2025','First Semester')['skip_category']==='already_processed','Whitespace year variants cannot duplicate historical progression');
$_POST=['student_id'=>1,'school_year'=>'2024-2025','semester'=>'First Semester','year'=>'2nd Year','course'=>'BSCS'];
revisionCheck(json_decode($master->save_academic(),true)['status']==='failed','Duplicate-period snapshots cannot replace historical year level');
$conn->query("INSERT INTO subject_for_report (student_id,subject_code,semester,year_level,academic_year) VALUES (2,1,'First Semester','1st Year','2023-2024')");
$legacy=rmis_report_enrollment_rows($conn,1,'BSCS','2023-2024','First Semester','',0);
revisionCheck(count($legacy)===1 && $legacy[0]['year_level']==='1st Year' && $legacy[0]['source_kind']==='snapshot','Imported subject-only enrollment remains reportable');
revisionCheck(AcademicHistory::students($conn,'2023-2024')[0]['sl_status']===null,'Missing historical status is not replaced with current status');
$conn->query("INSERT INTO enrollment_requests (student_id,academic_year,semester,status) VALUES (2,'2022-2023','First Semester','Approved')");
revisionCheck(count(rmis_report_enrollment_rows($conn,1,'BSCS','2022-2023','First Semester','',0))===0,'Missing program history does not invent current-program enrollment');
$_SESSION['userdata']['type']=1;
$conn->query("INSERT INTO acad_info (school_year,semester) VALUES ('2025-2026','First Semester')");
$progressionBefore=hash('sha256',json_encode($conn->query('SELECT * FROM student_progression WHERE student_id=1 ORDER BY id')->fetch_all(MYSQLI_ASSOC)));
$_POST=['academic_year'=>'2025-2026','semester'=>'First Semester','course'=>'BSCS'];
$result=json_decode($master->update_student_progression(),true);
revisionCheck($result['status']==='success' && $progressionBefore===hash('sha256',json_encode($conn->query('SELECT * FROM student_progression WHERE student_id=1 ORDER BY id')->fetch_all(MYSQLI_ASSOC))),'Repeat progression preserves already processed outcome snapshot: '.json_encode($result));
$conn->query("DELETE FROM acad_info WHERE school_year='2025-2026'");
$lock=StudentId::acquire($conn,'2024-2025');
try {
    revisionCheck(StudentId::next($conn,'2024-2025')==='2024-00031','Highest existing ID continues at 31');
    $other=new mysqli(DB_SERVER,DB_USERNAME,DB_PASSWORD,DB_NAME,DB_PORT);
    revisionCheck((int)$other->query("SELECT GET_LOCK('student_id_2024',0) AS acquired")->fetch_assoc()['acquired']===0,'Concurrent allocator cannot acquire year lock');
    $other->close();
}
finally { StudentId::release($conn,$lock); }
$geo=StudentAddress::data(); $province=$geo['provinces'][0];
$city=array_values(array_filter($geo['municipalities'],fn($r)=>$r['province']===$province['id']))[0];
$barangay=array_values(array_filter($geo['barangays'],fn($r)=>$r['municipality']===$city['id']))[0];
$post=['id'=>'','student_id'=>'MANUAL-ID','firstname'=>'Automatic','lastname'=>'Student','dob'=>'2002-02-02','course'=>'BSCS','year'=>'1st Year','contact'=>'09171234567'];
foreach (['present','permanent'] as $prefix) foreach (['province'=>$province['id'],'municipality'=>$city['id'],'barangay'=>$barangay['id']] as $part=>$code) $post[$prefix.'_'.$part.'_code']=$code;
require_once __DIR__.'/../classes/EnrollmentFields.php';
foreach (EnrollmentFields::required() as $field) if (!isset($post[$field])) $post[$field]='Test information';
$post=array_merge($post,['gender'=>'Male','civil_status'=>'Single','preferred_contact'=>'3','email'=>'fixture@example.com','guardian_number'=>'09981234567']);
foreach ([1,2] as $role) {
    $_settings->set_userdata('type',$role); $_POST=$post; $_POST['lastname']='Student '.$role;
    $resp=json_decode($master->save_student(),true);
    revisionCheck($resp['status']==='success','New Student save for role '.$role.': '.json_encode($resp));
    $id=(int)$resp['sid']; $student=$conn->query('SELECT * FROM student_list WHERE id='.$id)->fetch_assoc();
    $expectedNumber='2024-'.str_pad((string)(30+$role),5,'0',STR_PAD_LEFT);
    revisionCheck($student['student_id']===$expectedNumber,'Manual ID ignored; next number assigned');
    revisionCheck($conn->query('SELECT id FROM academic_history WHERE student_id='.$id)->num_rows===1,'Initial snapshot saved atomically');
    $_POST['id']=$id; $_POST['student_id']='REPLACEMENT'; $_POST['year']='2nd Year';
    revisionCheck(json_decode($master->save_student(),true)['status']==='success','Existing student update');
    revisionCheck($conn->query('SELECT student_id FROM student_list WHERE id='.$id)->fetch_assoc()['student_id']===$expectedNumber,'Permanent ID cannot change');
    revisionCheck($conn->query('SELECT year FROM academic_history WHERE student_id='.$id)->fetch_assoc()['year']==='1st Year','Master edit preserves history');
    $_POST['id']=''; revisionCheck(json_decode($master->save_student(),true)['status']==='failed','Duplicate identity uses existing enrollment record');
}
$conn->query("INSERT INTO acad_info (school_year,semester) VALUES ('2025-2026','First Semester')");
$before=$conn->query('SELECT * FROM academic_history WHERE student_id=1 ORDER BY id LIMIT 1')->fetch_assoc();
$_POST=['id'=>$before['id'],'student_id'=>1,'year'=>'2nd Year'];
revisionCheck(json_decode($master->save_academic(),true)['status']==='failed','Historical standing edit blocked');
$lock=StudentId::acquire($conn,'2025-2026');
try { revisionCheck(StudentId::next($conn,'2025-2026')==='2025-00001','Approved per-entry-year numbering retained'); }
finally { StudentId::release($conn,$lock); }
foreach ([1,2] as $role) {
    $_settings->set_userdata('type',$role);
    $fixtureId=100+$role;
    $conn->query("INSERT INTO student_list (id,student_id,firstname,lastname,course,year,status) VALUES ($fixtureId,'2024-0010$role','Progression','Fixture $role','BSCS','1st Year',0)");
    $conn->query("INSERT INTO academic_history (student_id,dor,course,semester,year,school_year,status,end_status) VALUES ($fixtureId,'2024-06-01','BSCS','First Semester','1st Year','2024-2025',0,1)");
    $original=$conn->query("SELECT * FROM academic_history WHERE student_id=$fixtureId")->fetch_all(MYSQLI_ASSOC);
    $_POST=['academic_year'=>'2025-2026','semester'=>'First Semester','course'=>'BSCS'];
    $result=json_decode($master->update_student_progression(),true);
    revisionCheck($result['status']==='success','Progression succeeds for role '.$role);
    revisionCheck($original===$conn->query("SELECT * FROM academic_history WHERE student_id=$fixtureId AND school_year='2024-2025'")->fetch_all(MYSQLI_ASSOC),'Older snapshot remains byte-for-byte unchanged');
    revisionCheck($conn->query("SELECT year FROM academic_history WHERE student_id=$fixtureId AND school_year='2025-2026'")->fetch_assoc()['year']==='2nd Year','New academic year contains promoted level');
    revisionCheck($conn->query("SELECT COUNT(*) c FROM academic_history WHERE student_id=$fixtureId")->fetch_assoc()['c']==2,'Exactly two distinct year snapshots');
    revisionCheck(json_decode($master->update_student_progression(),true)['status']==='success','Repeated progression succeeds');
    revisionCheck($conn->query("SELECT COUNT(*) c FROM academic_history WHERE student_id=$fixtureId")->fetch_assoc()['c']==2,'Repeated progression creates no duplicates');
}
echo "PASS: $checks historical list/report/export, role, permanent ID, duplicate identity and snapshot preservation checks; temporary tables only.\n";
