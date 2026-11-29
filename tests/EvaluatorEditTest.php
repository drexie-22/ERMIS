<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$_SERVER['HTTP_HOST'] = 'localhost';
require_once __DIR__.'/../initialize.php';
set_error_handler(function ($severity, $message, $file, $line) {
    if (error_reporting() & $severity) throw new ErrorException($message, 0, $severity, $file, $line);
    return false;
});
$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
$live = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
$hash = function ($db, $table) { return hash('sha256', json_encode($db->query('SELECT * FROM '.$table.' ORDER BY id')->fetch_all(MYSQLI_ASSOC))); };
$before = array();
// The existing editor runs unchanged against connection-local copies only.
foreach (array('student_list', 'subjects_history', 'academic_history') as $table) {
    $before[$table] = $hash($live, $table);
    $rows = $conn->query('SELECT * FROM '.$table)->fetch_all(MYSQLI_ASSOC);
    $ddl = $conn->query('SHOW CREATE TABLE '.$table)->fetch_assoc()['Create Table'];
    $ddl = preg_replace('/^\s+CONSTRAINT[^\n]+\n/m', '', $ddl);
    $ddl = str_replace(",\n)", "\n)", $ddl);
    $conn->query(preg_replace('/^CREATE TABLE/', 'CREATE TEMPORARY TABLE', $ddl));
    foreach ($rows as $row) {
        $values = array_map(function ($v) use ($conn) { return $v === null ? 'NULL' : "'".$conn->real_escape_string($v)."'"; }, array_values($row));
        $conn->query('INSERT INTO '.$table.' (`'.implode('`,`', array_keys($row)).'`) VALUES ('.implode(',', $values).')');
    }
}
class EvaluatorEditSettingsStub {
    public $flash = array();
    public function userdata($key) { return array('id'=>9,'type'=>3,'login_type'=>3)[$key] ?? null; }
    public function set_flashdata($key, $value) { $this->flash[$key] = $value; }
}
$_settings = new EvaluatorEditSettingsStub();
$_SESSION = array();
$checks = 0;
$check = function ($condition, $label) use (&$checks) { if (!$condition) throw new RuntimeException($label); $checks++; };
$history = $conn->query('SELECT sh.* FROM subjects_history sh JOIN student_list st ON st.id=sh.student_id WHERE st.delete_flag=0 ORDER BY sh.id LIMIT 1')->fetch_assoc();
if (!$history) throw new RuntimeException('A student subject history fixture is required.');
$studentId = (int)$history['student_id'];
$render = function ($post = null) use ($conn, $_settings, $studentId) {
    $_GET = array('id'=>$studentId);
    $_SERVER['REQUEST_METHOD'] = $post === null ? 'GET' : 'POST';
    $_POST = $post ?? array();
    ob_start(); include __DIR__.'/../admin/evaluate/manage_eval.php'; return ob_get_clean();
};
$html = $render();
$document = new DOMDocument();
libxml_use_internal_errors(true); $document->loadHTML($html); libxml_clear_errors();
$xpath = new DOMXPath($document);
foreach (array('admission_cred','nstp_number','reenroll_1[]','reenroll_2[]','in_sem[]','in_ay[]','completion_1[]') as $field) {
    $nodes = $xpath->query('//input[@name="'.$field.'"]');
    $check($nodes->length > 0 && !$nodes->item(0)->hasAttribute('disabled'), $field.' remains editable');
}
foreach (array('final_grades[]','oldest') as $field) $check($xpath->query('//input[@name="'.$field.'"]')->item(0)->hasAttribute('disabled'), $field.' permission unchanged');
$academicBefore = $hash($conn, 'academic_history');
$post = array('student_id'=>$studentId,'admission_cred'=>'Form 138 – Test "School"','nstp_number'=>'NSTP-EDIT-TEST','acad_id'=>'',
    'subject_ids'=>array($history['id']),'reenroll_1'=>array('85'),'reenroll_2'=>array('90'),
    'in_sem'=>array('Second Semester'),'in_ay'=>array('2025-2026'),'completion_1'=>array('Completed'));
$render($post);
$check(isset($_settings->flash['success']) && !isset($_settings->flash['error']), 'Existing Update succeeds');
$saved = $conn->query('SELECT * FROM student_list WHERE id='.$studentId)->fetch_assoc();
$check($saved['nstp_number']===$post['nstp_number'] && $saved['admission_cred']===$post['admission_cred'], 'Both additional fields saved');
$updated = $conn->query('SELECT * FROM subjects_history WHERE id='.(int)$history['id'])->fetch_assoc();
foreach (array('reenroll_1'=>'85','reenroll_2'=>'90','input_semester'=>'Second Semester','input_academic_year'=>'2025-2026','completion_1'=>'Completed') as $field=>$value) {
    $check($updated[$field]===$value, $field.' saved by existing action');
    $updated[$field]=$history[$field];
}
$check($updated===$history, 'Every other subject field including approved grades preserved');
$check($hash($conn,'academic_history')===$academicBefore, 'Admission date remains unchanged');
$reopened = $render();
$check(strpos($reopened, 'NSTP-EDIT-TEST')!==false && strpos($reopened,'Test &quot;School&quot;')!==false, 'Added fields reopen escaped');
$tampered = $render(array_merge($post,array('final_grades'=>array('100'))));
$check(strpos($tampered,'Institutional grades cannot be edited')!==false, 'Existing grade tampering protection retained');
$conn->query('DELETE FROM subjects_history WHERE student_id='.$studentId);
$emptyPost = array('student_id'=>$studentId,'admission_cred'=>'No history test','nstp_number'=>'NSTP-ZERO','acad_id'=>'');
$render($emptyPost);
$check($conn->query('SELECT nstp_number FROM student_list WHERE id='.$studentId)->fetch_assoc()['nstp_number']==='NSTP-ZERO', 'Same Edit saves without subject history');
$check(strpos($render(),'NSTP-ZERO')!==false, 'Same Edit loads student without subject history');
foreach ($before as $table=>$expected) $check($hash($live,$table)===$expected,'Live '.$table.' unchanged');
echo "PASS: {$checks} existing Evaluator Edit checks; all writes confined to temporary tables.\n";
