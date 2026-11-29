<?php
require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/../../classes/Master.php');
require_once(__DIR__ . '/../../classes/PrerequisiteService.php');
require_once(__DIR__ . '/../../classes/EnrollmentWorkflow.php');

if($_settings->userdata('type') != 1 && $_settings->userdata('type') != 2){
    echo '<div class="container-fluid"><div class="alert alert-danger">Access denied.</div></div>';
    exit;
}

$request_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if($request_id > 0){
    $request = $conn->query("SELECT er.*, er.student_id AS student_list_id,
                              CONCAT(st.lastname,', ',st.firstname) as student_name,
                              st.student_id, st.course, st.year, st.guardian_number,
                              u.username as portal_username,
                              CASE 
                                WHEN u.status IS NULL THEN 'Not Created'
                                WHEN u.status = 0 THEN 'Pending'
                                WHEN u.status = 1 THEN 'Active'
                                ELSE 'Unknown'
                              END as account_status,
                              CONCAT(rv.firstname,' ',rv.lastname) as reviewer_name
                              FROM `enrollment_requests` er
                              INNER JOIN `student_list` st ON er.student_id = st.id
                              LEFT JOIN `users` u ON u.student_list_id = st.id AND u.type = 5
                              LEFT JOIN `users` rv ON er.reviewed_by = rv.id
                              WHERE er.id = '{$request_id}'")->fetch_assoc();
}else{
    $request = null;
}

if(!$request){
    echo '<div class="container-fluid"><div class="alert alert-danger">Enrollment request not found.</div></div>';
    exit;
}

$viewer_role=(int)$_settings->userdata('type');
if(($request['student_type'] ?? 'regular') === 'transferee'
    && ($viewer_role !== 2 || !in_array($request['status'],array('Forwarded to Enrollment Coordinator','Pending Approval','Approved','Rejected'),true))){
    echo '<div class="container-fluid"><div class="alert alert-danger">This transferee request is not in the Enrollment Coordinator queue.</div></div>';
    exit;
}

$is_transferee = ($request['student_type'] ?? 'regular') === 'transferee';
$course_esc=$conn->real_escape_string($request['course']);
$year_esc=$conn->real_escape_string($request['year']);

if($is_transferee){
    $subjects_qry = $conn->query("SELECT sbl.*, ers.id AS request_subject_id, ers.selection_status
        FROM enrollment_request_subjects ers INNER JOIN subject_list sbl ON sbl.id=ers.subject_code
        WHERE ers.request_id='{$request_id}' AND ers.selection_stage='evaluation' AND ers.selection_status IN ('eligible','confirmed') ORDER BY sbl.code");
}elseif(in_array($request['status'],array('Pending Review','Submitted','Under Review'),true)){
    $course_esc=$conn->real_escape_string($request['course']);
    $year_esc=$conn->real_escape_string($request['year']);
    $semester_esc=$conn->real_escape_string($request['semester']);
    $subjects_qry = $conn->query("SELECT sbl.*, NULL AS request_subject_id, 'eligible' AS selection_status
        FROM subject_list sbl INNER JOIN course_list cl ON cl.id=sbl.course_id
        WHERE cl.name='{$course_esc}' AND sbl.year_level='{$year_esc}' AND sbl.semester='{$semester_esc}' AND sbl.status=1 ORDER BY sbl.code");
}else{
    $subjects_qry = $conn->query("SELECT sbl.*, ers.id AS request_subject_id, ers.selection_status
        FROM enrollment_request_subjects ers INNER JOIN subject_list sbl ON sbl.id=ers.subject_code
        WHERE ers.request_id='{$request_id}' AND ers.selection_status='confirmed' ORDER BY sbl.code");
}
$prerequisite_checker = new PrerequisiteService($conn);
$subjects = array();
$has_prerequisite_blocks = false;
$has_selectable_subjects = false;
if($subjects_qry){
    while($subject = $subjects_qry->fetch_assoc()){
        $subject['prerequisite_eligibility'] = $prerequisite_checker->check((int)$request['student_list_id'], (int)$subject['id'], array(
            'year_level' => $request['year'],
            'semester' => $request['semester'],
            'academic_year' => $request['academic_year'],
            'enrollment_request_id' => $request_id
        ));
        if(!$subject['prerequisite_eligibility']['eligible']) $has_prerequisite_blocks = true;
        if($subject['prerequisite_eligibility']['eligible']) $has_selectable_subjects = true;
        $subjects[] = $subject;
    }
}
$has_request_subjects = !empty($subjects);
?>
<div class="content py-4">
  <div class="card card-outline card-primary shadow rounded-0">
    <div class="card-header d-flex justify-content-between align-items-center">
      <h5 class="card-title">Enrollment Request Details</h5>
      <div>
        <a href="<?= base_url ?>student/evaluation_print.php?request_id=<?= $request_id ?>" target="_blank" rel="noopener" class="btn btn-sm btn-primary btn-flat"><i class="fa fa-print"></i> Print Assessment</a>
        <a href="?page=enrollment" class="btn btn-sm btn-default border btn-flat"><i class="fa fa-arrow-left"></i> Back to List</a>
      </div>
    </div>
    <div class="card-body">
      <div class="alert <?= $is_transferee ? 'alert-primary' : 'alert-info' ?> rounded-0 py-2">
        <strong><?= $is_transferee ? 'TRANSFEREE - EVALUATED' : 'REGULAR - STAFF REVIEW' ?></strong>
        <span class="ml-2"><?= htmlspecialchars($request['status']) ?></span>
      </div>
      <div class="row">
        <div class="col-md-6">
          <div class="form-group">
            <label class="control-label text-muted">Student Type</label>
            <div><strong><?= $is_transferee ? 'Transferee' : 'Regular' ?></strong></div>
          </div>
          <div class="form-group">
            <label class="control-label text-muted">Student Name</label>
            <div><strong><?= htmlspecialchars($request['student_name']) ?></strong></div>
          </div>
          <div class="form-group">
            <label class="control-label text-muted">Student Number</label>
            <div><?= htmlspecialchars((string)($request['student_id'] ?: 'Assigned on approval'), ENT_QUOTES, 'UTF-8') ?></div>
          </div>
          <div class="form-group">
            <label class="control-label text-muted">Guardian Contact Number</label>
            <div><?= htmlspecialchars((string)($request['guardian_number'] ?: 'Not recorded'), ENT_QUOTES, 'UTF-8') ?></div>
          </div>
          <div class="form-group">
            <label class="control-label text-muted">Course</label>
            <div><?= htmlspecialchars($request['course']) ?></div>
          </div>
          <div class="form-group">
            <label class="control-label text-muted">Year Level</label>
            <div><?= htmlspecialchars($request['year']) ?></div>
          </div>
        </div>
        <div class="col-md-6">
          <div class="form-group">
            <label class="control-label text-muted">Academic Year</label>
            <div><?= htmlspecialchars($request['academic_year']) ?></div>
          </div>
          <div class="form-group">
            <label class="control-label text-muted">Semester</label>
            <div><?= htmlspecialchars($request['semester']) ?></div>
          </div>
          <div class="form-group">
            <label class="control-label text-muted">Total Units</label>
            <div><strong><?= $request['total_units'] ?></strong></div>
          </div>
          <div class="form-group">
            <label class="control-label text-muted">Status</label>
            <div>
              <span class="badge badge-<?= EnrollmentWorkflow::statusColor($request['status']) ?>"><?= htmlspecialchars(EnrollmentWorkflow::studentLabel($request['student_type'] ?? 'regular',$request['status'])) ?></span>
            </div>
          </div>
        </div>
       </div>
        
        <div class="row mt-3">
          <div class="col-md-12">
            <div class="card card-outline card-warning">
              <div class="card-header">
                <h5 class="card-title"><i class="fas fa-user-lock mr-2"></i>Student Portal Account</h5>
              </div>
              <div class="card-body">
                <div class="row">
                  <div class="col-md-4">
                    <div class="form-group">
                      <label class="control-label text-muted">Username</label>
                      <div><strong><?= htmlspecialchars($request['portal_username'] ?? 'Not Created') ?></strong></div>
                    </div>
                  </div>
                  <div class="col-md-4">
                    <div class="form-group">
                      <label class="control-label text-muted">Account Status</label>
                      <div>
                        <?php if($request['account_status'] == 'Active'): ?>
                          <span class="badge badge-success">Active</span>
                        <?php elseif($request['account_status'] == 'Pending'): ?>
                          <span class="badge badge-warning">Pending (Awaiting Approval)</span>
                        <?php elseif($request['account_status'] == 'Not Created'): ?>
                          <span class="badge badge-secondary">Not Created</span>
                        <?php else: ?>
                          <span class="badge badge-secondary"><?= htmlspecialchars($request['account_status']) ?></span>
                        <?php endif; ?>
                      </div>
                    </div>
                  </div>
                  <div class="col-md-4">
                    <div class="form-group">
                      <label class="control-label text-muted">Password</label>
                      <div><em class="text-muted">****** (hidden for security)</em></div>
                    </div>
                  </div>
                </div>
                <p class="text-sm text-muted mb-0">
                  <i class="fas fa-info-circle mr-1"></i>
                  The student's password is securely hashed and cannot be viewed by personnel.
                  The account is created by the student during enrollment and becomes active upon approval.
                </p>
              </div>
            </div>
          </div>
        </div>
        
        <div class="row mt-3">
          <div class="col-md-12">
            <div class="card card-outline card-info">
              <div class="card-header">
                <h5 class="card-title">Subjects</h5>
              </div>
              <div class="card-body">
				<div class="alert alert-light border text-sm py-2" role="note"><strong>Legend:</strong> gray rows marked <span class="badge badge-danger">Blocked</span> have unmet prerequisites. They remain visible for review, but cannot be selected until the displayed requirement is satisfied.</div>
                <div class="table-responsive">
                  <table class="table table-hover table-striped">
                    <thead>
                      <tr class="bg-gradient-dark text-light">
                        <th class="text-center" style="width:70px">Select</th>
                        <th>Code</th>
                        <th>Title</th>
                        <th>Units</th>
                       <th>Prerequisite</th>
                       <th>Eligibility</th>
                     </tr>
                   </thead>
                   <tbody>
                     <?php foreach($subjects as $subj):
                       $eligibility = $subj['prerequisite_eligibility'];
                     ?>
                     <tr class="<?= !$eligibility['eligible'] ? 'table-secondary text-muted' : '' ?>">
                       <td class="text-center">
                         <?php if((!$is_transferee && in_array($request['status'],array('Pending Review','Submitted','Under Review'),true)) || ($is_transferee && in_array($request['status'],array('Forwarded to Enrollment Coordinator','Pending Approval'),true))): ?>
                           <input type="checkbox" class="subject-approval-checkbox" form="review-action-form"
                             name="subject_ids[]" value="<?= (int)$subj['id'] ?>"
                             <?= $eligibility['eligible'] ? 'checked' : 'disabled' ?>
                             aria-label="Select <?= htmlspecialchars($subj['code']) ?> for approval">
                         <?php elseif($request['status']==='Approved' && ($subj['selection_status'] ?? '')==='confirmed'): ?>
                           <i class="fa fa-check text-success" aria-label="Included"></i>
                         <?php else: ?><span class="text-muted">&mdash;</span>
                         <?php endif; ?>
                       </td>
                       <td><?= htmlspecialchars($subj['code']) ?></td>
                       <td><?= htmlspecialchars($subj['title']) ?></td>
                       <td><?= $subj['unit'] ?></td>
                       <td><?= trim((string)$subj['prerequisite']) !== '' ? htmlspecialchars($subj['prerequisite']) : 'None' ?></td>
                       <td>
                         <?php if($eligibility['eligible']): ?>
                           <span class="badge badge-success"><?php
                             echo $eligibility['status'] === 'not_required' ? 'No prerequisite'
                               : ($eligibility['status'] === 'incoming_entry' ? 'Incoming entry subject' : 'Satisfied');
                           ?></span>
                         <?php else: ?>
                           <span class="badge badge-danger">Blocked</span>
                           <small class="d-block mt-1"><?= htmlspecialchars($eligibility['message']) ?></small>
                         <?php endif; ?>
                       </td>
                     </tr>
                     <?php endforeach; ?>
                   </tbody>
                 </table>
               </div>
            </div>
          </div>
        </div>
      </div>
      
      <?php if((!$is_transferee && in_array($request['status'],array('Pending Review','Submitted','Under Review'),true)) || ($is_transferee && $_settings->userdata('type') == 2 && in_array($request['status'],array('Forwarded to Enrollment Coordinator','Pending Approval'),true))): ?>
      <div class="row mt-3">
        <div class="col-md-12">
          <div class="card card-outline card-warning">
            <div class="card-header">
              <h5 class="card-title">Review Action</h5>
            </div>
            <div class="card-body">
              <form id="review-action-form">
                <input type="hidden" name="request_id" id="request-id" value="<?= $request_id ?>">
                <div class="form-group">
                  <label for="remarks" class="control-label">Remarks</label>
                  <textarea name="remarks" id="remarks" rows="3" class="form-control" placeholder="Enter remarks for this decision..."></textarea>
                </div>
                <?php if($has_prerequisite_blocks): ?>
                  <p class="text-muted text-sm mb-0 mt-2">Blocked subjects cannot be selected and will not be included in the approved request.</p>
                <?php endif; ?>
                <div class="btn-group">
                  <?php if(!$is_transferee && in_array($request['status'],array('Pending Review','Submitted'),true)): ?>
                  <button type="button" id="set-under-review-btn" class="btn btn-info btn-flat"><i class="fa fa-eye"></i> Set Under Review</button>
                  <?php endif; ?>
                  <button type="button" id="approve-btn" class="btn btn-success btn-flat" <?= $has_request_subjects && !$has_selectable_subjects ? 'disabled title="No eligible subjects are available for approval."' : '' ?>><i class="fa fa-check"></i> Approve</button>
                  <button type="button" id="reject-btn" class="btn btn-danger btn-flat"><i class="fa fa-times"></i> Reject</button>
                  <?php if($is_transferee): ?><button type="button" id="return-btn" class="btn btn-secondary btn-flat"><i class="fa fa-undo"></i> Return to Evaluator</button><?php endif; ?>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>
      <?php else: ?>
      <div class="row mt-3">
        <div class="col-md-12">
          <div class="card card-outline card-default">
            <div class="card-body">
              <div class="form-group">
                <label class="control-label text-muted">Remarks</label>
                <div><?= nl2br(htmlspecialchars($request['remarks'] ?? 'No remarks')) ?></div>
              </div>
              <?php if($request['reviewer_name']): ?>
              <div class="form-group">
                <label class="control-label text-muted">Reviewed By</label>
                <div><?= htmlspecialchars($request['reviewer_name']) ?> on <?= date("M d, Y h:i A", strtotime($request['date_reviewed'])) ?></div>
              </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
$(function(){
    var requestId = $('#request-id').val();
    var status = '<?= $request['status'] ?>';
    
    $('#approve-btn').click(function(){
        var remarks = $('#remarks').val();
        var formData = $('#review-action-form').serializeArray();
        if($('.subject-approval-checkbox').length && !$('.subject-approval-checkbox:checked').length){
            alert_toast('Select at least one eligible subject to approve.', 'error');
            return;
                }
        var $btn = $(this);
        $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Processing...');
        start_loader();
        $.ajax({
            url: _base_url_ + 'classes/Ajax.php?f=approve_enrollment',
            method: 'POST',
            data: formData,
            dataType: 'json',
            success: function(resp){
                if(resp.status == 'success'){
                    alert_toast(resp.msg, 'success');
                    window.location.href = '?page=enrollment';
                }else{
                    $btn.prop('disabled', false).html('<i class="fa fa-check"></i> Approve');
                    alert_toast(resp.msg || 'An error occurred.', 'error');
                    end_loader();
                }
            },
            error: function(err){
                $btn.prop('disabled', false).html('<i class="fa fa-check"></i> Approve');
                console.log(err);
                alert_toast('An error occurred.', 'error');
                end_loader();
            }
        });
    });
    
    $('#reject-btn').click(function(){
        var remarks = $('#remarks').val();
        if(!remarks.trim()){
            alert_toast('Please enter remarks for rejection.', 'error');
            return;
        }

        start_loader();
        $.ajax({
            url: _base_url_ + 'classes/Ajax.php?f=reject_enrollment',
            method: 'POST',
            data: {request_id: requestId, remarks: remarks},
            dataType: 'json',
            success: function(resp){
                if(resp.status == 'success'){
                    alert_toast(resp.msg, 'success');
                    window.location.href = '?page=enrollment';
                }else{
                    alert_toast(resp.msg || 'An error occurred.', 'error');
                    end_loader();
                }
            },
            error: function(err){
                console.log(err);
                alert_toast('An error occurred.', 'error');
                end_loader();
            }
        });
    });

    $('#return-btn').click(function(){
        var remarks=$('#remarks').val();
        if(!remarks.trim()){ alert_toast('A return reason is required.','error'); return; }
        start_loader();
        $.post(_base_url_+'classes/Ajax.php?f=return_to_evaluator',{request_id:requestId,remarks:remarks},function(resp){
            if(resp.status==='success'){ alert_toast(resp.msg,'success'); location.href='?page=enrollment'; }
            else { alert_toast(resp.msg||'Unable to return request.','error'); end_loader(); }
        },'json').fail(function(){alert_toast('Unable to return request.','error');end_loader();});
    });
    
    <?php if(!$is_transferee && in_array($request['status'],array('Pending Review','Submitted'),true)): ?>
    $('#set-under-review-btn').click(function(){
        start_loader();
        $.ajax({
            url: _base_url_ + 'classes/Ajax.php?f=set_under_review',
            method: 'POST',
            data: {request_id: requestId},
            dataType: 'json',
            success: function(resp){
                if(resp.status == 'success'){
                    alert_toast(resp.msg, 'success');
                    window.location.href = '?page=enrollment/review&id=' + requestId;
                }else{
                    alert_toast(resp.msg || 'An error occurred.', 'error');
                    end_loader();
                }
            },
            error: function(err){
                console.log(err);
                alert_toast('An error occurred.', 'error');
                end_loader();
            }
        });
    });
    <?php endif; ?>
});
</script>
