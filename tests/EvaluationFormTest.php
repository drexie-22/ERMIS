<?php
// Connection-local temporary tables keep every fixture out of live academic records.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$_SERVER['HTTP_HOST'] = 'localhost';
require_once __DIR__.'/../initialize.php';
require_once __DIR__.'/../classes/EvaluationFormData.php';
set_error_handler(function ($severity, $message, $file, $line) {
    if (error_reporting() & $severity) throw new ErrorException($message, 0, $severity, $file, $line);
    return false;
});
$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
$live = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
$tables = array('student_list','course_list','year_level','subject_list','subjects_history','academic_history','student_registrations','enrollment_requests');
$hash = function ($db, $table) { return hash('sha256', json_encode($db->query('SELECT * FROM '.$table.' ORDER BY id')->fetch_all(MYSQLI_ASSOC))); };
$before = array();
foreach ($tables as $table) {
    // A separate source name is necessary because a temporary table shadows its base table.
    $rows = $conn->query('SELECT * FROM '.$table)->fetch_all(MYSQLI_ASSOC);
    $before[$table] = $hash($live, $table);
    $definition = $conn->query('SHOW CREATE TABLE '.$table)->fetch_assoc()['Create Table'];
    $definition = preg_replace('/^\s+CONSTRAINT[^\n]+\n/m', '', $definition);
    $definition = str_replace(",\n)", "\n)", $definition);
    $conn->query(preg_replace('/^CREATE TABLE/', 'CREATE TEMPORARY TABLE', $definition));
    foreach ($rows as $row) {
        $values = array_map(function ($v) use ($conn) { return $v === null ? 'NULL' : "'".$conn->real_escape_string($v)."'"; }, array_values($row));
        $conn->query('INSERT INTO '.$table.' (`'.implode('`,`', array_keys($row)).'`) VALUES ('.implode(',', $values).')');
    }
}
$checks = 0;
$check = function ($condition, $label) use (&$checks) {
    if (!$condition) throw new RuntimeException($label);
    $checks++;
};
$student = $conn->query("SELECT st.id,c.id course_id FROM student_list st JOIN course_list c ON c.name=st.course WHERE st.delete_flag=0 AND st.student_type='regular' AND c.delete_flag=0 AND EXISTS(SELECT 1 FROM subject_list sl WHERE sl.course_id=c.id AND sl.status=1 AND sl.semester='Summer') ORDER BY st.id DESC LIMIT 1")->fetch_assoc();
if (!$student) throw new RuntimeException('A program with a Summer curriculum is required for this fixture.');
$id = (int)$student['id'];
$course = (int)$student['course_id'];
$conn->query("DELETE FROM subjects_history WHERE student_id={$id}");
$conn->query("DELETE FROM academic_history WHERE student_id={$id}");
$conn->query("DELETE FROM enrollment_requests WHERE student_id={$id}");
$conn->query("UPDATE student_list SET firstname='EVALUATION',middlename='',lastname='FIXTURE',permanent_address='Test address',birthplace='Test place',student_id='FORM-TEST',nstp_number='NSTP-TEST',admission_cred='Form 138 – Test school',year='1st Year' WHERE id={$id}");
$conn->query("INSERT INTO academic_history (student_id,dor,course,semester,year,school_year) VALUES ({$id},'2023-08-01','Test','First Semester','1st Year','2023 - 2024')");
$subjects = $conn->query("SELECT * FROM subject_list WHERE course_id={$course} AND status=1 ORDER BY id")->fetch_all(MYSQLI_ASSOC);
$flatten = function ($data) { return array_merge(...array_column($data['blocks'], 'rows')); };
$assertCurriculum = function ($data) use ($check, $subjects, $flatten) {
    $rows = $flatten($data);
    $check(count($rows) === count($subjects), 'Full curriculum retained');
    $check(count(array_unique(array_column($rows, 'subject_id'))) === count($subjects), 'No duplicate curriculum subjects');
    $check(in_array('Summer', array_column($data['blocks'], 'semester'), true), 'Summer retained');
    $check(in_array('4th Year', array_column($data['blocks'], 'year_level'), true), 'Fourth year retained');
    foreach ($data['blocks'] as $block) $check((float)$block['units'] === (float)array_sum(array_column($block['rows'],'unit')), 'Full semester units');
};
// Rendering the actual view makes PHP warnings and missing array keys test failures.
class EvaluationSettingsStub {
    public function userdata($key) { return array('id'=>9,'type'=>3,'login_type'=>3)[$key] ?? null; }
}
function validate_image($path) { return 'http://localhost/rmis/'.ltrim((string)$path, '/'); }
$_settings = new EvaluationSettingsStub();
$_SESSION = array('system_info'=>array());
$render = function ($name) use (&$conn, &$_settings, $id, $check) {
    $_GET = array('id'=>$id);
    ob_start();
    include __DIR__.'/../admin/evaluate/eval_student_new.php';
    $html = ob_get_clean();
    $check(strpos($html, 'Course Description') !== false && strpos($html, 'GENERAL WEIGHTED AVERAGE:') !== false, 'Actual form renders '.$name);
    $check(strpos($html, 'name="final_grade') === false, 'Institutional grades read-only '.$name);
    if (in_array('--render', $_SERVER['argv'], true)) {
        $file = __DIR__.'/../tmp/evaluation-'.$name.'.html';
        // Include application wrappers so the actual print-isolation CSS is exercised.
        file_put_contents($file, '<!doctype html><html><head><meta charset="utf-8"><title>Evaluation fixture</title></head><body><div class="wrapper"><div class="content-wrapper"><section class="content"><div class="container-fluid">'.$html.'</div></section></div></div></body></html>');
    }
};
$zero = EvaluationFormData::load($conn, $id);
$assertCurriculum($zero);
$check($zero['overall_gwa'] === '', 'Zero-grade GWA blank');
foreach ($flatten($zero) as $row) {
    foreach (array('final_grade','reenroll_1','reenroll_2','actual_semester','actual_academic_year','completion') as $field) $check($row[$field] === '', 'Missing '.$field.' blank');
}
$render('zero');

