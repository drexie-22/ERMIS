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

<?php if($_settings->userdata('type') == 5): ?>
<br>
<?php endif; ?>
<div class="content py-3">
    <div class="card card-outline card-primary shadow rounded-0">
        <div class="card-header">
            <h3 class="card-title"><b><?= isset($id) ? "Update Student Details - ". $student_id : "New Student" ?></b></h3>
            <div class="card-tools">
            <button class="btn btn-flat btn-primary btn-sm" type="submit" form="student_form">Save Student Details</button>
            <?php if($_settings->userdata('type') != 5):?>
            <a href="<?php echo isset($id) ? './?page=students/view_student&id=' . $id : './?page=students'; ?><?php 
                            if(isset($_GET['year'])){
                                $keyYear = $_GET['year'];
                                echo "&year=". $keyYear;
                            }elseif(isset($_GET['yearId']) && ($_GET['courseId'])){
                                $studentYear = $_GET['yearId']; // Cast to integer for safety
                                $studentCourse = $_GET['courseId']; // Cast to integer for safety
                                echo "&courseId=". $studentCourse . "&yearId=" . $studentYear;
                            }elseif(isset($_GET['year'])){
                                $acadYear = (int)$_GET['year']; // Cast to integer for safety
                                echo "&year=". $acadYear;
                            }
                        ?>" class="btn btn-flat btn-default border btn-sm">Cancel</a>
            <?php endif; ?>
            </div>
        </div>
        <div class="card-body">
            <div class="container-fluid">
                <form action="" id="student_form">
                <input type="hidden" name="id" value="<?php echo isset($id) ? $id : '' ?>">
                    <fieldset class="border-bottom">
                        <div class="row">
                            <div class="form-group col-md-2">
                                <label for="student_id" class="control-label">Student ID</label>
                                <input type="text" name="student_id" id="student_id" readonly placeholder="Assigned automatically when saved" autocomplete="off" value="<?= isset($student_id) ? $student_id : "" ?>" class="form-control form-control-sm rounded-0">
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-md-4">
                                <label for="firstname" class="control-label">First Name</label>
                                <input type="text" <?= !isset($id) ? 'required' : '' ?> name="firstname" id="firstname" autocomplete="given-name" value="<?= isset($firstname) ? $firstname : "" ?>" class="form-control form-control-sm rounded-0" required>
                            </div>
                            <div class="form-group col-md-4">
                                <label for="middlename" class="control-label">Middle Name</label>
                                <input type="text" name="middlename" id="middlename" autocomplete="additional-name" value="<?= isset($middlename) ? $middlename : "" ?>" class="form-control form-control-sm rounded-0 na-field" data-na="middle" data-req="0">
                                <div class="form-check mb-0">
                                <input type="checkbox" class="form-check-input na-chk" data-na="middle" id="middle_na" name="middle_na" value="1">
                                <label class="form-check-label" for="middle_na" style="font-size:0.7rem;">Middle Name N/A</label>
                            </div>
                            </div>
                            <div class="form-group col-md-4">
                                <label for="lastname" class="control-label">Last Name</label>
                                <input type="text" <?= !isset($id) ? 'required' : '' ?> name="lastname" id="lastname" autofocus autocomplete="family-name" value="<?= isset($lastname) ? $lastname : "" ?>" class="form-control form-control-sm rounded-0" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-md-4">
                                <label for="course" class="control-label">Course</label>
                                <select <?= !isset($id) ? 'required' : '' ?> name="course" id="course" class="form-control form-control-sm rounded-0" placeholder="Leave blank for Basic Education" required>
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
                                <select <?= !isset($id) ? 'required' : '' ?> name="year" id="year" value="<?= isset($year) ? $year : "" ?>" class="form-control form-control-sm rounded-0" required>
                                <?php 
                                    $year_query = $conn->query("SELECT * FROM `year_level` order by `id` asc");
                                    while($row = $year_query->fetch_assoc()):
                                        $selected = isset($year) && $year == $row['year'] ? 'selected' : '';
                                    ?>
                                        <option value="<?= $row['year'] ?>" <?= $selected ?>><?= $row['year'] ?></option>
                                    <?php endwhile; ?>

                                    <!--
                                <?php 
                                    $grade_query = $conn->query("SELECT * FROM `grade_level` order by `id` asc");
                                    while($graderow = $grade_query->fetch_assoc()):
                                        $selected = isset($year) && $year == $graderow['grade'] ? 'selected' : '';
                                    ?>
                                        <option value="<?= $graderow['grade'] ?>" <?= $selected ?>><?= $graderow['grade'] ?></option>
                                    <?php endwhile; ?>
                                    -->
                                    
                                    </select>
                            </div>
                            </div>
                        <div class="row">
                            <div class="form-group col-md-2">
                                <label for="gender" class="control-label">Sex</label>
                                <select <?= !isset($id) ? 'required' : '' ?> name="gender" id="gender" value="<?= isset($gender) ? $gender : "" ?>" class="form-control form-control-sm rounded-0" required>
                                    <option <?= isset($gender) && $gender == 'Male' ? 'selected' : '' ?>>Male</option>
                                    <option <?= isset($gender) && $gender == 'Female' ? 'selected' : '' ?>>Female</option>
                                </select>
                            </div>
                            <div class="form-group col-md-2">
                                <label for="dob" class="control-label">Date of Birth</label>
                                <input type="date" <?= !isset($id) ? 'required' : '' ?> name="dob" id="dob" autocomplete="bday-day" value="<?= isset($dob) ? $dob : "" ?>" class="form-control form-control-sm rounded-0" required>
                            </div>
                            <div class="form-group col-md-2">
                                <label for="civil_status" class="control-label">Civil Status</label>
                                <select <?= !isset($id) ? 'required' : '' ?> name="civil_status" id="civil_status" value="<?= isset($civil_status) ? $civil_status : "" ?>" class="form-control form-control-sm rounded-0" required>
                                    <option <?= isset($civil_status) && $civil_status == 'Single' ? 'selected' : '' ?>>Single</option>
                                    <option <?= isset($civil_status) && $civil_status == 'Married' ? 'selected' : '' ?>>Married</option>
                                    <option <?= isset($civil_status) && $civil_status == 'Widowed' ? 'selected' : '' ?>>Widowed</option>
                                    <option <?= isset($civil_status) && $civil_status == 'Common-in-law' ? 'selected' : '' ?>>Common-in-law</option>
                                </select>
                            </div>
                            <div class="form-group col-md-3">
                                <label for="nationality" class="control-label">Nationality</label>
                                <input type="text" <?= !isset($id) ? 'required' : '' ?> name="nationality" id="nationality" value="<?= isset($nationality) ? $nationality : "" ?>" class="form-control form-control-sm rounded-0" required>
                            </div>
                            <div class="form-group col-md-3">
                                <label for="religion" class="control-label">Religion</label>
                                <input type="text" <?= !isset($id) ? 'required' : '' ?> name="religion" id="religion" value="<?= isset($religion) ? $religion : "" ?>" class="form-control form-control-sm rounded-0" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="form-group col-md-4">
                                <label for="email" class="control-label">E-mail</label>
                                <input type="email" <?= !isset($id) ? 'required' : '' ?> name="email" id="email" autocomplete="email" value="<?= isset($email) ? $email : "" ?>" class="form-control form-control-sm rounded-0">
                            </div>
                            <div class="form-group col-md-4">
                                <label for="fb_name" class="control-label">Facebook name</label>
                                <input type="text" <?= !isset($id) ? 'required' : '' ?> name="fb_name" id="fb_name" value="<?= isset($fb_name) ? $fb_name : "" ?>" class="form-control form-control-sm rounded-0">
                            </div>
                            <div class="form-group col-md-4">
                                <label for="contact" class="control-label">Contact #</label>
                                <input type="text" <?= !isset($id) ? 'required' : '' ?> name="contact" id="contact" required inputmode="numeric" maxlength="11" pattern="09[0-9]{9}" title="Enter exactly 11 digits starting with 09 (e.g. 09171234567)." autocomplete="tel" value="<?= isset($contact) ? $contact : "" ?>" class="form-control form-control-sm rounded-0">
                            </div>
                        </div>
                        <div class="row"><div class="form-group col-md-4">
                                <label for="birthplace" class="control-label">Place of Birth</label>
                                <textarea rows="2" <?= !isset($id) ? 'required' : '' ?> name="birthplace" id="birthplace" class="form-control form-control-sm rounded-0" required><?= isset($birthplace) ? $birthplace : "" ?></textarea>
                            </div></div>
