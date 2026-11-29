<?php
require_once(__DIR__.'/../../config.php');
if(!in_array((int)$_settings->userdata('type'),array(1,2),true)){echo '<div class="alert alert-danger">Access denied.</div>';return;}
$id=(int)($_GET['id']??0);$r=array('name'=>'','description'=>'','applicable_student_type'=>'All Students','is_required'=>1,'academic_year_id'=>'','semester'=>'','deadline'=>'','status'=>1);
if($id){$q=$conn->query("SELECT * FROM requirement_types WHERE id='{$id}' AND delete_flag=0");if($q&&$q->num_rows)$r=$q->fetch_assoc();}
$deadline_notice=false;if($id){$aq=$conn->query("SELECT id FROM announcements WHERE source_type='requirement_deadline' AND source_id='{$id}' AND archived=0 LIMIT 1");$deadline_notice=$aq&&$aq->num_rows>0;}
?>
<div class="container-fluid"><form id="requirement-type-form"><input type="hidden" name="id" value="<?=$id?>">
 <div class="form-group"><label for="rt_name">Requirement Name</label><input id="rt_name" name="name" class="form-control" maxlength="255" value="<?=htmlspecialchars($r['name'])?>" required></div>
 <div class="form-group"><label for="rt_description">Description</label><textarea id="rt_description" name="description" class="form-control" rows="3"><?=htmlspecialchars($r['description'])?></textarea></div>
 <div class="row">
  <div class="col-md-6 form-group"><label for="rt_applicable">Applicable Student Type</label><select id="rt_applicable" name="applicable_student_type" class="form-control"><?php foreach(array('All Students','New Students','Regular Students','Transferees','Returning Students') as $v):?><option <?=$r['applicable_student_type']===$v?'selected':''?>><?=$v?></option><?php endforeach;?></select></div>
  <div class="col-md-6 form-group"><label for="rt_required">Required / Optional</label><select id="rt_required" name="is_required" class="form-control"><option value="1" <?=$r['is_required']?'selected':''?>>Required</option><option value="0" <?=!$r['is_required']?'selected':''?>>Optional</option></select></div>
  <div class="col-md-6 form-group"><label for="rt_ay">Academic Year <small class="text-muted">(optional)</small></label><input id="rt_ay" name="academic_year_id" class="form-control" value="<?=htmlspecialchars($r['academic_year_id'])?>"></div>
  <div class="col-md-6 form-group"><label for="rt_semester">Semester <small class="text-muted">(optional)</small></label><select id="rt_semester" name="semester" class="form-control"><option value="">All Semesters</option><?php foreach(array('First Semester','Second Semester','Summer') as $v):?><option <?=$r['semester']===$v?'selected':''?>><?=$v?></option><?php endforeach;?></select></div>
  <div class="col-md-6 form-group"><label for="rt_deadline">Submission Deadline <small class="text-muted">(optional)</small></label><input id="rt_deadline" type="date" name="deadline" class="form-control" value="<?=htmlspecialchars($r['deadline'])?>"></div>
  <div class="col-md-6 form-group"><label for="rt_status">Status</label><select id="rt_status" name="status" class="form-control"><option value="1" <?=$r['status']?'selected':''?>>Active</option><option value="0" <?=!$r['status']?'selected':''?>>Inactive</option></select></div>
  <?php if((int)$_settings->userdata('type')===1):?><div class="col-12 form-group"><div class="custom-control custom-checkbox"><input type="checkbox" class="custom-control-input" id="publish_deadline_announcement" name="publish_deadline_announcement" value="1" <?=$deadline_notice?'checked':''?>><label class="custom-control-label" for="publish_deadline_announcement">Publish/update a Student announcement for this requirement deadline</label></div></div><?php endif;?>
 </div>
</form></div>
<script>$('#requirement-type-form').submit(function(e){e.preventDefault();start_loader();$.post(_base_url_+'classes/Master.php?f=save_requirement_type',$(this).serialize(),function(r){if(r.status==='success')location.reload();else{alert_toast(r.msg||'Unable to save requirement type.','error');end_loader();}},'json').fail(function(){alert_toast('Unable to save requirement type.','error');end_loader();});});</script>
