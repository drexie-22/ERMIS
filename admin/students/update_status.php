<?php
require_once(__DIR__ . '/../../config.php');
if(isset($_GET['student_id'])){
    $qry = $conn->query("SELECT * FROM `student_list` where id = '{$_GET['student_id']}'");
    if($qry->num_rows > 0){
        $res = $qry->fetch_array();
        foreach($res as $k => $v){
            if(!is_numeric($k))
            $$k = $v;
        }
    }else{
        echo "<center><small class='text-muted'>Unknown student ID.</small></center>";
        exit;
    }
}else{
    echo "<center><small class='text-muted'>Student ID is required.</small></center>";
    exit;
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
    <form action="" id="status-form">
        <input type="hidden" name="id" value="<?php echo isset($id) ? $id : '' ?>">
        <div class="form-group">
            <label for="status" class="control-label">Status</label>
            <select id="status" name ="status" class="form-control form-control-border form-control-sm" required>
                <option value="0" <?= isset($status) && $status == 0 ? 'selected' : '' ?>>New</option>
                <option value="1" <?= isset($status) && $status == 1 ? 'selected' : '' ?>>Regular</option>
                <option value="2" <?= isset($status) && $status == 2 ? 'selected' : '' ?>>Irregular</option>
                <option value="3" <?= isset($status) && $status == 3 ? 'selected' : '' ?>>Returnee</option>
                <option value="4" <?= isset($status) && $status == 4 ? 'selected' : '' ?>>Transferred In</option>
                <option value="5" <?= isset($status) && $status == 5 ? 'selected' : '' ?>>Failed</option>
                <option value="6" <?= isset($status) && $status == 6 ? 'selected' : '' ?>>Transferred Out</option>
                <option value="7" <?= isset($status) && $status == 7 ? 'selected' : '' ?>>Drop out</option>
                <option value="8" <?= isset($status) && $status == 8 ? 'selected' : '' ?>>Graduated</option>
            </select>
        </div>
    </form>
</div>
<script>
    $(function(){
        $('#uni_modal').on('shown.bs.modal',function(){
            $('#amount').focus();
        })
        $('#uni_modal #status-form').submit(function(e){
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
                url:_base_url_+"classes/Master.php?f=update_student_status",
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
