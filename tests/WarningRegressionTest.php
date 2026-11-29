<?php
// Isolated method tests: never bootstrap config.php or open the live database.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
error_reporting(E_ALL);
ini_set('display_errors', '1');
set_error_handler(function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
});
require_once __DIR__.'/../classes/DBConnection.php';
require_once __DIR__.'/../classes/EnrollmentWorkflow.php';
require_once __DIR__.'/../classes/EnrollmentStatisticsReport.php';
require_once __DIR__.'/../classes/FacultySubjectStudents.php';
require_once __DIR__.'/../classes/StudentRequirements.php';
require_once __DIR__.'/../classes/StudentAddress.php';

// Load the actual class declaration unchanged, excluding endpoint/bootstrap
// statements that perform session-presence and deadline writes on inclusion.
function loadDeclaration($name) {
    $tokens = token_get_all(file_get_contents(__DIR__.'/../classes/'.$name.'.php'));
    $source = ''; $started = false; $opened = false; $depth = 0;
    foreach ($tokens as $token) {
        if (!$started && is_array($token) && $token[0] === T_CLASS) $started = true;
        if (!$started) continue;
        $source .= is_array($token) ? $token[1] : $token;
        if ($token === '{' || (is_array($token) && in_array($token[0], array(T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES), true))) { $opened = true; $depth++; }
        if ($token === '}' && --$depth === 0 && $opened) break;
    }
    eval($source);
}
foreach (array('SystemSettings', 'Master', 'Login', 'Users', 'Ajax') as $name) loadDeclaration($name);
function check($condition, $message) {
    if (!$condition) throw new RuntimeException($message);
}
function instance($name) { return (new ReflectionClass($name))->newInstanceWithoutConstructor(); }
function rejected($call) {
    $result = json_decode($call(), true, 512, JSON_THROW_ON_ERROR);
    check(($result['status'] ?? '') === 'failed', 'Expected a failed JSON response.');
}
function invalidArgument($call) {
    try { $call(); } catch (InvalidArgumentException $e) { return; }
    throw new RuntimeException('Expected explicit invalid input rejection.');
}
$_SESSION = array();
$settings = instance('SystemSettings');
check($settings->flashdata('absent') === false, 'Missing flash must return false.');
$settings->set_flashdata('success', 'saved');
check($settings->flashdata('success') === 'saved', 'Flash value lost.');
check($settings->flashdata('success') === false, 'Flash must be consumed once.');
$settings->set_userdata('login_type', 1);
$settings->set_userdata('type', 1);
$master = instance('Master');
$property = new ReflectionProperty('Master', 'settings');
$property->setValue($master, $settings);
$valid = array('academic_year'=>'2026-2027', 'semester'=>'First Semester', 'start_date'=>'2026-10-01T08:00', 'deadline'=>'2026-10-02T08:00', 'grading_periods'=>array('Prelim'));
foreach (array('academic_year'=>null, 'semester'=>array(), 'start_date'=>'bad date', 'deadline'=>array(), 'grading_periods'=>'Prelim', 'id'=>array()) as $field=>$value) {
    $_POST = array_replace($valid, array($field=>$value));
    rejected(function () use ($master) { return $master->save_deadline(); });
}
foreach (array(array(null), array(array('Final')), array('unknown'), array()) as $periods) {
    $_POST = array_replace($valid, array('grading_periods'=>$periods));
    rejected(function () use ($master) { return $master->save_deadline(); });
}
$_POST = array();
rejected(function () use ($master) { return $master->save_faculty_subject(); });
$login = instance('Login');
foreach (array(array(), array('username'=>array(), 'email'=>array(), 'password'=>'x'), array('username'=>'x', 'email'=>'x', 'password'=>null)) as $post) {
    $_POST = $post;
    foreach (array('login', 'student_login', 'employee_login') as $method) rejected(function () use ($login, $method) { return $login->$method(); });
}
$_POST = array();
rejected(function () { return instance('Users')->save_users(); });
foreach (array('save_department','save_course','save_year','save_student','save_academic','save_subject','save_subjects_history','delete_department','delete_course','delete_year','delete_student','delete_academic','delete_subject','delete_subject_history','delete_faculty_subject','delete_section','update_student_status','save_acad_info','save_academic_year_personnel','save_announcement','toggle_announcement_status','delete_announcement','save_requirement_type','save_transferee_grade','update_student_requirement_status') as $method) {
    rejected(function () use ($master, $method) { return $master->$method(); });
}
foreach (array('verify_user','toggle_status','reset_password','delete_users','delete_employee') as $method) {
    rejected(function () use ($method) { return instance('Users')->$method(); });
}
foreach (array('approve_enrollment','save_enrollment_evaluation') as $method) {
    $_POST = array('subject_ids'=>array(array('1')));
    rejected(function () use ($method) { return instance('Ajax')->$method(); });
}
foreach (array('get_student_status','get_current_deadline','get_enrollment_requests','get_student_notifications','get_sections_for_enrollment') as $method) {
    $_GET = array('academic_year'=>array('2026'));
    rejected(function () use ($method) { return instance('Ajax')->$method(); });
}
foreach (array('get_progression_details','get_new_student_subjects') as $method) {
    rejected(function () use ($master, $method) { return $master->$method(); });
}
$_GET = array();
check($master->_valid_period_grade(array()) === false, 'Array grade accepted.');
check($master->_calculated_final_grade('75', '80', '85') === '80.00', 'Grade calculation changed.');
check($master->_grade_period_config(array()) === null, 'Array grading period accepted.');
invalidArgument(function () use ($master) { $master->compute_deadline_status(null, '2026-10-02'); });
invalidArgument(function () use ($master) { $master->compute_deadline_status('bad date', '2026-10-02'); });
check($master->compute_deadline_status('2000-01-01', '2000-01-02') === 'Closed', 'Valid deadline classification changed.');
$_FILES = array('img'=>array('error'=>array()));
$_POST = array();
rejected(function () { return instance('Users')->save_employee(); });
$_FILES = array();
check(EnrollmentWorkflow::normalizeStudentType(array()) === '', 'Invalid student type accepted.');
check(EnrollmentWorkflow::normalizeStudentType(' Transferee ') === 'transferee', 'Valid normalization changed.');
invalidArgument(function () { instance('FacultySubjectStudents')->change(1, 1, null); });
invalidArgument(function () { (new StudentRequirements(null))->records('1'); });
invalidArgument(function () { (new StudentRequirements(null))->records(array(array(1))); });
check((new StudentRequirements(null))->records(array()) === array(), 'Empty student list changed.');
invalidArgument(function () { (new EnrollmentStatisticsReport(null))->filters(array('academic_year'=>array()), array()); });
check(count(StudentAddress::data()['provinces']) > 0, 'Geography data unavailable.');
// Exercise successful create branches with a spy, never a database connection.
class WarningQuerySpy {
    public $insert_id = 42;
    public $error = '';
    public $queries = array();
    public function real_escape_string($value) { return addslashes($value); }
    public function query($sql) {
        $this->queries[] = $sql;
        return stripos(ltrim($sql), 'SELECT') === 0 ? (object)array('num_rows'=>0) : true;
    }
}
$spy = new WarningQuerySpy();
$master->conn = $spy;
$_POST = array('name'=>'Science');
check(json_decode($master->save_department(), true)['status'] === 'success', 'Create without optional ID failed.');
$_POST = array('faculty_id'=>'4', 'subject_id'=>'12');
check(json_decode($master->save_faculty_subject(), true)['status'] === 'success', 'Sectionless Faculty assignment failed.');
check(strpos(implode("\n", $spy->queries), 'section #') === false, 'Assignment log still assumes a section.');
$users = instance('Users');
$users->conn = $spy;
(new ReflectionProperty('Users', 'settings'))->setValue($users, $settings);
(new ReflectionProperty('Master', 'settings'))->setValue($users, $settings);
$_POST = array('username'=>'warning-test', 'firstname'=>'Test', 'lastname'=>'User', 'type'=>'2');
check(json_decode($users->save_users(), true)['status'] === 'success', 'User create without optional ID failed.');
class WarningFailedQuerySpy extends WarningQuerySpy {
    public function query($sql) { $this->queries[] = $sql; return false; }
}
$master->conn = new WarningFailedQuerySpy();
$blocked = false;
try { $master->student_references(1); } catch (RuntimeException $error) { $blocked = true; }
check($blocked, 'A failed reference query must not be treated as no references.');
$connection = instance('DBConnection');
$connection->conn = new mysqli();
$connection->conn->close();
$connection->__destruct();
$connection->__destruct();
check($connection->conn === null, 'Connection cleanup must be idempotent.');
echo "PASS warning regressions under E_ALL (isolated methods; no live DB writes)\n";
