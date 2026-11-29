<?php
require_once(__DIR__ . '/../../config.php');
if(isset($_GET['id'])){
    $qry = $conn->query("SELECT * FROM `student_subject_history` where id = '{$_GET['id']}'");
    if($qry->num_rows > 0){
        $res = $qry->fetch_array();
        foreach($res as $k => $v){
            if(!is_numeric($k))
            $$k = $v;
        }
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
    <form action="" id="course-form">
        <input type="hidden" name="id" value="<?php echo isset($id) ? $id : '' ?>">
        <div class="form-group">
            <label for="subject_code" class="control-label">Subject Code</label>
            <input type="text" name="subject_code" id="subject_code" class="form-control form-control-border" placeholder="Enter Subject Code" value ="<?php echo isset($subject_code) ? $subject_code : '' ?>" required>
        </div>
        
        <div class="form-group">
            <label for="descriptive_title" class="control-label">Descriptive Title</label>
            <textarea rows="3" name="descriptive_title" id="descriptive_title" class="form-control form-control-sm rounded-0" required><?php echo isset($descriptive_title) ? ($descriptive_title) : '' ?></textarea>
        </div>
                
        <div class="form-group">
            <label for="final_grades" class="control-label">Final Grade</label>
            <input type="text" name="final_grades" id="final_grades" class="form-control form-control-border" placeholder="Enter Final Grade" value ="<?php echo isset($final_grades) ? $final_grades : '' ?>" required>
        </div>
        
        <div class="form-group">
            <label for="units" class="control-label">Units</label>
            <input type="number" name="units" id="units" class="form-control form-control-border" placeholder="Enter Units" value ="<?php echo isset($units) ? $units : '' ?>" required>
        </div>

    </form>
</div>
<script>
    $(function(){
        $('#uni_modal').on('shown.bs.modal',function(){
            $('#department_id').select2({
                placeholder:'Please Select Here',
                width:'100%',
                dropdownParent:$('#uni_modal')
            })
        })
        $('#uni_modal #course-form').submit(function(e){
            e.preventDefault();
            var _this = $(this)
            $('.pop-msg').remove()
            var el = $('<div>')
                el.addClass("pop-msg alert")
                el.hide()
            start_loader();
            $.ajax({
                url:_base_url_+"classes/Master.php?f=save_record_ssh",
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
