<?php
require_once(__DIR__ . '/../../config.php');

$id = $course_id = null; // Initialize variables

if(isset($_GET['id'])){
    $id =  (int)$_GET['id'];
    $qry = $conn->query("SELECT * from `acad_info` ai where ai.id = '{$_GET['id']}'");
    if($qry->num_rows > 0){
        $res = $qry->fetch_array();
        foreach($res as $k => $v){
            if(!is_numeric($k))
            $$k = $v;
        }
    }
}

if (isset($_GET['course_id'])) {
    $course_id = (int)$_GET['course_id']; // Safely cast to integer
}

// Load existing personnel assignments for this academic year
$enrollment_coordinator_id = '';
$records_staff_id = '';
$enrollment_coordinator_designation = 'Enrollment Coordinator';
$records_staff_designation = 'Records Staff';
if(isset($school_year) && isset($semester)){
    $personnel_qry = $conn->query("SELECT * FROM `academic_year_personnel` WHERE academic_year = '{$school_year}' AND semester = '{$semester}'");
    if($personnel_qry->num_rows > 0){
        $personnel_row = $personnel_qry->fetch_assoc();
        $enrollment_coordinator_id = $personnel_row['enrollment_coordinator_id'] ?? '';
        $records_staff_id = $personnel_row['records_staff_id'] ?? '';
        $enrollment_coordinator_designation = $personnel_row['enrollment_coordinator_designation'] ?? 'Enrollment Coordinator';
        $records_staff_designation = $personnel_row['records_staff_designation'] ?? 'Records Staff';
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
    <form action="" id="subject-form">
        <input type="hidden" name="id" value="<?php echo isset($id) ? $id : '' ?>">
        <div class="form-group">
            <label for="semester" class="control-label">Semester</label>
            <select name="semester" id="semester" class="form-control form-control-sm form-control-border select2" required>
            <option value="" disabled <?= !isset($semester) ? "selected" : "" ?>></option>
                <?php 
                $sem_query = $conn->query("SELECT semester FROM `semester` where id != 3");//alternative// where course_id = '{$course_id}'".(isset($prerequisite)? " or code = '{$prerequisite}'" : "")."  //
                while($semrow = $sem_query->fetch_assoc()):
                ?>
                    <option value="<?= $semrow['semester'] ?>" <?= isset($semester) && $semester == $semrow['semester'] ? 'selected' : '' ?>><?= $semrow['semester'] ?></option>
                <?php endwhile; ?>
            </select>
            <!--<input type="text" name="semester" id="semester" class="form-control form-control-border" placeholder="Enter Semester" value ="<?php echo isset($semester) ? $semester : '' ?>">-->
        </div>
        <div class="form-group">
            <label for="school_year" class="control-label">School Year</label>
            <input type="text" name="school_year" id="school_year" class="form-control form-control-border" placeholder="Enter School Year" value="<?php echo isset($school_year) ? $school_year : '' ?>">
        </div>
        <div class="form-group">
            <label for="enrollment_coordinator_designation" class="control-label">Enrollment Coordinator Designation</label>
            <input type="text" name="enrollment_coordinator_designation" id="enrollment_coordinator_designation" class="form-control form-control-sm form-control-border" placeholder="e.g. Enrollment Coordinator" value="<?php echo isset($enrollment_coordinator_designation) ? $enrollment_coordinator_designation : '' ?>" required>
        </div>
        <div class="form-group">
            <label for="enrollment_coordinator_id" class="control-label">Enrollment Coordinator Personnel</label>
            <select name="enrollment_coordinator_id" id="enrollment_coordinator_id" class="form-control form-control-sm form-control-border select2">
                <option value="" selected>Select Enrollment Coordinator</option>
                <?php 
                $ec_qry = $conn->query("SELECT id, CONCAT(firstname, ' ', lastname) as fullname FROM `users` WHERE type = 2 AND status = 1");
                while($ec_row = $ec_qry->fetch_assoc()):
                ?>
                    <option value="<?= $ec_row['id'] ?>" <?= isset($enrollment_coordinator_id) && $enrollment_coordinator_id == $ec_row['id'] ? 'selected' : '' ?>><?= $ec_row['fullname'] ?></option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="records_staff_designation" class="control-label">Records Staff Designation</label>
            <input type="text" name="records_staff_designation" id="records_staff_designation" class="form-control form-control-sm form-control-border" placeholder="e.g. Records Staff" value="<?php echo isset($records_staff_designation) ? $records_staff_designation : '' ?>" required>
        </div>
        <div class="form-group">
            <label for="records_staff_id" class="control-label">Records Staff Personnel</label>
            <select name="records_staff_id" id="records_staff_id" class="form-control form-control-sm form-control-border select2">
                <option value="" selected>Select Records Staff</option>
                <?php 
                $rs_qry = $conn->query("SELECT id, CONCAT(firstname, ' ', lastname) as fullname FROM `users` WHERE type = 3 AND status = 1");
                while($rs_row = $rs_qry->fetch_assoc()):
                ?>
                    <option value="<?= $rs_row['id'] ?>" <?= isset($records_staff_id) && $records_staff_id == $rs_row['id'] ? 'selected' : '' ?>><?= $rs_row['fullname'] ?></option>
                <?php endwhile; ?>
            </select>
        </div>
        </form>
</div>
<script>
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
        */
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
            //dropdown.append(searchField.parent()); // Move search field to the end
        });
});

        $('#uni_modal #subject-form').submit(function(e){
            e.preventDefault();
            var _this = $(this)
            $('.pop-msg').remove()
            var el = $('<div>')
                el.addClass("pop-msg alert")
                el.hide()
            start_loader();
            $.ajax({
                url:_base_url_+"classes/Master.php?f=save_acad_info",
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
                        // After saving acad_info, save personnel assignments
                        save_personnel_assignments();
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

    function save_personnel_assignments(){
        var school_year = $('#school_year').val();
        var semester = $('#semester').val();
        var enrollment_coordinator_id = $('#enrollment_coordinator_id').val();
        var records_staff_id = $('#records_staff_id').val();
        var enrollment_coordinator_designation = $('#enrollment_coordinator_designation').val();
        var records_staff_designation = $('#records_staff_designation').val();
        
        start_loader();
        $.ajax({
            url:_base_url_+"classes/Master.php?f=save_academic_year_personnel",
            method:"POST",
            data:{
                academic_year: school_year,
                semester: semester,
                enrollment_coordinator_id: enrollment_coordinator_id,
                records_staff_id: records_staff_id,
                enrollment_coordinator_designation: enrollment_coordinator_designation,
                records_staff_designation: records_staff_designation,
            },
            dataType:"json",
            error:err=>{
                console.log(err)
                alert_toast("An error occurred while saving personnel assignments.",'error');
                end_loader();
            },
            success:function(resp){
                if(typeof resp== 'object' && resp.status == 'success'){
                    location.reload();
                }else if(!!resp.msg){
                    alert_toast(resp.msg,'error');
                    end_loader();
                }else{
                    alert_toast("An error occurred.",'error');
                    end_loader();
                }
            }
        })
    }
</script>