$insert = $conn->prepare("INSERT INTO subjects_history
    (student_id,subject_code,prelim_grade,midterm_grade,initial_grade,final_grade_1,final_grade_2,reenroll_1,reenroll_2,reenroll_3,reenroll_4,semester,year_level,academic_year,input_semester,input_academic_year,completion_1,completion_2,remarks,final_approval_status)
    VALUES (?,?,'80','90','100',?,'','','','','',?,?,?,'','','','','','approved')");
$weighted = 0; $units = 0;
foreach ($subjects as $index => $subject) {
    $subjectId = (string)$subject['id'];
    $grade = number_format(80 + ($index % 20), 2, '.', '');
    preg_match('/\d+/', $subject['year_level'], $m);
    $year = 2023 + ((int)$m[0] - 1);
    $ay = $year.'-'.($year+1);
    $insert->bind_param('isssss', $id, $subjectId, $grade, $subject['semester'], $subject['year_level'], $ay);
    $insert->execute();
    $weighted += (float)$grade * (float)$subject['unit']; $units += (float)$subject['unit'];
}
$complete = EvaluationFormData::load($conn, $id);
$assertCurriculum($complete);
$check($complete['overall_gwa'] === number_format($weighted/$units,2,'.',''), 'Complete grades preserve original overall formula');
foreach ($complete['blocks'] as $block) {
    $weight = 0; $unit = 0;
    foreach ($block['rows'] as $row) { $weight += $row['unit'] * (float)$row['final_grade']; $unit += $row['unit']; }
    $check($block['gwa'] === number_format($weight/$unit,2,'.',''), 'Original semester formula preserved');
}
$render('complete');

$subjectId = (int)$subjects[0]['id'];
$conn->query("UPDATE subjects_history SET midterm_grade=NULL,reenroll_1='85',completion_1='Completed 2024',input_semester='Second Semester',input_academic_year='2024-2025' WHERE student_id={$id} AND subject_code='{$subjectId}'");
$secondId = (int)$subjects[1]['id'];
$conn->query("UPDATE subjects_history SET final_approval_status='pending' WHERE student_id={$id} AND subject_code='{$secondId}'");
$thirdId = (int)$subjects[2]['id'];
$conn->query("DELETE FROM subjects_history WHERE student_id={$id} AND subject_code='{$thirdId}'");
$partial = EvaluationFormData::load($conn, $id);
$assertCurriculum($partial);
$partialRows = array_column($flatten($partial), null, 'subject_id');
foreach (array($subjectId,$secondId,$thirdId) as $blankId) $check($partialRows[$blankId]['final_grade'] === '', 'Partial/pending/absent final blank');
$check($partialRows[$subjectId]['reenroll_1'] === '85' && $partialRows[$subjectId]['completion'] === 'Completed 2024', 'Stored reenrollment/completion used');
$check($partialRows[$subjectId]['actual_semester'] === 'Second Semester' && $partialRows[$subjectId]['actual_academic_year'] === '2024-2025', 'Recorded evaluation period used');
$check($partialRows[$thirdId]['actual_academic_year'] === '', 'Future subject period blank');
$expected = AcademicGwa::emptyAccumulator();
foreach ($partialRows as $row) AcademicGwa::add($expected, $row['final_grade'], $row['unit']);
$check($partial['overall_gwa'] === AcademicGwa::format($expected), 'Missing grades excluded from denominator');
$render('partial');
$check(EvaluationFormData::load($conn, 0) === null, 'Missing student handled');
foreach ($tables as $table) $check($before[$table] === $hash($live, $table), 'Live '.$table.' unchanged');
echo "PASS: {$checks} evaluation checks (complete, partial and zero grades); connection-local fixtures only.\n";
