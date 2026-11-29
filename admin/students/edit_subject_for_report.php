<?php
require_once(__DIR__ . '/../../config.php');
if(isset($_GET['id'])){
    $id = (int)$_GET['id']; // Cast to integer for safety
    $qry = $conn->query("SELECT *,sl.code AS subjectCode, sh.year_level AS subject_level,sh.semester AS sfr_sem,sh.id AS edit_id
                        FROM `subject_for_report` sh
                        LEFT JOIN subject_list sl on sh.subject_code = sl.id
                        where sh.id = '{$_GET['id']}'");
    if($qry->num_rows > 0){
        $res = $qry->fetch_array();
        foreach($res as $k => $v){
            if(!is_numeric($k))
            $$k = $v;
        }
    }else{
        echo "<center><small class='text-muted'>Unknown Academic ID.</small></center>";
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
        <input type="hidden" name="id" value="<?php echo isset($edit_id) ? $edit_id : '' ?>">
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
                <select name="subject_code" id="subject_code" class="form-control form-control-sm form-control-border rounded-0 select2" disabled required>
                <option value="" disabled <?= !isset($subjectCode) ? "selected" : "" ?>>Select Subject</option>
                <?php
                    $student_id = isset($_GET['student_id']) ? $_GET['student_id'] : ''; // Get the student_id from the GET parameter
                    $course = isset($_GET['course_id']) ? $_GET['course_id'] : '';
                    $subject_query = $conn->query("SELECT *,subjl.id as subject_id, CONCAT(code,' - ',title) as subject_name FROM `subject_list` subjl inner join course_list cl on subjl.course_id = cl.id inner join student_list stl on cl.name = stl.course where stl.id = '{$student_id}' AND cl.name = stl.course order by subjl.year_level, subjl.semester asc");
                    while($row = $subject_query->fetch_assoc()):
                ?>
                <option value="<?= $row['subject_id'] ?>" <?= isset($subjectCode) && $subjectCode == $row['code'] ? 'selected' : '' ?>><?= $row['subject_name'] ?></option>
                <?php endwhile; ?>
                </select>
            </div>

            <div class="form-group col-md-6">
                <label for="semester" class="control-label">Semester</label>
                <select name="semester" id="semester" class="form-control form-control-sm  form-control-border rounded-0" required> 
                    
                <option value="" disabled <?= !isset($sfr_sem) ? "selected" : "" ?>>Select Semester</option>
                <?php
                // Ensure $semester has a valid value if it's not set.
                $sfr_sem = isset($sfr_sem) ? $sfr_sem : '';
                ?>

                <option <?= $sfr_sem == 'First Semester' ? 'selected' : '' ?>>First Semester</option>
                <option <?= $sfr_sem == 'Second Semester' ? 'selected' : '' ?>>Second Semester</option>
                <option <?= $sfr_sem == 'Summer' ? 'selected' : '' ?>>Summer</option>
                </select>
            </div>
            <div class="form-group col-md-6">
                <label for="year_level" class="control-label">Year Level</label>
                <select name="year_level" id="year_level" class="form-control form-control-sm form-control-border rounded-0 select2" required>
                <option value="" disabled <?= !isset($subject_level) ? "selected" : "" ?>>Select Year Level</option>
                <?php
                    $yearqry = $conn->query("SELECT `year`
                                            FROM year_level
                                            ORDER BY `year`");
                    while($row = $yearqry->fetch_assoc()):
                ?>
                <option value="<?= $row['year'] ?>" <?= isset($subject_level) && $subject_level == $row['year'] ? 'selected' : '' ?>><?= $row['year'] ?></option>
                <?php endwhile; ?>
                </select>
            </div>

            <!--
            <div class="form-group col-md-6">
                <label for="academic_year" class="control-label">Year</label>
                <input type="text" id="academic_year" name ="academic_year" value="<?= isset($academic_year) ? $academic_year : '' ?>" class="form-control form-control-border form-control-sm" required>
            </div>
                    -->
            
        </div>
    </form>
</div>
<script>
    $(function(){
        
        $('#uni_modal').on('shown.bs.modal',function(){
            $('#amount').focus();
            $('#subject_code').select2({
                placeholder:'Please Select Here',
                width:"100%",
                dropdownParent:$('#uni_modal')
            })
        })
            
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
                url:_base_url_+"classes/Master.php?f=edit_subject_for_report",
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
