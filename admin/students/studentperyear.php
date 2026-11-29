<?php
if ((int)$_settings->userdata('type')===3) { require __DIR__.'/preserved_lists/studentperyear.php'; return; }
require_once __DIR__.'/../../classes/StudentAcademicProfile.php';
require_once __DIR__.'/../report/report_data.php';
$studentCourse=(int)($_GET['courseId'] ?? 0);
$studentYear=preg_replace('/\s+/','',(string)($_GET['yearId'] ?? ''));
$course=rmis_report_course($conn,$studentCourse);
if (!$course || $studentYear==='') { echo '<div class="alert alert-danger">Select a valid course and academic year.</div>'; return; }
$selection=StudentAcademicProfile::selection($conn,$studentYear,$course['name'],'student_list');
$semValue=$selection['semester']; $yearValue=$selection['year_level'];
$batchRows=$selection['rows'];
?>
<script>
        // Function to submit the form when the dropdown value changes
        function reloadPage() {
            document.getElementById('dropdownForm').submit();
        }
    </script>

<style>
    .img-thumb-path{
        width:100px;
        height:80px;
        object-fit:scale-down;
        object-position:center center;
    }
</style>
<div class="card card-outline card-primary rounded-0 shadow">
	<div class="card-header">
		<?php
		
	//$keylvl = $key_level;

	$courseqry = $conn->query("SELECT `name` FROM course_list WHERE id = '{$studentCourse}'");

	// Fetch the result
	$courseName = $courseqry->fetch_assoc();
	
	// Check if a course was found
	if ($courseName) {
		$courseNameString = $courseName['name']; // The 'name' field as a string
	} else {
		$courseNameString = ""; // If no result found, set to an empty string
	}
	?>
		<div class="card-title">ACADEMIC YEAR <b><?php echo $studentYear; ?></b></h3></div>
		<div class="card-tools">
		<?php if($_settings->userdata('type') == 1 || $_settings->userdata('type') == 2): ?>
			<a href="./?page=students/manage_student" class="btn btn-flat btn-sm btn-primary"><span class="fas fa-plus"></span>  Add New Student</a>
		<?php endif; ?>
		<a href="./?page=students/studentpercourse<?php 
							if(isset($_GET['courseId'])){
								$studentCourse = $_GET['courseId'];
								echo '&courseId=' .$studentCourse;
							}
                                        ?>
                                        " href="javascript:history.back()" class="btn btn-default border btn-sm btn-flat"><i class="fa fa-angle-left"></i> Back</a>

		</div>
	</div>
	<div class="card-body">
		<div class="container-fluid">
        <div class="container-fluid">

        <form method="POST" id="dropdownForm" class="col">
            <label for="semesterDropdown">Choose Semester:</label>
            <select name="dropdownValue" id="semesterDropdown" onchange="reloadPage()">
                <option value="First Semester" <?php echo ($semValue == 'First Semester') ? 'selected' : ''; ?>>1st Semester</option>
                <option value="Second Semester" <?php echo ($semValue == 'Second Semester') ? 'selected' : ''; ?>>2nd Semester</option>
                <option value="Summer" <?php echo ($semValue == 'Summer') ? 'selected' : ''; ?>>Summer</option>
            </select>
			
            <label for="yearDropdown">Choose Year Level:</label>
            <select name="ddYearValue" id="yearDropdown" onchange="reloadPage()">
                <option value="1st Year" <?php echo ($yearValue == '1st Year') ? 'selected' : ''; ?>>1st Year</option>
                <option value="2nd Year" <?php echo ($yearValue == '2nd Year') ? 'selected' : ''; ?>>2nd Year</option>
                <option value="3rd Year" <?php echo ($yearValue == '3rd Year') ? 'selected' : ''; ?>>3rd Year</option>
                <option value="4th Year" <?php echo ($yearValue == '4th Year') ? 'selected' : ''; ?>>4th Year</option>
            </select>
        </form>

			<table class="table table-bordered table-hover table-striped">
				<colgroup>
				<!--
					<col width="2%">
					<col width="20%"> 
					<col width="10%">
					<col width="20%">
					<col width="40%">
					<col width="8%">
					<col width="10%">
					<col width="10%">
		-->
				</colgroup>
				<thead>
					<tr class="bg-gradient-dark text-light">
						<th>#</th>
						<!--
						<th>Date Created</th> -->
						<th>Student ID</th>
						<th>Name</th>
						<th>Course</th>
						<th>Year</th>
						<th>Status</th>
						<th>Action</th>
					</tr>
				</thead>
				<tbody>
					<?php 
						$i = 1;
						foreach ($batchRows as $row): $row=array_merge($row,["pass_id"=>$row["id"],"st_no"=>$row["student_id"],"st_course"=>$row["course"],"st_year"=>$row["year"],"now_status"=>$row["sl_status"]]);
					?>
						<tr>
							<td class="text-center"><?php echo $i++; ?></td>
							<td class=""><p class="m-0 truncate-1"><?php echo $row['st_no'] ?></p></td>
							<td class=""><p class="m-0 truncate-1"><?php echo $row['fullname'] ?></p></td>
							<td class=""><p class="m-0"><?php echo $row['st_course'] ?></p></td><!--default: truncate-1 -->
							<td class=""><p class="m-0 truncate-1"><?php echo $row['st_year'] ?></p></td>
							<td class="text-center">
								
							<?php
							require_once('status_view.php');

							echo $row['now_status']===null ? 'Not recorded' : getStatusBadge((string)$row['now_status']);
							?>
							
							</td>
							<td align="center">
							 <a href="./?page=<?= (int)$_settings->userdata('type') === 3 ? 'evaluate/eval_student_new' : 'students/view_student' ?>&id=<?= $row['pass_id'] ?>&courseId=<?= $studentCourse ?>&yearId=<?= rawurlencode($studentYear) ?>&semester=<?= rawurlencode($semValue) ?>" class="btn btn-flat btn-default btn-sm border"><i class="fa fa-eye"></i> View</a>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		</div>
	</div>
</div>
<script>
	$(document).ready(function(){
		$('.table td, .table th').addClass('py-1 px-2 align-middle')
		$('.table').dataTable({
            columnDefs: [
                { orderable: false, targets: 6 }
            ],
        });
	})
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
					location.reload();
				}else{
					alert_toast("An error occured.",'error');
					end_loader();
				}
			}
		})
	}
</script>
