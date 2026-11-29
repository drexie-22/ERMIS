<?php
require_once __DIR__.'/../../config.php';
$role = (int)$_settings->userdata('type');
if (!in_array($role, array(1, 3), true) || (int)$_settings->userdata('login_type') !== $role || !(int)$_settings->userdata('id')) {
    http_response_code(403);
    exit('Access denied.');
}
$isPost = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
$input = $isPost ? $_POST : $_GET;
$studentId = isset($input['student_id']) && is_scalar($input['student_id']) ? (int)$input['student_id'] : 0;
$student = $conn->query("SELECT id,firstname,lastname,nstp_number,admission_cred FROM student_list WHERE id={$studentId} AND delete_flag=0")->fetch_assoc();
if ($isPost) {
    header('Content-Type: application/json; charset=utf-8');
    $fail = function ($message) { echo json_encode(array('status'=>'failed','msg'=>$message)); };
    foreach (array('token','nstp_number','admission_cred') as $field) {
        if (!isset($_POST[$field]) || !is_string($_POST[$field])) { $fail('Invalid student information.'); exit; }
    }
    if (array_diff(array_keys($_POST), array('student_id','token','nstp_number','admission_cred'))) {
        $fail('Only NSTP No. and Admission Credential/s can be changed here.'); exit;
    }
    if (empty($_SESSION['evaluation_information_token']) || !hash_equals($_SESSION['evaluation_information_token'], $_POST['token'])) {
        $fail('Reopen the student information form and try again.'); exit;
    }
    if (!$student) { $fail('Student not found.'); exit; }
    $nstp = trim($_POST['nstp_number']);
    $credentials = trim($_POST['admission_cred']);
    if (strlen($nstp) > 65535 || strlen($credentials) > 65535) { $fail('Student information is too long.'); exit; }
    try {
        // Existing fields only; no academic history or grade writes.
        $stmt = $conn->prepare('UPDATE student_list SET admission_cred=?, nstp_number=? WHERE id=? AND delete_flag=0');
        $stmt->bind_param('ssi', $credentials, $nstp, $studentId);
        $stmt->execute();
        echo json_encode(array('status'=>'success','msg'=>'Student information saved.'));
    } catch (Throwable $error) {
        error_log('Evaluation student information: '.$error->getMessage());
        $fail('Unable to save student information.');
    }
    exit;
}
if (!$student) { http_response_code(404); exit('Student not found.'); }
if (empty($_SESSION['evaluation_information_token'])) $_SESSION['evaluation_information_token'] = bin2hex(random_bytes(32));
$escape = function ($value) { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8'); };
?>
<div class="container-fluid">
    <p><strong><?= $escape($student['lastname'].', '.$student['firstname']) ?></strong></p>
    <form id="evaluation-information-form">
        <input type="hidden" name="student_id" value="<?= $studentId ?>">
        <input type="hidden" name="token" value="<?= $escape($_SESSION['evaluation_information_token']) ?>">
        <div class="form-group">
            <label for="evaluation-nstp">NSTP No.</label>
            <input type="text" id="evaluation-nstp" name="nstp_number" class="form-control" value="<?= $escape($student['nstp_number']) ?>">
        </div>
        <div class="form-group">
            <label for="evaluation-credentials">Admission Credential/s</label>
            <textarea id="evaluation-credentials" name="admission_cred" class="form-control" rows="3"><?= $escape($student['admission_cred']) ?></textarea>
        </div>
        <div class="alert alert-danger d-none" role="alert" id="evaluation-information-error"></div>
    </form>
</div>
<script>
$(function () {
    $('#evaluation-information-form').on('submit', function (event) {
        event.preventDefault();
        var form = $(this), save = $('#uni_modal #submit'), error = $('#evaluation-information-error');
        save.prop('disabled', true);
        error.addClass('d-none').text('');
        $.ajax({url: _base_url_ + 'admin/evaluate/student_credentials.php', method: 'POST', data: form.serialize(), dataType: 'json'})
            .done(function (response) {
                if (response.status === 'success') location.reload();
                else error.removeClass('d-none').text(response.msg || 'Unable to save student information.');
            })
            .fail(function () { error.removeClass('d-none').text('Unable to save student information.'); })
            .always(function () { save.prop('disabled', false); });
    });
});
</script>
