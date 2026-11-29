<?php
require_once(__DIR__ . '/../../config.php');
if(isset($_GET['id'])){
    /*
    // Output the raw $_GET array for debugging
    echo "<pre>";
    print_r($_GET);
    echo "</pre>";
*/
    $id = (int)$_GET['id']; // Cast to integer for safety
/*
    // Debugging output
    echo "ID from URL: " . htmlspecialchars($_GET['id']) . "<br>";
    echo "Casted ID: " . $id . "<br>";
    */
    $otherId = $id;
    $qry = $conn->query("SELECT *,CONCAT(`description`,' ',alt,' - ',section_name) as class_name, sl.id as read_id from `section_list` sl inner join course_list cl on sl.course_id = cl.id inner join year_level yl on sl.year_id = yl.id where sl.id = '{$id}'");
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
        <input  name="id" type="hidden" value="<?php echo isset($otherId) ? $otherId : '' ?>">
        <div class="form-group">
            <label for="course_id" class="control-label">Course</label>
            <select name="course_id" id="course_id" class="form-control form-control-sm form-control-border">
                <option value="" disabled <?= !isset($course_id) ? "selected" : "" ?>></option>
                <?php 
                $course_query = $conn->query("SELECT * FROM `course_list` where delete_flag = 0");//alternative// where course_id = '{$course_id}'".(isset($prerequisite)? " or code = '{$prerequisite}'" : "")."  //
                while($row = $course_query->fetch_assoc()):
                ?>
                    <option value="<?= $row['id'] ?>" <?= isset($course_id) && $course_id == $row['id'] ? 'selected' : '' ?>><?= $row['name'] ?></option>
                <?php endwhile; ?>
            </select>
            <!--<small><i>Leave this blank for basic education.</i></small>-->
        </div>
        <div class="form-group">
            <label for="year_id" class="control-label">Year</label>
            <select name="year_id" id="year_id" class="form-control form-control-sm form-control-border">
                <option value="" disabled <?= !isset($year_id) ? "selected" : "" ?>></option>
                <?php 
                $year_query = $conn->query("SELECT * FROM `year_level`");
                while($row = $year_query->fetch_assoc()):
                ?>
                    <option value="<?= $row['id'] ?>" <?= isset($year_id) && $year_id == $row['id'] ? 'selected' : '' ?>><?= $row['year'] ?></option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="section_name" class="control-label">Section</label>
            <input type="text" name="section_name" id="section_name" class="form-control form-control-border" placeholder="Enter Section" value="<?php echo isset($section_name) ? $section_name : '' ?>" required>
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
                url:_base_url_+"classes/Master.php?f=save_section",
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
