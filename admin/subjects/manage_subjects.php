<?php
require_once('../../config.php');
if(isset($_GET['id'])){
    $qry = $conn->query("SELECT s.*, c.name as course from `subject_list` s inner join course_list c on s.course_id = c.id where s.id = '{$_GET['id']}'");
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
    <form action="" id="subject-form">
        <input type="hidden" name="id" value="<?php echo isset($id) ? $id : '' ?>">
        <div class="form-group">
            <label for="code" class="control-label">Subject Code</label>
            <input type="text" name="code" id="code" class="form-control form-control-border" placeholder="Enter subject code" value ="<?php echo isset($code) ? $code : '' ?>" required>
        </div>
        <div class="form-group">
            <label for="title" class="control-label">Descriptive Title</label>
            <input type="text" name="title" id="title" class="form-control form-control-border" placeholder="Enter Descriptive Title" value="<?php echo isset($title) ? $title : '' ?>" required>
        </div>
        <div class="form-group">
            <label for="unit" class="control-label">Units</label>
            <input type="number" name="unit" id="unit" class="form-control form-control-border" placeholder="Enter the number of units" value ="<?php echo isset($unit) ? $unit : '' ?>" required>
        </div>
        <div class="form-group">
            <label for="prerequisite" class="control-label">Pre-Requisite</label>
            <select name="prerequisite" id="prerequisite" class="form-control form-control-sm form-control-border select2">
                <option value="None" <?= !isset($prerequisite) ? "selected" : "" ?>>None</option>
                <?php 
                $prerequisite_query = $conn->query("SELECT * FROM `subject_list`");//alternative// where course_id = '{$course_id}'".(isset($prerequisite)? " or code = '{$prerequisite}'" : "")."  //
                while($row = $prerequisite_query->fetch_assoc()):
                ?>
                    <option value="<?= $row['code'] ?>" <?= isset($prerequisite) && $prerequisite == $row['code'] ? 'selected' : '' ?>><?= $row['code'] ?></option>
                <?php endwhile; ?>
                <?php 
                $year_query = $conn->query("SELECT * FROM `year_level`");//alternative// where course_id = '{$course_id}'".(isset($prerequisite)? " or code = '{$prerequisite}'" : "")."  //
                while($row = $year_query->fetch_assoc()):
                ?>
                    <option value="<?= $row['year'] ?>" <?= isset($prerequisite) && $prerequisite == $row['year'] ? 'selected' : '' ?>><?= $row['year'] ?></option>
                <?php endwhile; ?>
            </select>
        </div>
		<div class="form-group">
            <label for="course_id" class="control-label">Course</label>
            <select name="course_id" id="course_id" class="form-control form-control-sm form-control-border" required>
                <option value="" disabled <?= !isset($course_id) ? "selected" : "" ?>></option>
					<?php 
						$i = 1;
						$qry = $conn->query("SELECT * from `course_list` order by course_list.name asc ");
						while($row = $qry->fetch_assoc()):
					?>
                    <option value="<?= $row['id'] ?>" <?= isset($course_id) && $course_id == $row['id'] ? 'selected' : '' ?>><?= $row['name'] ?></option>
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
            dropdown.append(searchField.parent()); // Move search field to the end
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
                url:_base_url_+"classes/Master.php?f=save_subject",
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