<?php
require_once(__DIR__ . '/../../config.php');
if(isset($_GET['id'])){
    $id = (int)$_GET['id']; // Cast to integer for safety
    $qry = $conn->query("SELECT s.*, c.name as course
                        from `subject_list` s
                        inner join course_list c on s.course_id = c.id
                        where s.id = '{$_GET['id']}'");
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
<div class="container-fluid">
    <form action="" id="subject-form">
        <input type="hidden" name="id" value="">
        <input type="hidden" name="faculty_id" id="faculty_id" value="<?php echo isset($id) ? $id : $userId ?>">
        <div class="form-group">
                <label for="subject_id" class="control-label">Subject</label>
                <select name="subject_id" id="subject_id" class="form-control form-control-sm form-control-border rounded-0 select2" required>
                <?php
                    $subject_query = $conn->query("SELECT *, CONCAT(code,' - ',title) as subject_name, subjl.id as key_id
                                                  FROM `subject_list` subjl
                                                  INNER JOIN course_list cl on subjl.course_id = cl.id");
                    while($row = $subject_query->fetch_assoc()):
                ?>
                <option value="<?= $row['key_id'] ?>" <?= isset($subject_code) && $subject_code == $row['subject_name'] ? 'selected' : '' ?>><?= $row['subject_name'] . ' - ' . $row['description'] ?></option>
                <?php endwhile; ?>
                </select>
        </div>
        <div class="form-group">
                <label for="section_id" class="control-label">Section</label>
                <select name="section_id" id="section_id" class="form-control form-control-sm form-control-border rounded-0 select2" required>
                <?php
                    $subject_query = $conn->query("SELECT *,CONCAT(`description`,' ',alt,IF(section_name IS NOT NULL AND section_name != '', CONCAT(' - ', section_name), '')) as section_ouput, sl.id as output_id FROM `section_list` sl inner join course_list cl on sl.course_id = cl.id inner join year_level yl on sl.year_id = yl.id order by cl.description, yl.alt, sl.section_name");
                    while($row = $subject_query->fetch_assoc()):
                ?>
                <option value="<?= $row['output_id'] ?>" <?= isset($section_id) && $section_id == $row['output_id'] ? 'selected' : '' ?>><?= $row['section_ouput'] ?></option>
                <?php endwhile; ?>
                </select>
        </div>
    </form>
</div>
<script>
    $(function(){
    
        $('#uni_modal').on('shown.bs.modal',function(){
            $('#amount').focus();
            $('#subject_id').select2({
                placeholder:'Please Select Here',
                width:'100%',
                dropdownParent:$('#uni_modal')
            })
        })
        $('#uni_modal').on('shown.bs.modal',function(){
            $('#amount').focus();
            $('#section_id').select2({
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
                url:_base_url_+"classes/Master.php?f=save_faculty_subject",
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
