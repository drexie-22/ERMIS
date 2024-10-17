<?php
require_once('../../config.php');
if(isset($_GET['id'])){
    //$id = (int)$_GET['id']; // Cast to integer for safety
    $validId = (int)$_GET['id'];
    //echo "ID from URL: " . htmlspecialchars($_GET['id']) . "<br>";
    $qry = $conn->query("SELECT *,CONCAT(lastname,', ',firstname) as student_name from `student_list` sl where sl.id = '{$validId}'");
    //$qry = $conn->query("SELECT *,CONCAT(firstname,' ',lastname) as student_name,course_list.id as id_check from student_list inner join course_list on student_list.course = course_list.name where student_list.section_id <> '' or student_list.section_id is null and course_list.id = '{$_GET['id']}'");
    // and course_list.id = '{$id}'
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
//$userId = $_settings->userdata('id');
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
        <input name="section_id" type="hidden" id="section_id" value="<?php echo isset($validId) ? $validId : '' ?>">
        <div class="form-group">
                <label for="id" class="control-label">Name</label>
                <select name="id" id="id" class="form-control form-control-sm form-control-border rounded-0 select2 name" required>
                <?php
                    $qry = $conn->query("SELECT *,CONCAT(student_id,' - ',lastname,', ',firstname) as student_cname, student_list.id as student_unique_id from `student_list` where section_id is null or section_id = '' ");
                    while($row = $qry->fetch_assoc()):
                ?>
                <option value="<?= $row['student_unique_id'] ?>"><?= $row['student_cname'] ?></option>
                <?php endwhile; ?>
                </select>
        </div>
    </form>
</div>
<script>
    $(function(){
    
        $('#uni_modal').on('shown.bs.modal',function(){
            $('#amount').focus();
            $('.name').select2({
                placeholder:'Please Select Here',
                width:'100%',
                dropdownParent:$('#uni_modal')
            })
        })
         
        $('#uni_modal #subject-form').submit(function(e){
            e.preventDefault();
            var _this = $(this)
            $('.pop-msg').remove()
            var el = $('<div>')
                el.addClass("pop-msg alert")
                el.hide()
            start_loader();
            $.ajax({
                url:_base_url_+"classes/Master.php?f=save_student_classroom",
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