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
		<h3 class="card-title">List of Subjects</h3>
		<div class="card-tools">
			<a href="javascript:void(0)" id="create_new" class="btn btn-flat btn-sm btn-primary"><span class="fas fa-plus"></span>  Add Subject</a>
		</div>
	</div>
	<div class="card-body">
		<div class="container-fluid">
        <div class="container-fluid">
			<table class="table table-bordered table-hover table-striped" id="tableid">
				<colgroup>
					<col width="5%">
					<col width="10%">
					<col width="35%">
					<col width="5%">
					<col width="10%">
					<col width="35%">
					<col width="5%">
					<col width="10%">
					<col width="5%">
					<col width="5%">
				</colgroup>
				<thead>
					<tr class="bg-gradient-dark text-light">
						<th>#</th>
						<th>Subject Code</th>
						<th>Descriptive Title</th>
						<th>Units</th>
                        <th>Pre-Requisite</th>
						<th>Course</th>
						<th>Year</th>
						<th>Semester</th>
						<th>Status</th>
						<th>Action</th>
					</tr>
				</thead>
				<tbody>
					<?php 
						$i = 1;
						$qry = $conn->query("SELECT s.*, c.name as course from `subject_list` s inner join course_list c on s.course_id = c.id WHERE s.status = 1 order by s.year_level, s.semester asc");
						while($row = $qry->fetch_assoc()):
					?>
						<tr>
							<td class="text-center"><?php echo $i++; ?></td>
							<td class=""><p class="m-0 truncate-1"><?php echo $row['code'] ?></p></td>
							<td class=""><p class="m-0"><?php echo $row['title'] ?></p></td> <!--default: truncate-1 -->
							<td class=""><p class="m-0 truncate-1"><?php echo $row['unit'] ?></p></td>
							<td class=""><p class="m-0 truncate-1"><?php echo $row['prerequisite'] ?></p></td>
							<td class=""><p class="m-0"><?php echo $row['course'] ?></p></td>
							<td class=""><p class="m-0"><?php echo $row['year_level'] ?></p></td>
							<td class=""><p class="m-0"><?php echo $row['semester'] ?></p></td>
							<td class="text-center">
								<?php 
									switch ($row['status']){
										case 1:
											echo '<span class="rounded-pill badge badge-success bg-gradient-teal px-3">Active</span>';
											break;
										case 0:
											echo '<span class="rounded-pill badge badge-danger bg-gradient-danger px-3">Inactive</span>';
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
								  	<a class="dropdown-item view_data" href="javascript:void(0)" data-id ="<?php echo $row['id'] ?>"><span class="fa fa-eye text-dark"></span> View</a>
									<?php if($_settings->userdata('type') == 1): ?>
				                    <div class="dropdown-divider"></div>
				                    <a class="dropdown-item edit_data" href="javascript:void(0)" data-id ="<?php echo $row['id'] ?>"><span class="fa fa-edit text-primary"></span> Edit</a>
				                    <div class="dropdown-divider"></div>
				                    <a class="dropdown-item delete_data" href="javascript:void(0)" data-id="<?php echo $row['id'] ?>"><span class="fa fa-trash text-danger"></span> Delete</a>
									<?php endif; ?>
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
			uni_modal("Add New Subject","subjects/manage_subjects.php")
		})
		$('.view_data').click(function(){
			uni_modal("Subject Details","subjects/view_subjects.php?id="+$(this).attr('data-id'))
		})
        $('.edit_data').click(function(){
			uni_modal("Update Subject Details","subjects/manage_subjects.php?id="+$(this).attr('data-id'))
		})
		$('.delete_data').click(function(){
			_conf("Are you sure you want to delete this subject? Subjects with academic records will be archived instead.","delete_subject",[$(this).attr('data-id')])
		})
		$('.table td, .table th').addClass('py-1 px-2 align-middle')
		$('.table').dataTable();
		/*
    $('table').DataTable({
        lengthMenu: [25, 50, 100], // Set the options here
        // other options...
    });
	*/
    // Remove existing options
    $('select[name="DataTables_Table_0_length"]').empty();

    // Add new options
    $('select[name="DataTables_Table_0_length"]').append('<option value="25">25</option>');
    $('select[name="DataTables_Table_0_length"]').append('<option value="50">50</option>');
    $('select[name="DataTables_Table_0_length"]').append('<option value="100">100</option>');
	})

    // Update the DataTable's length when an option is selected
    $('select[name="DataTables_Table_0_length"]').on('change', function() {
        var newLength = $(this).val();
        table.page.len(newLength).draw(); // Update the DataTable with the new length
    });
	
	function delete_subject($id){
		start_loader();
		$.ajax({
			url:_base_url_+"classes/Master.php?f=delete_subject",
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
