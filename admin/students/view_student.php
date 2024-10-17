<?php
if(isset($_GET['id'])){
    $qry = $conn->query("SELECT *, CONCAT(lastname,', ', firstname,' ', middlename) as fullname FROM `student_list` where id = '{$_GET['id']}'");
    if($qry->num_rows > 0){
        $res = $qry->fetch_array();
        foreach($res as $k => $v){
            if(!is_numeric($k))
            $$k = $v;
        }
    }
}
?>
<div class="content py-4">
    <div class="card card-outline card-navy shadow rounded-0">
        <div class="card-header">
            <h5 class="card-title">Student Details</h5>
            <div class="card-tools">
						<?php if($_settings->userdata('type') == 1 || $_settings->userdata('type') == 2): ?>
                <button class="btn btn-sm btn-navy bg-navy btn-flat add_academic" type="button" id=""><i class="fa fa-plus"></i><i class="fa fa-file-alt"></i> Add Academic</button>
                <button class="btn btn-sm btn-navy bg-yellow btn-flat add_subject" type="button" id=""><i class="fa fa-plus"></i><i class="fa fa-book"></i> Add Subject</button>
                <a class="btn btn-sm btn-primary btn-flat" href="./?page=students/manage_student&id=<?= isset($id) ? $id : '' ?>"><i class="fa fa-edit"></i> Edit</a>
                <button class="btn btn-sm btn-danger btn-flat" id="delete_student"><i class="fa fa-trash"></i> Delete</button>
                <button class="btn btn-sm btn-info bg-info btn-flat" type="button" id="update_status">Update Status</button>
                <button class="btn btn-sm btn-success bg-success btn-flat" type="button" id="print"><i class="fa fa-print"></i> Print</button>
						<?php endif; ?>
                <a href="./?page=students" class="btn btn-default border btn-sm btn-flat"><i class="fa fa-angle-left"></i> Back to List</a>
            </div>
        </div>
        <div class="card-body">
            <div class="container-fluid" id="outprint">
                <style>
                    @media print {
    body {
        margin: 1cm;
    }
}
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
                            <div class="pl-4"><?= isset($student_id) ? $student_id : 'N/A' ?></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label class="control-label text-muted">Status</label>
                            <div class="pl-4">
                                <?php 
                                    switch ($status){
                                        case '0':
                                            echo '<span class="rounded-pill badge badge-primary px-3">New</span>';
                                            break;
                                        case '1':
                                            echo '<span class="rounded-pill badge badge-success px-3">Regular</span>';
                                            break;
                                        case '2':
                                            echo '<span class="rounded-pill badge badge-warning px-3">Returnee</span>';
                                            break;
                                        case '3':
                                            echo '<span class="rounded-pill badge badge-default border px-3">Transferee</span>';
                                            break;
                                        case '4':
                                            echo '<span class="rounded-pill badge badgedefault bg-maroon px-3">Drop out</span>';
                                            break;
                                        case '5':
                                            echo '<span class="rounded-pill badge badge-default border px-3">Transferred-out</span>';
                                            break;
                                        case '6':
                                            echo '<span class="rounded-pill badge badge-default bg-gradient-teal text-light px-3">Graduated</span>';
                                            break;
                                    }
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
                                <div class="pl-4"><?= isset($fullname) ? $fullname : 'N/A' ?></div>
                            </div>
                        </div>
                        <div class="col-md-5">
                            <div class="form-group">
                                <label class="control-label text-muted">Course</label>
                                <div class="pl-4"><?= isset($course) ? $course : 'N/A' ?></div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label class="control-label text-muted">Year</label>
                                <div class="pl-4"><?= isset($year) ? $year : 'N/A' ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-2">
                            <div class="form-group">
                                <label class="control-label text-muted">Gender</label>
                                <div class="pl-4"><?= isset($gender) ? $gender : 'N/A' ?></div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label class="control-label text-muted">Date of Birth</label>
                                <div class="pl-4"><?= isset($dob) ? date("M d, Y",strtotime($dob)) : 'N/A' ?></div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <label class="control-label text-muted">Civil Status</label>
                                <div class="pl-4"><?= isset($civil_status) ? $civil_status : 'N/A' ?></div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="control-label text-muted">Nationality</label>
                                <div class="pl-4"><?= isset($nationality) ? $nationality : 'N/A' ?></div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label class="control-label text-muted">Religion</label>
                                <div class="pl-4"><?= isset($religion) ? $religion : 'N/A' ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="control-label text-muted">E-mail</label>
                                <div class="pl-4"><?= isset($email) ? $email : 'N/A' ?></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="control-label text-muted">Facebook Name</label>
                                <div class="pl-4"><?= isset($fb_name) ? $fb_name : 'N/A' ?></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="control-label text-muted">Contact #</label>
                                <div class="pl-4"><?= isset($contact) ? $contact : 'N/A' ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="control-label text-muted">Place of Birth</label>
                                <div class="pl-4"><?= isset($birthplace) ? $birthplace : 'N/A' ?></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="control-label text-muted">Present Address</label>
                                <div class="pl-4"><?= isset($present_address) ? $present_address : 'N/A' ?></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="control-label text-muted">Permanent Address</label>
                                <div class="pl-4"><?= isset($permanent_address) ? $permanent_address : 'N/A' ?></div>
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
                                <label class="control-label text-muted">Occupation</label>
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
                                <div class="pl-4"><?= isset($father_name) ? $father_name : 'N/A' ?></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <div class="pl-4"><?= isset($father_occupation) ? $father_occupation : 'N/A' ?></div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <div class="pl-4"><?= isset($father_number) ? $father_number : 'N/A' ?></div>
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
                                <div class="pl-4"><?= isset($mother_name) ? $mother_name : 'N/A' ?></div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <div class="pl-4"><?= isset($mother_occupation) ? $mother_occupation : 'N/A' ?></div>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group">
                                <div class="pl-4"><?= isset($mother_number) ? $mother_number : 'N/A' ?></div>
                            </div>
                        </div>
                    </div>
                </fieldset>
            <!--</div>-->
            <hr>
                <fieldset>
                <legend class="text-muted">Background</legend>
                    <table class="table table-stripped table-bordered" id="academic-background"> 
                        <thead>
                            <tr class="bg-white">
                                <th class="py-1 text-center"></th>
                                <th class="py-1 text-center">Name of School</th>
                                <th class="py-1 text-center">Address</th>
                                <th class="py-1 text-center">Academic Year</th>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="px-2 py-1 align-middle"><b>Elementary</b></td>
                                <td class="px-2 py-1 align-middle"><?= isset($elem_name) ? $elem_name : 'N/A' ?></td>
                                <td class="px-2 py-1 align-middle"><?= isset($elem_address) ? $elem_address : 'N/A' ?></td>
                                <td class="px-2 py-1 align-middle text-center"><?= isset($elem_year) ? $elem_year : 'N/A' ?></td>
                            </tr>
                            <tr>
                                <td class="px-2 py-1 align-middle"><b>High School</b></td>
                                <td class="px-2 py-1 align-middle"><?= isset($hs_name) ? $hs_name : 'N/A' ?></td>
                                <td class="px-2 py-1 align-middle"><?= isset($hs_address) ? $hs_address : 'N/A' ?></td>
                                <td class="px-2 py-1 align-middle text-center"><?= isset($hs_year) ? $hs_year : 'N/A' ?></td>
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
                        </tbody>
                    </table>
                </fieldset>
                <div id="no-print">
                <hr>
						<?php if($_settings->userdata('type') == 1 || $_settings->userdata('type') == 2): ?>
                <fieldset>
                <div class="row align-items-center">
                    <div class="col">
                    <legend class="text-muted">Academic History</legend>
                    </div>
                    <div class="col-auto">
                        <button class="btn btn-sm btn-navy bg-navy btn-flat no-print add_academic" type="button" id=""><i class="fa fa-plus"></i><i class="fa fa-file-alt"></i> Add Academic</button>
                        <br>
                    </div>
                </div>
                    <table class="table1 table-stripped table-bordered" id="academic-history">
                        <colgroup>
                            <col width="5%">
                            <col width="10%">
                            <col width="35%">
                            <col width="15%">
                            <col width="5%">
                            <col width="10%">
                            <col width="10%">
                            <col width="10%">
                        </colgroup>
                        <thead>
                            <tr class="bg-gradient-dark">
                                <th class="py-1 text-center">#</th>
                                <th class="py-1 text-center">Date of Registration</th>
                                <th class="py-1 text-center">Department/Course</th>
                                <th class="py-1 text-center">Year</th>
                                <th class="py-1 text-center">Semester/Academic Yr.</th>
                                <th class="py-1 text-center">Beg. of Sem. Status</th>
                                <th class="py-1 text-center">End of Sem. Status</th>
                                <th class="py-1 text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $i= 1;
                            $academics = $conn->query("SELECT a.*,c.name as course, d.name as department FROM `academic_history` a inner join course_list c on a.course = c.name inner join department_list d on c.department_id = d.id where student_id = '{$id}' order by a.school_year asc, d.name asc, c.name asc ");
                            while($row = $academics->fetch_assoc()):
                            ?>
                            <tr>
                                <td class="px-2 py-1 align-middle text-center"><?= $i++; ?></td>
                                <td class="px-2 py-1 align-middle"><?= date("M d,Y", strtotime($row['dor'])); ?></td>
                                <td class="px-2 py-1 align-middle">
                                    <small><span class=""><?= $row['department'] ?></span></small><br>
                                    <small><span class=""><?= $row['course'] ?></span></small>
                                </td>
                                <td class="px-2 py-1 align-middle"><?= $row['year'] ?></td>
                                <td class="px-2 py-1 align-middle">
                                    <small><span class=""><?= $row['semester'] ?></span></small><br>
                                    <small><span class=""><?= $row['school_year'] ?></span></small>
                                </td>
                                <td class="px-2 py-1 align-middle text-center">
                                    <?php 
                                    switch($row['status']){
                                        case '1':
                                            echo '<span class="rounded-pill badge badge-primary px-3">New</span>';
                                            break;
                                        case '2':
                                            echo '<span class="rounded-pill badge badge-success px-3">Regular</span>';
                                            break;
                                        case '3':
                                            echo '<span class="rounded-pill badge badge-warning px-3">Returnee</span>';
                                            break;
                                        case '4':
                                            echo '<span class="rounded-pill badge badge-default border px-3">Transferee</span>';
                                            break;
                                        default:
                                            echo '<span class="rounded-pill badge badge-default border px-3">N/A</span>';
                                            break;
                                    }
                                    ?>
                                </td>
                                <td class="px-2 py-1 align-middle text-center">
                                <?php 
                                    switch($row['end_status']){
                                        case '0':
                                            echo '<span class="rounded-pill badge badge-secondary px-3">Pending</span>';
                                            break;
                                        case '1':
                                            echo '<span class="rounded-pill badge badge-success px-3">Completed</span>';
                                            break;
                                        case '2':
                                            echo '<span class="rounded-pill badge badgedefault bg-maroon px-3">Drop out</span>';
                                            break;
                                        case '3':
                                            echo '<span class="rounded-pill badge badge-danger px-3">Failed</span>';
                                            break;
                                        case '4':
                                            echo '<span class="rounded-pill badge badge-default border px-3">Transferred-out</span>';
                                            break;
                                        case '5':
                                            echo '<span class="rounded-pill badge badge-default bg-gradient-teal text-light px-3">Graduated</span>';
                                            break;
                                        default:
                                            echo '<span class="rounded-pill badge badge-default border px-3">N/A</span>';
                                            break;
                                    }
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
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                        <hr>
                        </fieldset>
                        <fieldset>
                    <div class="row align-items-center">
                        <div class="col">
                        <legend class="text-muted">Subject History</legend>
                        </div>
                        <div class="col-auto">
                        <button class="btn btn-sm btn-navy bg-yellow btn-flat no-print add_subject" type="button" id=""><i class="fa fa-plus"></i><i class="fa fa-book"></i> Add Subject</button>
                        </div>
                    </div>
                            <table class="table3 table-stripped table-bordered" id="subject-history">
                                <colgroup>
                                    <col width="5%">
                                    <col width="10%">
                                    <col width="100%">
                                    <col width="5%">
                                    <col width="10%">
                                </colgroup>
                                <thead>
                                    <tr class="bg-gradient-dark">
                                        <th class="py-1 text-center">#</th>
                                        <th class="py-1 text-center">Subject Code</th>
                                        <th class="py-1 text-center">Descriptive Title</th>
                                        <th class="py-1 text-center">Unit</th>
                                        <th class="py-1 text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $i= 1;
                                    $academics = $conn->query("SELECT * FROM `subjects_history` sh inner join subject_list sl on sl.code = sh.subject_code where sh.student_id = '{$id}' order by sh.id asc");
                                    while($row = $academics->fetch_assoc()):
                                    ?>
                                    <tr>
                                        <td class="px-2 py-1 align-middle text-center"><?= $i++; ?></td>
                                        <td class="px-2 py-1 align-middle text-center"><?= $row['code'] ?></td>
                                        <td class="px-2 py-1 align-middle"><?= $row['title'] ?></td>
                                        <td class="px-2 py-1 align-middle text-center"><?= $row['unit'] ?></td>
                                        <td class="px-2 py-1 align-middle text-center">
                                            <button type="button" class="btn btn-flat btn-default btn-sm dropdown-toggle dropdown-icon" data-toggle="dropdown">
                                                    Action
                                                <span class="sr-only">Toggle Dropdown</span>
                                            </button>
                                            <div class="dropdown-menu" role="menu">
                                                <a class="dropdown-item delete_subject_history" href="javascript:void(0)" data-id="<?php echo $row['id'] ?>"><span class="fa fa-trash text-danger"></span> Delete</a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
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
            uni_modal("Add Subject for <b><?= isset($student_id) ? $student_id.' - '.$fullname : "" ?></b>","students/manage_subject_history.php?student_id=<?= isset($id) ? $id : "" ?>",'mid-large')
        })
        $('.delete_subject_history').click(function(){
			_conf("Are you sure to delete this Student's Subject?","delete_subject_history",[$(this).attr('data-id')])
		})
        $('#delete_student').click(function(){
			_conf("Are you sure to delete this Student Information?","delete_student",['<?= isset($id) ? $id : '' ?>'])
		})
        $('.view_data').click(function(){
			uni_modal("Report Details","students/view_report.php?id="+$(this).attr('data-id'),"mid-large")
		})
        $('.table td, .table th').addClass('py-1 px-2 align-middle')
		$('.table1').dataTable({
            columnDefs: [
                { orderable: false, targets: 7 }
            ],
        });
		$('.table3').dataTable({
            columnDefs: [
                { orderable: false, targets: 4 }
            ],
        });
        //$('.table').dataTable();
        $('#print').click(function(){
            start_loader()
            $('#academic-background').dataTable().fnDestroy()
            $('#academic-history').dataTable().fnDestroy()
            $('#subject-history').dataTable().fnDestroy()
            var _h = $('head').clone()
            var _p = $('#outprint').clone();
            var _p1 = $('#subject-history').clone();
            //var _p1 = $('#academic-background').clone()
            var _p2 = $('#academic-history').clone()
            var _p3 = $('#no-print').clone();
            var _ph = $($('noscript#print-header').html()).clone()
            var _el = $('<div>')
            _p2.find('tr.bg-gradient-dark').removeClass('bg-gradient-dark')
            _p2.find('tr>td:last-child,tr>th:last-child,colgroup>col:last-child').remove()
            _p3.find('tr>td:last-child,tr>th:last-child,colgroup>col:last-child').remove()
            _p.find('.badge').css({'border':'unset'})
            _p.find('#parent-label').remove()
            _p.find('.no-print').remove()
            _p1.find('.badge').css({'border':'unset'})
            _p1.find('#parent-label').remove()
            //_p1.find('.no-print').remove(); //for removal
            _p.find('#no-print').remove();
            _el.append(_h)
            _el.append(_ph)
            _el.find('title').text('Student Records - Print View')
            _el.append(_p)
            _el.append(_p3)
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
                                { orderable: false, targets: 7 }
                            ],
                        });
                    }, 300);
                }, (750));
                
            
        })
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
			url:_base_url_+"classes/Master.php?f=delete_subject_history",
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
