<?php
//require_once('../../config.php');
if(isset($_GET['id'])){
    $id = (int)$_GET['id']; // Cast to integer for safety
    $validId = $id;
    //$qry = $conn->query("SELECT s.*, c.name as course from `subject_list` s inner join course_list c on s.course_id = c.id where s.id = '{$_GET['id']}'");
    $qry = $conn->query("SELECT *,CONCAT(`description`,' ',alt,' - ',section_name) as class_name, sl.id as send_id from `section_list` sl inner join course_list cl on sl.course_id = cl.id inner join year_level yl on sl.year_id = yl.id where sl.id = '{$id}'");
    if($qry->num_rows > 0){
        $res = $qry->fetch_array();
        foreach($res as $k => $v){
            if(!is_numeric($k))
            $$k = $v;
        }
    }
}
?>

<?php 
// Retrieve the user ID
//$userId = $_settings->userdata('id');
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
        <input type="hidden" name="id" value="<?php echo isset($validId) ? $validId : '' ?>">
<div class="card card-outline card-primary rounded-0 shadow">
	<div class="card-header">
        <?php 
            $qry = $conn->query("SELECT *, sl.id as send_id from `student_list` sl inner join section_list secl on sl.section_id = secl.id where sl.section_id = '{$validId}'");
            while($row = $qry->fetch_assoc()):
        ?>
        <?php endwhile; ?>
		<h3 class="card-title">Students of <?php echo isset($class_name) ? $class_name : '' ?></h3>
		<div class="card-tools">
		<?php if($_settings->userdata('type') == 1 || $_settings->userdata('type') == 4): ?>
			<a href="javascript:void(0)" id="create_new" class="btn btn-flat btn-sm btn-primary"><span class="fas fa-plus"></span>  Add Student</a>
			<?php endif; ?>
		</div>
    </div>
	<div class="card-body">
		<div class="container-fluid">
        <div class="container-fluid">
			<table class="table table-bordered table-hover table-striped">
				<colgroup>
					<col width="5%">
					<col width="15%">
					<col width="100%">
					<col width="10%">
				</colgroup>
				<thead>
					<tr class="bg-gradient-dark text-light">
						<th>#</th>
						<th>Student Number</th>
						<th>Name</th>
						<th>Action</th>
					</tr>
				</thead>
				<tbody>
					<?php 
						$i = 1;
						$qry = $conn->query("SELECT *,CONCAT(lastname,', ',firstname) as student_name,secl.course_id as search_id, sl.id as delete_id from `student_list` sl inner join section_list secl on sl.section_id = secl.id where sl.section_id = '{$validId}'");
						while($row = $qry->fetch_assoc()):
					?>
						<tr>
							<td class="text-center"><?php echo $i++; ?></td>
							<td class=""><p class="m-0 truncate-1"><?php echo $row['student_id'] ?></p></td>
							<td class=""><p class="m-0"><?php echo $row['student_name'] ?></p></td> <!--default: truncate-1 -->
							<td align="center">
							<button type="button" class="btn btn-flat btn-default btn-sm dropdown-toggle dropdown-icon" data-toggle="dropdown">
				                  		Action
				                    <span class="sr-only">Toggle Dropdown</span>
				                  </button>
				                  <div class="dropdown-menu" role="menu">
				                    <a class="dropdown-item delete_student_classroom" href="javascript:void(0)" data-id="<?php echo $row['delete_id'] ?>"><span class="fa fa-trash text-danger"></span> Delete</a>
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
			uni_modal("Add Student in <b><?= isset($class_name) ? $class_name : "" ?></b>","classroom/manage_classroom.php?id=<?= isset($validId) ? $validId : "" ?>",'mid-large')
		})
        
		$('.delete_student_classroom').click(function(){
			_conf("Are you sure to remove this student?","delete_student_classroom",[$(this).attr('data-id')])
		})
            
		$('.table td, .table th').addClass('py-1 px-2 align-middle')
		$('.table').dataTable({
            columnDefs: [
                { orderable: false, targets: 3 }
            ],
        });/*
		$('.table1').dataTable({
            columnDefs: [
                { orderable: false, targets: 2 }
            ],
        });*/
	})
	
	function delete_student_classroom($id){
		start_loader();
		$.ajax({
			url:_base_url_+"classes/Master.php?f=delete_student_classroom",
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