<?php include __DIR__.'/../../inc/enrollment_address.php'; ?>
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
                                <label class="control-label">Name of School</label>
                            </div>
                            <div class="form-group col-md-4">
                                <label class="control-label">Address</label>
                            </div>
                            <div class="form-group col-md-3">
                                <label class="control-label">Academic Year</label>
                            </div>
                        </div>
                 <!--       <div class="row align-items-center">
                            <div class="d-flex justify-content-center align-items-center col-md-1">
                                <p><b>Elementary:</b></p>
                            </div>
                            <div class="form-group col-md-4 text-center">
                                <textarea rows="2" type="text" name="elem_name" id="elem_name" class="form-control form-control-sm rounded-0" data-na="elem" ><?= isset($elem_name) ? $elem_name : "" ?></textarea>
</div>
<div class="form-group col-md-4 text-center">
    <input type="checkbox" class="form-check-input na-chk" id="elem_na" name="elem_na" value="1" data-na="elem">
    <label class="form-check-label" for="elem_na" style="font-size:0.7rem;">N/A</label>
</div>
                            </div>
                            <div class="form-group col-md-4 text-center">
                                <textarea type="text" name="elem_address" id="elem_address" class="form-control form-control-sm rounded-0" ><?= isset($elem_address) ? $elem_address : "" ?></textarea>
                            </div>
                            <div class="form-group col-md-3 text-center">
                                <textarea type="text" name="elem_year" id="elem_year" class="form-control form-control-sm rounded-0" ><?= isset($elem_year) ? $elem_year : "" ?></textarea>
                            </div>
                        </div>-->
