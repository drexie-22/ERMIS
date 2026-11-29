<?php
require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/../../classes/FacultySubjectStudents.php');
if (!in_array((int)$_settings->userdata('type'),[1,4],true)){http_response_code(403);echo 'Access denied.';return;}

// Support two modes:
// 1. Existing grade row: ?id={subjects_history.id}
// 2. New enrollment (no grade yet): ?student_id={student_list.id}&subject_code={subject_list.id}&section_id={section_list.id}
if(isset($_GET['id'])){
    $id = (int)$_GET['id'];
	$realId = $id;
    $userId = $_settings->userdata('id');
	$faculty_scope = '';
	if((int)$_settings->userdata('type') === 4){
		$faculty_scope = " AND EXISTS (SELECT 1 FROM faculty_student_subject a JOIN faculty_subject fs ON fs.id=a.faculty_subject_id AND fs.faculty_id=a.faculty_id WHERE a.faculty_id='".(int)$userId."' AND a.student_id=subjects_history.student_id AND a.subject_id=subjects_history.subject_code AND a.academic_year=subjects_history.academic_year AND a.semester=subjects_history.semester)";
	}
    $qry = $conn->query("SELECT *,subjects_history.id as read_id,CONCAT(student_list.lastname,', ',student_list.firstname) as student_fname, subjects_history.remarks as shremarks
                        from subjects_history
                        left join student_list on subjects_history.student_id = student_list.id
                        left join subject_list on subjects_history.subject_code = subject_list.id
                        WHERE subjects_history.id = '{$id}' {$faculty_scope}");//
    if(!$qry->num_rows){http_response_code(403);echo 'Grade record unavailable.';return;}
    if($qry->num_rows > 0){
        $res = $qry->fetch_array();
        foreach($res as $k => $v){
            if(!is_numeric($k))
            $$k = $v;
        }
    }
} elseif (isset($_GET['student_id'], $_GET['subject_code'])) {
    $student_id = (int)$_GET['student_id'];
    $subject_code = (int)$_GET['subject_code'];
    $section_id = isset($_GET['section_id']) ? (int)$_GET['section_id'] : 0;

    $acad_info = $conn->query("SELECT * FROM acad_info ORDER BY id DESC LIMIT 1")->fetch_assoc();
    $current_ay = $acad_info['school_year'] ?? '';
    $current_sem = $acad_info['semester'] ?? '';

    $student = $conn->query("SELECT * FROM student_list WHERE id = '{$student_id}'")->fetch_assoc();
    $semester = $current_sem;
    $year_level = $student['year'] ?? '';

    if((int)$_settings->userdata('type') === 4){
        $faculty_id = (int)$_settings->userdata('id');
        $allowed=(new FacultySubjectStudents($conn))->owns($faculty_id,$student_id,$subject_code,$current_ay,$current_sem);
        if(!$allowed){
            echo '<div class="alert alert-danger">You are not authorized to grade this student or subject.</div>';
            return;
        }
    }

    $existing = $conn->query("SELECT * FROM subjects_history WHERE student_id = '{$student_id}' AND subject_code = '{$subject_code}' AND academic_year = '".$conn->real_escape_string($current_ay)."' AND semester = '".$conn->real_escape_string($current_sem)."' LIMIT 1");
    if ($existing->num_rows > 0) {
        $res = $existing->fetch_array();
		$realId = (int)$res['id'];
        foreach ($res as $k => $v) {
            if (!is_numeric($k)) $$k = $v;
        }
    } else {
        $conn->query("INSERT INTO subjects_history (student_id, subject_code, semester, year_level, academic_year, verification_status) VALUES ('{$student_id}', '{$subject_code}', '{$current_sem}', '{$year_level}', '{$current_ay}', 'pending')");
        $new_id = $conn->insert_id;
		$realId = (int)$new_id;
        $qry = $conn->query("SELECT *, subjects_history.id as read_id, CONCAT(student_list.lastname,', ',student_list.firstname) as student_fname, subjects_history.remarks as shremarks FROM subjects_history LEFT JOIN student_list ON subjects_history.student_id = student_list.id LEFT JOIN subject_list ON subjects_history.subject_code = subject_list.id WHERE subjects_history.id = '{$new_id}'");
        if ($qry->num_rows > 0) {
            $res = $qry->fetch_array();
            foreach ($res as $k => $v) {
                if (!is_numeric($k)) $$k = $v;
            }
        }
    }
}
?>

<?php 
// Retrieve the user ID
$userId = $_settings->userdata('id');

if($_settings->userdata('type') == 4){
    $affectedUser = True;
}else{
    $affectedUser = False;
}

// Get current academic info from acad_info (source of truth)
$acad_info = $conn->query("SELECT * FROM acad_info ORDER BY id DESC LIMIT 1")->fetch_assoc();
$current_ay = $acad_info['school_year'] ?? '';
$current_sem = $acad_info['semester'] ?? '';

// Evaluate grading status — automatically transitions periods when deadlines expire
require_once(__DIR__ . '/../../classes/Master.php');
$Master = new Master();
$grading_state = $Master->evaluateGradingStatus();

// query to check user status (re-read after evaluation may have changed bits)
$result = $conn->query("SELECT * FROM grading_restriction");
$row = $result->fetch_assoc();
$disabledPrelim = $row['prelim'] === '0';
$disabledMidterm = $row['midterm'] === '0';
$disabledFinal = $row['final'] === '0';


// deadline check per period
$deadline_status_map = array('Prelim' => 'NotAvailable', 'Midterm' => 'NotAvailable', 'Final' => 'NotAvailable');
$deadline_deadline_map = array();
$deadline_msg_map = array();

if(!empty($current_ay) && !empty($current_sem)){
    foreach(array('Prelim','Midterm','Final') as $period){
        $dl_qry = $conn->query("SELECT * FROM grade_submission_deadlines WHERE academic_year = '{$current_ay}' AND semester = '{$current_sem}' AND grading_period = '{$period}' LIMIT 1");
        if($dl_qry->num_rows > 0){
            $dl = $dl_qry->fetch_assoc();
            $now = date('Y-m-d H:i:s');
            if($now < $dl['start_date']){
                $deadline_status_map[$period] = 'Upcoming';
                $deadline_msg_map[$period] = 'Grade submission has not yet started.';
            }elseif($now > $dl['deadline']){
                $deadline_status_map[$period] = 'Closed';
                $deadline_msg_map[$period] = 'The submission deadline has passed. Grade submission is now closed.';
            }else{
                $deadline_status_map[$period] = 'Open';
                $deadline_deadline_map[$period] = $dl['deadline'];
            }
        }
    }
}

$deadline_disabled_prelim = ($deadline_status_map['Prelim'] != 'Open');
$deadline_disabled_midterm = ($deadline_status_map['Midterm'] != 'Open');
$deadline_disabled_final = ($deadline_status_map['Final'] != 'Open');

$overall_deadline_status = $grading_state['deadline_status'];
$overall_deadline_deadline = $grading_state['deadline_info']['deadline'] ?? null;
?>

<style>
	img#cimg{
		height: 17vh;
		width: 25vw;
		object-fit: scale-down;

	}
