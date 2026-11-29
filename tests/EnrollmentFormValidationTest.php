<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['REQUEST_METHOD'] = 'GET';
session_save_path(sys_get_temp_dir());
require_once __DIR__.'/../config.php';
ob_start();
require_once __DIR__.'/../classes/Login.php';
ob_end_clean();
set_error_handler(function ($severity, $message, $file, $line) {
    if (error_reporting() & $severity) throw new ErrorException($message, 0, $severity, $file, $line);
    return false;
});
$checks = 0;
function checkEnrollment($ok, $label) {
    global $checks;
    if (!$ok) throw new RuntimeException($label);
    $checks++;
}
foreach ([
    'juan dela cruz'=>'Juan Dela Cruz', 'maria clara santos'=>'Maria Clara Santos',
    'san fernando city'=>'San Fernando City', 'McDonald deGuzman'=>'McDonald deGuzman',
    'STEM N/A'=>'STEM N/A', 'josé maría'=>'José María', 'ana-maria'=>'Ana-Maria'
] as $input=>$expected) checkEnrollment(normalize_enrollment_text($input) === $expected, 'Capitalization: '.$input);
$invalid = ['9171234567','091712345678','0917ABC4567','0917-123-4567','08171234567',
    '+639171234567',' 09171234567','09171234567 ',"09171234567\n",'09 71234567','',null,['09171234567']];
foreach ($invalid as $input) checkEnrollment(!valid_enrollment_mobile($input), 'Reject malformed mobile');
checkEnrollment(valid_enrollment_mobile('09171234567'), 'Accept local mobile');

