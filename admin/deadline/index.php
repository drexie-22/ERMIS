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
		<h3 class="card-title">Grade Submission Deadline Management</h3>
		<div class="card-tools">
			<a href="javascript:void(0)" id="create_new" class="btn btn-flat btn-sm btn-primary"><span class="fas fa-plus"></span>  Create Deadline</a>
		</div>
	</div>
	<div class="card-body">
		<div class="container-fluid">
        <div class="container-fluid">
			<table class="table table-bordered table-hover table-striped">
				<colgroup>
					<col width="5%">
					<col width="12%">
					<col width="12%">
					<col width="10%">
					<col width="15%">
					<col width="15%">
					<col width="10%">
					<col width="15%">
				</colgroup>
				<thead>
					<tr class="bg-gradient-dark text-light">
						<th>#</th>
						<th>Academic Year</th>
						<th>Semester</th>
						<th>Grading Period</th>
						<th>Start Date/Time</th>
						<th>Deadline</th>
						<th>Status</th>
						<th>Action</th>
					</tr>
				</thead>
				<tbody>
					<?php 
						$i = 1;
						$qry = $conn->query("SELECT * FROM `grade_submission_deadlines` ORDER BY FIELD(grading_period,'Prelim','Midterm','Final'), academic_year DESC, semester DESC");
						while($row = $qry->fetch_assoc()):
					?>
						<tr>
							<td class="text-center"><?php echo $i++; ?></td>
							<td class=""><p class="m-0"><?php echo $row['academic_year'] ?></p></td>
							<td class=""><p class="m-0"><?php echo $row['semester'] ?></p></td>
							<td class=""><p class="m-0"><?php echo $row['grading_period'] ?></p></td>
							<td class=""><p class="m-0"><?php echo date('F j, Y - g:i A', strtotime($row['start_date'])) ?></p></td>
							<td class=""><p class="m-0"><?php echo date('F j, Y - g:i A', strtotime($row['deadline'])) ?></p></td>
							<td class="text-center">
								<?php 
									// Live computed status using the shared deadline-state rule
									// (Upcoming: now < start | Open: start <= now <= deadline | Closed: now > deadline)
									$live_status = (new Master())->compute_deadline_status($row['start_date'], $row['deadline']);
									switch ($live_status){
										case 'Upcoming':
											echo '<span class="rounded-pill badge badge-secondary px-3">Upcoming</span>';
											break;
										case 'Open':
											echo '<span class="rounded-pill badge badge-success bg-gradient-teal px-3">Active</span>';
											break;
										case 'Closed':
											echo '<span class="rounded-pill badge badge-danger bg-gradient-danger px-3">Closed</span>';
											break;
									}
								?>
							</td>
							<td align="center">
								<button type="button" class="btn btn-flat btn-default btn-sm dropdown-toggle dropdown-icon" data-toggle="dropdown">
				                  		Action
				                    <span class="sr-only">Toggle Dropdown</span>
				                  </button>
			                  <div class="dropdown-menu" role="menu">
			                  	<a class="dropdown-item edit_data" href="javascript:void(0)" data-id ="<?php echo $row['id'] ?>"><span class="fa fa-edit text-primary"></span> Edit</a>
			                  	<div class="dropdown-divider"></div>
			                  	<?php if($row['status'] != 'Upcoming'): ?>
			                    <a class="dropdown-item reopen_data" href="javascript:void(0)" data-id ="<?php echo $row['id'] ?>" data-deadline="<?php echo $row['deadline'] ?>"><span class="fa fa-undo text-warning"></span> Reopen</a>
				                    <div class="dropdown-divider"></div>
				                    <?php endif; ?>
				                    <a class="dropdown-item delete_data" href="javascript:void(0)" data-id="<?php echo $row['id'] ?>"><span class="fa fa-trash text-danger"></span> Delete</a>
				                  </div>
							</td>
						</tr>
					<?php endwhile; ?>
				</tbody>
			</table>
		</div>
		</div>
	</div>
</div>
<script>
    
	$(document).ready(function(){
        $('#create_new').click(function(){
			uni_modal("Create New Deadline","deadline/manage_deadline.php")
		})
		$('.edit_data').click(function(){
			uni_modal("Manage Deadlines","deadline/manage_deadline.php?id="+$(this).attr('data-id'))
		})
		$('.delete_data').click(function(){
			_conf("Are you sure you want to delete this grade submission deadline? Its automatic announcement will be archived.","delete_deadline",[$(this).attr('data-id')])
		})
		$('.reopen_data').click(function(){
			var _this = $(this);
			var id = _this.attr('data-id');
			uni_modal("Reopen Submission Period","deadline/manage_deadline.php?id="+id);
		})
		$('.table td, .table th').addClass('py-1 px-2 align-middle')
		$('.table').dataTable({
            columnDefs: [
                { orderable: false, targets: 7 }
            ],
        });
	})

	function delete_deadline($id){
		start_loader();
		$.ajax({
			url:_base_url_+"classes/Master.php?f=delete_deadline",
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