</style>

<?php if($affectedUser): ?>
<div class="alert alert-<?php echo $overall_deadline_status == 'Open' ? 'success' : 'warning' ?> mb-3" id="deadline-status-banner" data-ay="<?= isset($current_ay) ? $current_ay : '' ?>" data-sem="<?= isset($current_sem) ? $current_sem : '' ?>">
    <?php if($overall_deadline_status == 'NotAvailable'): ?>
        <i class="fas fa-exclamation-circle"></i> <b>Grade submission is not yet available. The Registrar has not set the submission deadline for this grading period.</b>
    <?php elseif($overall_deadline_status == 'Upcoming'): ?>
        <i class="fas fa-info-circle"></i> <b>Grade submission has not yet started.</b>
    <?php elseif($overall_deadline_status == 'Open'): ?>
        <i class="fas fa-check-circle"></i> <b>Grade submission is open.</b>
        <?php if($overall_deadline_deadline): ?>
            Deadline: <?php echo date('F j, Y - g:i A', strtotime($overall_deadline_deadline)) ?>
            <span id="countdown-timer" data-deadline="<?php echo $overall_deadline_deadline ?>" data-deadline-ts="<?php echo strtotime($overall_deadline_deadline) ?>" data-server-now-ts="<?= time() ?>"></span>
        <?php endif; ?>
    <?php else: ?>
        <i class="fas fa-exclamation-circle"></i> <b>The submission deadline has passed. Grade submission is now closed.</b>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="container-fluid">
    <form action="" id="subject-form">
        <input type="hidden" name="id" value="<?php echo isset($realId) ? $realId : '' ?>">
        <?php if(isset($_GET['student_id'])): ?>
        <input type="hidden" name="student_id" value="<?php echo (int)$_GET['student_id'] ?>">
        <?php endif; ?>
        <?php if(isset($_GET['subject_code'])): ?>
        <input type="hidden" name="subject_code" value="<?php echo (int)$_GET['subject_code'] ?>">
        <?php endif; ?>
        <div class="form-group">
            <label for="student_fname" class="control-label">Name</label>
            <input type="text" name="student_fname" id="student_fname" class="form-control form-control-border" disabled value ="<?php echo isset($student_fname) ? $student_fname : '' ?>" >
        </div>
        <div class="form-group">
            <label for="" class="control-label">Subject Code</label>
            <input type="text" name="" id="" class="form-control form-control-border" disabled value ="<?php echo isset($code) ? $code : '' ?>" >
        </div>
        <div class="form-group">
            <div class="row">
            <div class="col-md-4">
            <label for="prelim_grade" class="control-label">Prelim</label>
            <input type="number" name="prelim_grade" id="prelim_grade" min="1" max="100" step="0.01" class="form-control form-control-border" value ="<?php echo isset($prelim_grade) ? $prelim_grade : '' ?>" 
            <?php if ($affectedUser && ($disabledPrelim || $deadline_disabled_prelim || ($prelim_verification_status ?? 'pending') !== 'pending')) echo 'disabled'; ?> >
            </div>
            <div class="col-md-4">
            <label for="midterm_grade" class="control-label">Midterm</label>
            <input type="number" name="midterm_grade" id="midterm_grade" min="1" max="100" step="0.01" class="form-control form-control-border" value ="<?php echo isset($midterm_grade) ? $midterm_grade : '' ?>" 
            <?php if ($affectedUser && ($disabledMidterm || $deadline_disabled_midterm || ($midterm_verification_status ?? 'pending') !== 'pending')) echo 'disabled'; ?> >
            </div>
            <div class="col-md-4">
            <label for="initial_grade" class="control-label">Final</label>
            <input type="number" name="initial_grade" id="initial_grade" min="1" max="100" step="0.01" class="form-control form-control-border" value ="<?php echo isset($initial_grade) ? $initial_grade : '' ?>" 
            <?php if ($affectedUser && ($disabledFinal || $deadline_disabled_final || ($finals_verification_status ?? 'pending') !== 'pending')) echo 'disabled'; ?> >
            </div>
        </div>
        <br>
            <div class="row">
                <div class="col-md-6">
                <label for="final_grade_1" class="control-label">Final Grade</label>
                <output id="final_grade_1" class="form-control form-control-border" style="background-color: #e9ecef;" title="Auto-calculated only when all three period grades are complete"><?php echo htmlspecialchars($final_grade_1 ?? '') ?></output>
                </div>
                <div class="col-md-6">
                <label for="remarks" class="control-label">Remarks</label>
                <select id="remarks" name ="remarks" class="form-control form-control-border form-control-sm">  
                    <option value="" disabled<?= isset($shremarks) && $shremarks == '' ? 'selected' : '' ?>></option>
                    <option value="Passed" <?= isset($shremarks) && $shremarks == 'Passed' ? 'selected' : '' ?>>Passed</option>
                    <option value="Failed" <?= isset($shremarks) && $shremarks == 'Failed' ? 'selected' : '' ?>>Failed</option>
                    <option value="Incomplete" <?= isset($shremarks) && $shremarks == 'Incomplete' ? 'selected' : '' ?>>Incomplete</option>
                    <option value="Dropped" <?= isset($shremarks) && $shremarks == 'Dropped' ? 'selected' : '' ?>>Dropped</option>
                    <option value="No Final Exam" <?= isset($shremarks) && $shremarks == 'No Final Exam' ? 'selected' : '' ?>>No Final Exam</option>
                </select>
                </div>
            </div>
        <div class="result" id="result"></div>
    </form>
