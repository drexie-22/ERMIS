
<?php
// Get the URL of the previous page
$previous_page = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : './?page=students';
?>


<?php
if(isset($_GET['id'])){
    $studentId = $_GET['id'];
    $qry = $conn->query("SELECT *, CONCAT(lastname,', ', firstname,' ', middlename) as fullname FROM `student_list` where id = '{$_GET['id']}'");
    if($qry->num_rows > 0){
        $res = $qry->fetch_array();
        foreach($res as $k => $v){
            if(!is_numeric($k))
            $$k = $v;
        }
    }
}
require_once __DIR__.'/../../classes/StudentAcademicProfile.php';
$selectedAcademicYear=preg_replace('/\s+/','',(string)($_GET['year'] ?? $_GET['yearId'] ?? ''));
$selectedSemester=StudentAcademicProfile::canonicalSemester((string)($_GET['semester'] ?? ''));
if (!in_array($selectedSemester,StudentAcademicProfile::SEMESTERS,true)) $selectedSemester='';
$selectedSnapshot=null;
if (isset($_GET['yearId']) && $selectedAcademicYear!=='') $_GET['yearId']=$selectedAcademicYear;
if ($selectedAcademicYear!=='' && isset($id)) {
    // Clear academic master values before resolving a historical period.
    $course=$year='Not recorded'; $status=null;
    foreach (StudentAcademicProfile::students($conn,$selectedAcademicYear,$selectedSemester) as $snapshot) {
        if ((int)$snapshot['id']===(int)$id) {
            $selectedSnapshot=$snapshot;
            $course=$snapshot['course'] ?? 'Not recorded'; $year=$snapshot['year'] ?? 'Not recorded';
            $status=$snapshot['sl_status']; break;
        }
    }
}
?>

<style>
.bg-custom-blue {
    background-color: #1e90ff; /* Dodger Blue */
}

.bg-custom-orange {
    background-color: #FF8C00; /* orange */
}

.bg-custom-darkcyan{
    background-color: #008B8B;
}
.bg-custom-chocolate {
    background-color: #C19A6B; /* brown */
}
.bg-custom-color1 {
    background-color: #FFA07A ;
}
</style>