<!-- do not require for basic education-->
                     <!--   <div class="row align-items-center">
                            <div class="d-flex justify-content-center align-items-center col-md-1">
                                <p><b>Junior High School:</b></p>
                            </div>
                            <div class="form-group col-md-4">
                                <textarea rows="2" type="text" name="hs_name" id="hs_name" class="form-control form-control-sm rounded-0" ><?= isset($hs_name) ? $hs_name : "" ?></textarea>
                            </div>
                            <div class="form-group col-md-4">
                                <textarea type="text" name="hs_address" id="hs_address" class="form-control form-control-sm rounded-0" ><?= isset($hs_address) ? $hs_address : "" ?></textarea>
                            </div>
                            <div class="form-group col-md-3">
                                <textarea type="text" name="hs_year" id="hs_year" class="form-control form-control-sm rounded-0" ><?= isset($hs_year) ? $hs_year : "" ?></textarea>
                            </div>
                        </div>-->
                        <div class="row align-items-center">
                            <div class="d-flex justify-content-center align-items-center col-md-1">
                                <p><b>Senior High School:</b></p>
                            </div>
                            <div class="form-group col-md-4">
                                <textarea rows="2" type="text" <?= !isset($id) ? 'required' : '' ?> name="shs_name" id="shs_name" class="form-control form-control-sm rounded-0" ><?= isset($shs_name) ? $shs_name : "" ?></textarea>
                            </div>
                            <div class="form-group col-md-4">
                                <textarea type="text" <?= !isset($id) ? 'required' : '' ?> name="shs_address" id="shs_address" class="form-control form-control-sm rounded-0" ><?= isset($shs_address) ? $shs_address : "" ?></textarea>
                            </div>
                            <div class="form-group col-md-3">
                                <textarea type="text" <?= !isset($id) ? 'required' : '' ?> name="shs_year" id="shs_year" class="form-control form-control-sm rounded-0" ><?= isset($shs_year) ? $shs_year : "" ?></textarea>
                            </div>
                        </div>
                        <div class="row align-items-center">
                            <div class="d-flex justify-content-center align-items-center col-md-1">
                                <p><b>Strand:</b></p>
                            </div>
                            <div class="form-group col-md-4">
                                <input type="text" <?= !isset($id) ? 'required' : '' ?> name="strand_name" id="strand_name" class="form-control form-control-sm rounded-0" value="<?= isset($strand_name) ? $strand_name : "" ?>">
                            </div>
                        </div>
                        <div class="row align-items-center">
                            <div class="d-flex justify-content-center align-items-center col-md-1">
                                <p><b>Vocational:</b></p>
                            </div>
                            <div class="form-group col-md-4">
                                <textarea rows="2" type="text" <?= !isset($id) ? 'required' : '' ?> name="vocational_name" id="vocational_name" class="form-control form-control-sm rounded-0 na-field" data-na="vocational" data-req="0"><?= isset($vocational_name) ? $vocational_name : "" ?></textarea>
                            </div>
                            <div class="form-group col-md-4">
                                <textarea type="text" <?= !isset($id) ? 'required' : '' ?> name="vocational_address" id="vocational_address" class="form-control form-control-sm rounded-0 na-field" data-na="vocational" data-req="0"><?= isset($vocational_address) ? $vocational_address : "" ?></textarea>
                            </div>
                            <div class="form-group col-md-3">
                                <textarea type="text" <?= !isset($id) ? 'required' : '' ?> name="vocational_year" id="vocational_year" class="form-control form-control-sm rounded-0 na-field" data-na="vocational" data-req="0"><?= isset($vocational_year) ? $vocational_year : "" ?></textarea>
                            </div>
