<?php
if ((int)$_settings->userdata('type')===3) { require __DIR__.'/preserved_lists/studentPerEntry.php'; return; }
require_once __DIR__.'/../../classes/AcademicHistory.php';
$acadYear=preg_replace('/\s+/','',(string)($_GET['year'] ?? ''));
$batchRows=AcademicHistory::students($conn,$acadYear);
?>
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
		<div class="card-title">LIST OF STUDENTS (BATCH <b><?php echo isset($_GET['year']) ? $_GET['year'] : ''; ?></b>)</h3></div>
		<div class="card-tools">
		<?php if($_settings->userdata('type') == 1 || $_settings->userdata('type') == 2): ?>
			<a href="./?page=students/manage_student" class="btn btn-flat btn-sm btn-primary"><span class="fas fa-plus"></span>  Add New Student</a>
		<?php endif; ?>
		</div>
	</div>
	<div class="card-body">
		<div class="container-fluid">
        <div class="container-fluid">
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
						foreach ($batchRows as $row):
					?>
						<tr>
							<td class="text-center"><?php echo $i++; ?></td>
							<!--
							<td class=""><?php /* Original hidden Date Created column. */ ?></td>
							-->
							<td class=""><p class="m-0 truncate-1"><?php echo $row['student_id'] ?></p></td>
							<td class=""><p class="m-0 truncate-1"><?php echo $row['fullname'] ?></p></td>
							<td class=""><p class="m-0"><?php echo $row['course'] ?></p></td><!--default: truncate-1 -->
							<td class=""><p class="m-0 truncate-1"><?php echo $row['year'] ?></p></td>
							<td class="text-center">
							<?php
								require_once('status_view.php');
								echo $row['sl_status']===null ? 'Not recorded' : getStatusBadge((string)$row['sl_status']);
							?>
							</td>
							<td align="center">
							 <a href="./?page=<?= (int)$_settings->userdata('type') === 3 ? 'evaluate/eval_student_new' : 'students/view_student' ?>&id=<?= $row['id'] ?>&year=<?= $acadYear?>" class="btn btn-flat btn-default btn-sm border"><i class="fa fa-eye"></i> View</a>
								 <!--<button onclick="delete_student(<?= $row['id'] ?>)" class="btn btn-flat btn-danger btn-sm border"><i class="fa fa-trash"></i> Delete</button>-->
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
