<?php
require_once(__DIR__.'/../../config.php');
if ((int)$_settings->userdata('type')!==3 || (int)$_settings->userdata('login_type')!==3) { http_response_code(403);exit('Access denied.'); }
$studentId=(int)($_GET['student_id'] ?? 0);
$student=$conn->query("SELECT id,firstname,lastname,student_type,course FROM student_list WHERE id={$studentId} AND delete_flag=0")->fetch_assoc();
if (!$student || $student['student_type']!=='transferee') { http_response_code(403);exit('Only transferee evaluation grades may be edited.'); }
$stmt=$conn->prepare('SELECT s.id,s.code,s.title,s.unit FROM subject_list s JOIN course_list c ON c.id=s.course_id WHERE c.name=? ORDER BY s.year_level,s.code,s.id');
$stmt->bind_param('s',$student['course']);$stmt->execute();$subjects=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$records=$conn->query("SELECT cu.*,s.code,s.title,s.unit FROM credited_units cu LEFT JOIN subject_list s ON s.id=cu.subject_id WHERE cu.student_id={$studentId} ORDER BY cu.id");
$e=function($value){return htmlspecialchars((string)($value ?? ''),ENT_QUOTES,'UTF-8');};
if(empty($_SESSION['transferee_grade_token']))$_SESSION['transferee_grade_token']=bin2hex(random_bytes(32));
?>
<div class="container-fluid">
 <p><strong><?= $e($student['lastname'].', '.$student['firstname']) ?></strong></p>
 <p class="text-muted small">Previous-school grades only. Institutional grades remain read-only. A passing grade satisfies prerequisites only after you mark it Credited.</p>
 <div class="table-responsive"><table class="table table-bordered table-sm"><thead><tr><th>Equivalent Subject</th><th>Units</th><th>Previous School Grade</th><th>Credit Status</th><th>Action</th></tr></thead><tbody>
 <?php while($record=$records->fetch_assoc()): ?><tr><td><?= $e($record['code'].' — '.$record['title']) ?></td><td><?= $e($record['unit']) ?></td><td><?= $e($record['final_grade']) ?></td><td><?= $e($record['credit_status']) ?></td><td><button type="button" class="btn btn-sm btn-default border transfer-edit" data-id="<?= (int)$record['id'] ?>" data-subject="<?= (int)$record['subject_id'] ?>" data-grade="<?= $e($record['final_grade']) ?>" data-status="<?= $e($record['credit_status']) ?>">Edit</button></td></tr><?php endwhile; ?>
 </tbody></table></div>
 <form id="transferee-grade-form">
  <input type="hidden" name="id" value="0"><input type="hidden" name="student_id" value="<?= $studentId ?>"><input type="hidden" name="token" value="<?= $e($_SESSION['transferee_grade_token']) ?>">
  <div class="form-group"><label for="transfer-subject">Equivalent ERMIS Subject</label><select id="transfer-subject" name="subject_id" class="form-control" required><option value="">Select subject</option><?php foreach($subjects as $subject): ?><option value="<?= (int)$subject['id'] ?>"><?= $e($subject['code'].' — '.$subject['title'].' ('.$subject['unit'].' units)') ?></option><?php endforeach; ?></select></div>
  <div class="form-group"><label for="transfer-grade">Previous School Grade (50–100)</label><input id="transfer-grade" name="final_grade" class="form-control" type="number" min="50" max="100" step="0.01" required></div>
  <div class="form-group"><label for="transfer-status">Evaluation / Credit Status</label><select id="transfer-status" name="credit_status" class="form-control"><option>Pending</option><option>Credited</option><option>Not Credited</option></select></div>
  <button type="button" class="btn btn-sm btn-default border" id="transfer-new">Add another transferred subject</button>
 </form>
</div>
<script>
$(function(){
 const form=$('#transferee-grade-form');
 $('.transfer-edit').on('click',function(){form.find('[name=id]').val($(this).attr('data-id'));$('#transfer-subject').val($(this).attr('data-subject'));$('#transfer-grade').val($(this).attr('data-grade'));$('#transfer-status').val($(this).attr('data-status'));});
 $('#transfer-new').on('click',function(){form[0].reset();form.find('[name=id]').val(0);});
 form.on('submit',function(event){event.preventDefault();start_loader();$.post(_base_url_+'classes/Master.php?f=save_transferee_grade',form.serialize(),function(response){if(response.status==='success')location.reload();else{alert_toast(response.msg||'Unable to save grade.','error');end_loader();}},'json').fail(function(){alert_toast('Unable to save grade.','error');end_loader();});});
});
</script>
