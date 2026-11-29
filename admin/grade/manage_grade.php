<?php
require_once __DIR__.'/../../classes/FacultySubjectStudents.php';
$userId=(int)$_settings->userdata('id');
$realId=(int)($_GET['id']??0);
$assignmentService=new FacultySubjectStudents($conn);
$assignment=$assignmentService->assignment($realId,$userId);
if((int)$_settings->userdata('type')!==4 || !$assignment){http_response_code(403);echo 'Access denied.';return;}
// Get current academic info
$acad_info = $conn->query("SELECT * FROM acad_info ORDER BY id DESC LIMIT 1")->fetch_assoc();
$current_ay = $acad_info['school_year'] ?? '';
$current_sem = $acad_info['semester'] ?? '';

// Evaluate grading status (automatic deadline-based transitions)
require_once(__DIR__ . '/../../classes/Master.php');
$Master = new Master();
$grading_state = $Master->evaluateGradingStatus();
$grading_period = $grading_state['grading_period'];
$deadline_info = $grading_state['deadline_info'];
$deadline_status = $grading_state['deadline_status'];

$submission_allowed = $grading_state['submission_allowed'];

$strictFinalGradeDisplay = static function(array $row): string {
    foreach(array('prelim_grade', 'midterm_grade', 'initial_grade') as $field){
        $value = $row[$field] ?? null;
        if($value === null || trim((string)$value) === '' || !is_numeric($value) || !(((float)$value >= 50 && (float)$value <= 100) || ((float)$value >= 1 && (float)$value <= 5))) return '';
    }
    return number_format(((float)$row['prelim_grade'] + (float)$row['midterm_grade'] + (float)$row['initial_grade']) / 3, 2, '.', '');
};
?>

<style>
	img#cimg{
		height: 17vh;
		width: 25vw;
		object-fit: scale-down;

	}
</style>


<div class="container-fluid">
    <form action="" id="subject-form">
        <input type="hidden" name="id" value="<?php echo isset($realId) ? $realId : '' ?>">
        <input type="hidden" name="user_id" value="<?= isset($userId) ? $userId : "" ?>">
<div class="card card-outline card-primary rounded-0 shadow">
	<div class="card-header">
        <?php 
?>
<h3 class="card-title">Grades: <?= htmlspecialchars($assignment['code'].' - '.$assignment['title']) ?></h3>
		<div class="card-tools">
			<a href="./?page=grade" class="btn btn-default border btn-sm btn-flat"><i class="fa fa-angle-left"></i> Back to Grades</a>