</div>
                        <div class="form-group col-md-1 text-center">
                            <div class="form-check mb-0">
                                <input type="checkbox" class="form-check-input na-chk" data-na="vocational" id="vocational_na" name="vocational_na" value="1">
                                <label class="form-check-label" for="vocational_na" style="font-size:0.7rem;">N/A</label>
                            </div>
                        </div>
                        </div>
                        <div class="row align-items-center">
                            <div class="d-flex justify-content-center align-items-center col-md-1">
                                <p><b>College:</b></p>
                            </div>
                            <div class="form-group col-md-4">
                                <textarea rows="2" type="text" <?= !isset($id) ? 'required' : '' ?> name="college_name" id="college_name" class="form-control form-control-sm rounded-0 na-field" data-na="college" data-req="0"><?= isset($college_name) ? $college_name : "" ?></textarea>
                            </div>
                            <div class="form-group col-md-4">
                                <textarea type="text" <?= !isset($id) ? 'required' : '' ?> name="college_address" id="college_address" class="form-control form-control-sm rounded-0 na-field" data-na="college" data-req="0"><?= isset($college_address) ? $college_address : "" ?></textarea>
                            </div>
                            <div class="form-group col-md-3">
                                <textarea type="text" <?= !isset($id) ? 'required' : '' ?> name="college_year" id="college_year" class="form-control form-control-sm rounded-0 na-field" data-na="college" data-req="0"><?= isset($college_year) ? $college_year : "" ?></textarea>
                            </div>
</div>
                        <div class="form-group col-md-1 text-center">
                            <div class="form-check mb-0">
                                <input type="checkbox" class="form-check-input na-chk" data-na="college" id="college_na" name="college_na" value="1">
                                <label class="form-check-label" for="college_na" style="font-size:0.7rem;">N/A</label>
                            </div>
                        </div>
                        </div>
<div class="row align-items-center">
                            <div class="d-flex justify-content-center align-items-center col-md-1">
                                <p><b>Course:</b></p>
                            </div>
                            <div class="form-group col-md-4">
                                <input type="text" <?= !isset($id) ? 'required' : '' ?> name="course_name" id="course_name" class="form-control form-control-sm rounded-0 na-field" data-na="course" data-req="1" value="<?= isset($course_name) ? $course_name : "" ?>">
                            </div>
