<?php
require_once __DIR__.'/report_data.php';
$reportId=3; $courseId=(int)($_GET['courseId'] ?? 0);
$course=rmis_report_course($conn,$courseId); $name=$course['name'] ?? '';
$batchYears=$course ? rmis_report_batch_years($conn,3,$courseId,$name) : [];
?>
<style>
	img#cimg{
		height: 17vh;
		width: 25vw;
		object-fit: scale-down;
	}
</style>
<!--
<div class="container-fluid">
    <form action="" id="subject-form">
        <input type="hidden" name="id" value="<?php echo isset($id) ? $id : '' ?>">
        <?php if($_settings->userdata('type') == 1):?>
        <?php endif; ?>
        <?php 
// Retrieve the user ID
$userId = $_settings->userdata('id');
$userFirstName = $_settings->userdata('firstname');
$userLastName = $_settings->userdata('lastname');
$userType = $_settings->userdata('type');

?>
	</form>
</div>
        -->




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
		<h3 class="card-title"><?= isset($name) ? $name : "" ?></h3>
	</div>
	<div class="card-body">
		<div class="container-fluid">
        <div class="container-fluid">
			<table class="table table-bordered table-hover table-striped">
				<colgroup>
					<col width="90%">
					<col width="20%">
				</colgroup>
				<thead>
					<tr class="bg-gradient-dark text-light">
						<th>Batch</th>
						<th>Action</th>
					</tr>
				</thead>
				<tbody>
                    <!--
					<?php 
					/*
                    if ($courseId == 19){
						$qry = $conn->query("SELECT id as lvl_id, grade as `level` FROM grade_level");
                    }else {
                        $qry = $conn->query("SELECT id as lvl_id, `year` as `level` FROM year_level");
                    }
						while($row = $qry->fetch_assoc()):
							*/
					?>
					-->
					<?php foreach ($batchYears as $academicYear): $row=["academic_year"=>$academicYear];
					?>
						<tr>
							<td class=""><p class="m-0"><?php echo "Academic Year, " . $row['academic_year'] ?></p></td> <!--default: truncate-1 -->
							<td align="center">
                                <a href="./?page=report/<?php if ($reportId == 1) {echo "promotional_report";}elseif($reportId == 2){echo "enrollment_report";}elseif($reportId == 3){echo "student_profile";}?>&courseId=<?= $courseId ?>&levelName=<?= $row['academic_year'] ?>&reportId=<?= $reportId ?>" class="btn btn-flat btn-default btn-sm border"><i class="fa fa-eye"></i> View</a>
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
        $('#create_new').click(function(){
			uni_modal("Add Subject","faculty/manage_subject.php")
		})
		$('.delete_faculty_subject').click(function(){
			_conf("Are you sure to delete this Subject permanently?","delete_faculty_subject",[$(this).attr('data-id')])
		})
		$('.table td, .table th').addClass('py-1 px-2 align-middle')
		$('.table').dataTable({
            columnDefs: [
                { orderable: false, targets: 1 }
            ],
            order: [[0, 'desc']] // Set default sort to the first column (Batch)
        });
	})
    
</script>