</div>
<script>

    // A final grade exists only when all three grading periods are complete.
    function calculateFinalGrade() {
      var raw = [
        document.getElementById("prelim_grade").value.trim(),
        document.getElementById("midterm_grade").value.trim(),
        document.getElementById("initial_grade").value.trim()
      ];
      var grades = raw.map(function(value){ return Number(value); });
      var complete = raw.every(function(value, index){
        return value !== "" && Number.isFinite(grades[index]) && ((grades[index] >= 50 && grades[index] <= 100) || (grades[index] >= 1 && grades[index] <= 5));
      });

      if (complete) {
        var finalGradeDisplay = ((grades[0] + grades[1] + grades[2]) / 3).toFixed(2);
        document.getElementById("final_grade_1").value = finalGradeDisplay;
        document.getElementById("result").innerHTML = "The calculated <b>Final Grade</b> is: <b><u>" + finalGradeDisplay + "</u></b><br><small><i>*Prelim, Midterm, and Finals are averaged equally.*</i></small>";
        var remarksSelect = document.getElementById("remarks");
        if (Number(finalGradeDisplay) >= 75 || (Number(finalGradeDisplay) <= 5 && Number(finalGradeDisplay) <= 3)) {
          remarksSelect.value = "Passed";
        } else {
          remarksSelect.value = "Failed";
        }
      } else {
        document.getElementById("final_grade_1").value = "";
        document.getElementById("result").innerHTML = "<small class=\"text-muted\">Final Grade will be available after valid Prelim, Midterm, and Finals grades are complete.</small>";
      }
    }

    // Add event listeners to component grades for real-time final grade calculation
	function recalculateAfterEdit(){ calculateFinalGrade(); }
	document.getElementById("prelim_grade").addEventListener("input", recalculateAfterEdit);
	document.getElementById("midterm_grade").addEventListener("input", recalculateAfterEdit);
	document.getElementById("initial_grade").addEventListener("input", recalculateAfterEdit);

	// Reconcile unreleased rows on load; preserve stored historical approvals.
    $(document).ready(function(){
		<?php if(($final_approval_status ?? 'pending') !== 'approved'): ?>
		calculateFinalGrade();
		<?php endif; ?>
    });


    $(function(){
    /*
        $('#uni_modal').on('shown.bs.modal',function(){
            $('#amount').focus();
            $('#prerequisite').select2({
                placeholder:'Please Select Here',
                width:'100%',
                dropdownParent:$('#uni_modal')
            })
        })
        
        $('#uni_modal').on('shown.bs.modal', function() {
    $('#prerequisite').select2({
        placeholder: 'Please Select Here',
        width: '100%',
        dropdownParent: $('body'), // Append dropdown to body
    }).focus();
        // Move the search box to the bottom
        $('#prerequisite').on('select2:open', function() {
            const searchField = $('.select2-search__field');
            const dropdown = $('.select2-results');
            dropdown.append(searchField.parent()); // Move search field to the end
        });
        
    });
*/
         
        $('#uni_modal #subject-form').submit(function(e){
            e.preventDefault();
            var _this = $(this)
            $('.pop-msg').remove()
            var el = $('<div>')
                el.addClass("pop-msg alert")
                el.hide()
            start_loader();
            $.ajax({
                url:_base_url_+"classes/Master.php?f=save_grade",
				data: new FormData($(this)[0]),
                cache: false,
                contentType: false,
                processData: false,
                method: 'POST',
                type: 'POST',
                dataType: 'json',
				error:err=>{
					console.log(err)
					alert_toast("An error occured",'error');
					end_loader();
				},
                success:function(resp){
                    if(resp.status == 'success'){
                        location.reload();
                    }else if(!!resp.msg){
                        el.addClass("alert-danger")
                        el.text(resp.msg)
                        _this.prepend(el)
                    }else{
                        el.addClass("alert-danger")
                        el.text("An error occurred due to unknown reason.")
                        _this.prepend(el)
                    }
                    el.show('slow')
                    $('html,body,.modal').animate({scrollTop:0},'fast')
                    end_loader();
                }
            })
        })
    })

    // ------------------------------------------------------------------
    // Countdown + real-time deadline synchronization
    //
    // The countdown is derived from the ABSOLUTE deadline timestamp each
    // tick:  nowSec = serverRefSec + (elapsed client seconds since ref),
    //         distance = deadline_ts - nowSec. Both references are co-updated
    // when the live poll refreshes server time so the timer never jumps.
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
    <?php if($overall_deadline_status == 'Open' && $overall_deadline_deadline): ?>
    startCountdown();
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

    // Live-deadline poll: recomputes the overall status for this student's
    // AY/Semester from the server and updates the banner + countdown without
    // a reload. Uses the server's own computed_status/deadline_ts so the
    // timezone always matches the Registrar's interpretation.
    function refreshOverallDeadline(){
        var banner = $('#deadline-status-banner');
        if(!banner.length) return;
        var ay = banner.data('ay');
        var sem = banner.data('sem');

        $.ajax({
            url: _base_url_ + 'classes/Ajax.php?f=get_deadlines',
            method: 'GET',
            dataType: 'json',
            success: function(resp){
                if(resp.status != 'success') return;
                var periods = ['Prelim','Midterm','Final'];
                var map = {};
                $.each(resp.data || [], function(i, d){
                    if(d.academic_year == ay && d.semester == sem){
                        map[d.grading_period] = d;
                    }
                });
                var overall = 'Open', overallDeadline = null, overallDeadlineTs = null;
                var serverNowSec = resp.server_now_ts ? parseInt(resp.server_now_ts) : Math.floor(Date.now() / 1000);

                var currentPeriod = null;
                if(resp.grading_restriction){
                    window.__gradingRestriction = {prelim: resp.grading_restriction.prelim != 1, midterm: resp.grading_restriction.midterm != 1, final: resp.grading_restriction.final != 1};
                    for(var i = 0; i < periods.length; i++){
                        var per = periods[i];
                        var field = per.toLowerCase();
                        if(per === 'Final') field = 'final';
                        if(resp.grading_restriction[field] == 1 && map[per] && map[per].computed_status === 'Open'){
                            currentPeriod = per;
                            break;
                        }
                    }
                }

                if(currentPeriod && map[currentPeriod]){
                    overall = map[currentPeriod].computed_status || 'Open';
                    if(overall === 'Open'){
                        overallDeadline = map[currentPeriod].deadline;
                        overallDeadlineTs = parseInt(map[currentPeriod].deadline_ts);
                        if(!overallDeadlineTs && map[currentPeriod].deadline){
                            var parsed = new Date(String(map[currentPeriod].deadline).replace(' ', 'T'));
                            if(!isNaN(parsed.getTime())) overallDeadlineTs = Math.floor(parsed.getTime() / 1000);
                        }
                    }
                }else{
                    overall = 'NotAvailable';
                }

                renderOverallDeadline(overall, overallDeadline, overallDeadlineTs, serverNowSec, map);
            },
            error: function(err){
                console.log('Deadline poll error:', err);
            }
        });
    }

    function renderOverallDeadline(status, deadline, deadlineTs, serverNowSec, map){
        var banner = $('#deadline-status-banner');
        if(!banner.length) return;
        if(status == 'Upcoming'){
            banner.removeClass('alert-success alert-danger').addClass('alert-warning');
            banner.html('<i class="fas fa-info-circle"></i> <b>Grade submission has not yet started.</b>');
            stopCountdown();
        }else if(status == 'Closed'){
            banner.removeClass('alert-success alert-warning').addClass('alert-danger');
            banner.html('<i class="fas fa-exclamation-circle"></i> <b>The submission deadline has passed. Grade submission is now closed.</b>');
            stopCountdown();
            $('#countdown-timer').html('');
        }else if(status == 'NotAvailable'){
            banner.removeClass('alert-success alert-danger').addClass('alert-warning');
            banner.html('<i class="fas fa-exclamation-circle"></i> <b>Grade submission is not yet available. The Registrar has not set the submission deadline for this grading period.</b>');
            stopCountdown();
        }else{
            banner.removeClass('alert-warning alert-danger').addClass('alert-success');
            if(deadline){
                if(!deadlineTs) deadlineTs = Math.floor(Date.now() / 1000);
                if(!serverNowSec) serverNowSec = Math.floor(Date.now() / 1000);
                banner.html('<i class="fas fa-check-circle"></i> <b>Grade submission is open.</b> Deadline: ' + formatDate(deadline) + ' <span id="countdown-timer" data-deadline="' + deadline + '" data-deadline-ts="' + deadlineTs + '" data-server-now-ts="' + serverNowSec + '"></span>');
                startCountdown();
            }else{
                banner.html('<i class="fas fa-check-circle"></i> <b>Grade submission is open.</b> No deadline set.');
            }
        }
        applyPeriodStates(map);
    }

    // Keep the Prelim/Midterm/Final grade inputs enabled/disabled consistent
    // with each period's live deadline status.
    function applyPeriodStates(map){
        var fields = [{period:'Prelim', id:'#prelim_grade'}, {period:'Midterm', id:'#midterm_grade'}, {period:'Final', id:'#initial_grade'}];
        for(var i = 0; i < fields.length; i++){
            var f = fields[i];
            var field = f.period.toLowerCase();
            var forceDisabled = window.__gradingRestriction ? window.__gradingRestriction[field] === true : false;
            var d = map[f.period];
            var status = d ? d.computed_status : 'NotAvailable';
            var disable = forceDisabled || status != 'Open' || window.__submittedPeriods[field];
            var el = $(f.id);
            if(disable){ el.addClass('disabled').attr('disabled', 'disabled'); }
            else{ el.removeClass('disabled').removeAttr('disabled'); }
        }
    }

    <?php if($_settings->userdata('type') == 4): ?>
    // Poll every 5 seconds so the open grade-entry modal picks up Registrar
    // deadline changes automatically.
    window.__submittedPeriods = <?php echo json_encode(array('prelim'=>($prelim_verification_status ?? 'pending')!=='pending','midterm'=>($midterm_verification_status ?? 'pending')!=='pending','final'=>($finals_verification_status ?? 'pending')!=='pending')); ?>;
    window.__gradingRestriction = <?php echo json_encode(array('prelim' => ($disabledPrelim ? true : false), 'midterm' => ($disabledMidterm ? true : false), 'final' => ($disabledFinal ? true : false)), JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP); ?>;
    setInterval(refreshOverallDeadline, 5000);
    <?php endif; ?>
</script>