<?php if($_settings->userdata('type') == 5): ?>
<br>
<?php endif; ?>
<div class="content py-4">
    <div class="card card-outline card-navy shadow rounded-0">
        <div class="card-header">
            <h5 class="card-title">STUDENT DETAILS</h5><br>
            <div class="card-tools" style="display:flex;flex-wrap:wrap;align-items:center;gap:2mm;">
            <?php if($_settings->userdata('type') == 1 || $_settings->userdata('type') == 2): ?>
                <button class="btn btn-sm btn-navy bg-indigo btn-flat add_academic" type="button" id=""><i class="fa fa-plus"></i><i class="fa fa-file-alt"></i> Add Academic</button>
                <!--<button class="btn btn-sm btn-navy bg-custom-blue text-white btn-flat add_subject" type="button" id=""><i class="fa fa-plus"></i><i class="fa fa-book"></i> Add Subject</button>-->
                <button class="btn btn-sm btn-navy bg-custom-chocolate text-white btn-flat add_subject" type="button" id=""><i class="fa fa-plus"></i><i class="fa fa-book"></i> Add Subject</button>
                    <?php endif; ?>
                <?php if($_settings->userdata('type') == 1 || $_settings->userdata('type') == 3): ?>
                    <a class="btn btn-sm btn-edit bg-custom-darkcyan text-white btn-flat" href="./?page=evaluate/eval_student&id=<?= isset($id) ? $id : '' ?><?php 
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
                        ?>"><i class="fa fa-clipboard"></i> Evaluate</a>
                <?php endif; ?>
                    <?php if($_settings->userdata('type') == 1 || $_settings->userdata('type') == 2): ?>
                <a class="btn btn-sm btn-primary btn-flat" href="./?page=students/manage_student&id=<?= isset($id) ? $id : '' ?><?php 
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
                        ?>"><i class="fa fa-edit"></i> Edit Details</a>
                <button class="btn btn-sm btn-info bg-info btn-flat" type="button" id="update_status"><i class="fa fa-upload"></i>Update Status</button>
                <!--
                <button class="btn btn-sm btn-success bg-success btn-flat" type="button" id="create_student_account"><i class="fa fa-user-plus"></i> Create Student Account</button>
                -->
                <button class="btn btn-sm btn-success bg-success btn-flat" type="button" id="print"><i class="fa fa-print"></i> Print</button>
                <button class="btn btn-sm btn-danger btn-flat" id="delete_student"><i class="fa fa-trash"></i> Delete</button>
            <?php endif; ?>
            
            <?php if($_settings->userdata('type') != 5):?>
                <a href="./?page=students<?php 
                                        if(isset($_GET['yearId']) && ($_GET['courseId'])){
                                            $studentYear = $_GET['yearId']; // Cast to integer for safety
                                            $studentCourse = $_GET['courseId']; // Cast to integer for safety
                                            echo "/studentperyear&courseId=". $studentCourse . "&yearId=" . $studentYear;
                                        }elseif(isset($_GET['year'])){
                                            $acadYear = $_GET['year']; // Cast to integer for safety
                                            echo "/studentPerEntry&year=". $acadYear;
                                        }
                                        ?>
                                        " href="javascript:history.back()" class="btn btn-default border btn-sm btn-flat"><i class="fa fa-angle-left"></i> Back to List</a>
            <?php endif; ?>
            </div>
        </div>
        <div class="card-body">
            <div class="container-fluid" id="outprint">
                <style>/*
                    @media print {
    body {
        margin: 1cm;
    }
}
    */
                    #sys_logo{
                        width:5em;
                        height:5em;
                        object-fit:scale-down;
                        object-position:center center;
                    }

                    .resizable {
                        position: relative;
                    }
                    .resizer {
                        position: absolute;
                        right: 0;
                        top: 0;
                        width: 10px; /* Width of the drag handle */
                        height: 100%;
                        cursor: ew-resize;
                        z-index: 1;
                    }
                </style>
                
                
                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label class="control-label text-muted">Student ID</label>
                            <div><?= isset($student_id) ? $student_id : 'N/A' ?></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="control-label text-muted">Status</label>
                            <div>
                                <?php 
                                    require_once('status_view.php');
                                    echo $status===null ? 'Not recorded' : getStatusBadge((string)$status);
                                ?>
                            </div>
                        </div>
                    </div>
                </div>
                <fieldset class="border-bottom">
                    <div class="row">
                        <div class="col-md-5">
                            <div class="form-group">
                                <label class="control-label text-muted">Name</label>
                                <div><?= isset($fullname) ? $fullname : 'N/A' ?></div>
                            </div>
                        </div>
                        <div class="col-md-5">
                            <div class="form-group">
                                <label class="control-label text-muted">Course</label>
                                <div><?= isset($course) ? $course : 'N/A' ?></div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label class="control-label text-muted">Year</label>
                                <div><?= isset($year) ? $year : 'N/A' ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-2">
                            <div class="form-group">
                                <label class="control-label text-muted">Sex</label>
                                <div><?= isset($gender) ? $gender : 'N/A' ?></div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label class="control-label text-muted">Date of Birth</label>
                                <div><?= isset($dob) ? date("F d, Y",strtotime($dob)) : 'N/A' ?></div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label class="control-label text-muted">Civil Status</label>
                                <div><?= isset($civil_status) ? $civil_status : 'N/A' ?></div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="control-label text-muted">Nationality</label>
                                <div><?= isset($nationality) ? $nationality : 'N/A' ?></div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="control-label text-muted">Religion</label>
                                <div><?= isset($religion) ? $religion : 'N/A' ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="control-label text-muted">E-mail</label>
                                <div><?= isset($email) ? $email : 'N/A' ?></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="control-label text-muted">Facebook Name</label>
                                <div><?= isset($fb_name) ? $fb_name : 'N/A' ?></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="control-label text-muted">Contact #</label>
                                <div><?= isset($contact) ? $contact : 'N/A' ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="control-label text-muted">Place of Birth</label>
                                <div><?= isset($birthplace) ? $birthplace : 'N/A' ?></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="control-label text-muted">Present Address</label>
                                <div><?= isset($present_address) ? $present_address : 'N/A' ?></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="control-label text-muted">Permanent Address</label>
                                <div><?= isset($permanent_address) ? $permanent_address : 'N/A' ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="row" id="parent-label">
                        <div class="col-md-2">
                            <div class="form-group">
                                <label class="control-label text-muted"></label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="control-label text-muted">Name</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="control-label text-muted">Address</label>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label class="control-label text-muted">Contact Number</label>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-2 align-items-center d-flex">
                            <div class="form-group">
                                <label class="control-label text-muted">Father:</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <div><?= isset($father_name) ? $father_name : 'N/A' ?></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <div><?= !empty($father_address) ? $father_address : ($father_occupation ?? 'N/A') ?></div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <div><?= isset($father_number) ? $father_number : 'N/A' ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-2 align-items-center d-flex">
                            <div class="form-group">
                                <label class="control-label text-muted">Mother:</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <div><?= isset($mother_name) ? $mother_name : 'N/A' ?></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <div><?= !empty($mother_address) ? $mother_address : ($mother_occupation ?? 'N/A') ?></div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <div><?= isset($mother_number) ? $mother_number : 'N/A' ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-2 align-items-center d-flex">
                            <div class="form-group">
                                <label class="control-label text-muted">Guardian:</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <div><?= isset($guardian_name) ? $guardian_name : 'N/A' ?></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <div><?= !empty($guardian_address) ? $guardian_address : ($guardian_occupation ?? 'N/A') ?></div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <div><?= isset($guardian_relationship) ? $guardian_relationship : 'N/A' ?></div>
                                <label class="control-label text-muted">Guardian Contact Number</label>
                                <div><?= htmlspecialchars((string)(!empty($guardian_number) ? $guardian_number : 'Not recorded'), ENT_QUOTES, 'UTF-8') ?></div>
                            </div>
                        </div>
                    </div>
                </fieldset>
            <!--</div>-->
            <hr>
                <fieldset>
                <legend class="text-muted">Academic Background</legend>
                    <table class="table table-stripped table-bordered" id="academic-background"> 
                        <thead>
                            <tr class="bg-white">
                                <th class="py-1 text-center"></th>
                                <th class="py-1 text-center">Name of School</th>
                                <th class="py-1 text-center">Address</th>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="px-2 py-1 align-middle"><b>Elementary</b></td>
                                <td class="px-2 py-1 align-middle"><?= isset($elem_name) ? $elem_name : 'N/A' ?></td>
                                <td class="px-2 py-1 align-middle"><?= isset($elem_address) ? $elem_address : 'N/A' ?></td>
                                <td class="px-2 py-1 align-middle text-center"><?= isset($elem_year) ? $elem_year : 'N/A' ?></td>
                            </tr>
                            <tr>
                                <td class="px-2 py-1 align-middle"><b>Junior High School</b></td>
                                <td class="px-2 py-1 align-middle"><?= isset($hs_name) ? $hs_name : 'N/A' ?></td>
                                <td class="px-2 py-1 align-middle"><?= isset($hs_address) ? $hs_address : 'N/A' ?></td>
                                <td class="px-2 py-1 align-middle text-center"><?= isset($hs_year) ? $hs_year : 'N/A' ?></td>
                            </tr>
                            <tr>
                                <td class="px-2 py-1 align-middle"><b>Senior High School</b></td>
                                <td class="px-2 py-1 align-middle"><?= isset($shs_name) ? $shs_name : 'N/A' ?></td>
                                <td class="px-2 py-1 align-middle"><?= isset($shs_address) ? $shs_address : 'N/A' ?></td>
                                <td class="px-2 py-1 align-middle text-center"><?= isset($shs_year) ? $shs_year : 'N/A' ?></td>
                            </tr>
                            <tr>
                                <td class="px-2 py-1 align-middle text-right text-muted"><b>Strand</b></td>
                                <td class="px-2 py-1 align-middle" colspan="3"><?= isset($strand_name) ? $strand_name : '' ?></td>
                            </tr>
                            <tr>
                                <td class="px-2 py-1 align-middle"><b>Vocational</b></td>
                                <td class="px-2 py-1 align-middle"><?= isset($vocational_name) ? $vocational_name : 'N/A' ?></td>
                                <td class="px-2 py-1 align-middle"><?= isset($vocational_address) ? $vocational_address : 'N/A' ?></td>
                                <td class="px-2 py-1 align-middle text-center"><?= isset($vocational_year) ? $vocational_year : 'N/A' ?></td>
                            </tr>
                            <tr>
                                <td class="px-2 py-1 align-middle"><b>College</b></td>
                                <td class="px-2 py-1 align-middle"><?= isset($college_name) ? $college_name : 'N/A' ?></td>
                                <td class="px-2 py-1 align-middle"><?= isset($college_address) ? $college_address : 'N/A' ?></td>
                                <td class="px-2 py-1 align-middle text-center"><?= isset($college_year) ? $college_year : 'N/A' ?></td>
                            </tr>
                            <tr>
                                <td class="px-2 py-1 align-middle text-right text-muted"><b>Course</b></td>
                                <td class="px-2 py-1 align-middle" colspan="3"><?= isset($course_name) ? $course_name : '' ?></td>
                            </tr>
                        </tbody>
                    </table>
                </fieldset>
                <!--<div id="no-print">-->
                <hr>
						<?php if($_settings->userdata('type') == 1 || $_settings->userdata('type') == 2): ?>
                    <fieldset>
                    <div class="row align-items-center">
                        <div class="col">
                        <legend class="text-muted">Academic History</legend>
                        </div>
                        <div class="col-auto no-print">
                            <button class="btn btn-sm btn-navy bg-indigo btn-flat add_academic" type="button" id=""><i class="fa fa-plus"></i><i class="fa fa-file-alt"></i> Add Academic</button>
                            <br>
                        </div>
                    </div>
                        <table class="table1 table-stripped table-bordered" id="academic-history">
                            <colgroup>
                                <col width="25%">
                                <col width="45%">
                                <col width="15%">
                                <col width="20%">
                                <col width="10%">
                                <col width="10%">
                            </colgroup>
                            <thead>
                                <tr class="bg-gradient-dark">
                                    <th class="py-1 text-center">Date of Registration</th>
                                    <th class="py-1 text-center">Course</th>
                                    <th class="py-1 text-center">Year</th>
                                    <th class="py-1 text-center">Semester/Academic Year</th>
                                    <th class="py-1 text-center">Status</th>
                                    <th class="py-1 text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $i= 1;
                                $academics = StudentAcademicProfile::history($conn,(int)$id,$selectedAcademicYear,$selectedSemester);
                                foreach ($academics as $row):
                                ?>
                                <tr>
                                    <td class="px-2 py-1 align-middle"><?= date("M d,Y", strtotime($row['dor'])); ?></td>
                                    <td class="px-2 py-1 align-middle">
                                        <small><span class=""><?= $row['course'] ?></span></small>
                                    </td>
                                    <td class="px-2 py-1 align-middle"><?= $row['year'] ?></td>
                                    <td class="px-2 py-1 align-middle">
                                        <small><span class=""><?= $row['semester'] ?></span></small><br>
                                        <small><span class=""><?= $row['school_year'] ?></span></small>
                                    </td>
                                    <td class="px-2 py-1 align-middle text-center">
                                        
                                        <?php 
                                        require_once('status_view.php');
                                        echo getStatusBadge($row['status']);
                                        ?>
                                    </td>
                                    <td class="px-2 py-1 align-middle text-center">
                                        <button type="button" class="btn btn-flat btn-default btn-sm dropdown-toggle dropdown-icon" data-toggle="dropdown">
                                                Action
                                            <span class="sr-only">Toggle Dropdown</span>
                                        </button>
                                        <div class="dropdown-menu" role="menu">
                                            <a class="dropdown-item edit_academic" href="javascript:void(0)" data-id ="<?php echo $row['id'] ?>"><span class="fa fa-edit text-primary"></span> Edit</a>
                                            <div class="dropdown-divider"></div>
                                            <a class="dropdown-item delete_academic" href="javascript:void(0)" data-id="<?php echo $row['id'] ?>"><span class="fa fa-trash text-danger"></span> Delete</a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                            <hr>
                            </fieldset>
                        <fieldset>
                    <div class="row align-items-center">
                        <div class="col">
                        <legend class="text-muted">Subject History</legend>
                        </div>
                        <div class="col-auto no-print">
                        <button class="btn btn-sm btn-navy text-white btn-flat auto_enroll_subjects" type="button" style="background-color: #FF6F61;"><i class="fa fa-plus"></i><i class="fa fa-book"></i> Auto-Enroll Subjects for <?= isset($year) ? $year : 'this Year' ?></button>
                        <button class="btn btn-sm btn-navy bg-custom-chocolate text-white btn-flat add_subject" type="button"><i class="fa fa-plus"></i><i class="fa fa-book"></i> Add Subject</button>
                        </div>
                    </div>
                            <table class="table3 table-stripped table-bordered" id="subject-history">
                                <colgroup>
                                    <col width="5%">
                                    <col width="10%">
                                    <col width="100%">
                                    <col width="10%">
                                    <col width="10%">
                                    <col width="5%">
                                    <col width="10%">
                                </colgroup>
                                <thead>
                                    <tr class="bg-gradient-dark">
                                        <th class="py-1 text-center">#</th>
                                        <th class="py-1 text-center">Subject Code</th>
                                        <th class="py-1 text-center">Descriptive Title</th>
                                        <th class="py-1 text-center">Semester</th>
                                        <th class="py-1 text-center">Year Level</th>
                                        <th class="py-1 text-center">Unit</th>
                                        <th class="py-1 text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $i= 1;
                                    $academics = StudentAcademicProfile::subjects($conn,(int)$studentId,$selectedAcademicYear,$selectedSemester);
                                    foreach ($academics as $row):
                                    ?>
                                    <tr>
                                        <td class="px-2 py-1 align-middle text-center"><?= $i++; ?></td>
                                        <td class="px-2 py-1 align-middle text-center"><?= $row['code'] ?></td>
                                        <td class="px-2 py-1 align-middle"><?= $row['title'] ?></td>
                                        <td class="px-2 py-1 align-middle text-center"><?= $row['pass_sem'] ?></td>
                                        <td class="px-2 py-1 align-middle text-center"><?= $row['pass_year'] ?></td>
                                        <td class="px-2 py-1 align-middle text-center"><?= $row['unit'] ?></td>
                                        <td class="px-2 py-1 align-middle text-center">
                                            <button type="button" class="btn btn-flat btn-default btn-sm dropdown-toggle dropdown-icon" data-toggle="dropdown">
                                                    Action
                                                <span class="sr-only">Toggle Dropdown</span>
                                            </button>
                                            <div class="dropdown-menu" role="menu">
                                                <a class="dropdown-item edit_subject" href="javascript:void(0)" data-id ="<?php echo $row['sfr_id'] ?>"><span class="fa fa-edit text-primary"></span> Edit</a>
                                                <div class="dropdown-divider"></div>
                                                <a class="dropdown-item delete_subject_history" href="javascript:void(0)" data-id="<?php echo $row['delete_id'] ?>"><span class="fa fa-trash text-danger"></span> Delete</a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                </fieldset>
                </div>
            </div>
            </div>
						<?php endif; ?>
            <!--</div>-->
        </div>
    </div>