<!--			<a href="javascript:void(0)" id="create_new" class="btn btn-flat btn-sm btn-primary"><span class="fas fa-plus"></span>  Add Subject</a>-->
		</div>
    </div>
    <?php if($_settings->userdata('type') == 4): ?>
    <div class="card-body border-0 pt-0">
        <div class="alert alert-<?php echo $submission_allowed ? 'success' : 'warning' ?>" id="deadline-status-banner" data-ay="<?= $current_ay ?>" data-sem="<?= $current_sem ?>" data-period="<?= $grading_period ?>">
            <?php if($deadline_status == 'NotAvailable'): ?>
                <i class="fas fa-exclamation-circle"></i> <b>Grade submission is not yet available. The Registrar has not set the submission deadline for this grading period.</b>
            <?php elseif($deadline_status == 'Upcoming'): ?>
                <i class="fas fa-info-circle"></i> <b>Grade submission has not yet started.</b>
            <?php elseif($deadline_status == 'Open'): ?>
                <i class="fas fa-check-circle"></i> <b>Grade submission is open.</b>
                <?php if($deadline_info): ?>
                    Deadline: <?php echo date('F j, Y - g:i A', strtotime($deadline_info['deadline'])) ?>
                    <span id="countdown-timer" data-deadline="<?php echo $deadline_info['deadline'] ?>" data-deadline-ts="<?php echo strtotime($deadline_info['deadline']) ?>" data-server-now-ts="<?= time() ?>"></span>
                <?php endif; ?>
            <?php else: ?>
                <i class="fas fa-exclamation-circle"></i> <b>The submission deadline has passed. Grade submission is now closed.</b>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
	<div class="card-body">
		<div class="container-fluid">
					<?php 
						$i = 1;
						// Open the selected Faculty subject assignment.
						$subjectqry=$conn->query("SELECT fs.subject_id pass_id,fs.id fs_id,CONCAT(s.code,' - ',s.title) subject_fname FROM faculty_subject fs JOIN subject_list s ON s.id=fs.subject_id WHERE fs.id={$realId} AND fs.faculty_id={$userId}");
						while($subjectrow = $subjectqry->fetch_assoc()):
					?>
		<h3 class="card-title"><b>
		<?php echo $subjectrow['subject_fname'] ?> :</b></h3><br><br>
        <?php $subjectId = $subjectrow['pass_id'] ?>
        <?php foreach($grading_state['periods'] as $submit_period=>$period_state): if($period_state['submission_allowed']): ?>
        <div class="no-print mb-2">
            <button type="button" class="btn btn-flat btn-success btn-sm border submit_for_verification" data-id="<?php echo $subjectrow['fs_id'] ?>" data-period="<?= $submit_period ?>"><i class="fa fa-check"></i> Submit <?php echo htmlspecialchars((string)$submit_period) ?> for Verification</button>
        </div>
        <?php endif; endforeach; ?>
        <div class="container-fluid">
			<table class="table table-bordered table-hover table-striped">
				<colgroup>
					<col width="20%">
					<col width="80%">
					<col width="5%">
					<col width="5%">
					<col width="5%">
					<col width="5%">
					<col width="5%">
					<col width="5%">
				</colgroup>
				<thead>
					<tr class="bg-gradient-dark text-light">
						<th>Student Number</th>
						<th>Name</th>
                        <th>Prelim</th>
                        <th>Mid Term</th>
                        <th>Final</th>
                        <th>Final Grade</th>
                        <th>Remarks</th>
                        <th>Status</th>
						<th>Action</th>
					</tr>
				</thead>
				<tbody>
					<?php 
						$i = 1;
						// Students are derived dynamically from the enrollment ledger (subject_for_report)
						// for the selected Faculty and subject. Existing grades are LEFT JOINed
						// so newly enrolled students appear even before a grade is encoded, while any already
						// recorded grade is still displayed. Faculty authorization is enforced via faculty_subject.
						$studentqry = $conn->query("SELECT student_list.id as student_key, sfr.subject_code, 
													subjects_history.id as read_id,
													CONCAT(student_list.lastname,', ',student_list.firstname) as student_fname,
													student_list.student_id as student_id,
													subjects_history.prelim_grade, subjects_history.midterm_grade, subjects_history.initial_grade, subjects_history.final_grade_1,
												subjects_history.remarks as shremarks, subjects_history.verification_status,
												subjects_history.prelim_verification_status, subjects_history.midterm_verification_status, subjects_history.finals_verification_status,
												subjects_history.final_approval_status
													FROM subject_for_report sfr
													LEFT JOIN student_list ON sfr.student_id = student_list.id
													LEFT JOIN subject_list ON sfr.subject_code = subject_list.id
													JOIN faculty_student_subject faculty_subject ON faculty_subject.student_id=sfr.student_id AND faculty_subject.subject_id=sfr.subject_code AND faculty_subject.academic_year=sfr.academic_year AND faculty_subject.semester=sfr.semester
											LEFT JOIN subjects_history ON subjects_history.student_id = student_list.id AND subjects_history.subject_code = sfr.subject_code AND subjects_history.academic_year = sfr.academic_year AND subjects_history.semester = sfr.semester
											WHERE 1=1
											AND faculty_subject.faculty_id = '{$userId}'
											AND subject_list.id = '{$subjectId}'
											AND sfr.academic_year = '".$conn->real_escape_string($current_ay)."'
											AND sfr.semester = '".$conn->real_escape_string($current_sem)."'
											GROUP BY student_list.id, sfr.subject_code, sfr.academic_year, sfr.semester
													ORDER BY student_fname");// othrs 
						while($studentrow = $studentqry->fetch_assoc()):
					?>
						<tr>
							<td class=""><p class="m-0"><?php echo $studentrow['student_id'] ?></td>
							<td class=""><p class="m-0"><?php echo $studentrow['student_fname'] ?></p></td> <!--default: truncate-1 -->
							<td class=""><p class="m-0"><?php echo $studentrow['prelim_grade'] ?></p></td>
							<td class=""><p class="m-0"><?php echo $studentrow['midterm_grade'] ?></td>
							<td class=""><p class="m-0"><?php echo $studentrow['initial_grade'] ?></td>
							<td class=""><p class="m-0"><?php echo $strictFinalGradeDisplay($studentrow) ?></td>
							<td class=""><p class="m-0"><?php echo $studentrow['shremarks'] ?></td>
							<td class="text-center">
								<?php
									require_once('status_view.php');
									$status_field = array('Prelim' => 'prelim_verification_status', 'Midterm' => 'midterm_verification_status', 'Final' => 'finals_verification_status');
									$current_status = isset($status_field[$grading_period]) ? ($studentrow[$status_field[$grading_period]] ?? 'pending') : 'pending';
									echo getPeriodVerificationBadge($current_status);
								?>
							</td>
							<td align="center">
								<!--
							<button type="button" class="btn btn-flat btn-default btn-sm dropdown-toggle dropdown-icon" data-toggle="dropdown">
				                  		Action
				                    <span class="sr-only">Toggle Dropdown</span>
				                  </button>
				                  <div class="dropdown-menu" role="menu">
				                    <a class="dropdown-item edit_grade" href="javascript:void(0)" data-id="<?php echo $studentrow['read_id'] ?>"><span class="fa fa-edit text-primary"></span> Edit</a>
				                  </div>
						-->
								  <?php if($_settings->userdata('type') == 4 && !$submission_allowed): ?>
                              <span class="text-muted">Submission Closed</span>
                              <?php else: ?>
                                  <?php if(!empty($studentrow['read_id'])): ?>
                                  <a class="edit_grade btn btn-flat btn-default btn-sm border " href="javascript:void(0)" data-id="<?php echo $studentrow['read_id'] ?>"><span class="fa fa-edit text-primary"></i> Edit</a>
                                  <?php else: ?>
                                  <a class="edit_grade btn btn-flat btn-success btn-sm border" href="javascript:void(0)" data-student="<?php echo $studentrow['student_key'] ?>" data-subject="<?php echo $subjectId ?>"><span class="fa fa-plus text-primary"></i> Add Grade</a>
                                  <?php endif; ?>
                              <?php endif; ?>
							</td>
						</tr>
					<?php endwhile; ?>
				</tbody>
			</table>
		</div>
        <hr><hr>
					<?php endwhile; ?>
		</div>
	</div>
</div>


<script>
    
	$(document).ready(function(){
        /*
        $('#create_new').click(function(){
			uni_modal("Add Subject for <b><?= isset($faculty_name) ? $faculty_name : "" ?></b>","faculty/manage_subject.php?id=<?= isset($realId) ? $realId : "" ?>",'mid-large')
		})
*/
        $('.edit_grade').click(function(){
            var _btn = $(this);
            var gradeId = _btn.attr('data-id');
            if (gradeId) {
                uni_modal("Update Grade","grade/update_grade.php?id=" + gradeId);
            } else {
                var studentId = _btn.attr('data-student');
                var subjectCode = _btn.attr('data-subject');
                uni_modal("Add Grade","grade/update_grade.php?student_id=" + studentId + "&subject_code=" + subjectCode);
            }
        })
        $('.submit_for_verification').click(function(){
            var _this = $(this);
            var subject_id = _this.attr('data-id');
            _conf("Are you sure to submit these grades for verification?","submit_for_verification",[subject_id, _this.attr('data-period')])
        })
/*
		$('.delete_faculty_subject').click(function(){
			_conf("Are you sure to delete this Subject permanently?","delete_faculty_subject",[$(this).attr('data-id')])
		})
            */
		$('.table td, .table th').addClass('py-1 px-2 align-middle')
		$('.table').dataTable({
            columnDefs: [
                { orderable: false, targets: 7 }
            ],
            order: [[1, 'asc']] // Set default sort to the second column (Name)
        });
        /*
		$('.table1').dataTable({
            columnDefs: [
                { orderable: false, targets: 2 }
            ],
        });
        */
	})
	function submit_for_verification($subject_id, $period){
		start_loader();
		$.ajax({
			url:_base_url_+"classes/Master.php?f=submit_for_verification",
			method:"POST",
			data:{subject_id: $subject_id, period: $period},
			dataType:"json",
			error:err=>{
				console.log(err)
				alert_toast("An error occured.",'error');
				end_loader();
			},
			success:function(resp){
				if(typeof resp== 'object' && resp.status == 'success'){
					location.reload();
				}else if(!!resp.msg){
					alert_toast(resp.msg,'error');
					end_loader();
				}else{
					alert_toast("An error occured.",'error');
					end_loader();
				}
			}
		})
	}
	/*
	function edit_grade($id){
		start_loader();
		$.ajax({
			url:_base_url_+"classes/Master.php?f=edit_grade",
			method:"POST",
			data:{id: $id},
			dataType:"json",
			error:err=>{
				console.log(err)
				alert_toast("An error occured.",'error');
				end_loader();
			},
			success:function(resp){
				if(typeof resp== 'object' && resp.status == 'success'){
					location.reload();
				}else{
					alert_toast("An error occured.",'error');
					end_loader();
				}
			}
		})
	}
    */

    // ------------------------------------------------------------------
    // Countdown + real-time deadline synchronization (Faculty view)
    //
    // The countdown is derived from the ABSOLUTE deadline timestamp each
    // tick:  nowSec = serverRefSec + (elapsed client seconds since ref)
    //         distance = deadline_ts - nowSec
    //
    // Both the server reference (seconds) and the client reference (ms) are
    // captured at the same instant. When the live poll refreshes the server
    // time, both references are co-updated, so the remaining time is never
    // double-counted and the timer cannot jump by large amounts (this was the
    // cause of the "1h 25m 45s -> 1h 5m 10s" jump).
    function updateCountdown(){
        var el = $('#countdown-timer');
        if(!el.length || typeof window.__deadlineTs === 'undefined') return;
        var nowSec = window.__serverRefSec + Math.floor((Date.now() - window.__clientRefMs) / 1000);
        var distance = (window.__deadlineTs - nowSec) * 1000;
        if(distance < 0){
            el.html(' - Deadline passed');
            stopCountdown();
            return;
        }
        var days = Math.floor(distance / (1000 * 60 * 60 * 24));
        var hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
        var minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
        var seconds = Math.floor((distance % (1000 * 60)) / 1000);
        el.html(' (' + days + 'd ' + hours + 'h ' + minutes + 'm ' + seconds + 's remaining)');
    }
    function startCountdown(){
        // Guard against duplicate intervals (e.g. page re-render/poll refresh)
        stopCountdown();
        var el = $('#countdown-timer');
        if(!el.length) return;
        window.__deadlineTs = parseInt(el.attr('data-deadline-ts'));
        window.__serverRefSec = parseInt(el.attr('data-server-now-ts'));
        window.__clientRefMs = Date.now();
        updateCountdown();
        window.__countdownInterval = setInterval(updateCountdown, 1000);
    }
    function stopCountdown(){
        if(typeof window.__countdownInterval !== 'undefined'){
            clearInterval(window.__countdownInterval);
            window.__countdownInterval = undefined;
        }
    }
    <?php if($submission_allowed && $deadline_info): ?>
    startCountdown();
    <?php endif; ?>
    
    <?php if($_settings->userdata('type') == 4 && $grading_period): ?>
    // Live-deadline poll: calls backend evaluation which performs automatic
    // period transitions. If the grading period changes (e.g. Prelim deadline
    // expired and Midterm opened), the page reloads to re-render the state.
    function pollDeadlineStatus(){
        var banner = $('#deadline-status-banner');
        if(!banner.length) return;

        var ay = banner.data('ay');
        var sem = banner.data('sem');
        if(!ay || !sem) return;

        $.ajax({
            url: _base_url_ + 'classes/Ajax.php?f=evaluate_grading_status',
            method: 'GET',
            data: {academic_year: ay, semester: sem},
            dataType: 'json',
            cache: false,
            success: function(resp){
                if(resp.status != 'success' || !resp.data){
                    console.log('Evaluation poll error:', resp);
                    return;
                }

                var data = resp.data;
                var currentPeriod = banner.data('period');

                // If the backend transitioned to a different grading period,
                // reload the page to reflect the new state.
                if(data.grading_period && data.grading_period !== currentPeriod){
                    location.reload();
                    return;
                }

                var openPeriods=Object.keys(data.periods || {}).filter(function(p){return data.periods[p].submission_allowed;}).join('|');
                if(openPeriods !== <?= json_encode(implode('|',array_keys(array_filter($grading_state['periods'],static function($p){return $p['submission_allowed'];})))) ?>){ location.reload(); return; }
                var ds = data.deadline_status;
                var allowed = data.submission_allowed;

                if(ds == 'NotAvailable'){
                    banner.removeClass('alert-success alert-danger').addClass('alert-warning');
                    banner.html('<i class="fas fa-exclamation-circle"></i> <b>Grade submission is not yet available. The Registrar has not set the submission deadline for this grading period.</b>');
                    stopCountdown();
                    $('.edit_grade').addClass('disabled').css('pointer-events', 'none');
                    $('.submit_for_verification').addClass('disabled').css('pointer-events', 'none');
                }else if(ds == 'Upcoming'){
                    banner.removeClass('alert-success alert-danger').addClass('alert-warning');
                    banner.html('<i class="fas fa-info-circle"></i> <b>Grade submission has not yet started.</b>');
                    stopCountdown();
                    $('.edit_grade').addClass('disabled').css('pointer-events', 'none');
                    $('.submit_for_verification').addClass('disabled').css('pointer-events', 'none');
                }else if(ds == 'Open'){
                    banner.removeClass('alert-warning alert-danger').addClass('alert-success');
                    var deadlineTs = parseInt(data.deadline_ts) || 0;
                    // Fallback: derive the timestamp from the deadline string if
                    // the backend did not provide one (defensive; backend now
                    // always includes deadline_ts in the evaluation state).
                    if(!deadlineTs && data.deadline_info && data.deadline_info.deadline){
                        var parsed = new Date(String(data.deadline_info.deadline).replace(' ', 'T'));
                        if(!isNaN(parsed.getTime())) deadlineTs = Math.floor(parsed.getTime() / 1000);
                    }
                    if(allowed && data.deadline_info && deadlineTs){
                        var serverNowSec = resp.server_now_ts ? parseInt(resp.server_now_ts) : Math.floor(Date.now() / 1000);
                        banner.html('<i class="fas fa-check-circle"></i> <b>Grade submission is open.</b> Deadline: ' + formatDate(data.deadline_info.deadline) + ' <span id="countdown-timer" data-deadline="' + data.deadline_info.deadline + '" data-deadline-ts="' + deadlineTs + '" data-server-now-ts="' + serverNowSec + '"></span>');
                        startCountdown();
                        $('.edit_grade').removeClass('disabled').css('pointer-events', 'auto');
                        $('.submit_for_verification').removeClass('disabled').css('pointer-events', 'auto');
                    }else{
                        // No deadline set — submission closed
                        banner.html('<i class="fas fa-exclamation-circle"></i> <b>Grade submission is not yet available. The Registrar has not set the submission deadline for this grading period.</b>');
                        stopCountdown();
                        $('.edit_grade').addClass('disabled').css('pointer-events', 'none');
                        $('.submit_for_verification').addClass('disabled').css('pointer-events', 'none');
                    }
                }else{
                    // Closed
                    banner.removeClass('alert-success alert-warning').addClass('alert-danger');
                    banner.html('<i class="fas fa-exclamation-circle"></i> <b>The submission deadline has passed. Grade submission is now closed.</b>');
                    stopCountdown();
                    $('#countdown-timer').html('');
                    $('.edit_grade').addClass('disabled').css('pointer-events', 'none');
                    $('.submit_for_verification').addClass('disabled').css('pointer-events', 'none');
                }
            },
            error: function(err){
                console.log('Evaluation poll error:', err);
            }
        });
    }
    // Poll every 5 seconds so Faculty picks up Registrar changes quickly
    setInterval(pollDeadlineStatus, 5000);
    <?php endif; ?>
    function formatDate(dateString){
        if(!dateString) return '';
        var parts = dateString.split(/[- :]/);
        if(parts.length >= 6){
            var months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
            var month = months[parseInt(parts[1]) - 1];
            var day = parseInt(parts[2]);
            var hour = parseInt(parts[3]);
            var minute = parseInt(parts[4]);
            var ampm = hour >= 12 ? 'PM' : 'AM';
            hour = hour % 12;
            if (hour === 0) hour = 12;
            return month + ' ' + day + ', ' + parts[0] + ' - ' + hour + ':' + (minute < 10 ? '0' : '') + minute + ' ' + ampm;
        }
        return dateString;
    }
</script>

