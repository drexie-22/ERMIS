<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
// CLI workbook reading needs: php -d extension=zip tests/EnrollmentDataTest.php
ob_start();
$_SERVER['HTTP_HOST']='localhost';
require __DIR__.'/../config.php';
require __DIR__.'/../classes/EnrollmentStatisticsReport.php';
require __DIR__.'/../admin/enrollment/statistics_workbook.php';
set_error_handler(function($severity,$message,$file,$line) {
    if (error_reporting() & $severity) throw new ErrorException($message,0,$severity,$file,$line);
    return false;
});
$checks=0;
$check=function($ok,$label)use(&$checks){if(!$ok)throw new RuntimeException($label);$checks++;};
$tables=['academic_history','subject_for_report','student_list','enrollment_requests','student_progression'];
$hash=function()use($conn,$tables){$r=[];foreach($tables as $t)$r[$t]=hash('sha256',json_encode($conn->query("SELECT * FROM `$t` ORDER BY id")->fetch_all(MYSQLI_ASSOC)));return $r;};
$before=$hash();$service=new EnrollmentStatisticsReport($conn);$options=$service->options();
$coordinator=$conn->query('SELECT id,firstname,lastname,username,type,status FROM users WHERE type=2 AND status=1 LIMIT 1')->fetch_assoc();
$_SESSION=['userdata'=>$coordinator,'_presence_heartbeat'=>time(),'_dl_announcement_sync'=>time()];
$_SESSION['userdata']['login_type']=2;$session=session_id();session_write_close();
$request=function($path)use($session){$c=curl_init('http://localhost/rmis/'.$path);curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIE=>'PHPSESSID='.$session,CURLOPT_TIMEOUT=>20]);$body=curl_exec($c);$code=curl_getinfo($c,CURLINFO_HTTP_CODE);curl_close($c);return [$code,$body];};
try {
    foreach (['2024-2025','2025-2026','2026-2027','2027-2028'] as $year) {
        if (!in_array($year,array_column($options['years'],'value'),true)) continue;
        foreach (['First Semester','Second Semester'] as $semester) {
            $rows=$service->enrollees($year,$semester);
            $check(count($rows)===count(array_unique(array_column($rows,'student_id'))),'Distinct identities '.$year.' '.$semester);
            // Independently establish membership without requiring enrollment requests.
            $stmt=$conn->prepare("SELECT DISTINCT p.student_id FROM (
                SELECT student_id FROM academic_history WHERE school_year=? AND semester=?
                UNION SELECT student_id FROM subject_for_report WHERE academic_year=? AND semester=?
                UNION SELECT student_id FROM enrollment_requests WHERE academic_year=? AND semester=? AND status='Approved'
                ) p JOIN student_list st ON st.id=p.student_id WHERE st.delete_flag=0");
            $stmt->bind_param('ssssss',$year,$semester,$year,$semester,$year,$semester);$stmt->execute();
            $expected=array_map('intval',array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC),'student_id'));$stmt->close();
            $actual=array_column($rows,'student_id');sort($expected);sort($actual);$check($expected===$actual,'Actual period membership '.$year.' '.$semester);
            $courseTotal=0;
            foreach ($options['courses'] as $course) {
                $filters=['academic_year'=>$year,'semester'=>$semester,'course'=>(int)$course['id']];
                $report=$service->report($filters,$course,$rows);$courseTotal+=$report['totals']['total'];
                $query=http_build_query($filters);
                [$code,$html]=$request('admin/?page=enrollment/report_statistics&'.$query);
                $check($code===200&&str_contains($html,'Enrollment Data')&&!str_contains($html,'Enrollment Report Statistics'),'Renamed HTTP page '.$year);
                $dom=new DOMDocument();@$dom->loadHTML($html);$xpath=new DOMXPath($dom);
                $cells=$xpath->query('//table[@id="enrollment-statistics-report"]/tbody/tr/td');
                $expectedCells=[];
                foreach($report['counts'] as $count)foreach(['male','female','total'] as $key)$expectedCells[]=$count[$key];
                foreach(['male','female','total'] as $key)$expectedCells[]=$report['totals'][$key];
                $check($cells->length===count($expectedCells),'Page cell count');
                foreach($cells as $index=>$cell)$check((int)$cell->textContent===$expectedCells[$index],'Page selected-period count');
                [$code,$xlsx]=$request('admin/enrollment/export_statistics.php?'.$query);
                $check($code===200&&substr($xlsx,0,2)==='PK','Excel endpoint '.$year.' '.$semester);
                $file=tempnam(sys_get_temp_dir(),'ermis-enrollment-data-');
                try {
                    file_put_contents($file,$xlsx);$book=\PhpOffice\PhpSpreadsheet\IOFactory::load($file);$sheet=$book->getActiveSheet();
                    $check($sheet->getCell('A3')->getValue()==='Academic Year '.$year&&$sheet->getCell('A4')->getValue()===$semester,'Export period matches page');
                    foreach($expectedCells as $index=>$value){$column=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($index+1);$check((int)$sheet->getCell($column.'8')->getCalculatedValue()===$value,'Export matches displayed counts');}
                    $book->disconnectWorksheets();
                } finally {unlink($file);}
            }
            $check($courseTotal===count($rows),'Program totals reconcile '.$year.' '.$semester);
            echo 'Verified '.$year.' '.$semester.': '.count($rows).' students; page and Excel match.'.PHP_EOL;
        }
    }

    // All added test records are connection-local temporary fixtures.
    $fixtureDb=new mysqli(DB_SERVER,DB_USERNAME,DB_PASSWORD,DB_NAME,DB_PORT);
    foreach(['student_list','academic_history','subject_for_report','enrollment_requests','acad_info','academic_year_personnel','course_list','subject_list','year_level'] as $table){
        $ddl=$conn->query("SHOW CREATE TABLE `$table`")->fetch_assoc()['Create Table'];
        $ddl=preg_replace('/^\s*CONSTRAINT[^\n]+\n/m','',$ddl);$ddl=str_replace(",\n)","\n)",$ddl);
        $fixtureDb->query(str_replace('CREATE TABLE','CREATE TEMPORARY TABLE',$ddl));
    }
    $fixtureDb->query("INSERT INTO course_list(id,name,status,delete_flag) VALUES(1,'Period course',1,0),(2,'Current master course',1,0)");
    $fixtureDb->query("INSERT INTO subject_list(id,code,course_id,year_level,semester) VALUES(1,'TEST',1,'2nd Year','First Semester')");
    $fixtureDb->query("INSERT INTO acad_info(school_year,semester) VALUES('2028-2029','First Semester')");
    for($id=1;$id<=6;$id++)$fixtureDb->query("INSERT INTO student_list(id,firstname,lastname,course,year,gender,delete_flag) VALUES($id,'Fixture','Student $id','Current master course','4th Year','Male',".($id===6?1:0).")");
    $fixtureDb->query("INSERT INTO academic_history(student_id,course,year,school_year,semester,dor) VALUES
        (1,'Period course','1st Year','2025-2026','First Semester','2025-07-01'),
        (1,'Period course','2nd Year','2026-2027','First Semester','2026-07-01'),
        (1,'Period course','3rd Year','2026 - 2027','1st Semester','2026-07-02'),
        (1,'Period course','3rd Year','2026-2027','Second Semester','2026-11-01'),
        (1,'Period course','4th Year','2027-2028','First Semester','2027-07-01'),
        (1,'Period course','4th Year','2029-2030','First Semester','2029-07-01'),
        (2,'Period course','1st Year','2026-2027','First Semester','2026-07-01'),
        (6,'Period course','2nd Year','2026-2027','First Semester','2026-07-01')");
    $fixtureDb->query("INSERT INTO enrollment_requests(student_id,academic_year,semester,status,date_reviewed) VALUES
        (2,'2026-2027','First Semester','Approved','2026-07-01'),(2,'2026-2027','First Semester','Approved','2026-07-01'),
        (3,'2026-2027','First Semester','Approved',NULL),(4,'2026-2027','First Semester','Pending Review',NULL),
        (4,'2026-2027','Second Semester','Rejected',NULL)");
    $fixtureDb->query("INSERT INTO subject_for_report(student_id,subject_code,academic_year,semester,year_level) VALUES
        (1,1,'2026-2027','First Semester','2nd Year'),(5,1,'2026-2027','First Semester','2nd Year'),(5,1,'2026-2027','First Semester','2nd Year')");
    $fixture=new EnrollmentStatisticsReport($fixtureDb);$rows=array_column($fixture->enrollees('2026 - 2027','1st Semester'),null,'student_id');
    $check(count($rows)===4&&isset($rows[1],$rows[2],$rows[3],$rows[5]),'Progressed, new approved, legacy and subject-only identities included once');
    $check($rows[1]['course']==='Period course'&&$rows[1]['year_level']==='3rd Year','Latest exact-period snapshot overrides subjects and current master');
    $check($rows[3]['enrollment_date']===null,'No invented entry date for legacy approval without history');
    $check(count($fixture->enrollees('2026-2027','Second Semester'))===1,'Semester isolation');
    $check(count($fixture->enrollees('2027-2028','First Semester'))===1,'Other-year exclusion');
    $check($fixture->enrollees('2028-2029','First Semester')===[],'New configured year without students stays empty');
    $fixtureOptions=$fixture->options();
    $check(in_array('2029-2030',array_column($fixtureOptions['years'],'value'),true),'History-only academic year dynamically available');
    $check(!in_array('1st Semester',array_column($fixtureOptions['semesters'],'value'),true),'Semester aliases deduplicated');
    $fixtureFilters=$fixture->filters(['academic_year'=>'2026 - 2027','semester'=>'1st Semester','course'=>1],$fixtureOptions);
    $check($fixtureFilters['academic_year']==='2026-2027'&&$fixtureFilters['semester']==='First Semester','Filter normalization');
    $check($before===$hash(),'Real database unchanged');
    $fixtureDb->close();
} finally {session_id($session);session_start();$_SESSION=[];session_destroy();}
echo "PASS: $checks selected-period, historical-standing, distinct population, page/export and database preservation checks.\n";
