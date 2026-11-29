<?php
require_once(__DIR__ . '/../../config.php');
$course_id = null; // Initialize variables
$studentId = $_GET['student_id'];
if(isset($_GET['student_id'])){
    $qry = $conn->query("SELECT *,th.id as key_id from `transfer_history` th where th.student_id = '{$_GET['student_id']}'");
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
        <input type="hidden" name="id" value="<?php echo isset($key_id) ? $key_id : '' ?>">
        <input type="hidden" name="student_id" value="<?php echo isset($studentId) ? $studentId : '' ?>">
        <div class="form-group">
            <label for="previous_school" class="control-label">Previous School</label>
            <textarea name="previous_school" id="previous_school" class="form-control form-control-border" required><?php echo isset($previous_school) ? $previous_school : '' ?></textarea>
        </div>
        <div class="form-group">
            <label for="previous_course" class="control-label">Previous Course</label>
            <input type="text" name="previous_course" id="previous_course" class="form-control form-control-border" placeholder="Enter Course" value="<?php echo isset($previous_course) ? $previous_course : '' ?>">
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
                url:_base_url_+"classes/Master.php?f=save_transfer_history",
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
