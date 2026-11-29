<?php
require_once(__DIR__.'/../../config.php');
$role = (int)$_settings->userdata('type');
if(!in_array($role, array(1,2), true)){
    echo '<div class="content py-4"><div class="alert alert-danger rounded-0">Only the Registrar and Enrollment Coordinator may manage requirements.</div></div>';
    return;
}
$tab = $_GET['tab'] ?? 'types';
$allowed_tabs = array('types','all','pending','submitted','verified','incomplete','rejected','transferee');
if(!in_array($tab,$allowed_tabs,true)) $tab='types';
$student_filter=(int)($_GET['student_id']??0);
$students=$conn->query("SELECT id,student_id,firstname,lastname,student_type FROM student_list WHERE delete_flag=0 ORDER BY lastname,firstname");
$types=$conn->query("SELECT * FROM requirement_types WHERE delete_flag=0 ORDER BY status DESC,name");
$where=array('sr.archived=0');
if($student_filter>0)$where[]="sr.student_id='{$student_filter}'";
if($tab==='pending')$where[]="sr.status IN ('Not Submitted','Under Review')";
elseif($tab==='submitted')$where[]="sr.status='Submitted'";
elseif($tab==='verified')$where[]="sr.status='Verified'";
elseif($tab==='incomplete')$where[]="sr.status IN ('Not Submitted','Needs Resubmission')";
elseif($tab==='rejected')$where[]="sr.status IN ('Rejected','Needs Resubmission')";
elseif($tab==='transferee')$where[]="s.student_type='transferee'";
$submission_sql="SELECT sr.*,rt.name requirement_name,rt.is_required,CONCAT(s.lastname,', ',s.firstname) student_name,s.student_id student_number,s.student_type,CONCAT(v.firstname,' ',v.lastname) verifier_name FROM student_requirements sr INNER JOIN requirement_types rt ON rt.id=sr.requirement_type_id INNER JOIN student_list s ON s.id=sr.student_id LEFT JOIN users v ON v.id=sr.verified_by WHERE ".implode(' AND ',$where)." ORDER BY COALESCE(sr.submitted_at,sr.date_created) DESC";
$submissions=$tab==='types'?null:$conn->query($submission_sql);
$status_badges=array('Verified'=>'success','Submitted'=>'primary','Under Review'=>'warning','Rejected'=>'danger','Needs Resubmission'=>'danger','Not Applicable'=>'secondary','Not Submitted'=>'light');
$labels=array('types'=>'Requirement Types','all'=>'Student Requirements','pending'=>'Pending','submitted'=>'Submitted','verified'=>'Verified','incomplete'=>'Incomplete','rejected'=>'Rejected / Needs Resubmission','transferee'=>'Transferee Requirements');
?>
<div class="content py-4">
 <div class="d-flex flex-wrap justify-content-between align-items-center mb-3"><div><h4 class="mb-1"><i class="fas fa-folder-open text-primary"></i> Requirements</h4><p class="text-muted mb-0">Enrollment document checklists, submissions, and verification.</p></div>
 <div><button class="btn btn-primary btn-sm" id="new_type"><i class="fa fa-plus"></i> Requirement Type</button> <button class="btn btn-success btn-sm" id="upload_requirement"><i class="fa fa-upload"></i> Upload Document</button></div></div>
 <div class="card card-outline card-primary shadow-sm"><div class="card-header p-0 border-bottom-0"><ul class="nav nav-tabs flex-wrap">
 <?php foreach($labels as $key=>$label):?><li class="nav-item"><a class="nav-link <?=$tab===$key?'active':''?>" href="?page=requirements&tab=<?=urlencode($key)?>"><?=htmlspecialchars($label)?></a></li><?php endforeach;?>
 </ul></div><div class="card-body">
 <?php if($tab==='types'):?>
 <div class="table-responsive"><table class="table table-striped table-hover"><thead><tr><th>Name</th><th>Applicable To</th><th>Required</th><th>AY / Semester</th><th>Deadline</th><th>Status</th><th>Action</th></tr></thead><tbody>
 <?php if($types&&$types->num_rows):while($r=$types->fetch_assoc()):?><tr><td><strong><?=htmlspecialchars($r['name'])?></strong><div class="small text-muted"><?=htmlspecialchars($r['description']?:'')?></div></td><td><?=htmlspecialchars($r['applicable_student_type'])?></td><td><?=$r['is_required']?'<span class="badge badge-danger">Required</span>':'<span class="badge badge-secondary">Optional</span>'?></td><td><?=htmlspecialchars(trim(($r['academic_year_id']?:'All AY').' / '.($r['semester']?:'All Semesters'),' /'))?></td><td><?=$r['deadline']?date('M d, Y',strtotime($r['deadline'])):'—'?></td><td><?=$r['status']?'<span class="badge badge-success">Active</span>':'<span class="badge badge-secondary">Inactive</span>'?></td><td><button class="btn btn-sm btn-default border edit_type" data-id="<?=(int)$r['id']?>"><i class="fa fa-edit"></i></button> <button class="btn btn-sm btn-danger delete_type" data-id="<?=(int)$r['id']?>" data-name="<?=htmlspecialchars($r['name'])?>"><i class="fa fa-trash"></i></button></td></tr><?php endwhile;else:?><tr><td colspan="7" class="text-center text-muted py-4">No requirement types configured.</td></tr><?php endif;?></tbody></table></div>
 <?php else:?>
 <form method="get" class="form-inline mb-3"><input type="hidden" name="page" value="requirements"><input type="hidden" name="tab" value="<?=htmlspecialchars($tab)?>"><label class="mr-2" for="student_id">Student</label><select class="form-control form-control-sm mr-2" id="student_id" name="student_id"><option value="">All students</option><?php if($students)while($s=$students->fetch_assoc()):?><option value="<?=(int)$s['id']?>" <?=$student_filter===(int)$s['id']?'selected':''?>><?=htmlspecialchars($s['lastname'].', '.$s['firstname'].' — '.($s['student_id']?:'No ID'))?></option><?php endwhile;?></select><button class="btn btn-sm btn-primary">Filter</button></form>
 <div class="table-responsive"><table class="table table-striped table-hover"><thead><tr><th>Student</th><th>Requirement</th><th>Status</th><th>File</th><th>Submitted</th><th>Verification</th><th>Remarks</th><th>Action</th></tr></thead><tbody>
 <?php if($submissions&&$submissions->num_rows):while($r=$submissions->fetch_assoc()):$badge=$status_badges[$r['status']]??'secondary';?><tr><td><strong><?=htmlspecialchars($r['student_name'])?></strong><div class="small text-muted"><?=htmlspecialchars($r['student_number']?:'No Student ID')?> · <?=htmlspecialchars(ucfirst($r['student_type']))?></div></td><td><?=htmlspecialchars($r['requirement_name'])?> <?=$r['is_required']?'<span class="badge badge-danger">Required</span>':''?></td><td><span class="badge badge-<?=$badge?>"><?=htmlspecialchars($r['status'])?></span></td><td><?php if($r['file_path']):?><a href="<?=base_url?>admin/requirements/download.php?id=<?=(int)$r['id']?>"><i class="fa fa-download"></i> <?=htmlspecialchars($r['original_filename'])?></a><?php else:?>—<?php endif;?></td><td><?=$r['submitted_at']?date('M d, Y h:i A',strtotime($r['submitted_at'])):'—'?></td><td><?=htmlspecialchars($r['verifier_name']?:'—')?><?php if($r['verified_at']):?><div class="small text-muted"><?=date('M d, Y h:i A',strtotime($r['verified_at']))?></div><?php endif;?></td><td><?=nl2br(htmlspecialchars($r['remarks']?:'—'))?></td><td><button class="btn btn-sm btn-primary manage_submission" data-id="<?=(int)$r['id']?>"><i class="fa fa-check"></i> Review</button> <button class="btn btn-sm btn-danger archive_submission" data-id="<?=(int)$r['id']?>" data-name="<?=htmlspecialchars($r['requirement_name'].' — '.$r['student_name'])?>"><i class="fa fa-archive"></i></button></td></tr><?php endwhile;else:?><tr><td colspan="8" class="text-center text-muted py-4">No requirement records match this view.</td></tr><?php endif;?></tbody></table></div>
 <?php endif;?></div></div>
