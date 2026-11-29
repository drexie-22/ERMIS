<?php
// CLI integration checks against existing sis_db records; every test mutation is rolled back.
if (PHP_SAPI!=='cli') { http_response_code(403);exit; }
$_SERVER['HTTP_HOST']='localhost';$_SERVER['HTTP_USER_AGENT']='EnrollmentReportTest';
$_SERVER['REQUEST_URI']='/rmis/admin/';session_save_path(sys_get_temp_dir());
require_once(__DIR__.'/../config.php');
require_once(__DIR__.'/../classes/EnrollmentStatisticsReport.php');
require_once(__DIR__.'/../classes/Ajax.php');
require_once(__DIR__.'/../admin/enrollment/statistics_workbook.php');
set_error_handler(function($severity,$message,$file,$line) {
    if (error_reporting() & $severity) throw new ErrorException($message,0,$severity,$file,$line);
    return false;
});
class EnrollmentReportTestConnection extends mysqli {
    public function begin_transaction(int $flags=0,?string $name=null): bool { return true; }
    public function commit(int $flags=0,?string $name=null): bool { return true; }
    public function startTest(): void { parent::begin_transaction(); }
}
$testDb=new EnrollmentReportTestConnection(DB_SERVER,DB_USERNAME,DB_PASSWORD,DB_NAME);
$tables=array('student_list','enrollment_requests','enrollment_request_subjects','subject_for_report','student_section_assignments','users','student_notifications');
$fingerprint=function() use ($testDb,$tables) {
    $hashes=array();foreach($tables as $table)$hashes[$table]=hash('sha256',json_encode($testDb->query("SELECT * FROM {$table} ORDER BY id")->fetch_all(MYSQLI_ASSOC)));
    return $hashes;
};
$baseline=$fingerprint();$testDb->startTest();$checks=0;
$check=function($condition,$message) use (&$checks) { if(!$condition)throw new RuntimeException($message);$checks++; };
$service=new EnrollmentStatisticsReport($testDb);$options=$service->options();
try {
    foreach(array('Ilocos Norte','Ilocos Sur','La Union','Pangasinan') as $province)foreach(array($province,strtolower($province),strtoupper($province)) as $variant) {
        $check(EnrollmentStatisticsReport::province('ADDRESS, '.$variant)===$province,'Case-insensitive province '.$variant);
    }
    $check(EnrollmentStatisticsReport::province('BACNOTAN')===null,'No municipality inference');
    $check(EnrollmentStatisticsReport::province('LA UNION, PANGASINAN')===null,'Ambiguous address excluded');
    $check(EnrollmentStatisticsReport::province('LA UNIONVILLE')===null,'Whole province name only');
    $check(EnrollmentStatisticsReport::province("LA  UNION")==='La Union','Whitespace normalization');
    foreach ($options['years'] as $ay) foreach ($options['semesters'] as $sem) {
        $year=$ay['value'];$semester=$sem['value'];$rows=$service->enrollees($year,$semester);
        $stmt=$testDb->prepare("SELECT COUNT(DISTINCT evidence.student_id) total FROM (
            SELECT student_id FROM enrollment_requests WHERE academic_year=? AND semester=? AND status='Approved'
            UNION SELECT student_id FROM academic_history WHERE school_year=? AND semester=?
            UNION SELECT student_id FROM subject_for_report WHERE academic_year=? AND semester=?
        ) evidence JOIN student_list st ON st.id=evidence.student_id WHERE st.delete_flag=0");
        $stmt->bind_param('ssssss',$year,$semester,$year,$semester,$year,$semester);$stmt->execute();
        $check(count($rows)===(int)$stmt->get_result()->fetch_assoc()['total'],'Independent academic-period population count');
        $check(count($rows)===count(array_unique(array_column($rows,'student_id'))),'No subject/request duplication');
        $tally=$service->tally($options['courses'],$rows);$dates=array_keys($tally['dates']);$sorted=$dates;sort($sorted);
        $check($dates===$sorted,'Chronological dates');
        $tallyTotal=0;
        foreach($tally['dates'] as $date=>$courses)foreach($courses as $levels)$tallyTotal+=array_sum($levels);
        $check($tallyTotal+$tally['undated']+$tally['unmapped']===count($rows),'Tally reconciles to approved students');
        foreach($rows as $row){
            $id=(int)$row['student_id'];$escYear=$testDb->real_escape_string($year);$escSem=$testDb->real_escape_string($semester);
            $requestDate=$testDb->query("SELECT DATE(date_reviewed) d FROM enrollment_requests WHERE student_id={$id} AND academic_year='{$escYear}' AND semester='{$escSem}' AND status='Approved' ORDER BY id LIMIT 1")->fetch_assoc();
            if ($requestDate && $requestDate['d']) $check($row['enrollment_date']===$requestDate['d'],'Actual approval date');
        }
        foreach($options['courses'] as $course) {
            $filters=array('academic_year'=>$year,'semester'=>$semester,'course'=>(int)$course['id']);
            $report=$service->report($filters,$course,$rows);
            $check($report['totals']['total']===$report['totals']['male']+$report['totals']['female']+$report['totals']['unclassified'],'Sex subtotals');
            $check($report['totals']['total']===array_sum(array_column($report['counts'],'total')),'Year-level totals');
            $courseRows=array_filter($rows,function($r)use($course){return $r['course']===$course['name'];});
            $check($report['totals']['total']===count($courseRows),'Course filter');
            foreach(array('male','female') as $sex) $check($report['totals'][$sex]===count(array_filter($courseRows,function($r)use($sex){return $r['sex']===$sex;})),'Sex '.$sex);
            $check($report['personnel']['prepared_by']==='HONEY GIRL C. BACTAD','Coordinator name');
            $check($report['personnel']['noted_by']==='JEZIBEL M. MARTINEZ','Registrar name');
            $book=enrollment_statistics_workbook($report);$sheet=$book->getActiveSheet();$index=1;
            foreach($report['counts'] as $count)foreach(array('male','female','total') as $key) {
                $coordinate=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($index++).'8';
                $check((int)$sheet->getCell($coordinate)->getCalculatedValue()===$count[$key],'Excel year-level value');
            }
            foreach(array('male','female','total') as $key){
                $coordinate=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($index++).'8';
                $check((int)$sheet->getCell($coordinate)->getCalculatedValue()===$report['totals'][$key],'Excel subtotal');
            }
            $book->disconnectWorksheets();
        }
    }
    $approved=$testDb->query("SELECT * FROM enrollment_requests WHERE status='Approved' ORDER BY id LIMIT 1")->fetch_assoc();
    $before=$service->enrollees($approved['academic_year'],$approved['semester']);$requestId=(int)$approved['id'];
    $testDb->query("INSERT INTO enrollment_requests (student_id,student_type,academic_year,semester,status,date_reviewed) SELECT student_id,student_type,academic_year,semester,status,date_reviewed FROM enrollment_requests WHERE id={$requestId}");
    $duplicateId=(int)$testDb->insert_id;
    $check($service->enrollees($approved['academic_year'],$approved['semester'])===$before,'Duplicate approved request cannot double count');
    $testDb->query("DELETE FROM enrollment_requests WHERE id={$duplicateId}");
    $testDb->query("UPDATE enrollment_requests SET date_reviewed=NULL WHERE id={$requestId}");
    $undated=$service->tally($options['courses'],$service->enrollees($approved['academic_year'],$approved['semester']));
    $fallback=$testDb->query("SELECT MIN(COALESCE(NULLIF(dor,'0000-00-00'),DATE(date_created))) d FROM academic_history WHERE student_id=".(int)$approved['student_id']." AND school_year='".$testDb->real_escape_string($approved['academic_year'])."' AND semester='".$testDb->real_escape_string($approved['semester'])."'")->fetch_assoc()['d'];
    foreach ($service->enrollees($approved['academic_year'],$approved['semester']) as $row) if ($row['student_id']==$approved['student_id']) $check($row['enrollment_date']===$fallback,'Missing approval date uses recorded academic entry date');
    $date=$testDb->real_escape_string($approved['date_reviewed']);$testDb->query("UPDATE enrollment_requests SET date_reviewed='{$date}' WHERE id={$requestId}");

    // Exercise the existing approval/rejection code against a real pending transferee,
    // using a rollback-only connection so no enrollment, notification or ID persists.
    $pending=$testDb->query("SELECT er.*,s.course,s.year FROM enrollment_requests er JOIN student_list s ON s.id=er.student_id WHERE er.student_type='transferee' AND er.status IN ('Forwarded to Enrollment Coordinator','Pending Approval') ORDER BY er.id LIMIT 1")->fetch_assoc();
    if ($pending) {
    $coordinator=$testDb->query('SELECT * FROM users WHERE type=2 AND status=1 ORDER BY id LIMIT 1')->fetch_assoc();unset($coordinator['password']);
    $_SESSION['userdata']=$coordinator;$_SESSION['userdata']['login_type']=2;
    $ajax=new Ajax();$ajax->conn=$testDb;$conn=$testDb;
    $requestId=(int)$pending['id'];$studentId=(int)$pending['student_id'];
    $subjects=$testDb->query("SELECT ers.subject_code FROM enrollment_request_subjects ers JOIN subject_list s ON s.id=ers.subject_code WHERE ers.request_id={$requestId} AND ers.selection_stage='evaluation' AND ers.selection_status='eligible' AND (s.prerequisite='None' OR s.prerequisite='' OR s.prerequisite IS NULL) ORDER BY ers.id")->fetch_all(MYSQLI_ASSOC);
    $check(count($subjects)>1,'Eligible subjects available for checkbox regression');
    $selected=(int)$subjects[0]['subject_code'];$unchecked=(int)$subjects[1]['subject_code'];
    $stmt=$testDb->prepare('SELECT sec.id FROM section_list sec JOIN course_list c ON c.id=sec.course_id JOIN year_level y ON y.id=sec.year_id WHERE c.name=? AND y.year=? ORDER BY sec.id LIMIT 1');
    $stmt->bind_param('ss',$pending['course'],$pending['year']);$stmt->execute();$section=(int)$stmt->get_result()->fetch_assoc()['id'];
    $priorSection=$testDb->query("SELECT section_id FROM student_list WHERE id={$studentId}")->fetch_assoc()['section_id'];
    $beforeCount=count($service->enrollees($pending['academic_year'],$pending['semester']));
    $_POST=array('request_id'=>$requestId,'section_id'=>$section,'subject_ids'=>array((string)$selected),'remarks'=>'Rollback-only reporting regression');
    $result=json_decode($ajax->approve_enrollment(),true);$check($result['status']==='success','Existing approval: '.($result['msg']??''));
    $check(count($service->enrollees($pending['academic_year'],$pending['semester']))===$beforeCount+1,'New approval automatically changes reporting');
    $check($testDb->query("SELECT id FROM subject_for_report WHERE student_id={$studentId} AND subject_code={$selected}")->num_rows===1,'Checked subject synchronized');
    $check($testDb->query("SELECT id FROM subject_for_report WHERE student_id={$studentId} AND subject_code={$unchecked}")->num_rows===0,'Unchecked subject excluded');
    $check($testDb->query("SELECT section_id FROM student_list WHERE id={$studentId}")->fetch_assoc()['section_id']===$priorSection,'Approval retains historical section without using it');
    $_SESSION['userdata']['student_list_id']=$studentId;
    ob_start();include(__DIR__.'/../student/subjects.php');$portal=ob_get_clean();
    $code=$testDb->query("SELECT code FROM subject_list WHERE id={$selected}")->fetch_assoc()['code'];
    $check(strpos($portal,htmlspecialchars($code))!==false,'Approved subject renders in Student Portal');
    $status=$testDb->real_escape_string($pending['status']);$testDb->query("UPDATE enrollment_requests SET status='{$status}' WHERE id={$requestId}");
    $_POST=array('request_id'=>$requestId,'remarks'=>'Rollback-only rejection regression');
    $result=json_decode($ajax->reject_enrollment(),true);$check($result['status']==='success','Existing rejection');
    $check(count($service->enrollees($pending['academic_year'],$pending['semester']))===$beforeCount+1,'Existing academic snapshot remains valid evidence after request rejection');
    }
} finally {
    $testDb->rollback();
    $check($baseline===$fingerprint(),'All underlying records preserved after rollback');
    $_SESSION=array();session_destroy();
}
echo "PASS: {$checks} enrollment report, Excel and workflow checks; all test writes rolled back.\n";