$login = new Login();
$master = new Master();
// Connection-local temporary tables shadow the real tables, including writes
// committed by the enrollment handler. No real student/account is inserted.
foreach ([$login,$master] as $service) {
    foreach (['student_list','academic_history','users','enrollment_requests','student_notifications','user_actions'] as $table) {
        $ddl = $conn->query("SHOW CREATE TABLE `$table`")->fetch_assoc()['Create Table'];
        // MySQL temporary tables cannot carry foreign key constraints.
        $ddl = preg_replace('/^\s*CONSTRAINT[^\n]+\n/m', '', $ddl);
        $ddl = str_replace(",\n)", "\n)", $ddl);
        $service->conn->query(str_replace('CREATE TABLE', 'CREATE TEMPORARY TABLE', $ddl));
    }
}
$schema = $conn->query("SHOW COLUMNS FROM student_list LIKE 'contact'")->fetch_assoc();
checkEnrollment((bool)preg_match('/text|char/i', $schema['Type']), 'Mobile column is string storage');
$triggers = $conn->query('SHOW TRIGGERS')->fetch_all(MYSQLI_ASSOC);
foreach ($triggers as $trigger) {
    if ($trigger['Table'] === 'student_list') checkEnrollment(!preg_match('/upper\s*\(/i', $trigger['Statement']), 'No database uppercase trigger');
}
$base = [
    'firstname'=>'juan', 'middlename'=>'McDonald', 'lastname'=>'dela cruz', 'dob'=>'2001-02-03',
    'gender'=>'Male', 'civil_status'=>'Single', 'nationality'=>'filipino', 'religion'=>'catholic',
    'birthplace'=>'san fernando city', 'present_address'=>'san fernando city', 'permanent_address'=>'san fernando city',
    'contact'=>'09171234567', 'email'=>'Exact.Case@example.com', 'fb_name'=>'Juan Cruz', 'guardian_number'=>'09981234567',
    'preferred_contact'=>'1', 'strand_name'=>'STEM',
    'course'=>$conn->query('SELECT name FROM course_list WHERE status=1 AND delete_flag=0 LIMIT 1')->fetch_assoc()['name'],
    'year'=>$conn->query('SELECT year FROM year_level WHERE delete_flag=0 LIMIT 1')->fetch_assoc()['year'],
    'semester'=>$conn->query('SELECT semester FROM semester WHERE id!=3 LIMIT 1')->fetch_assoc()['semester'],
    'academic_year'=>$conn->query('SELECT school_year FROM acad_info ORDER BY id DESC LIMIT 1')->fetch_assoc()['school_year'],
    'username'=>'ExactCaseTest', 'new_password'=>'ExactPass123!', 'confirm_password'=>'ExactPass123!'
];
require_once __DIR__.'/../classes/EnrollmentFields.php';
foreach (EnrollmentFields::required() as $field) if (!isset($base[$field])) $base[$field]='Test information';
$base['guardian_relationship']='Aunt';
$base['student_type']='regular';
$schemaGuardian=$conn->query("SHOW COLUMNS FROM student_list LIKE 'guardian_number'")->fetch_assoc();
checkEnrollment((bool)$schemaGuardian && preg_match('/text|char/i',$schemaGuardian['Type']), 'Existing guardian field reused');
$geo=StudentAddress::data();
$province=array_values(array_filter($geo['provinces'],fn($r)=>$r['name']==='La Union'))[0];
$city=array_values(array_filter($geo['municipalities'],fn($r)=>$r['province']===$province['id'] && $r['name']==='Aringay'))[0];
$barangay=array_values(array_filter($geo['barangays'],fn($r)=>$r['municipality']===$city['id'] && $r['name']==='San Benito Norte'))[0];
foreach(['present','permanent'] as $prefix)foreach(['province'=>$province['id'],'municipality'=>$city['id'],'barangay'=>$barangay['id']] as $part=>$code)$base[$prefix.'_'.$part.'_code']=$code;
foreach (EnrollmentFields::required(true) as $field) foreach ([''," \t\n","\u{00a0}"] as $blank) {
 $_POST=array_merge($base,[$field=>$blank]);
 $result=json_decode($login->submit_enrollment_form(),true);
 checkEnrollment($result['status']==='failed' && stripos($result['msg'],str_replace('_',' ',$field))!==false, 'Portal requires '.$field);
 checkEnrollment($login->conn->query('SELECT COUNT(*) c FROM student_list')->fetch_assoc()['c']==0, 'No partial portal record');
}
foreach ($invalid as $bad) {
 $_POST=array_merge($base,['guardian_number'=>$bad]);
 checkEnrollment(json_decode($login->submit_enrollment_form(),true)['status']==='failed','Guardian mobile rejected');
}
foreach ([['guardian_relationship'=>'Relationship'],['guardian_relationship'=>'Other','guardian_relationship_other'=>"\u{00a0}"],['email'=>'invalid'],['dob'=>'2001-02-31'],['student_type'=>'Select Type']] as $badFields) {
 $_POST=array_merge($base,$badFields);
 checkEnrollment(json_decode($login->submit_enrollment_form(),true)['status']==='failed','Portal invalid selection/guardian bypass rejected');
}
foreach (['regular'=>'Pending Review','transferee'=>'Pending Evaluation'] as $type=>$status) {
    $_POST = array_merge($base, ['student_type'=>$type,'username'=>'ExactCase_'.$type,'lastname'=>$type.' dela cruz']);
    $response = json_decode($login->submit_enrollment_form(), true);
    checkEnrollment($response['status'] === 'success', 'Portal '.$type.' save: '.json_encode($response));
    $id = (int)$response['student_id'];
    $saved = $login->conn->query("SELECT * FROM student_list WHERE id=$id")->fetch_assoc();
    checkEnrollment($saved['firstname'] === 'Juan' && $saved['middlename'] === 'McDonald', 'Names saved naturally');
    checkEnrollment($saved['contact'] === '09171234567', 'Mobile reload retains zero');
    checkEnrollment($saved['guardian_number'] === '09981234567', 'Guardian mobile persists and reloads');
    checkEnrollment($saved['email'] === $base['email'] && $saved['strand_name'] === 'STEM', 'Email and acronym unchanged');
    checkEnrollment($saved['present_address'] === 'San Benito Norte, Aringay, La Union', 'Address persisted');
    checkEnrollment(empty($saved['student_id']), 'Student ID still deferred until approval');
    $request = $login->conn->query("SELECT * FROM enrollment_requests WHERE student_id=$id")->fetch_assoc();
    checkEnrollment($request['status'] === $status && (float)$request['total_units'] === 0.0, 'Routing and subject assignment unchanged');
    $account = $login->conn->query("SELECT * FROM users WHERE student_list_id=$id")->fetch_assoc();
    checkEnrollment($account['username'] === $_POST['username'] && $account['password'] === md5($base['new_password']), 'Account case preserved');
    if ($type==='regular') {
        $renderReview=function($requestId) use ($login) {
            global $conn,$_settings;
            $originalConn=$conn; $conn=$login->conn; $_GET=['id'=>$requestId];
            ob_start(); include __DIR__.'/../admin/enrollment/review.php'; $html=ob_get_clean();
            $conn=$originalConn; return $html;
        };
        foreach ([1,2] as $viewerRole) {
            $_settings->set_userdata('type',$viewerRole);
            $reviewHtml=$renderReview($response['request_id']);
            checkEnrollment(strpos($reviewHtml,'Guardian Contact Number')!==false && strpos($reviewHtml,'09981234567')!==false,'Reopened application displays guardian phone for role '.$viewerRole);
        }
    }
}
// Exercise both save handlers against isolated tables with omitted and stale guardian data.
foreach ([$login, $master] as $serviceIndex=>$service) {
    $_settings->set_userdata('type', 1);
    foreach (['omitted', 'stale'] as $case) {
        $_POST = array_merge($base, ['guardian_na'=>'1', 'lastname'=>'Guardian NA '.$serviceIndex.' '.$case, 'username'=>'GuardianNA_'.$case]);
        foreach (['guardian_name','guardian_address','guardian_relationship','guardian_number','guardian_relationship_other'] as $field) {
            if ($case === 'omitted') unset($_POST[$field]); else $_POST[$field] = 'stale invalid information';
        }
        if ($serviceIndex === 1) {
            $_POST = array_intersect_key($_POST, array_flip(array_merge(EnrollmentFields::required(), StudentAddress::fields(), ['guardian_na'])));
            $response = json_decode($service->save_student(), true);
            $id = (int)($response['sid'] ?? 0);
        } else {
            $response = json_decode($service->submit_enrollment_form(), true);
            $id = (int)($response['student_id'] ?? 0);
        }
        checkEnrollment(($response['status'] ?? '') === 'success', 'Guardian N/A '.$case.' save handler '.$serviceIndex.': '.json_encode($response));
        $saved = $service->conn->query('SELECT * FROM student_list WHERE id='.$id)->fetch_assoc();
        foreach (['guardian_name','guardian_address','guardian_relationship','guardian_number'] as $field)
            checkEnrollment($saved[$field] === 'N/A', 'Guardian N/A persisted '.$field);
    }
}
foreach ([1,2] as $role) {
    $_settings->set_userdata('type', $role);
    $render = function ($record = []) {
        global $conn, $_settings;
        $_GET = [];
        extract($record, EXTR_SKIP);
        ob_start();
        include __DIR__.'/../admin/students/manage_student.php';
        return ob_get_clean();
    };
    $html = $render();
    checkEnrollment(strpos($html, 'id="student_form"') !== false && strpos($html, 'EnrollmentForm.attach') !== false, 'Shared staff form opens for role '.$role);
    if (in_array('--browser-fixture', $_SERVER['argv'], true)) {
        file_put_contents(__DIR__.'/../tmp/enrollment-staff-validation.html',
            '<!doctype html><html><head><meta charset="utf-8"><script src="/rmis/plugins/jquery/jquery.min.js"></script></head><body>'.$html.'</body></html>');
    }
    $_POST = array_intersect_key($base, array_flip(array_merge(EnrollmentFields::required(),StudentAddress::fields())));
    $validStaff=$_POST;
    foreach (EnrollmentFields::required() as $field) foreach ([''," \t\n","\u{00a0}"] as $blank) {
     $_POST=array_merge($validStaff,[$field=>$blank]);
     $countBefore=$master->conn->query('SELECT COUNT(*) c FROM student_list')->fetch_assoc()['c'];
     $result=json_decode($master->save_student(),true);
     checkEnrollment($result['status']==='failed', 'Staff role '.$role.' requires '.$field);
     checkEnrollment($countBefore===$master->conn->query('SELECT COUNT(*) c FROM student_list')->fetch_assoc()['c'],'No partial staff save');
    }
    $_POST=$validStaff;
    $_POST['id'] = '';
    $_POST['student_id'] = 'Exact-ID-'.$role;
    $response = json_decode($master->save_student(), true);
    checkEnrollment($response['status'] === 'success', 'Staff create role '.$role);
    $_POST['id'] = (string)$response['sid'];
    $_POST['firstname'] = 'maria clara';
    $response = json_decode($master->save_student(), true);
    checkEnrollment($response['status'] === 'success', 'Staff edit role '.$role);
    $saved = $master->conn->query('SELECT * FROM student_list WHERE id='.(int)$_POST['id'])->fetch_assoc();
    checkEnrollment($saved['firstname'] === 'Maria Clara' && $saved['contact'] === '09171234567', 'Staff edit persisted and reloaded');
    checkEnrollment(preg_match('/^[0-9]{4}-[0-9]{5}$/', $saved['student_id']) && $saved['email'] === $base['email'], 'Staff ID automatically assigned and email untouched');
    $editHtml=$render($saved);
    checkEnrollment(strpos($editHtml, 'value="09981234567"')!==false, 'Guardian number reloads in staff editor role '.$role);
    $viewConn=$conn; $conn=$master->conn; $_GET=['id'=>$saved['id'],'year'=>$base['academic_year']];
    ob_start(); include __DIR__.'/../admin/students/view_student.php'; $detailHtml=ob_get_clean();
    $conn=$viewConn;
    checkEnrollment(strpos($detailHtml,'Guardian Contact Number')!==false && strpos($detailHtml,'09981234567')!==false, 'Guardian number displayed in Student Details role '.$role);
    checkEnrollment(strpos($editHtml, 'present_province_code')!==false && strpos($editHtml, 'San Benito Norte, Aringay, La Union')!==false, 'Saved structured address renders on edit');
    if (in_array('--browser-fixture', $_SERVER['argv'], true)) file_put_contents(__DIR__.'/../tmp/enrollment-edit-validation.html',
        '<!doctype html><html><head><meta charset="utf-8"><script src="/rmis/plugins/jquery/jquery.min.js"></script></head><body>'.$editHtml.'</body></html>');
    foreach ($invalid as $input) {
        $_POST['contact'] = $input;
        $response = json_decode($master->save_student(), true);
        checkEnrollment($response['status'] === 'failed', 'Invalid staff update rejected');
    }
    checkEnrollment($master->conn->query('SELECT contact FROM student_list WHERE id='.(int)$_POST['id'])->fetch_assoc()['contact'] === '09171234567', 'Invalid edits do not overwrite mobile');
}
foreach ($invalid as $input) {
    $_POST = array_merge($base, ['contact'=>$input]);
    checkEnrollment(json_decode($login->submit_enrollment_form(), true)['status'] === 'failed', 'Direct portal bypass rejected');
}
// Actual HTTP requests also exercise endpoint dispatch without creating records.
foreach (['classes/Login.php?f=submit_enrollment_form','classes/Master.php?f=save_student'] as $endpoint) {
    foreach (array_slice($invalid,0,10) as $input) {
        $ch = curl_init('http://localhost/rmis/'.$endpoint);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true,CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query(['contact'=>$input,'firstname'=>'Validation','lastname'=>'Test','course'=>$base['course'],'year'=>$base['year']]),CURLOPT_TIMEOUT=>10]);
        $body = curl_exec($ch); curl_close($ch);
        $result = json_decode($body, true);
        checkEnrollment(($result['status'] ?? '') === 'failed' && !empty($result['msg']), 'HTTP invalid mobile rejected');
    }
}
$_POST = [];
$_SESSION = [];
session_destroy();
echo "PASS: $checks enrollment capitalization, mobile, persistence, create/edit, routing and direct-request checks; saves used temporary tables.\n";
