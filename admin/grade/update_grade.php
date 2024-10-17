<?php
require_once('../../config.php');
if(isset($_GET['id'])){
    $id = (int)$_GET['id']; // Cast to integer for safety
	$realId = $id;
    $userId = $_settings->userdata('id');
    $qry = $conn->query("SELECT *,subjects_history.id as read_id,CONCAT(student_list.lastname,', ',student_list.firstname) as student_fname from subjects_history left join student_list on subjects_history.student_id = student_list.id WHERE subjects_history.id = '{$_GET['id']}'");//
    if($qry->num_rows > 0){
        $res = $qry->fetch_array();
        foreach($res as $k => $v){
            if(!is_numeric($k))
            $$k = $v;
        }
    }
}
?>

<?php 
// Retrieve the user ID
$userId = $_settings->userdata('id');
?>

<style>
	img#cimg{
		height: 17vh;
		width: 25vw;
		object-fit: scale-down;

	}
</style>

<? echo $id; ?>
<div class="container-fluid">
    <form action="" id="subject-form">
        <input type="hidden" name="id" value="<?php echo isset($realId) ? $realId : '' ?>">
        <div class="form-group">
            <label for="student_fname" class="control-label">Name</label>
            <input type="text" name="student_fname" id="student_fname" class="form-control form-control-border" disabled value ="<?php echo isset($student_fname) ? $student_fname : '' ?>" >
        </div>
        <div class="form-group">
            <label for="" class="control-label">Subject Code</label>
            <input type="text" name="" id="" class="form-control form-control-border" disabled value ="<?php echo isset($subject_code) ? $subject_code : '' ?>" >
        </div>
        <div class="form-group">
            <div class="row">
            <div class="col-md-4">
            <label for="prelim_grade" class="control-label">Prelim Grade</label>
            <input type="text" name="prelim_grade" id="prelim_grade" class="form-control form-control-border" value ="<?php echo isset($prelim_grade) ? $prelim_grade : '' ?>" >
            </div>
            <div class="col-md-4">
            <label for="midterm_grade" class="control-label">Midterm Grade</label>
            <input type="text" name="midterm_grade" id="midterm_grade" class="form-control form-control-border" value ="<?php echo isset($midterm_grade) ? $midterm_grade : '' ?>" >
            </div>
            <div class="col-md-4">
            <label for="initial_grade" class="control-label">Final Grade</label>
            <input type="text" name="initial_grade" id="initial_grade" class="form-control form-control-border" value ="<?php echo isset($initial_grade) ? $initial_grade : '' ?>" >
            </div>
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
</script>