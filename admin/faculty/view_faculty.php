<?php if ((int)$_settings->userdata('type')===4 && (int)($_GET['id']??0)!==(int)$_settings->userdata('id')) { http_response_code(403); echo 'Access denied.'; return; } ?>

<?php
// Get the URL of the previous page
$previous_page = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : './?page=faculty/view_faculty.php';
?>



<?php
//require_once(__DIR__ . '/../../config.php');
if(isset($_GET['id'])){
    $id = (int)$_GET['id']; // Cast to integer for safety
	$realId = $id;
    //$qry = $conn->query("SELECT s.*, c.name as course from `subject_list` s inner join course_list c on s.course_id = c.id where s.id = '{$_GET['id']}'");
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

<?php 
// Retrieve the user ID
$userId = $_settings->userdata('id');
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
        <input type="hidden" name="id" value="<?php echo isset($realId) ? $realId : '' ?>">
        <input type="hidden" name="faculty_id" id="faculty_id" value="<?= isset($realId) ? $realId : "" ?>">
<div class="card card-outline card-primary rounded-0 shadow">
	<div class="card-header">
        <?php 
            $qry = $conn->query("SELECT *,CONCAT(firstname, ' ', middlename, ' ', lastname) as faculty_name FROM users where id = '{$realId}'");
            while($row = $qry->fetch_assoc()):
        ?>
		<h3 class="card-title">Subjects of 
		<?php echo $row['faculty_name'] ?></h3>
        <?php endwhile; ?>
		<div class="card-tools">
			<a href="javascript:void(0)" id="create_new" class="btn btn-flat btn-sm btn-primary"><span class="fas fa-plus"></span>  Add Subject</a>
			<a href="javascript:history.back()" class="btn btn-default border btn-sm btn-flat"><i class="fa fa-angle-left"></i> Back to List</a>
		</div>
    </div>
	<div class="card-body">
		<div class="container-fluid">
        <div class="container-fluid">
			<table class="table table-bordered table-hover table-striped">
				<colgroup>
					<col width="5%">
					<col width="60%">
					<col width="60%">
					<col width="5%">
				</colgroup>
				<thead>
					<tr class="bg-gradient-dark text-light">
						<th>#</th>
						<th>Subject</th>
                        <th>Class</th>
						<th>Action</th>
					</tr>
				</thead>
				<tbody>
					<?php 
						$i = 1;
						$qry = $conn->query("SELECT *,CONCAT(subject_list.code,' - ',subject_list.title) as subject_fname,CONCAT(course_list.description,' ',year_level.alt,IF(section_list.section_name IS NOT NULL AND section_list.section_name != '', CONCAT(' - ', section_list.section_name), '')) as class_name, faculty_subject.id as delete_id
											from faculty_subject
											left join subject_list on faculty_subject.subject_id = subject_list.id
											left join section_list on faculty_subject.section_id = section_list.id
											left join course_list on section_list.course_id = course_list.id
											left join year_level on section_list.year_id = year_level.id
											where faculty_subject.faculty_id = '{$id}'");// othrs 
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


<script>
    
	$(document).ready(function(){
        $('#create_new').click(function(){
			uni_modal("Add Subject for <b><?= isset($faculty_name) ? $faculty_name : "" ?></b>","faculty/manage_subject.php?id=<?= isset($realId) ? $realId : "" ?>",'mid-large')
		})
		$('.delete_faculty_subject').click(function(){
			_conf("Are you sure to delete this Subject permanently?","delete_faculty_subject",[$(this).attr('data-id')])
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
