
<?php
require_once(__DIR__ . '/../../config.php');
if((int)$_settings->userdata('type')!==1){http_response_code(403);echo 'Access denied.';return;}

$id = $course_id = null; // Initialize variables

if(isset($_GET['id'])){
    $id =  (int)$_GET['id'];
    $qry = $conn->query("SELECT * from `grading_restriction` gr where gr.id = '{$_GET['id']}'");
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
        <input type="hidden" name="id" value="<?php echo isset($id) ? $id : '' ?>">
        <div class="form-group">
            <label for="prelim" class="control-label">Prelim</label>
            <select name="prelim" id="prelim" class="form-control form-control-sm form-control-border" required>
                <option value="1" <?= isset($prelim) && $prelim == 1 ? 'selected' : '' ?>>Open</option>
                <option value="0" <?= isset($prelim) && $prelim == 0 ? 'selected' : '' ?>>Close</option>
            </select>
        </div>
        <div class="form-group">
            <label for="midterm" class="control-label">Midterm</label>
            <select name="midterm" id="midterm" class="form-control form-control-sm form-control-border" required>
                <option value="1" <?= isset($midterm) && $midterm == 1 ? 'selected' : '' ?>>Open</option>
                <option value="0" <?= isset($midterm) && $midterm == 0 ? 'selected' : '' ?>>Close</option>
            </select>
        </div>
        <div class="form-group">
            <label for="final" class="control-label">Final</label>
            <select name="final" id="final" class="form-control form-control-sm form-control-border" required>
                <option value="1" <?= isset($final) && $final == 1 ? 'selected' : '' ?>>Open</option>
                <option value="0" <?= isset($final) && $final == 0 ? 'selected' : '' ?>>Close</option>
            </select>
        </div>
    </form>
</div>
<script>
    $(function(){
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
                url:_base_url_+"classes/Master.php?f=save_grade_act",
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
