
<?php
if (isset($_settings) && (int)$_settings->userdata('type') === 3) {
    http_response_code(403);
    echo '<div class="alert alert-danger">Access denied.</div>';
    return;
}
if(isset($_GET['id'])){
    $id = (int)$_GET['id']; // Cast to integer for safety
    $qry = $conn->query("SELECT *, faculty_subject.faculty_id as search_id, CONCAT(firstname,' ',lastname) as faculty_name FROM faculty_subject INNER JOIN users ON users.id = faculty_subject.faculty_id WHERE faculty_subject.faculty_id = '{$_GET['id']}'");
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
	img#cimg{
		height: 17vh;
		width: 25vw;
		object-fit: scale-down;
	}
</style>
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





<style>
    .img-thumb-path{
        width:100px;
        height:80px;
        object-fit:scale-down;
        object-position:center center;
    }
</style>


<?php if($_settings->userdata('type') == 4):?>

<div class="card card-outline card-primary rounded-0 shadow">
	<div class="card-header">
		<h3 class="card-title">Subjects of 
        <?= isset($userFirstName) ? $userFirstName : "" ?> <?= isset($userLastName) ? $userLastName : "" ?></h3>
		<div class="card-tools">
			<a href="javascript:void(0)" id="create_new" class="btn btn-flat btn-sm btn-primary"><span class="fas fa-plus"></span>  Add Subject</a>
		</div>
	</div>
	<div class="card-body">
		<div class="container-fluid">
        <div class="container-fluid">
			<table class="table table-bordered table-hover table-striped">
				<colgroup>
					<col width="5%">
					<col width="70%">
					<col width="50%">
					<col width="10%">
				</colgroup>
				<thead>
					<tr class="bg-gradient-dark text-light">
						<th>#</th>
						<th>Subject</th>
						<th>Section</th>
						<th>Action</th>
					</tr>
				</thead>
				<tbody>
					<?php 
						$i = 1;
						$qry = $conn->query("SELECT *,CONCAT(subject_list.code,' - ',subject_list.title) as subject_fname,CONCAT(course_list.description,' ',year_level.alt,IF(section_list.section_name IS NOT NULL AND section_list.section_name != '', CONCAT(' - ', section_list.section_name), '')) as class_name,faculty_subject.id as delete_id
											FROM faculty_subject
											INNER JOIN users ON users.id = faculty_subject.faculty_id
											INNER JOIN subject_list ON subject_list.id = faculty_subject.subject_id
											inner join section_list on faculty_subject.section_id = section_list.id
											INNER JOIN course_list on section_list.course_id = course_list.id
											inner join year_level on section_list.year_id = year_level.id
											WHERE faculty_subject.faculty_id = '{$userId}'");
						while($row = $qry->fetch_assoc()):
					?>
						<tr>
							<td class="text-center"><?php echo $i++; ?></td>
							<td class=""><p class="m-0"><?php echo $row['subject_fname'] ?></p></td> <!--default: truncate-1 -->
							<td class=""><p class="m-0"><?php echo $row['class_name'] ?></p></td>
							<td align="center">
							<button type="button" class="btn btn-flat btn-default btn-sm dropdown-toggle dropdown-icon" data-toggle="dropdown">
				                  		Action
				                    <span class="sr-only">Toggle Dropdown</span>
				                  </button>
				                  <div class="dropdown-menu" role="menu">
				                    <a class="dropdown-item" href="./?page=faculty/manage_students&amp;id=<?= (int)$row['delete_id'] ?>">Manage Students</a>
<a class="dropdown-item delete_faculty_subject" href="javascript:void(0)" data-id="<?php echo $row['delete_id'] ?>"><span class="fa fa-trash text-danger"></span> Delete</a>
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


<?php endif; ?>

<?php if($_settings->userdata('type') != 4):?>


<div class="card card-outline card-primary rounded-0 shadow">
	<div class="card-header">
		<h3 class="card-title">Faculties</h3>
	</div>
	<div class="card-body">
		<div class="container-fluid">
        <div class="container-fluid">
			<table class="table1 table-bordered table-hover table-striped">
				<colgroup>
					<col width="5%">
					<col width="100%">
					<col width="40%">
				</colgroup>
				<thead>
					<tr class="bg-gradient-dark text-light">
						<th class="text-center">#</th>
						<th>Faculty</th>
						<th>Action</th>
					</tr>
				</thead>
				<tbody>
					<?php 
						$i = 1;
						$qry = $conn->query("SELECT *,CONCAT(lastname, ', ', firstname, ' ', middlename) as faculty_name FROM users where `type` = 4");
						while($row = $qry->fetch_assoc()):
					?>
						<tr>
							<td class="text-center"><?php echo $i++; ?></td>
							<td class=""><p class="m-0"><?php echo $row['faculty_name'] ?></p></td>
							<td align="center">
								  <a href="?page=faculty/view_faculty&id=<?php echo $row['id'] ?>" class="btn btn-flat btn-default btn-sm border"><span class="fa fa-eye text-dark"></span> View</a>
								  
							</td>
						</tr>
					<?php endwhile; ?>
				</tbody>
			</table>
		</div>
		</div>
	</div>
</div>

<?php endif; ?>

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
                { orderable: false, targets: 3 }
            ],
        });
		$('.table1').dataTable({
            columnDefs: [
                { orderable: false, targets: 2 }
            ],
        });
	})
	
	function delete_faculty_subject($id){
		start_loader();
		$.ajax({
			url:_base_url_+"classes/Master.php?f=delete_faculty_subject",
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