</div>
                        <div class="form-group col-md-1 text-center">
                            <div class="form-check mb-0">
                                <input type="checkbox" class="form-check-input na-chk" data-na="course" id="course_na" name="course_na" value="1">
                                <label class="form-check-label" for="course_na" style="font-size:0.7rem;">N/A</label>
                            </div>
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
                                <label for="father_address" class="control-label">Address</label>
                            </div>
                            <div class="form-group col-md-3">
                                <label for="father_number" class="control-label">Contact Number</label>
                            </div>
                        </div>
                        <div class="row align-items-center">
                            <div class="d-flex justify-content-center align-items-center col-md-1">
                                <p><b>Father:</b></p>
                                <div class="form-check mb-0">
                                    <input type="checkbox" class="form-check-input na-chk" id="father_na" name="father_na" value="1" data-na="father">
                                    <label class="form-check-label" for="father_na" style="font-size:0.7rem;">N/A</label>
                                </div>
                            </div>
                            <div class="form-group col-md-4">
                                <input type="text" <?= !isset($id) ? 'required' : '' ?> name="father_name" id="father_name" value="<?= isset($father_name) ? $father_name : "" ?>" class="form-control form-control-sm rounded-0 na-field" data-na="father" data-req="1" required>
                            </div>
                            <div class="form-group col-md-4">
                                <input type="text" <?= !isset($id) ? 'required' : '' ?> name="father_address" id="father_address" value="<?= isset($father_address) ? $father_address : ($father_occupation ?? "") ?>" class="form-control form-control-sm rounded-0 na-field" data-na="father" data-req="1" required>
                            </div>
                            <div class="form-group col-md-3">
                                <input type="text" <?= !isset($id) ? 'required' : '' ?> name="father_number" id="father_number" value="<?= isset($father_number) ? $father_number : "" ?>" class="form-control form-control-sm rounded-0 na-field" data-na="father" data-req="1" required>
                            </div>
                        </div>
                        <div class="row align-items-center">
                            <div class="d-flex justify-content-center align-items-center col-md-1">
                                <p><b>Mother:</b></p>
                                <div class="form-check mb-0">
                                    <input type="checkbox" class="form-check-input na-chk" id="mother_na" name="mother_na" value="1" data-na="mother">
                                    <label class="form-check-label" for="mother_na" style="font-size:0.7rem;">N/A</label>
                                </div>
                            </div>
                            <div class="form-group col-md-4">
                                <input type="text" <?= !isset($id) ? 'required' : '' ?> name="mother_name" id="mother_name" value="<?= isset($mother_name) ? $mother_name : "" ?>" class="form-control form-control-sm rounded-0 na-field" data-na="mother" data-req="1" required>
                            </div>
                            <div class="form-group col-md-4">
                                <input type="text" <?= !isset($id) ? 'required' : '' ?> name="mother_address" id="mother_address" value="<?= isset($mother_address) ? $mother_address : ($mother_occupation ?? "") ?>" class="form-control form-control-sm rounded-0 na-field" data-na="mother" data-req="1" required>
                            </div>
                            <div class="form-group col-md-3">
                                <input type="text" <?= !isset($id) ? 'required' : '' ?> name="mother_number" id="mother_number" value="<?= isset($mother_number) ? $mother_number : "" ?>" class="form-control form-control-sm rounded-0 na-field" data-na="mother" data-req="1" required>
                            </div>
                        </div>
                        <div class="row align-items-center">
                            <div class="d-flex justify-content-center align-items-center col-md-1">
                                <p><b>Guardian:</b></p>
                                <div class="form-check mb-0">
                                    <input type="checkbox" class="form-check-input na-chk" id="guardian_na" name="guardian_na" value="1" data-na="guardian">
                                    <label class="form-check-label" for="guardian_na" style="font-size:0.7rem;">N/A</label>
                                </div>
                            </div>
                            <div class="form-group col-md-4">
                                <input type="text" <?= !isset($id) ? 'required' : '' ?> name="guardian_name" id="guardian_name" value="<?= isset($guardian_name) ? $guardian_name : "" ?>" class="form-control form-control-sm rounded-0 na-field" data-na="guardian" data-req="0">
                            </div>
                            <div class="form-group col-md-4">
                                <input type="text" <?= !isset($id) ? 'required' : '' ?> name="guardian_address" id="guardian_address" value="<?= isset($guardian_address) ? $guardian_address : ($guardian_occupation ?? "") ?>" class="form-control form-control-sm rounded-0 na-field" data-na="guardian" data-req="0" placeholder="Address">
                            </div>
                            <div class="form-group col-md-3">
                                <select <?= !isset($id) ? 'required' : '' ?> name="guardian_relationship" id="guardian_relationship" class="form-control form-control-sm rounded-0 na-field" data-na="guardian" data-req="0"><option value="">Relationship</option><?php foreach(array('Father','Mother','Grandfather','Grandmother','Brother','Sister','Uncle','Aunt','Other') as $rel): ?><option value="<?= $rel ?>" <?= isset($guardian_relationship)&&$guardian_relationship===$rel?'selected':'' ?>><?= $rel ?></option><?php endforeach; ?></select>
                            </div>
                        </div>
                        <br>
