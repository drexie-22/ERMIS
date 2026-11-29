<?php
require_once('../../config.php');
if(isset($_GET['id'])){
    $id = (int)$_GET['id']; // Cast to integer for safety
    $qry = $conn->query("SELECT a.*, s.course as student_course, s.year as student_year FROM `academic_history` a inner join student_list s on a.student_id = s.id where a.id = '{$_GET['id']}'");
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
    <form action="" id="academic-form">
        <input type="hidden" name="id" value="<?php echo isset($id) ? $id : '' ?>">
        <input type="hidden" name="student_id" value="<?php echo isset($_GET['student_id']) ? $_GET['student_id'] : '' ?>">

        <div class="row">
            <div class="form-group col-md-4">
                <label for="dor" class="control-label">Date of Registration</label>
                <input type="date" name="dor" id="dor" value="<?= isset($dor) ? $dor : "" ?>" class="form-control form-control-sm rounded-0" required>
            </div>
        </div>
        <div class="row">
            <div class="col-md-6 form-group">
                <label for="semester" class="control-label">Semester</label>
                <select name="semester" id="semester" class="form-control form-control-sm  form-control-border rounded-0" required>
                    <option <?= !isset($semester) || (isset($semester) && $semester == 'First Semester') ? 'selected' : '' ?>>First Semester</option>
                    <option <?= (isset($semester) && $semester == 'Second Semester') ? 'selected' : '' ?>>Second Semester</option>
                    <option <?= (isset($semester) && $semester == 'Summer') ? 'selected' : '' ?>>Summer</option>
                </select>
            </div>
            <div class="form-group col-md-6">
                <label for="school_year" class="control-label">Academic Year</label>
                <input type="text" id="school_year" name ="school_year" value="<?= isset($school_year) ? $school_year : '' ?>" class="form-control form-control-border form-control-sm" required>
            </div>
        </div>
        <div class="row">
            <div class="col-md-6 form-group">
                <label for="course" class="control-label">Course</label>
                <select name="course" id="course" class="form-control form-control-sm form-control-border rounded-0" required>
                <option value="" disabled <?= !isset($course) ? "selected" : "" ?>>Select Course</option>
                <?php 
                        $courseQuery = "SELECT * FROM course_list WHERE delete_flag = 0 and `status` = 1 ORDER BY `name` ASC";
                        $courses = $conn->query($courseQuery);
                        while ($row = $courses->fetch_assoc()):
                            // Determine if this course should be selected
                            $selected = (isset($course) && $course == $row['name']) ? 'selected' : ''; 
                    ?>
                        <option value="<?= $row['name'] ?>" <?= $selected ?>><?= $row['name'] ?></option>
                    <?php endwhile; ?>
                </select>
            </div>
            <!--added-->
            <div class="form-group col-md-6">
                <label for="year" class="control-label">Year</label>
                <select name="year" id="year" class="form-control form-control-sm form-control-border rounded-0" required>
                    <option value="" disabled <?= !isset($year) ? "selected" : "" ?>>Select Year</option>
                    <?php 
                        $yearQuery = "SELECT *,`year` as 'level' FROM year_level WHERE delete_flag = 0";
                        $years = $conn->query($yearQuery);
                        while ($row = $years->fetch_assoc()): 
                            // Determine if this year should be selected
                            $selected = (isset($year) && $year == $row['year']) ? 'selected' : ''; 
                    ?>
                    <option value="<?= $row['level'] ?>" <?= $selected ?>><?= $row['level'] ?></option>
                    <?php endwhile; ?>
                    <!--
                    <?php 
                        $yearQuery = "SELECT *,`grade` as 'level' FROM grade_level";
                        $years = $conn->query($yearQuery);
                        while ($row = $years->fetch_assoc()): 
                            // Determine if this year should be selected
                            $selected = (isset($year) && $year == $row['year']) ? 'selected' : ''; 
                    ?>
                        <option value="<?= $row['level'] ?>" <?= $selected ?>><?= $row['level'] ?></option>
                    <?php endwhile; ?>
                        -->
                </select>
            </div>
        </div>
        <div class="row">
            <div class="col-md-6 form-group">
                <label for="status" class="control-label">Status</label>
                <select name="status" class="form-control form-control-sm form-control-border rounded-0" required>
                    <option value="0" <?= (isset($status) && $status == 0) ? 'selected' : '' ?>>New</option>
                    <option value="1" <?= (isset($status) && $status == 1) ? 'selected' : '' ?>>Regular</option>
                    <option value="2" <?= (isset($status) && $status == 2) ? 'selected' : '' ?>>Irregular</option>
                    <option value="3" <?= (isset($status) && $status == 3) ? 'selected' : '' ?>>Returnee</option>
                    <option value="4" <?= (isset($status) && $status == 4) ? 'selected' : '' ?>>Transferred In</option>
                    <option value="5" <?= (isset($status) && $status == 5) ? 'selected' : '' ?>>Failed</option>
                    <option value="6" <?= (isset($status) && $status == 6) ? 'selected' : '' ?>>Transferred Out</option>
                    <option value="7" <?= (isset($status) && $status == 7) ? 'selected' : '' ?>>Dropped out</option>
                    <option value="8" <?= (isset($status) && $status == 8) ? 'selected' : '' ?>>Graduated</option>
                </select>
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
        $('#uni_modal #academic-form').submit(function(e){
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
                url:_base_url_+"classes/Master.php?f=save_academic",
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