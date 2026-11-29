<?php
require_once(__DIR__.'/../../config.php');
if(!in_array((int)$_settings->userdata('type'),array(1,2),true)){echo '<div class="alert alert-danger">Access denied.</div>';return;}
$id=(int)($_GET['id']??0);$row=null;
if($id){$q=$conn->query("SELECT sr.*,rt.name requirement_name,CONCAT(s.lastname,', ',s.firstname) student_name FROM student_requirements sr JOIN requirement_types rt ON rt.id=sr.requirement_type_id JOIN student_list s ON s.id=sr.student_id WHERE sr.id='{$id}' AND sr.archived=0");$row=$q?$q->fetch_assoc():null;}
$students=$conn->query("SELECT id,student_id,firstname,lastname FROM student_list WHERE delete_flag=0 ORDER BY lastname,firstname");
$types=$conn->query("SELECT id,name FROM requirement_types WHERE delete_flag=0 AND status=1 ORDER BY name");
?>
<div class="container-fluid">
<?php if(!$row): ?>
<form id="requirement-upload-form" enctype="multipart/form-data">
 <div class="form-group"><label for="req_student">Student</label><select id="req_student" name="student_id" class="form-control select2" required><option value="">Select student</option><?php while($s=$students->fetch_assoc()):?><option value="<?=(int)$s['id']?>"><?=htmlspecialchars($s['lastname'].', '.$s['firstname'].' — '.($s['student_id']?:'No ID'))?></option><?php endwhile;?></select></div>
 <div class="form-group"><label for="req_type">Requirement</label><select id="req_type" name="requirement_type_id" class="form-control" required><option value="">Select requirement</option><?php while($t=$types->fetch_assoc()):?><option value="<?=(int)$t['id']?>"><?=htmlspecialchars($t['name'])?></option><?php endwhile;?></select></div>
 <div class="form-group"><label for="req_file">Document <small class="text-muted">(maximum 15 MB)</small></label><input id="req_file" type="file" name="file" class="form-control" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.gif,.zip,.rar,.txt,.rtf,.ppt,.pptx" required></div>
</form>
<?php else: ?>
<form id="requirement-review-form"><input type="hidden" name="id" value="<?=$id?>">
 <div class="alert alert-light border"><strong><?=htmlspecialchars($row['student_name'])?></strong><br><?=htmlspecialchars($row['requirement_name'])?><?php if($row['file_path']):?><br><a target="_blank" href="<?=base_url?>admin/requirements/download.php?id=<?=$id?>"><i class="fa fa-download"></i> <?=htmlspecialchars($row['original_filename'])?></a><?php endif;?></div>
 <div class="form-group"><label for="req_status">Status</label><select id="req_status" name="status" class="form-control"><?php foreach(array('Not Submitted','Submitted','Under Review','Verified','Rejected','Needs Resubmission','Not Applicable') as $v):?><option <?=$row['status']===$v?'selected':''?>><?=$v?></option><?php endforeach;?></select></div>
 <div class="form-group"><label for="req_remarks">Remarks</label><textarea id="req_remarks" name="remarks" class="form-control" rows="4"><?=htmlspecialchars($row['remarks']?:'')?></textarea></div>
</form>
<?php endif; ?>
</div>
<script>
$(function(){
 $('.select2').select2({dropdownParent:$('#uni_modal')});
 $('#requirement-upload-form').submit(function(e){e.preventDefault();start_loader();$.ajax({url:_base_url_+'classes/Master.php?f=upload_student_requirement',method:'POST',data:new FormData(this),contentType:false,processData:false,dataType:'json'}).done(function(r){if(r.status==='success')location.reload();else{alert_toast(r.msg||'Upload failed.','error');end_loader();}}).fail(function(){alert_toast('Upload failed.','error');end_loader();});});
 $('#requirement-review-form').submit(function(e){e.preventDefault();start_loader();$.post(_base_url_+'classes/Master.php?f=update_student_requirement_status',$(this).serialize(),function(r){if(r.status==='success')location.reload();else{alert_toast(r.msg||'Update failed.','error');end_loader();}},'json').fail(function(){alert_toast('Update failed.','error');end_loader();});});
});
</script>