<div class="row"><div class="form-group col-md-4"><label for="guardian_number">Guardian Contact Number</label><input type="text" name="guardian_number" id="guardian_number" <?= !isset($id) ? 'required' : '' ?> inputmode="numeric" maxlength="11" pattern="<?= isset($id) && ($guardian_number ?? '') === 'N/A' ? '09[0-9]{9}|N/A' : '09[0-9]{9}' ?>" title="Enter exactly 11 digits starting with 09." value="<?= htmlspecialchars((string)($guardian_number ?? ''), ENT_QUOTES, 'UTF-8') ?>" class="form-control form-control-sm rounded-0"></div></div>
                       <div class="col-3">
                            <label for="preferred_contact" class="control-label">Preferred Contact:</label>
                                <select id="preferred_contact" name ="preferred_contact" class="form-control form-control-border form-control-sm" required>
                                    <option value="1" <?= isset($preferred_contact) && $preferred_contact == 1 ? 'selected' : '' ?>>Father</option>
                                    <option value="2" <?= isset($preferred_contact) && $preferred_contact == 2 ? 'selected' : '' ?>>Mother</option>
                                    <option value="3" <?= isset($preferred_contact) && $preferred_contact == 3 ? 'selected' : '' ?>>Guardian</option>
                                </select>
                        </div>
                    </fieldset>
                </form>
            </div>
        </div>
        <div class="card-footer text-right">
            <button class="btn btn-flat btn-primary btn-sm" type="submit" form="student_form">Save Student Details</button>
            <?php if($_settings->userdata('type') != 5):?>
            <a href="<?php echo isset($id) ? './?page=students/view_student&id=' . $id : './?page=students'; ?>" class="btn btn-flat btn-default border btn-sm">Cancel</a>
            <?php endif; ?>
        </div>
    </div>
</div>
<script src="<?= base_url ?>dist/js/enrollment-form.js"></script>
<script>


    $(function(){
        var enrollmentForm = EnrollmentForm.attach(document.getElementById('student_form'), <?= json_encode(enrollment_text_fields()) ?>, <?= isset($id) ? 'false' : 'true' ?>);
        // ---- N/A Checkbox Handling (Added for Parent/Guardian Information) ----
        $('.na-chk').not('[data-na="guardian"]').on('change', function() {
            var na = $(this).is(':checked');
            var prefix = $(this).data('na'); // 'father', 'mother', or 'guardian'
            
            $(`.na-field[data-na="${prefix}"]`).each(function() {
                var $field = $(this);
                var req = $field.data('req');
                
                if (na) {
                    var currentVal = $field.val().trim();
                    // Store existing value before clearing
                    $field.data('original-value', currentVal).val('N/A').prop('disabled', true);
                    // Always remove required when N/A is checked
                    $field.removeAttr('required');
                    $field.prop('required', false);
                } else {
                    var orig = $field.data('original-value');
                    $field.val(orig || '');
                    $field.prop('disabled', false);
                    // Restore required only if data-req is '1'
                    if (req === '1') {
                        $field.attr('required', true);
                        $field.prop('required', true);
                    }
                }
            });
        });

        // Initialize: if an N/A checkbox is already checked (edit mode), apply N/A state
        $('.na-chk:checked').trigger('change');
        // Pre-check N/A when a record already stores 'N/A' values
        ['middle','vocational','college','course','father','mother','guardian'].forEach(function(p){
            var $f = $('.na-field[data-na="' + p + '"]').first();
            if($f.length && !$('#' + p + '_na').is(':checked') && $f.val().trim() === 'N/A'){
                $('#' + p + '_na').prop('checked', true).trigger('change');
            }
        });

        $('#student_form').submit(function(e){
            e.preventDefault();
            if (!enrollmentForm.validate()) return;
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
                        el.text(resp.msg + (resp.err ? ' [' + resp.err + ']' : ''))
                        _this.prepend(el)
                    }else{
                        el.addClass("alert-danger")
                        el.text("An error occurred due to unknown reason." + (resp.err ? ' [' + resp.err + ']' : ''))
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
