<?php
require_once(__DIR__ . '/../../config.php');

$key_id = $id = $course_id = null; // Initialize variables
$studentId = $_GET['student_id'];
if(isset($_GET['id'])){
    $qry = $conn->query("SELECT * from credited_units cu left join subjects_history sh on cu.student_id = sh.student_id AND cu.subject_id = sh.subject_code left join subject_list sbl on cu.subject_id = sbl.id where cu.id = '{$_GET['id']}'");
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
        <input type="hidden" name="id" value="<?php echo isset($_GET['id']) ? $_GET['id'] : '' ?>">
        <input type="hidden" name="student_id" value="<?php echo isset($studentId) ? $studentId : '' ?>">
        <div class="form-group">
            <label for="subject_id" class="control-label">Subject Code</label>
            <!--<input type="text" name="code" id="code" class="form-control form-control-border" placeholder="Enter Subject Code" value ="<?php echo isset($code) ? $code : '' ?>" required>-->
            
            <select name="subject_id" id="subject_id" class="form-control form-control-border select2" required>
                <!--<option disabled value="<?php echo isset($subject_id) ? $subject_id : '' ?>" <?= !isset($code) ? "selected" : "" ?>></option>-->
                <?php 
                // Assume you have a database connection established

                $code_qry = $conn->query("SELECT *, subjects_history.id as pass_id, subjects_history.subject_code as pass_code
                                          FROM `subjects_history`
                                          inner join subject_list on subjects_history.subject_code = subject_list.id
                                          where student_id = '{$studentId}'");//alternative// where course_id = '{$course_id}'".(isset($prerequisite)? " or code = '{$prerequisite}'" : "")."  //
                
                while($row = $code_qry->fetch_assoc()):
                ?>
                    <option value="<?= $row['pass_code'] ?>" <?= isset($subject_id) && $subject_id == $row['pass_code'] ? 'selected' : '' ?>><?= $row['code'] ?></option>
                <?php endwhile; ?>
            </select>
        </div>

        <div class="row">
            <div class="form-group col-md">
                <label for="final_grade_1" class="control-label">Final Grades</label>
                <input type="text" style="" name="final_grade_1" id="final_grade_1" class="form-control form-control-border" placeholder="Enter Final Grades" value ="<?php echo isset($final_grade_1) ? $final_grade_1 : '' ?>" required>
            </div>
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
    $('#subject_id').select2({
        placeholder: 'Please Select Here',
        width: '100%',
        dropdownParent: $('body'), // Append dropdown to body
    }).focus();
        // Move the search box to the bottom
        $('#subject_id').on('select2:open', function() {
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
                url:_base_url_+"classes/Master.php?f=save_credited_units",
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