</div>
<noscript id="print-header">
    <div class="row">
        <div class="col-2 d-flex justify-content-center align-items-center">
            <img src="<?= validate_image($_settings->info('logo')) ?>" class="img-circle" id="sys_logo" alt="System Logo">
        </div>
        <div class="col-8">
            <h4 class="text-center"><b><?= $_settings->info('name') ?></b></h4>
            <h3 class="text-center"><b>Student Records</b></h3>
        </div>
        <div class="col-2"></div>
    </div>
</noscript>
<script>
    $(function() {
        $('#update_status').click(function(){
            uni_modal("Update Status of <b><?= isset($student_id) ? $student_id : "" ?></b>","students/update_status.php?student_id=<?= isset($id) ? $id : "" ?>")
        })
        $('.add_academic').click(function(){
            uni_modal("Add Academic Record for <b><?= isset($student_id) ? $student_id.' - '.$fullname : "" ?></b>","students/manage_academic.php?student_id=<?= isset($id) ? $id : "" ?>",'mid-large')
        })
        $('.edit_academic').click(function(){
            uni_modal("Edit Academic Record of <b><?= isset($student_id) ? $student_id.' - '.$fullname : "" ?></b>","students/manage_academic.php?student_id=<?= isset($id) ? $id : "" ?>&id="+$(this).attr('data-id'),'mid-large')
        })
        $('.delete_academic').click(function(){
			_conf("Are you sure to delete this Student's Academic Record?","delete_academic",[$(this).attr('data-id')])
		})
        $('.add_subject').click(function(){
            uni_modal("Add Subject for <b><?= isset($student_id) ? $student_id.' - '.$fullname : "" ?></b>","students/manage_subject_history.php?student_id=<?= isset($id) ? $id : "" ?>&academic_year=<?= rawurlencode((string)($_GET['year'] ?? $_GET['yearId'] ?? '')) ?>&semester=<?= rawurlencode($selectedSemester) ?>",'mid-large')
        })
        $('.auto_enroll_subjects').click(function(){
            var studentId = '<?= isset($id) ? $id : "" ?>';
            var studentName = '<?= isset($fullname) ? $fullname : "" ?>';
            var studentYear = '<?= isset($year) ? $year : 'N/A' ?>';
            var studentCourse = '<?= isset($course) ? $course : 'N/A' ?>';
            
            _conf("Auto-enroll subjects for <b>" + studentName + "</b><br>Course: " + studentCourse + "<br>Year: " + studentYear + "<br><br>This will add eligible subjects for the selected academic year and semester. Subjects already assigned will be skipped.<br><br>Continue?", "auto_enroll_subjects", [studentId]);
        })
        $('.edit_subject').click(function(){
            uni_modal("Edit Subject for <b><?= isset($student_id) ? $student_id.' - '.$fullname : "" ?></b>","students/edit_subject_for_report.php?student_id=<?= isset($id) ? $id : "" ?>&id="+$(this).attr('data-id'),'mid-large')
        })
        $('.delete_subject_history').click(function(){
			_conf("Are you sure you want to remove this student's subject? Encoded or verified grades cannot be deleted.","delete_subject_history",[$(this).attr('data-id')])
		})
        $('#delete_student').click(function(){
			_conf("Are you sure you want to delete this student record? Academic and enrollment history will be archived instead of permanently deleted.","delete_student",['<?= isset($id) ? $id : '' ?>'])
		})
        $('.view_data').click(function(){
			uni_modal("Report Details","students/view_report.php?id="+$(this).attr('data-id'),"mid-large")
		})
        $('.table td, .table th').addClass('py-1 px-2 align-middle')
		$('.table1').dataTable({
            columnDefs: [
                { orderable: false, targets: 5 }
            ],
            order: [[3, 'asc']] // Set default sort to the column
        });
		$('.table3').dataTable({
            columnDefs: [
                { orderable: false, targets: 6 }
            ],
        });
        //$('.table').dataTable();
        /*
        $('#print').click(function(){
            console.log($('#print').length); // Should log 1 if the element exists

            start_loader()
            
            $('#academic-background').dataTable().fnDestroy()
            $('#academic-history').dataTable().fnDestroy()
            $('#subject-history').dataTable().fnDestroy()
            
            var _h = $('head').clone()
            var _p = $('#outprint').clone();
            var _p2 = $('#academic-history').clone()
            var _p3 = $('#no-print').clone();
            var _ph = $($('noscript#print-header').html()).clone()
            var _el = $('<div>')
            _p2.find('tr.bg-gradient-dark').removeClass('bg-gradient-dark')
            _p2.find('tr>td:last-child,tr>th:last-child,colgroup>col:last-child').remove()
            _p3.find('tr>td:last-child,tr>th:last-child,colgroup>col:last-child').remove()
            _p.find('.badge').css({'border':'unset'})
            //_p.find('#parent-label').remove()
            _p.find('.no-print').remove()
            _p1.find('.badge').css({'border':'unset'})
            //_p1.find('#parent-label').remove()
            //_p1.find('.no-print').remove(); //for removal
            _p.find('#no-print').remove();
            _el.append(_h)
            _el.append(_ph)
            _el.find('title').text('Student Records - Print View')
            _el.append(_p)
            //_el.append(_p3)
            //_el.append(_p1)
            //_el.append(_p2)

            var nw = window.open('','_blank','width=1000,height=900,top=50,left=200')
                nw.document.write(_el.html())
                nw.document.close()
                setTimeout(() => {
                    nw.print()
                    setTimeout(() => {
                        nw.close()
                        end_loader()

                        $('.table1').dataTable({
                            columnDefs: [
                                { orderable: false, targets: 6 }
                            ],
                        });
                    }, 300);
                }, (750));
                
            
        })
                */
               $('#print').click(function() {
    console.log($('#print').length); // Should log 1 if the element exists

    start_loader();

    // Check if DataTables are initialized before destroying
    if ($.fn.DataTable.isDataTable('#academic-background')) {
        $('#academic-background').DataTable().destroy();
    }
    if ($.fn.DataTable.isDataTable('#academic-history')) {
        $('#academic-history').DataTable().destroy();
    }
    if ($.fn.DataTable.isDataTable('#subject-history')) {
        $('#subject-history').DataTable().destroy();
    }

    var _h = $('head').clone();
    var _p = $('#outprint').clone();
    //var _p2 = $('#academic-history').clone();
    var _p3 = $('#no-print').clone();
    var _ph = $($('noscript#print-header').html()).clone();
    var _el = $('<div>');

    _p.find('#academic-history tr').each(function() {
        $(this).find('td:last-child, th:last-child').remove();
    });
    _p.find('#subject-history tr').each(function() {
        $(this).find('td:last-child, th:last-child').remove();
    });
    

    _p.find('tr.bg-gradient-dark').removeClass('bg-gradient-dark');
    //_p.find('tr>td:last-child,tr>th:last-child,colgroup>col:last-child').remove();
    //_p2.find('tr>td:last-child,tr>th:last-child,colgroup>col:last-child').remove();
    //_p3.find('tr>td:last-child,tr>th:last-child,colgroup>col:last-child').remove();
    _p.find('.badge').css({'border':'unset'});
    _p.find('.no-print').remove();
    //_p2.find('.badge').css({'border':'unset'});
    _p.find('#no-print').remove();

    _el.append(_h);
    _el.append(_ph);
    _el.find('title').text('Student Records - Print View');
    _el.append(_p);
    
    var nw = window.open('', '_blank', 'width=1000,height=900,top=50,left=200');
    nw.document.write(_el.html());
    nw.document.close();

    nw.onload = function() {
        nw.print();
        nw.close();
        end_loader();
    };
});

    })
        
    function delete_academic($id){
		start_loader();
		$.ajax({
			url:_base_url_+"classes/Master.php?f=delete_academic",
			method:"POST",
			data:{id: $id},
			dataType:"json",
			error:err=>{
				console.log(err)
				alert_toast("An error occured.",'error');
				end_loader();
			},
			success:function(resp){
				if(typeof resp== 'object' && resp.status == 'success'){
					location.reload();
				}else{
					alert_toast("An error occured.",'error');
					end_loader();
				}
			}
		})
	}
    function delete_student($id){
		start_loader();
		$.ajax({
			url:_base_url_+"classes/Master.php?f=delete_student",
			method:"POST",
			data:{id: $id},
			dataType:"json",
			error:err=>{
				console.log(err)
				alert_toast("An error occured.",'error');
				end_loader();
			},
			success:function(resp){
				if(typeof resp== 'object' && resp.status == 'success'){
					location.href="./?page=students";
				}else{
					alert_toast("An error occured.",'error');
					end_loader();
				}
			}
		})
	}
    function delete_subject_history($id){
		start_loader();
		$.ajax({
			url:_base_url_+"classes/Master.php?f=delete_subject_for_report",
			method:"POST",
			data:{id: $id},
			dataType:"json",
			error:err=>{
				console.log(err)
				alert_toast("An error occured.",'error');
				end_loader();
			},
			success:function(resp){
				if(typeof resp== 'object' && resp.status == 'success'){
					location.reload();
				}else{
					alert_toast("An error occured.",'error');
					end_loader();
				}
			}
		})
	}
    function auto_enroll_subjects($student_id){
        start_loader();
        $.ajax({
            url:_base_url_+"classes/Master.php?f=auto_enroll_subjects",
            method:"POST",
            data:{student_id: $student_id, academic_year: <?= json_encode($selectedAcademicYear) ?>, semester: <?= json_encode($selectedSemester) ?>},
            dataType:"json",
            error:err=>{
                console.log(err)
                alert_toast("An error occured.",'error');
                end_loader();
            },
            success:function(resp){
                if(typeof resp== 'object' && resp.status == 'success'){
                    alert_toast(resp.msg,'success');
                    location.reload();
                }else{
                    alert_toast(resp.msg || "An error occured.",'error');
                    end_loader();
                }
            }
        })
    }

    $(function() {
            $('.resizer').on('mousedown', function(e) {
                const $th = $(this).parent();
                const startWidth = $th.width();
                const startX = e.pageX;

                $(document).on('mousemove', function(e) {
                    const newWidth = startWidth + (e.pageX - startX);
                    $th.width(newWidth);
                });

                $(document).on('mouseup', function() {
                    $(document).off('mousemove');
                    $(document).off('mouseup');
                });

                return false; // Prevent text selection
            });
        });
</script>
