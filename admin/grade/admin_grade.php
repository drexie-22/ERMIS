
<?php
require_once __DIR__.'/../../config.php';
if (!in_array((int)$_settings->userdata('type'), [1,2,3], true)) { http_response_code(403); echo 'Access denied.'; return; }
// Get the URL of the previous page
$previous_page = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : './?page=grade/admin_grade.php';
?>


<?php
//require_once(__DIR__ . '/../../config.php');

// Retrieve the user ID
$userId = $_settings->userdata('id');
$studentId = 0;
$courseId = 0;
$trueYear = '';

$strictFinalGradeDisplay = static function(array $row): string {
	if(($row['final_approval_status'] ?? 'pending') === 'approved'){
		return trim((string)($row['final_grade_1'] ?? ''));
	}
    $valid = static function($value): bool {
        return $value !== null && trim((string)$value) !== '' && is_numeric($value) && (((float)$value >= 50 && (float)$value <= 100) || ((float)$value >= 1 && (float)$value <= 5));
    };
    if(!$valid($row['prelim_grade'] ?? null) || !$valid($row['midterm_grade'] ?? null) || !$valid($row['initial_grade'] ?? null)){
		return '';
	}
	return number_format(((float)$row['prelim_grade'] + (float)$row['midterm_grade'] + (float)$row['initial_grade']) / 3, 2, '.', '');
};

if(isset($_GET['studentId'])){
    $studentId = (int)$_GET['studentId'];
    $courseId = isset($_GET['courseId']) ? (int)$_GET['courseId'] : 0;
    $trueYear = isset($_GET['trueYear']) ? $conn->real_escape_string(trim((string)$_GET['trueYear'])) : '';
}

/*
    echo 'Pass ID: ' . htmlspecialchars($pass_id);
    $subjectId = $pass_id;
    echo 'subject id:' .$subjectId;
*/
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
        <input type="hidden" name="id" value="<?= isset($realId) ? $realId : "" ?>">
        <input type="hidden" name="user_id" value="<?= isset($userId) ? $userId : "" ?>">
