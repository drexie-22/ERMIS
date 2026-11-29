<?php
require_once(__DIR__.'/../../config.php');
if (!in_array((int)$_settings->userdata('type'), [1,2], true) || (int)$_settings->userdata('login_type') !== (int)$_settings->userdata('type')) {
    http_response_code(403); exit('Access denied.');
}
require_once(__DIR__.'/../../classes/StudentRequirements.php');
$requirements = new StudentRequirements($conn);
$requirementMaster = new Master();
$studentId = (int)($_GET['student_id'] ?? 0);
$typeId = (int)($_GET['requirement_type_id'] ?? 0);
$batch = str_replace(' ', '', trim((string)($_GET['batch'] ?? '')));
try { $student = $requirements->validate($batch,$studentId,$typeId); }
catch (InvalidArgumentException $error) { http_response_code(404); exit(htmlspecialchars($error->getMessage(), ENT_QUOTES, 'UTF-8')); }
$types = $requirements->types();
$records = $requirements->records(array($studentId));
$record = $records[$studentId][$typeId] ?? null;
$name = '';
foreach ($types as $type) if ((int)$type['id'] === $typeId) $name = strtoupper($type['name']);
$e = function($value) { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8'); };
if (empty($_SESSION['student_requirements_token'])) $_SESSION['student_requirements_token'] = bin2hex(random_bytes(32));
?>
<div class="container-fluid"><form id="student-requirement-form" enctype="multipart/form-data">
 <input type="hidden" name="student_id" value="<?= $studentId ?>">
 <input type="hidden" name="requirement_type_id" value="<?= $typeId ?>">
 <input type="hidden" name="batch" value="<?= $e($batch) ?>">
 <input type="hidden" name="token" value="<?= $e($_SESSION['student_requirements_token']) ?>">
 <div class="alert alert-light border"><strong><?= $e($student['lastname'].', '.$student['firstname']) ?></strong><br><?= $e($student['student_id'] ?: 'ID not assigned') ?><br><?= $e($name) ?></div>
 <div class="form-group"><label for="student-req-status">Status</label><select class="form-control" id="student-req-status" name="status">
 <?php foreach (array('Not Submitted'=>'Missing (Not Submitted)','Submitted'=>'Submitted','Under Review'=>'Pending (Under Review)','Verified'=>'Verified','Rejected'=>'Rejected','Needs Resubmission'=>'Needs Resubmission','Not Applicable'=>'Not Applicable') as $value=>$label): ?><option value="<?= $e($value) ?>" <?= ($record['status'] ?? 'Not Submitted')===$value ? 'selected' : '' ?>><?= $e($label) ?></option><?php endforeach; ?>
 </select></div>
 <div class="form-group"><label for="student-req-file">Document <small class="text-muted">(optional, maximum 15 MB; uploading sets status to Submitted)</small></label><input class="form-control" id="student-req-file" type="file" name="file" accept=".<?= implode(',.', $requirementMaster->requirement_allowed_extensions()) ?>"></div>
 <div class="form-group"><label for="student-req-remarks">Remarks</label><textarea class="form-control" id="student-req-remarks" name="remarks" rows="3"><?= $e($record['remarks'] ?? '') ?></textarea></div>
</form></div>
<script>
$('#student-requirement-form').on('submit',function(event){
 event.preventDefault();start_loader();
 $.ajax({url:_base_url_+'classes/Master.php?f=save_student_requirement_checklist',method:'POST',data:new FormData(this),contentType:false,processData:false,dataType:'json'})
 .done(function(response){if(response.status==='success')location.reload();else{alert_toast(response.msg||'Unable to save requirement.','error');end_loader();}})
 .fail(function(){alert_toast('Unable to save requirement.','error');end_loader();});
});
</script>