</div>
<script>
$(function(){
 $('.edit_type').attr({'aria-label':'Edit requirement type','title':'Edit requirement type'});
 $('.delete_type').attr({'aria-label':'Delete or archive requirement type','title':'Delete or archive requirement type'});
 $('.archive_submission').attr({'aria-label':'Archive requirement submission','title':'Archive requirement submission'});
 $('#new_type').click(function(){uni_modal('New Requirement Type','requirements/manage_type.php','large')});
 $('.edit_type').click(function(){uni_modal('Edit Requirement Type','requirements/manage_type.php?id='+$(this).data('id'),'large')});
 $('#upload_requirement').click(function(){uni_modal('Upload Student Requirement','requirements/manage_submission.php','large')});
 $('.manage_submission').click(function(){uni_modal('Review Student Requirement','requirements/manage_submission.php?id='+$(this).data('id'),'large')});
 $('.delete_type').click(function(){_conf("Are you sure you want to delete or archive the requirement type '"+$(this).data('name')+"'?",'delete_type',[$(this).data('id')])});
 $('.archive_submission').click(function(){_conf("Are you sure you want to archive '"+$(this).data('name')+"'? The official record and file will be retained.",'archive_submission',[$(this).data('id')])});
});
function reqPost(action,data){start_loader();$.post(_base_url_+'classes/Master.php?f='+action,data,function(resp){if(resp.status==='success')location.reload();else{alert_toast(resp.msg||'The request could not be completed.','error');end_loader();}},'json').fail(function(){alert_toast('The request could not be completed.','error');end_loader();});}
function delete_type(id){reqPost('delete_requirement_type',{id:id})} function archive_submission(id){reqPost('delete_student_requirement',{id:id})}
</script>
