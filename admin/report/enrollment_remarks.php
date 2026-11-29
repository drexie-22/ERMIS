<?php
require_once(__DIR__ . '/../../config.php');
if(isset($_GET['id'])){
    $id = $_GET['id']; // Cast to integer for safety
    $qry = $conn->query("SELECT remarks, CONCAT(lastname,', ', firstname,' ', middlename) as fullname
                        FROM student_list
                        where id = '{$_GET['id']}'");
    if($qry->num_rows > 0){
        $res = $qry->fetch_array();
        foreach($res as $k => $v){
            if(!is_numeric($k))
            $$k = $v;
        }
    }else{
        echo "<center><small class='text-muted'>Unknown ID.</small></center>";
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
        <?php echo "<u>" . $fullname . "</u>"; ?>
            <div class="form-group col-md-6">
                <label for="remarks" class="control-label">Remarks</label>
                <select name="remarks" id="remarks" class="form-control form-control-sm  form-control-border rounded-0" required> 
                    
                <option value="" disabled <?= !isset($remarks) ? "selected" : "" ?>>Select Remarks</option>
                <?php
                // Ensure $semester has a valid value if it's not set.
                $remarks = isset($remarks) ? $remarks : '';
                ?>

                <option <?= $remarks == 'Enrolled' ? 'selected' : '' ?>>Enrolled</option>
                <option <?= $remarks == 'AWOL' ? 'selected' : '' ?>>AWOL</option>
                <option <?= $remarks == 'Dropped' ? 'selected' : '' ?>>Dropped</option>
                <option <?= $remarks == 'Transferred-out' ? 'selected' : '' ?>>Transferred-out</option>
                </select>
            </div>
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
                url:_base_url_+"classes/Master.php?f=edit_student_remarks",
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
