<?php
if(isset($_GET['id'])){
    $qry = $conn->query("SELECT * FROM `student_list` where id = '{$_GET['id']}'");
    if($qry->num_rows > 0){
        $res = $qry->fetch_array();
        foreach($res as $k => $v){
            if(!is_numeric($k))
            $$k = $v;
        }
    }
}
?>
<div class="content py-3">
    <div class="card card-outline card-primary shadow rounded-0">
        <div class="card-header">
            <h3 class="card-title"><b><?= isset($id) ? "Update Student Details - ". $student_id : "New Student" ?></b></h3>
        </div>
        <div class="card-body">
            <div class="container-fluid">
                <form action="" id="student_form">
                <input type="hidden" name="id" value="<?php echo isset($id) ? $id : '' ?>">
                    <fieldset class="border-bottom">
                        <div class="row">
                            <div class="form-group col-md-2">
                                <label for="student_id" class="control-label">Student ID</label>
                                <input type="text" name="student_id" id="student_id" autofocus value="<?= isset($student_id) ? $student_id : "" ?>" class="form-control form-control-sm rounded-0">
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-md-4">
                                <label for="firstname" class="control-label">First Name</label>
                                <input type="text" name="firstname" id="firstname" value="<?= isset($firstname) ? $firstname : "" ?>" class="form-control form-control-sm rounded-0" required>
                            </div>
                            <div class="form-group col-md-4">
                                <label for="middlename" class="control-label">Middle Name</label>
                                <input type="text" name="middlename" id="middlename" value="<?= isset($middlename) ? $middlename : "" ?>" class="form-control form-control-sm rounded-0" placeholder='optional'>
                            </div>
                            <div class="form-group col-md-4">
                                <label for="lastname" class="control-label">Last Name</label>
                                <input type="text" name="lastname" id="lastname" autofocus value="<?= isset($lastname) ? $lastname : "" ?>" class="form-control form-control-sm rounded-0" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-md-4">
                                <label for="course" class="control-label">Course</label>
                                <select name="course" id="course" class="form-control form-control-sm rounded-0" placeholder="Leave blank for Basic Education">
                                    <option value="" disabled <?= !isset($course) ? 'selected' : '' ?>></option>
                                    <?php 
                                    $course_query = $conn->query("SELECT * FROM `course_list` where delete_flag = 0 and `status` = 1 order by `name` asc");
                                    while($row = $course_query->fetch_assoc()):
                                        $selected = isset($course) && $course == $row['name'] ? 'selected' : '';
                                    ?>
                                        <option value="<?= $row['name'] ?>" <?= $selected ?>><?= $row['name'] ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="form-group col-md-2">
                                <label for="year" class="control-label">Year</label>
                                <select name="year" id="year" value="<?= isset($year) ? $year : "" ?>" class="form-control form-control-sm rounded-0" required>
                                <?php 
                                    $year_query = $conn->query("SELECT * FROM `year_level` order by `id` asc");
                                    while($row = $year_query->fetch_assoc()):
                                        $selected = isset($year) && $year == $row['year'] ? 'selected' : '';
                                    ?>
                                        <option value="<?= $row['year'] ?>" <?= $selected ?>><?= $row['year'] ?></option>
                                    <?php endwhile; ?>
                                    </select>
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-md-2">
                                <label for="gender" class="control-label">Gender</label>
                                <select name="gender" id="gender" value="<?= isset($gender) ? $gender : "" ?>" class="form-control form-control-sm rounded-0" required>
                                    <option <?= isset($gender) && $gender == 'Male' ? 'selected' : '' ?>>Male</option>
                                    <option <?= isset($gender) && $gender == 'Female' ? 'selected' : '' ?>>Female</option>
                                </select>
                            </div>
                            <div class="form-group col-md-2">
                                <label for="dob" class="control-label">Date of Birth</label>
                                <input type="date" name="dob" id="dob" value="<?= isset($dob) ? $dob : "" ?>" class="form-control form-control-sm rounded-0" required>
                            </div>
                            <div class="form-group col-md-2">
                                <label for="civil_status" class="control-label">Civil Status</label>
                                <input type="text" name="civil_status" id="contact" value="<?= isset($civil_status) ? $civil_status : "" ?>" class="form-control form-control-sm rounded-0" required>
                            </div>
                            <div class="form-group col-md-3">
                                <label for="nationality" class="control-label">Nationality</label>
                                <input type="text" name="nationality" id="nationality" value="<?= isset($nationality) ? $nationality : "" ?>" class="form-control form-control-sm rounded-0" required>
                            </div>
                            <div class="form-group col-md-3">
                                <label for="religion" class="control-label">Religion</label>
                                <input type="text" name="religion" id="religion" value="<?= isset($religion) ? $religion : "" ?>" class="form-control form-control-sm rounded-0" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-md-4">
                                <label for="email" class="control-label">E-mail</label>
                                <input type="text" name="email" id="email" value="<?= isset($email) ? $email : "" ?>" class="form-control form-control-sm rounded-0">
                            </div>
                            <div class="form-group col-md-4">
                                <label for="fb_name" class="control-label">Facebook name</label>
                                <input type="text" name="fb_name" id="fb_name" value="<?= isset($fb_name) ? $fb_name : "" ?>" class="form-control form-control-sm rounded-0">
                            </div>
                            <div class="form-group col-md-4">
                                <label for="contact" class="control-label">Contact #</label>
                                <input type="text" name="contact" id="contact" value="<?= isset($contact) ? $contact : "" ?>" class="form-control form-control-sm rounded-0">
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-md-4">
                                <label for="birthplace" class="control-label">Place of Birth</label>
                                <textarea rows="2" name="birthplace" id="birthplace" class="form-control form-control-sm rounded-0" required><?= isset($birthplace) ? $birthplace : "" ?></textarea>
                            </div>
                            <div class="form-group col-md-4">
                                <label for="present_address" class="control-label">Present Address</label>
                                <textarea rows="2" name="present_address" id="present_address" class="form-control form-control-sm rounded-0" required><?= isset($present_address) ? $present_address : "" ?></textarea>
                            </div>
                            <div class="form-group col-md-4">
                                <label for="permanent_address" class="control-label">Permanent Address</label>
                                <textarea rows="2" name="permanent_address" id="permanent_address" class="form-control form-control-sm rounded-0" required><?= isset($permanent_address) ? $permanent_address : "" ?></textarea>
                            </div>
                        </div>
                        <hr>
                        <div class="row">
                        <h3 class="card-title text-muted"><b>Educational Background</b></h3>
                        <br><br>
                        </div>
                        <div class="row text-center">
                            <div class="form-group col-md-1">
                            <h3 class="card-title"><b></b></h3>
                            <br>
                            </div>
                            <div class="form-group col-md-4">
                                <label for="elem_name" class="control-label">Name of School</label>
                            </div>
                            <div class="form-group col-md-4">
                                <label for="elem_address" class="control-label">Address</label>
                            </div>
                            <div class="form-group col-md-3">
                                <label for="elem_year" class="control-label">Academic Year</label>
                            </div>
                        </div>
                        <div class="row align-items-center">
                            <div class="d-flex justify-content-center align-items-center col-md-1">
                                <p><b>Elementary:</b></p>
                            </div>
                            <div class="form-group col-md-4 text-center">
                                <textarea rows="2" type="text" name="elem_name" id="elem_name" class="form-control form-control-sm rounded-0" required><?= isset($elem_name) ? $elem_name : "" ?></textarea>
                            </div>
                            <div class="form-group col-md-4 text-center">
                                <textarea type="text" name="elem_address" id="elem_address" class="form-control form-control-sm rounded-0" required><?= isset($elem_address) ? $elem_address : "" ?></textarea>
                            </div>
                            <div class="form-group col-md-3 text-center">
                                <textarea type="text" name="elem_year" id="elem_year" class="form-control form-control-sm rounded-0" required><?= isset($elem_year) ? $elem_year : "" ?></textarea>
                            </div>
                        </div>
                        <div class="row align-items-center">
                            <div class="d-flex justify-content-center align-items-center col-md-1">
                                <p><b>High School:</b></p>
                            </div>
                            <div class="form-group col-md-4">
                                <textarea rows="2" type="text" name="hs_name" id="hs_name" class="form-control form-control-sm rounded-0" required><?= isset($hs_name) ? $hs_name : "" ?></textarea>
                            </div>
                            <div class="form-group col-md-4">
                                <textarea type="text" name="hs_address" id="hs_address" class="form-control form-control-sm rounded-0" required><?= isset($hs_address) ? $hs_address : "" ?></textarea>
                            </div>
                            <div class="form-group col-md-3">
                                <textarea type="text" name="hs_year" id="hs_year" class="form-control form-control-sm rounded-0" required><?= isset($hs_year) ? $hs_year : "" ?></textarea>
                            </div>
                        </div>
                        <div class="row align-items-center">
                            <div class="d-flex justify-content-center align-items-center col-md-1">
                                <p><b>Vocational:</b></p>
                            </div>
                            <div class="form-group col-md-4">
                                <textarea rows="2" type="text" name="vocational_name" id="vocational_name" class="form-control form-control-sm rounded-0"><?= isset($vocational_name) ? $vocational_name : "" ?></textarea>
                            </div>
                            <div class="form-group col-md-4">
                                <textarea type="text" name="vocational_address" id="vocational_address" class="form-control form-control-sm rounded-0"><?= isset($vocational_address) ? $vocational_address : "" ?></textarea>
                            </div>
                            <div class="form-group col-md-3">
                                <textarea type="text" name="vocational_year" id="vocational_year" class="form-control form-control-sm rounded-0"><?= isset($vocational_year) ? $vocational_year : "" ?></textarea>
                            </div>
                        </div>
                        <div class="row align-items-center">
                            <div class="d-flex justify-content-center align-items-center col-md-1">
                                <p><b>College:</b></p>
                            </div>
                            <div class="form-group col-md-4">
                                <textarea rows="2" type="text" name="college_name" id="college_name" class="form-control form-control-sm rounded-0"><?= isset($college_name) ? $college_name : "" ?></textarea>
                            </div>
                            <div class="form-group col-md-4">
                                <textarea type="text" name="college_address" id="college_address" class="form-control form-control-sm rounded-0"><?= isset($college_address) ? $college_address : "" ?></textarea>
                            </div>
                            <div class="form-group col-md-3">
                                <textarea type="text" name="college_year" id="college_year" class="form-control form-control-sm rounded-0"><?= isset($college_year) ? $college_year : "" ?></textarea>
                            </div>
                        </div>
                        <hr>
                        <div class="row">
                            <h3 class="card-title text-muted"><b>Parents</b></h3>
                        </div>
                        <div class="row text-center">
                            <div class="form-group col-md-1">
                            <h3 class="card-title"><b></b></h3>
                            <br>
                            </div>
                            <div class="form-group col-md-4">
                                <label for="father_name" class="control-label">Name</label>
                            </div>
                            <div class="form-group col-md-4">
                                <label for="father_occupation" class="control-label"> Occupation</label>
                            </div>
                            <div class="form-group col-md-3">
                                <label for="father_number" class="control-label">Contact Number</label>
                            </div>
                        </div>
                        <div class="row align-items-center">
                            <div class="d-flex justify-content-center align-items-center col-md-1">
                                <p><b>Father:</b></p>
                            </div>
                            <div class="form-group col-md-4">
                                <input type="text" name="father_name" id="father_name" value="<?= isset($father_name) ? $father_name : "" ?>" class="form-control form-control-sm rounded-0" required>
                            </div>
                            <div class="form-group col-md-4">
                                <input type="text" name="father_occupation" id="father_occupation" value="<?= isset($father_occupation) ? $father_occupation : "" ?>" class="form-control form-control-sm rounded-0" required>
                            </div>
                            <div class="form-group col-md-3">
                                <input type="text" name="father_number" id="father_number" value="<?= isset($father_number) ? $father_number : "" ?>" class="form-control form-control-sm rounded-0" required>
                            </div>
                        </div>
                        <div class="row align-items-center">
                            <div class="d-flex justify-content-center align-items-center col-md-1">
                                <p><b>Mother:</b></p>
                            </div>
                            <div class="form-group col-md-4">
                                <input type="text" name="mother_name" id="mother_name" value="<?= isset($mother_name) ? $mother_name : "" ?>" class="form-control form-control-sm rounded-0" required>
                            </div>
                            <div class="form-group col-md-4">
                                <input type="text" name="mother_occupation" id="mother_occupation" value="<?= isset($mother_occupation) ? $mother_occupation : "" ?>" class="form-control form-control-sm rounded-0" required>
                            </div>
                            <div class="form-group col-md-3">
                                <input type="text" name="mother_number" id="mother_number" value="<?= isset($mother_number) ? $mother_number : "" ?>" class="form-control form-control-sm rounded-0" required>
                            </div>
                        </div>
                    </fieldset>
                </form>
            </div>
        </div>
        <div class="card-footer text-right">
            <button class="btn btn-flat btn-primary btn-sm" type="submit" form="student_form">Save Student Details</button>
            <a href="<?php echo isset($id) ? './?page=students/view_student&id=' . $id : './?page=students'; ?>" class="btn btn-flat btn-default border btn-sm">Cancel</a>
        </div>
    </div>
</div>
<script>
    $(function(){
        $('#student_form').submit(function(e){
            e.preventDefault();
            var _this = $(this)
            $('.pop-msg').remove()
            var el = $('<div>')
                el.addClass("pop-msg alert")
                el.hide()
            start_loader();
            $.ajax({
                url:_base_url_+"classes/Master.php?f=save_student",
				data: new FormData($(this)[0]),
                cache: false,
                contentType: false,
                processData: false,
                method: 'POST',
                type: 'POST',
                dataType: 'json',

                error:err=>{
					end_loader();
					console.log(err)
					alert_toast("An error occured",'error');
                    //location.href = "./?page=students";
                    //location.reload();
				},
                
                success:function(resp){
                    if(resp.status == 'success'){
                        location.href="./?page=students/view_student&id=" + resp.sid;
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
                
            });
        })
    })
</script>