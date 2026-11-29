<?php
require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/../../classes/Master.php');
if((int)$_settings->userdata('type')!==1){http_response_code(403);echo 'Access denied.';return;}

$Master = new Master();
$grading_state = $Master->evaluateGradingStatus();

$id = isset($_GET['id']) ? (int)$_GET['id'] : null;
$editorial_year = null;
$editorial_semester = null;
$checked_periods = array();
$start_date = '';
$deadline = '';

if($id){
    $qry = $conn->query("SELECT * FROM `grade_submission_deadlines` WHERE id = '{$id}'");
    if($qry->num_rows > 0){
        $res = $qry->fetch_assoc();
        $editorial_year = $res['academic_year'];
        $editorial_semester = $res['semester'];
        $checked_periods[$res['grading_period']] = true;
        $start_date = $res['start_date'];
        $deadline = $res['deadline'];
    }
}

// Always use the active Academic Year + Semester from acad_info (source of truth)
$acad_info = $conn->query("SELECT * FROM acad_info ORDER BY id DESC LIMIT 1")->fetch_assoc();
$current_ay = $acad_info['school_year'] ?? '';
$current_sem = $acad_info['semester'] ?? '';

// If no id, use the active AY + Semester + current OPEN grading period
if(!$id){
    $editorial_year = $current_ay;
    $editorial_semester = $current_sem;
    // Auto-determine the current open grading period (after any deadline expiry transitions)
    if($grading_state['grading_period']){
        $checked_periods[$grading_state['grading_period']] = true;
    }
    // Auto-fill start_date with current date/time for new deadlines
    if(empty($start_date)){
        $start_date = date('Y-m-d H:i:s');
    }
}
?>
<style>
	img#cimg{
		height: 17vh;
		width: 25vw;
		object-fit: scale-down;
	}
</style>
<div class="container-fluid">
    <form action="" id="deadline-form">
        <input type="hidden" name="id" value="<?php echo isset($id) ? $id : '' ?>">
        <div class="form-group">
            <label for="academic_year" class="control-label">Academic Year</label>
            <input type="text" class="form-control form-control-border" value="<?php echo $editorial_year ? $editorial_year : 'Not set' ?>" disabled>
            <input type="hidden" name="academic_year" value="<?php echo $editorial_year ?>">
        </div>
        <div class="form-group">
            <label for="semester" class="control-label">Semester</label>
            <input type="text" class="form-control form-control-border" value="<?php echo $editorial_semester ? $editorial_semester : 'Not set' ?>" disabled>
            <input type="hidden" name="semester" value="<?php echo $editorial_semester ?>">
        </div>
        <div class="form-group">
            <label class="control-label">Grading Period</label>
            <?php
            $current_period_name = '';
            foreach(array('Prelim','Midterm','Final') as $p){
                if(isset($checked_periods[$p])){
                    $current_period_name = $p;
                    break;
                }
            }
            ?>
            <select name="grading_periods[]" class="form-control form-control-border" required>
            <?php foreach(array('Prelim','Midterm','Final') as $p): ?>
                <option value="<?= $p ?>" <?= $p===($current_period_name ?: 'Prelim') ? 'selected' : '' ?>><?= $p ?></option>
            <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="start_date" class="control-label">Start Date and Time</label>
            <input type="datetime-local" name="start_date" id="start_date" class="form-control form-control-border" value="<?php echo $start_date ? date('Y-m-d\TH:i', strtotime($start_date)) : '' ?>" required>
        </div>
        <div class="form-group">
            <label for="deadline" class="control-label">Deadline Date and Time</label>
            <input type="datetime-local" name="deadline" id="deadline" class="form-control form-control-border" value="<?php echo $deadline ? date('Y-m-d\TH:i', strtotime($deadline)) : '' ?>" required>
        </div>
    </form>
</div>
<script>
    $(function(){
        $('#uni_modal #deadline-form').submit(function(e){
            e.preventDefault();
            var _this = $(this)
            $('.pop-msg').remove()
            var el = $('<div>')
                el.addClass("pop-msg alert")
                el.hide()
            start_loader();
            $.ajax({
                url:_base_url_+"classes/Master.php?f=save_deadline",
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
                        if(typeof updateGradingRestrictions === 'function' && $('.grading-restriction-prelim').length){
                            updateGradingRestrictions(resp.grading_restriction);
                            updateDeadlineStatus();
                            $('#uni_modal').modal('hide');
                            alert_toast(resp.msg,'success');
                        }else{ location.reload(); }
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
</script>