<div class="card card-outline card-primary rounded-0 shadow">
	<div class="card-header">
		
	<?php 
		$studentqry = $conn->query("SELECT *,CONCAT(student_list.lastname,', ',student_list.firstname) as student_fname FROM student_list WHERE id = '{$studentId}'");// othrs 
		while($studentrow = $studentqry->fetch_assoc()):
	?>
		<h3 class="card-title" style="text-transform: uppercase;">GRADES OF <u><b><?php echo $studentrow['student_fname']; ?></b></u></h3>
		<?php endwhile;?>
			<div class="card-tools">
				<a href="javascript:history.back()" class="btn btn-default border btn-sm btn-flat"><i class="fa fa-angle-left"></i> Back to List</a>
	<!--			<a href="javascript:void(0)" id="create_new" class="btn btn-flat btn-sm btn-primary"><span class="fas fa-plus"></span>  Add Subject</a>-->
			</div>
    </div>
	
	
	<div class="card-body">
        <div class="container-fluid">
		<b><h3>First Semester:</h3></b>
			<table class="table table-bordered table-hover table-striped">
				<colgroup>
					<!--<col width="10%">-->
					<!--<col width="70%">-->
					<col width="10%">
					<col width="5%">
					<col width="5%">
					<col width="5%">
					<col width="5%">
					<col width="5%">
					<col width="5%">
				</colgroup>
				<thead>
					<tr class="bg-gradient-dark text-light">
						<!--<th>Student Number</th>-->
						<th>Subject Code</th>
                        <th>Prelims</th>
                        <th>Mid Terms</th>
                        <th>Finals</th>
                        <th>Final Grade</th>
						<th>Remarks</th>
						<th>Status</th>
						<th>Action</th>
					</tr>
				</thead>
				<tbody>
					<?php 
						$i = 1;
						$studentqry = $conn->query("SELECT *,subjects_history.id as read_id,CONCAT(student_list.lastname,', ',student_list.firstname) as student_fname, subjects_history.remarks as shremarks, subjects_history.verification_status
													from subjects_history
													left join subject_list on subjects_history.subject_code = subject_list.id
													left join student_list on subjects_history.student_id = student_list.id
													WHERE student_list.id = '{$studentId}' && subjects_history.academic_year = '{$trueYear}'
													AND subjects_history.semester = 'First Semester'
													ORDER BY student_fname, academic_year, subjects_history.semester");// othrs 
						while($studentrow = $studentqry->fetch_assoc()):
					?>
						<tr>
							<!--<td class=""><p class="m-0"><?php echo $studentrow['student_id'] ?></td>-->
							<!--<td class=""><p class="m-0"><?php echo $studentrow['student_fname'] ?></p></td> <!--default: truncate-1 -->
							<td class=""><p class="m-0"><?php echo $studentrow['code'] ?></p></td>
							<td class=""><p class="m-0"><?php echo $studentrow['prelim_grade'] ?></p></td>
							<td class=""><p class="m-0"><?php echo $studentrow['midterm_grade'] ?></p></td>
							<td class=""><p class="m-0"><?php echo $studentrow['initial_grade'] ?></p></td>
							<td class=""><p class="m-0"><?php echo $strictFinalGradeDisplay($studentrow) ?></p></td>
							<td class=""><p class="m-0"><?php echo $studentrow['shremarks'] ?></p></td>
							<td class="text-center">
								<?php require_once('status_view.php'); foreach(array('Prelim'=>'prelim_verification_status','Midterm'=>'midterm_verification_status','Final'=>'finals_verification_status') as $label=>$field){ echo '<small class="d-block">'.$label.': '.getPeriodVerificationBadge($studentrow[$field] ?? 'pending').'</small>'; } ?>
							</td>
	<td align="center">
								<?php if((int)$_settings->userdata('type')===1): foreach(array('Prelim'=>'prelim_verification_status','Midterm'=>'midterm_verification_status','Final'=>'finals_verification_status') as $label=>$field): if(($studentrow[$field] ?? 'pending')==='submitted'): ?>
<button type="button" class="btn btn-default border btn-sm btn-flat period_approve_grade" data-id="<?= (int)$studentrow['read_id'] ?>" data-period="<?= strtolower($label) ?>"><span class="fa fa-check text-success"></span> Approve <?= $label ?></button>
<?php endif; endforeach; endif; ?>
								<a class="btn btn-default border btn-sm btn-flat edit_grade" href="javascript:void(0)" data-id="<?php echo $studentrow['read_id'] ?>"><span class="fa fa-edit text-primary"></span> Edit</a>
							</td>
						</tr>
					<?php endwhile; ?>
				</tbody>
			</table>
			
			<hr>
			<b><h3>Second Semester:</h3></b>
			<table class="table table-bordered table-hover table-striped">
				<colgroup>
					<!--<col width="10%">-->
					<!--<col width="70%">-->
					<col width="10%">
					<col width="5%">
					<col width="5%">
					<col width="5%">
					<col width="5%">
					<col width="5%">
					<col width="5%">
					<col width="5%">
				</colgroup>
				<thead>
					<tr class="bg-gradient-dark text-light">
						<!--<th>Student Number</th>-->
						<th>Subject Code</th>
                        <th>Prelims</th>
                        <th>Mid Terms</th>
                        <th>Finals</th>
                        <th>Final Grade</th>
						<th>Remarks</th>
						<th>Status</th>
						<th>Action</th>
					</tr>
				</thead>
				<tbody>
					<?php 
						$i = 1;
						$studentqry = $conn->query("SELECT *,subjects_history.id as read_id,CONCAT(student_list.lastname,', ',student_list.firstname) as student_fname, subjects_history.remarks as shremarks, subjects_history.verification_status
													from subjects_history
													left join subject_list on subjects_history.subject_code = subject_list.id
													left join student_list on subjects_history.student_id = student_list.id
													WHERE student_list.id = '{$studentId}' && subjects_history.academic_year = '{$trueYear}'
													and subjects_history.semester = 'Second Semester'
													ORDER BY student_fname, academic_year, subjects_history.semester");// othrs 
						while($studentrow = $studentqry->fetch_assoc()):
					?>
						<tr>
							<!--<td class=""><p class="m-0"><?php echo $studentrow['student_id'] ?></td>-->
							<!--<td class=""><p class="m-0"><?php echo $studentrow['student_fname'] ?></p></td> <!--default: truncate-1 -->
							<td class=""><p class="m-0"><?php echo $studentrow['code'] ?></p></td>
							<td class=""><p class="m-0"><?php echo $studentrow['prelim_grade'] ?></p></td>
							<td class=""><p class="m-0"><?php echo $studentrow['midterm_grade'] ?></p></td>
							<td class=""><p class="m-0"><?php echo $studentrow['initial_grade'] ?></p></td>
							<td class=""><p class="m-0"><?php echo $strictFinalGradeDisplay($studentrow) ?></p></td>
							<td class=""><p class="m-0"><?php echo $studentrow['shremarks'] ?></p></td>
							<td class="text-center">
								<?php require_once('status_view.php'); foreach(array('Prelim'=>'prelim_verification_status','Midterm'=>'midterm_verification_status','Final'=>'finals_verification_status') as $label=>$field){ echo '<small class="d-block">'.$label.': '.getPeriodVerificationBadge($studentrow[$field] ?? 'pending').'</small>'; } ?>
							</td>
	<td align="center">
								<?php if((int)$_settings->userdata('type')===1): foreach(array('Prelim'=>'prelim_verification_status','Midterm'=>'midterm_verification_status','Final'=>'finals_verification_status') as $label=>$field): if(($studentrow[$field] ?? 'pending')==='submitted'): ?>
<button type="button" class="btn btn-default border btn-sm btn-flat period_approve_grade" data-id="<?= (int)$studentrow['read_id'] ?>" data-period="<?= strtolower($label) ?>"><span class="fa fa-check text-success"></span> Approve <?= $label ?></button>
<?php endif; endforeach; endif; ?>
								<a class="btn btn-default border btn-sm btn-flat edit_grade" href="javascript:void(0)" data-id="<?php echo $studentrow['read_id'] ?>"><span class="fa fa-edit text-primary"></span> Edit</a>
							</td>
						</tr>
					<?php endwhile; ?>
				</tbody>
			</table>

			
	<?php 
		if ($conn->query("SELECT *,subjects_history.id as read_id,CONCAT(student_list.lastname,', ',student_list.firstname) as student_fname, subjects_history.remarks as shremarks
									from subjects_history
									left join subject_list on subjects_history.subject_code = subject_list.id
									left join student_list on subjects_history.student_id = student_list.id
									WHERE student_list.id = '{$studentId}' && subjects_history.academic_year = '{$trueYear}'
									AND subjects_history.semester = 'Summer'
									ORDER BY student_fname, academic_year, subjects_history.semester")->num_rows > 0):
									?>
									
										<hr>
										<b><h3>Summer:</h3></b>
										<table class="table table-bordered table-hover table-striped">
											<colgroup>
												<!--<col width="10%">-->
												<!--<col width="70%">-->
												<col width="10%">
												<col width="5%">
												<col width="5%">
												<col width="5%">
												<col width="5%">
												<col width="5%">
												<col width="5%">
												<col width="5%">
											</colgroup>
											<thead>
												<tr class="bg-gradient-dark text-light">
													<!--<th>Student Number</th>-->
													<th>Subject Code</th>
													<th>Prelims</th>
													<th>Mid Terms</th>
													<th>Finals</th>
													<th>Final Grade</th>
													<th>Remarks</th>
													<th>Status</th>
													<th>Action</th>
												</tr>
											</thead>
											<tbody>
												<?php 
													$i = 1;
													$studentqry = $conn->query("SELECT *,subjects_history.id as read_id,CONCAT(student_list.lastname,', ',student_list.firstname) as student_fname, subjects_history.remarks as shremarks, subjects_history.verification_status
																				from subjects_history
																				left join subject_list on subjects_history.subject_code = subject_list.id
																				left join student_list on subjects_history.student_id = student_list.id
																				WHERE student_list.id = '{$studentId}' && subjects_history.academic_year = '{$trueYear}'
																				and subjects_history.semester = 'Summer'
																				ORDER BY student_fname, academic_year, subjects_history.semester");// othrs 
													while($studentrow = $studentqry->fetch_assoc()):
												?>
													<tr>
														<!--<td class=""><p class="m-0"><?php echo $studentrow['student_id'] ?></td>-->
														<!--<td class=""><p class="m-0"><?php echo $studentrow['student_fname'] ?></p></td> <!--default: truncate-1 -->
														<td class=""><p class="m-0"><?php echo $studentrow['code'] ?></p></td>
														<td class=""><p class="m-0"><?php echo $studentrow['prelim_grade'] ?></p></td>
														<td class=""><p class="m-0"><?php echo $studentrow['midterm_grade'] ?></p></td>
														<td class=""><p class="m-0"><?php echo $studentrow['initial_grade'] ?></p></td>
											<td class=""><p class="m-0"><?php echo $strictFinalGradeDisplay($studentrow) ?></p></td>
														<td class=""><p class="m-0"><?php echo $studentrow['shremarks'] ?></p></td>
														<td class="text-center">
													<?php require_once('status_view.php'); foreach(array('Prelim'=>'prelim_verification_status','Midterm'=>'midterm_verification_status','Final'=>'finals_verification_status') as $label=>$field){ echo '<small class="d-block">'.$label.': '.getPeriodVerificationBadge($studentrow[$field] ?? 'pending').'</small>'; } ?>
														</td>
	<td align="center">
													<?php if((int)$_settings->userdata('type')===1): foreach(array('Prelim'=>'prelim_verification_status','Midterm'=>'midterm_verification_status','Final'=>'finals_verification_status') as $label=>$field): if(($studentrow[$field] ?? 'pending')==='submitted'): ?>
<button type="button" class="btn btn-default border btn-sm btn-flat period_approve_grade" data-id="<?= (int)$studentrow['read_id'] ?>" data-period="<?= strtolower($label) ?>"><span class="fa fa-check text-success"></span> Approve <?= $label ?></button>
<?php endif; endforeach; endif; ?>
															<a class="btn btn-default border btn-sm btn-flat edit_grade" href="javascript:void(0)" data-id="<?php echo $studentrow['read_id'] ?>"><span class="fa fa-edit text-primary"></span> Edit</a>
														</td>
													</tr>
												<?php endwhile; ?>
											</tbody>
										</table>

			<?php
			endif;
			?>

		</div>
        <hr>
		</div>
		</div>
	</div>
</div>


<script>
    
	$(document).ready(function(){
        /*
        $('#create_new').click(function(){
			uni_modal("Add Subject for <b><?= isset($faculty_name) ? $faculty_name : "" ?></b>","faculty/manage_subject.php?id=<?= isset($realId) ? $realId : "" ?>",'mid-large')
		})
*/
        $('.edit_grade').click(function(){
			uni_modal("Update Grade","grade/update_grade.php?id="+$(this).attr('data-id'))
		})
        $('.period_approve_grade').click(function(){
            _conf("Approve this submitted period grade?","approve_period_grade",[$(this).data('id'),$(this).data('period')]);
        });
        $('.approve_subject').click(function(){
            var _this = $(this);
            var subject_code = _this.attr('data-subject');
            var section_id = _this.attr('data-section');
            _conf("Are you sure to approve all grades for this subject?","approve_subject",[subject_code, section_id])
        })
/*
		$('.delete_faculty_subject').click(function(){
			_conf("Are you sure to delete this Subject permanently?","delete_faculty_subject",[$(this).attr('data-id')])
		})
            */
		$('.table td, .table th').addClass('py-1 px-2 align-middle')
		/*
		$('.table').dataTable({
            columnDefs: [
                { orderable: false, targets: 5 }
            ],
            order: [[5, 'asc']] // Set default sort to the second column (Name)
        });
		*/
        /*
		$('.table1').dataTable({
            columnDefs: [
                { orderable: false, targets: 2 }
            ],
        });
        */
	})
	/*
	function edit_grade($id){
		start_loader();
		$.ajax({
			url:_base_url_+"classes/Master.php?f=edit_grade",
			method:"POST",
			data:{id: $id, period: $period},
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
    */
    
	function approve_period_grade($id, $period){
		start_loader();
		$('.period_approve_grade[data-id="' + $id + '"]').prop('disabled', true);
		$.ajax({
			url:_base_url_+"classes/Master.php?f=approve_grade",
			method:"POST",
			data:{id: $id, period: $period},
			dataType:"json",
			error:err=>{
				console.log(err)
				alert_toast("An error occured.",'error');
				$('.period_approve_grade[data-id="' + $id + '"]').prop('disabled', false);
				end_loader();
			},
			success:function(resp){
				if(typeof resp== 'object' && resp.status == 'success'){
					location.reload();
				}else if(!!resp.msg){
					alert_toast(resp.msg,'error');
					$('.period_approve_grade[data-id="' + $id + '"]').prop('disabled', false);
					end_loader();
				}else{
					alert_toast("An error occured.",'error');
					end_loader();
				}
			}
		})
	}
	function approve_subject($subject_code, $section_id){
		start_loader();
		$.ajax({
			url:_base_url_+"classes/Master.php?f=approve_subject",
			method:"POST",
			data:{subject_code: $subject_code, section_id: $section_id},
			dataType:"json",
			error:err=>{
				console.log(err)
				alert_toast("An error occured.",'error');
				end_loader();
			},
			success:function(resp){
				if(typeof resp== 'object' && resp.status == 'success'){
					location.reload();
				}else if(!!resp.msg){
					alert_toast(resp.msg,'error');
					end_loader();
				}else{
					alert_toast("An error occured.",'error');
					end_loader();
				}
			}
		})
	}
</script>
