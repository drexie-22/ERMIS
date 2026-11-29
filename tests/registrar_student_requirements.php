<?php
// Run with the XAMPP PHP CLI against sis_db. All test writes are rolled back.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['HTTP_USER_AGENT'] = 'RegistrarRequirementsTest';
$_SERVER['REQUEST_URI'] = '/rmis/admin/';
session_save_path(sys_get_temp_dir());
require_once(__DIR__.'/../config.php');
require_once(__DIR__.'/../classes/StudentRequirements.php');
set_error_handler(function($severity,$message,$file,$line) {
    if (error_reporting() & $severity) throw new ErrorException($message,0,$severity,$file,$line);
    return false;
});
// Keep production method transactions inside this test's rollback boundary.
class RequirementTestConnection extends mysqli {
    public function begin_transaction(int $flags=0, ?string $name=null): bool { return true; }
    public function commit(int $flags=0, ?string $name=null): bool { return true; }
    public function startTest(): void { parent::begin_transaction(); }
}
$testConn = new RequirementTestConnection(DB_SERVER,DB_USERNAME,DB_PASSWORD,DB_NAME);
$testConn->startTest();
$checks = 0;
$check = function($condition,$message) use (&$checks) {
    if (!$condition) throw new RuntimeException($message);
    $checks++;
};
$registrar = $testConn->query('SELECT * FROM users WHERE type=1 ORDER BY id LIMIT 1')->fetch_assoc();
unset($registrar['password']);
$_SESSION['userdata'] = $registrar;
$_SESSION['userdata']['login_type'] = 1;
$_SESSION['student_requirements_token'] = bin2hex(random_bytes(32));
$master = new Master();
$master->conn = $testConn;
$service = new StudentRequirements($testConn);
$types = $service->types();
$save = function($student,$batch,$typeId,$status) use ($master) {
    $_POST = array('student_id'=>$student['id'],'batch'=>$batch,'requirement_type_id'=>$typeId,
        'status'=>$status,'remarks'=>'Transactional requirements test','token'=>$_SESSION['student_requirements_token']);
    $_FILES = array();
    return json_decode($master->save_student_requirement_checklist(),true);
};
try {
    $check($registrar['firstname'].' '.$registrar['lastname']==='Jezibel M. Martinez','Registrar name');
    $batches = $service->batches();
    $check(count($batches)>0,'Existing batches');
    $selected = array();
    foreach ($batches as $batchRow) {
        $batch = $batchRow['batch'];
        $students = $service->students($batch);
        $check(count($students)===count(array_unique(array_column($students,'id'))),'No duplicate students');
        foreach ($students as $student) {
            $id = (int)$student['id'];
            $stmt=$testConn->prepare("SELECT 1 FROM academic_history WHERE student_id=? AND REPLACE(TRIM(school_year),' ','')=? UNION SELECT 1 FROM enrollment_requests WHERE student_id=? AND REPLACE(TRIM(academic_year),' ','')=?");
            $stmt->bind_param('isis',$id,$batch,$id,$batch);$stmt->execute();
            $check($stmt->get_result()->num_rows>0,'Batch membership');
            $selected[$student['student_type']] = array($student,$batch);
        }
    }
    $check(isset($selected['regular'],$selected['transferee']),'Both existing student types available');
    foreach ($selected as $kind=>$pair) {
        list($student,$batch) = $pair;
        $list = $service->checklist($student,$types,$service->records(array($student['id'])));
        $check(count($list)===($kind==='regular'?5:4),'Correct document count');
        $check(array_column($list,'name')===StudentRequirements::documents($kind),'Exact document list');
        $otherRows = $testConn->query('SELECT * FROM student_requirements WHERE student_id<>'.(int)$student['id'].' ORDER BY id')->fetch_all(MYSQLI_ASSOC);
        foreach ($list as $item) {
            $check($save($student,$batch,$item['type']['id'],'Submitted')['status']==='success','Save submitted');
        }
        $summary = StudentRequirements::summary($service->checklist($student,$types,$service->records(array($student['id']))));
        $check($summary['status']==='Complete' && $summary['Submitted']===count($list),'Complete calculation');
        $typeId = (int)$list[0]['type']['id'];
        foreach (array('Under Review'=>'Pending','Not Submitted'=>'Missing','Rejected'=>'Missing','Needs Resubmission'=>'Missing','Not Applicable'=>'Pending','Verified'=>'Submitted') as $status=>$category) {
            $check($save($student,$batch,$typeId,$status)['status']==='success','Save '.$status);
            $summary=StudentRequirements::summary($service->checklist($student,$types,$service->records(array($student['id']))));
            $check($summary[$category]>0 && $summary['status']===($status==='Verified'?'Complete':'Incomplete'),'Summary '.$status);
        }
        $check($otherRows===$testConn->query('SELECT * FROM student_requirements WHERE student_id<>'.(int)$student['id'].' ORDER BY id')->fetch_all(MYSQLI_ASSOC),'Other students unchanged');
        $check($save($student,'not-a-batch',$typeId,'Submitted')['status']==='failed','Reject foreign batch');
        $check($save($student,$batch,999999,'Submitted')['status']==='failed','Reject invalid requirement');
        $wrongType = $types[$kind==='regular'?'OTR':'DIPLOMA']['id'];
        $check($save($student,$batch,$wrongType,'Submitted')['status']==='failed','Reject inapplicable requirement');
        $check($save(array('id'=>999999),$batch,$typeId,'Submitted')['status']==='failed','Reject nonexistent student');
        foreach (array(0,3,4,5) as $role) {
            $_SESSION['userdata']['type']=$role;$_SESSION['userdata']['login_type']=$role;
            $check($save($student,$batch,$typeId,'Submitted')['status']==='failed','Reject role '.$role);
            $_GET=array('batch'=>$batch,'student_id'=>$student['id']);
            ob_start(); include __DIR__.'/../admin/requirements/students.php'; $html=ob_get_clean();
            $check(strpos($html,'Access denied.')!==false,'Page rejects role '.$role);
        }
        $_SESSION['userdata']['type']=2;$_SESSION['userdata']['login_type']=2;
        foreach (['Submitted','Under Review','Verified','Rejected','Needs Resubmission','Not Applicable','Not Submitted'] as $status) {
            $check($save($student,$batch,$typeId,$status)['status']==='success','Coordinator saves '.$status);
        }
        $conn=$testConn;$_GET=['batch'=>$batch,'student_id'=>$student['id']];
        ob_start();include __DIR__.'/../admin/requirements/students.php';$html=ob_get_clean();
        $check(strpos($html,'Student Requirements')!==false && strpos($html,'Access denied.')===false,'Coordinator checklist opens');
        $_SESSION['userdata']['type']=1;$_SESSION['userdata']['login_type']=1;
        $conn=$testConn;
        foreach (array(array(),array('batch'=>$batch),array('batch'=>$batch,'student_id'=>$student['id'])) as $query) {
            $_GET=$query; ob_start();include __DIR__.'/../admin/requirements/students.php';$html=ob_get_clean();
            $check(strpos($html,'Student Requirements')!==false,'Render route');
        }
    }
    $check($testConn->query('SELECT student_id,requirement_type_id FROM student_requirements GROUP BY student_id,requirement_type_id HAVING COUNT(*)>1')->num_rows===0,'No duplicate requirement records');
    echo "PASS: {$checks} checks; all requirement and activity-log test writes rolled back.\n";
} finally {
    $testConn->rollback();
    $_SESSION=array();
    session_destroy();
}
