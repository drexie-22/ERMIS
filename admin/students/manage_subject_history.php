<?php
require_once('../../config.php');
if(isset($_GET['id'])){
    $id = (int)$_GET['id']; // Cast to integer for safety
    $qry = $conn->query("SELECT * FROM `subjects_history` where id = '{$_GET['id']}'");
    if($qry->num_rows > 0){
        $res = $qry->fetch_array();
        foreach($res as $k => $v){
            if(!is_numeric($k))
            $$k = $v;
        }
    }else{
        echo "<center><small class='text-muted'>Unkown Academic ID.</small</center>";
        exit;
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
    <form action="" id="subjects_history-form">
        <input type="hidden" name="id" value="<?php echo isset($id) ? $id : '' ?>">
        <input type="hidden" name="student_id" value="<?php echo isset($_GET['student_id']) ? $_GET['student_id'] : '' ?>">
        <!--
        <div class="row">
            <div class="form-group col-md-6">
                <label for="school_year" class="control-label">Academic Year</label>
                <input type="text" id="school_year" name ="school_year" value="<?= isset($school_year) ? $school_year : '' ?>" class="form-control form-control-border form-control-sm" required>
            </div>
        </div>
        -->
        <div class="row">
            <div class="col-md-6 form-group">
                <label for="subject_code" class="control-label">Subject</label>
                <select name="subject_code" id="subject_code" class="form-control form-control-sm form-control-border rounded-0 select2" required>
                <?php
                    $student_id = isset($_GET['student_id']) ? $_GET['student_id'] : ''; // Get the student_id from the GET parameter
                    $course = isset($_GET['course_id']) ? $_GET['course_id'] : '';
                    $subject_query = $conn->query("SELECT *, CONCAT(code,' - ',title) as subject_name FROM `subject_list` subjl inner join course_list cl on subjl.course_id = cl.id inner join student_list stl on cl.name = stl.course where stl.id = '{$student_id}';");
                    while($row = $subject_query->fetch_assoc()):
                ?>
                <option value="<?= $row['code'] ?>" <?= isset($subject_code) && $subject_code == $row['subject_name'] ? 'selected' : '' ?>><?= $row['subject_name'] ?></option>
                <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group col-md-6">
                <label for="semester" class="control-label">Semester</label>
                <select name="semester" id="semester" class="form-control form-control-sm  form-control-border rounded-0" required>
                    <option <?= !isset($semester) || (isset($semester) && $semester == 'First Semester') ? 'selected' : '' ?>>First Semester</option>
                    <option <?= (isset($semester) && $semester == 'Second Semester') ? 'selected' : '' ?>>Second Semester</option>
                    <option <?= (isset($semester) && $semester == 'Third Semester') ? 'selected' : '' ?>>Third Semester</option>
                </select>
            </div>
        </div>
        <div class="row">
            <div class="form-group col-md-6">
                <label for="academic_year" class="control-label">Academic Year</label>
                <input type="text" id="academic_year" name ="academic_year" value="<?= isset($academic_year) ? $academic_year : '' ?>" class="form-control form-control-border form-control-sm" required>
            </div>
        </div>
    </form>
</div>
<script>
    $(function(){
        /*
        $('#uni_modal').on('shown.bs.modal',function(){
            $('#amount').focus();
            $('#course_id').select2({
                placeholder:'Please Select Here',
                width:"100%",
                dropdownParent:$('#uni_modal')
            })
        })
            */
        $('#uni_modal #subjects_history-form').submit(function(e){
            e.preventDefault();
            var _this = $(this)
            if(_this[0].checkValidity() == false){
                _this[0].reportValidity();
                return false;
            }
            $('.pop-msg').remove()
            var el = $('<div>')
                el.addClass("pop-msg alert")
                el.hide()
            start_loader();
            $.ajax({
                url:_base_url_+"classes/Master.php?f=save_subjects_history",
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
</script>