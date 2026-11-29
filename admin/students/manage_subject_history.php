<?php
require_once __DIR__.'/../../config.php';
require_once __DIR__.'/../../classes/StudentSubjectContext.php';
if (!in_array((int)$_settings->userdata('type'),[1,2],true)) {
    http_response_code(403); echo '<div class="alert alert-danger">Access denied.</div>'; return;
}
$escape=static function($value) { return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8'); };
$studentKey=(int)($_GET['student_id'] ?? 0);
try {
    $context=StudentSubjectContext::resolve($conn,$studentKey,(string)($_GET['academic_year'] ?? $_GET['year'] ?? ''),(string)($_GET['semester'] ?? ''));
    $subjects=StudentSubjectContext::available($conn,$context);
} catch (Throwable $error) {
    echo '<div class="alert alert-warning">'.$escape($error->getMessage()).'</div>'; return;
}
$checker=new PrerequisiteService($conn);
?>
<div class="container-fluid">
    <form id="subjects_history-form">
        <input type="hidden" name="student_id" value="<?= $studentKey ?>">
        <input type="hidden" name="academic_year" value="<?= $escape($context['academic_year']) ?>">
        <input type="hidden" name="year_level" value="<?= $escape($context['year_level']) ?>">
        <p class="academic-context"><strong><?= $escape($context['course']) ?> — <?= $escape($context['year_level']) ?></strong><br>Academic Year <?= $escape($context['academic_year']) ?></p>
        <div class="form-group">
            <label for="subject-semester">Semester</label>
            <select name="semester" id="subject-semester" class="form-control form-control-sm" required>
                <?php foreach (['First Semester','Second Semester','Third Semester','Summer'] as $semester): ?>
                    <option <?= $semester===$context['semester'] ? 'selected' : '' ?>><?= $escape($semester) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php if ($context['write_error']!==''): ?><div class="alert alert-warning"><?= $escape($context['write_error']) ?></div><?php endif; ?>
        <div class="form-group">
            <label for="subject_code">Subjects</label>
            <select name="subject_code[]" id="subject_code" class="form-control select2" multiple required>
                <?php foreach ($subjects as $subject): $eligibility=$checker->check($studentKey,(int)$subject['id'],$context);
                    $disabled=$context['write_error']!=='' || !$eligibility['eligible'];
                    $label=$subject['code'].' - '.$subject['title'].' ('.$subject['year_level'].', '.$subject['semester'].')';
                    if (!$eligibility['eligible']) $label.=' — Blocked: '.$eligibility['message']; ?>
                    <option value="<?= (int)$subject['id'] ?>" <?= $disabled ? 'disabled' : '' ?> title="<?= $escape($eligibility['message']) ?>"><?= $escape($label) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (!$subjects): ?><p class="text-muted mt-2">No unassigned subjects are available for this program, year level and semester.</p><?php endif; ?>
        </div>
    </form>
</div>
<script>
$(function () {
    var form=$('#uni_modal #subjects_history-form');
    $('#uni_modal #submit').prop('disabled',<?= json_encode($context['write_error']!=='') ?>);
    form.find('#subject_code').select2({placeholder:'Select subjects',width:'100%',dropdownParent:$('#uni_modal')});
    form.find('#subject-semester').on('change',function () {
        $('#uni_modal #submit').prop('disabled',true);
        var params=new URLSearchParams({student_id:<?= json_encode((string)$studentKey) ?>,academic_year:<?= json_encode($context['academic_year']) ?>,semester:this.value});
        $.get(_base_url_+'admin/students/manage_subject_history.php?'+params.toString())
            .done(function(html){ $('#uni_modal .modal-body').html(html); $('#uni_modal #submit').prop('disabled',false); })
            .fail(function(){ $('#uni_modal #submit').prop('disabled',true); alert_toast('Subject options could not be loaded. Reopen Add Subjects.','error'); });
    });
    form.on('submit',function (event) {
        event.preventDefault();
        if (!this.checkValidity()) { this.reportValidity(); return; }
        form.find('.pop-msg').remove(); start_loader();
        $.ajax({url:_base_url_+'classes/Master.php?f=save_subject_for_report',method:'POST',data:new FormData(this),processData:false,contentType:false,dataType:'json'})
            .done(function (response) {
                if (response.status==='success') location.reload();
                else $('<div class="pop-msg alert alert-danger">').text(response.msg || 'Subjects could not be saved.').prependTo(form);
            }).fail(function(){alert_toast('Subjects could not be saved.','error');}).always(end_loader);
    });
});
</script>
