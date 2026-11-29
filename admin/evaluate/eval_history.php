
<?php
//require_once(__DIR__ . '/../../config.php');

$id = $course_id = null; // Initialize variables
$canManageEvaluationHistory = isset($_settings) && (int)$_settings->userdata('type') === 1;
if(isset($_GET['studentId'])){
    $studentId = $_GET['studentId'];
    $qry = $conn->query("SELECT * from `subjects_history` where student_id = '{$studentId}'");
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
body{
    font-size:small;
}
.ulo{
    font-size:small;
}
p {
    margin: 0;
}
.underlinetext {
    margin: 1px;border-bottom: 1px solid black; display: inline-block; width: 100%; 
}
.stinfo{
    background-color: white;
}

.card-header {
    background-color: white;
    padding-left: 1rem;
    padding-right: 0.75rem;
    padding-bottom: 0px;
}
    
.card-body {
  background-color: white;
}
.bordered-td {
    border-collapse: collapse; /* Prevent double borders */
    border: 1px solid #dee2e6; /* Outer border */
}
.bordered-table {
    border-collapse: collapse; /* Prevent double borders */
    border: 1px solid #dee2e6; /* Outer border */
}
.bordered-table th, .bordered-table td {
    border-left: 1px solid #dee2e6; /* Left border for each cell */
    border-right: 1px solid #dee2e6; /* Right border for each cell */
}
.bordered-table th:first-child, .bordered-table td:first-child {
    border-left: none; /* Remove left border for the first column */
}
.bordered-table th:last-child, .bordered-table td:last-child {
    border-right: none; /* Remove right border for the last column */
}
.bordered-table tr td {
    border-top: none; /* Remove top border for rows */
    border-bottom: none; /* Remove bottom border for rows */
}
        .printable {
            display: block; /* Hidden by default */
        }

        @media print {
            body * {
                visibility: hidden; /* Hide everything */
            }

            .printable, .printable * {
                visibility: visible; /* Show printable content */
            }

            .printable {
                position: absolute;
                left: 0;
                top: 0;
            }
            .no-print {
                display: none; /* Hide elements with the class 'no-print' when printing */
            }
        }
</style>


<div class="card-header">
    <h5 class="card-title"><b>EVALUATION HISTORY</b></h5>
        <div class="card-tools">
            <button onclick="printContent()" class="btn btn-sm btn-success bg-success btn-flat"><i class="fa fa-print"></i> Print</button><!-- <button onclick="printContent()">Print Content</button> -->
            <a class="btn btn-default border btn-sm btn-flat" href="./?page=evaluate/eval_student&id=<?= isset($studentId) ? $studentId : '' ?><?php 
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
                        ?>"><i class="fa fa-angle-left"></i> Back to Evaluation</a>
        </div>
</div>
<fieldset class="printable">
	<div class="card-body">
		<div class="container-fluid">
        <div class="container-fluid">
<?php 
    $i = 1;
    $studentqry = $conn->query("SELECT *, UPPER(CONCAT(lastname,', ', firstname,' ', middlename)) as fullname from `student_list` where id = '{$studentId}'");
    while($studentrow = $studentqry->fetch_assoc()):
?>
<div class="form-group ulo" style="margin-left: 10px;"><!--  -->
    <div class="text-center"><b><?= $studentrow['course']?></b></div>
    <div class="text-center"><b>EVALUATION</b></div><br>
    <div class="form-group">
    <div class="row g-0">
        <div class="col-7">
            <div class="row mb-2">
                <div class="col-4">
                    <p><b>NAME:</b></p>
                </div>
                <div class="col">
                    <p style="text-decoration:underline;"><?= isset($studentrow['fullname']) ? htmlspecialchars($studentrow['fullname']) : 'N/A' ?></p>
                </div>
            </div>
            <div class="row mb-2">
                <div class="col-4">
                    <p><b>ADDRESS:</b></p>
                </div>
                <div class="col">
                    <p style="text-decoration:underline;"><?= isset($studentrow['permanent_address']) ? htmlspecialchars($studentrow['permanent_address']) : 'N/A' ?></p>
                </div>
            </div>
            <div class="row mb-2">
                <div class="col-4">
                    <p><b>DATE OF BIRTH:</b></p>
                </div>
                <div class="col">
                    <p style="text-decoration:underline;"><?= isset($studentrow['dob']) ? date("F d, Y", strtotime($studentrow['dob'])) : 'N/A' ?></p>
                </div>
            </div>
            <div class="row mb-2">
                <div class="col-4">
                    <p><b>ADMISSION CREDENTIAL/S:</b></p>
                </div>
                <div class="col">
                    <p style="text-decoration:underline;"><?= isset($studentrow['admission_cred']) ? htmlspecialchars($studentrow['admission_cred']) : 'N/A' ?></p>
                </div>
            </div>
        </div>
        <div class="col-5">
            <div class="row mb-2">
                <div class="col-5">
                    <p><b>STUDENT NO.:</b></p>
                </div>
                <div class="col">
                    <p style="text-decoration:underline;"><?= isset($studentrow['student_id']) ? htmlspecialchars($studentrow['student_id']) : 'N/A' ?></p>
                </div>
            </div>
            <div class="row mb-2">
                <div class="col-5">
                    <p><b>PLACE OF BIRTH:</b></p>
                </div>
                <div class="col">
                    <p style="text-decoration:underline;"><?= isset($studentrow['birthplace']) ? htmlspecialchars($studentrow['birthplace']) : 'N/A' ?></p>
                </div>
            </div>
            <div class="row mb-2">
                <div class="col-5">
                    <p><b>DATE OF ADMISSION:</b></p>
                </div>
                <?php 
                    $oldateqry = $conn->query("SELECT MIN(dor) as oldest FROM `academic_history` WHERE student_id = '{$studentId}'");
                    $oldaterow = $oldateqry->fetch_assoc();
                ?>
                <div class="col">
                    <p style="text-decoration:underline;"><?= isset($oldaterow['oldest']) ? date("F d, Y", strtotime($oldaterow['oldest'])) : 'N/A' ?></p>
                </div>
            </div>
        </div>
    </div>
    </div>
</div>
<?php endwhile;?>

            <div class="card-header">
                <b style="position: relative;">Records from Previous School Attended</b>
                <?php if ($canManageEvaluationHistory): ?>
                <div class="card-tools no-print">
                    <a href="javascript:void(0)" id="edit_previous" class="btn btn-flat btn-sm btn-warning">
                        <span class="fas fa-edit"></span> Edit Previous School and Course
                    </a>
                    <a href="javascript:void(0)" id="create_new_record" class="btn btn-flat btn-sm btn-primary">
                        <span class="fas fa-plus"></span> Add Record from previous school
                    </a>
                </div>
                <?php endif; ?>
            </div>

			<table class="table bordered-table table-hover">
				<colgroup>
					<col width="20%">
					<col width="60%">
					<col width="10%">
					<col width="10%">
					<?php if ($canManageEvaluationHistory): ?><col width="10%" class="no-print"><?php endif; ?>
				</colgroup>
                <?php
                    $historyqry = $conn->query("SELECT * from transfer_history where student_id = '{$studentId}'");

                    // Check if there are any results
                    if ($historyqry->num_rows > 0):
                        while($historyrow = $historyqry->fetch_assoc()):
                ?>
                            <tr class="bordered-td">
                                <td colspan="4" class="py-1 table-bordered"><b>NAME OF SCHOOL: </b><?= isset($historyrow['previous_school']) ? htmlspecialchars($historyrow['previous_school']) : '' ?></td>
                            </tr>
                            <tr class="bordered-td">
                                <td colspan="4" class="py-1 table-bordered"><b>COURSE: </b><?= isset($historyrow['previous_course']) ? htmlspecialchars($historyrow['previous_course']) : '' ?></td>
                            </tr>
                <?php
                        endwhile;
                    else:
                ?>
                        <!-- Display default rows when there is no data -->
                        <tr class="bordered-td">
                            <td colspan="4" class="py-1 table-bordered"><b>NAME OF SCHOOL: </b></td>
                        </tr>
                        <tr class="bordered-td">
                            <td colspan="4" class="py-1 table-bordered"><b>COURSE: </b></td>
                        </tr>
                <?php
                    endif;
                ?>

                <thead">
                    <tr class="bg-white" style="border-top: 2px solid #000;">
                        <th class="py-1 text-center">Subject Code</th>
                        <th class="py-1 text-center">Descriptive Title</th>
                        <th class="py-1 text-center">Final Grades</th>
                        <th class="py-1 text-center">Units</th>
                        <?php if ($canManageEvaluationHistory): ?><th class="py-1 text-center no-print">Action</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php
                        $i = 1;
                        $qry = $conn->query("SELECT * from `student_subject_history` sh where sh.student_id = '{$studentId}'");
                        while($row = $qry->fetch_assoc()):
                    ?>
                    <tr>
                        <td class="px-2 py-1 align-middle text-center"><?= $row['subject_code'] ?></td>
                        <td class="px-2 py-1 align-middle"><?= $row['descriptive_title'] ?></td>
                        <td class="px-2 py-1 align-middle text-center"><?= $row['final_grades'] ?></td>
                        <td class="px-2 py-1 align-middle" style="text-align: center;">
                        <span style="border-bottom: 1px solid black; display: inline-block; width: 70%;"><?= $row['units'] ?: '&nbsp;' ?></span></td>
                            
							<?php if ($canManageEvaluationHistory): ?>
							<td align="center" class="no-print">
								 <button type="button" class="btn btn-flat btn-default btn-sm dropdown-toggle dropdown-icon" data-toggle="dropdown">
				                  		Action
				                    <span class="sr-only">Toggle Dropdown</span>
				                  </button>
				                  <div class="dropdown-menu" role="menu">
								  	<a class="dropdown-item view_record" href="javascript:void(0)" data-id ="<?php echo $row['id'] ?>"><span class="fa fa-eye text-dark"></span> View</a>
				                    <div class="dropdown-divider"></div>
				                    <a class="dropdown-item edit_record" href="javascript:void(0)" data-id ="<?php echo $row['id'] ?>"><span class="fa fa-edit text-primary"></span> Edit</a>
				                    <div class="dropdown-divider"></div>
				                    <a class="dropdown-item delete_record" href="javascript:void(0)" data-id="<?php echo $row['id'] ?>"><span class="fa fa-trash text-danger"></span> Delete</a>
				                  </div>
							</td>
							<?php endif; ?>
                    </tr>
                    <?php endwhile;?>
                </tbody>
            </table>

            
            <div class="card-header">
                <b style="position: relative;">Credited Unit</b>
                <?php if ($canManageEvaluationHistory): ?>
                <div class="card-tools no-print">
                    <a href="javascript:void(0)" id="create_new_credited" class="btn btn-flat btn-sm btn-primary">
                        <span class="fas fa-plus"></span> Add Credited Unit
                    </a>
                </div>
                <?php endif; ?>
            </div>
			<table class="table bordered-table table-hover">
				<colgroup>
					<col width="20%">
					<col width="60%">
					<col width="10%">
					<col width="10%">
					<?php if ($canManageEvaluationHistory): ?><col width="10%" class="no-print"><?php endif; ?>
				</colgroup>
                <thead>
                    <tr class="bg-white" style="border-bottom: 2px solid #000;">
                        <th class="py-1 text-center">Subject Code</th>
                        <th class="py-1 text-center">Descriptive Title</th>
                        <th class="py-1 text-center">Final Grade</th>
                        <th class="py-1 text-center">Units</th>
                        <?php if ($canManageEvaluationHistory): ?><th class="py-1 text-center no-print">Action</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php
                        $creditqry = $conn->query("SELECT *,cu.id as key_id
                                                   from credited_units cu
                                                   left join subject_list sbl on cu.subject_id = sbl.id
                                                   left join subjects_history sh on cu.student_id = sh.student_id
                                                   and cu.subject_id = sh.subject_code
                                                   where cu.student_id = '{$studentId}'");
                        while($creditrow = $creditqry->fetch_assoc()):
                    ?>
                    <tr>
                        <td class="px-2 py-1 align-middle text-center"><?= $creditrow['code'] ?></td>
                        <td class="px-2 py-1 align-middle"><?= $creditrow['title'] ?></td>
                        <td class="px-2 py-1 align-middle text-center"><?= $creditrow['final_grade_1'] ?></td>
                        <td class="px-2 py-1 align-middle" style="text-align: center;">
                        <span style="border-bottom: 1px solid black; display: inline-block; width: 70%;"><?= $creditrow['unit'] ?: '&nbsp;' ?></span></td>
                        
							<?php if ($canManageEvaluationHistory): ?>
							<td align="center" class="no-print">
								 <button type="button" class="btn btn-flat btn-default btn-sm dropdown-toggle dropdown-icon" data-toggle="dropdown">
				                  		Action
				                    <span class="sr-only">Toggle Dropdown</span>
				                  </button>
				                  <div class="dropdown-menu" role="menu">
								  	<!-- <a class="dropdown-item view_credited" href="javascript:void(0)" data-id ="<?php echo $creditrow['key_id'] ?>"><span class="fa fa-eye text-dark"></span> View</a>
				                    <div class="dropdown-divider"></div>
				                    <a class="dropdown-item edit_credited" href="javascript:void(0)" data-id ="<?php echo $creditrow['key_id'] ?>"><span class="fa fa-edit text-primary"></span> Edit</a>
				                    <div class="dropdown-divider"></div> -->
				                    <a class="dropdown-item delete_credited" href="javascript:void(0)" data-id="<?php echo $creditrow['key_id'] ?>"><span class="fa fa-trash text-danger"></span> Remove</a>
				                  </div>
							</td>
							<?php endif; ?>
                    </tr>
                    <?php endwhile;?>
                </tbody>
            </table>
            <div class="row">
                <div class="col-8">
                </div>
                <div class="col-4 col">
                <b>Certified True and Correct:</b>
                </div>
                </div>
            </div>
            <br><br>
            <div class="row">
                <div class="col-10">
                </div>
                <div class="col-2 text-center" style="border-top: 1px solid black;"> 
                <b>Records Officer</b>   
                </div>
            </div>
            <br><br><br>
            <div class="row">
                <div class="col-10">
                </div>
                <div class="col-2 text-center" style="border-top: 1px solid black;"> 
                <b>Registrar</b>   
                </div>
            </div>
        </div>
        </div>
    </div>
</fieldset>

<script>
    
	$(document).ready(function(){
		$('.view_record').click(function(){
			uni_modal("Record Details","evaluate/view_record.php?id="+$(this).attr('data-id'))
		})
        $('.edit_record').click(function(){
			uni_modal("Update Record Details","evaluate/manage_record.php?id="+$(this).attr('data-id'))
		})
		$('.delete_record').click(function(){
			_conf("Are you sure to delete this Record permanently?","delete_record",[$(this).attr('data-id')])
		})

        
		$('.view_credited').click(function(){
			uni_modal("Credited Unit Details","evaluate/view_credited.php?id="+$(this).attr('data-id'))
		})
        $('.edit_credited').click(function(){
			uni_modal("Update Credited Unit Details","evaluation_history/manage_credited_unit.php?&student_id=<?= isset($studentId) ? $studentId : "" ?>&id="+$(this).attr('data-id'))
		})
		$('.delete_credited').click(function(){
			_conf("Are you sure to remove this Credited Unit permanently?","delete_credited",[$(this).attr('data-id')])
		})


        $('#edit_previous').click(function(){
			uni_modal("Edit Details From Previous School Attended","evaluation_history/manage_transfer_history.php?student_id=<?= isset($studentId) ? $studentId : "" ?>")
		})
        $('#create_new_record').click(function(){
			uni_modal("Add Record From Previous School Attended","evaluation_history/manage_evaluation_history.php?student_id=<?= isset($studentId) ? $studentId : "" ?>")
		})
        $('#create_new_credited').click(function(){
			uni_modal("Add Credited Unit","evaluation_history/manage_credited_unit.php?student_id=<?= isset($studentId) ? $studentId : "" ?>")
		})
    })
    function printContent() {
        window.print();
    }
    
	function delete_record($id){
		start_loader();
		$.ajax({
			url:_base_url_+"classes/Master.php?f=delete_record_ssh",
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
    
	function delete_credited($id){
		start_loader();
		$.ajax({
			url:_base_url_+"classes/Master.php?f=delete_credited",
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
</script>
