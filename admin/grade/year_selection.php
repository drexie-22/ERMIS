<?php
if(isset($_GET['courseId'])){
    $courseId = (int)$_GET['courseId']; // Cast to integer for safety
    $qry = $conn->query("SELECT id,`name` FROM course_list WHERE course_list.id = '{$courseId}'");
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
	.uppercase{
		text-transform: uppercase;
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
		<h3 class="card-title uppercase"><?= isset($name) ? $name : "" ?></h3>
	</div>
	<div class="card-body">
		<div class="container-fluid">
        <div class="container-fluid">
			<table class="table table-bordered table-hover table-striped">
				<colgroup>
					<col width="80%">
					<col width="30%">
				</colgroup>
				<thead>
					<tr class="bg-gradient-dark text-light">
						<th>Academic Year</th>
						<th>Action</th>
					</tr>
				</thead>
				<tbody>
                    
					<?php 
						$qry = $conn->query("SELECT DISTINCT sh.academic_year AS 'now_year',sh.academic_year + 1 as 'next_year', REPLACE(REPLACE(REPLACE(sh.academic_year, ' ', ''), '\n', ''), '\r', '') AS no_spaces_value
											FROM subjects_history sh
											INNER JOIN subject_list sl ON sh.subject_code = sl.id
											INNER JOIN course_list cl ON sl.course_id = cl.id
											WHERE cl.id = '{$courseId}'");
                        while($row = $qry->fetch_assoc()):
					?>
						<tr>
							<td class=""><p class="m-0">Academic Year <?php echo $row['now_year']; ?></p></td> <!--default: truncate-1 , - <?php echo ($row['next_year']); ?>-->
							<td align="center">
                                <a href="./?page=grade/student_selection&trueyearId=<?php echo $row['now_year']; ?>&addedyearId=<?php echo $row['next_year']; ?>&courseId=<?= $courseId ?>" class="btn btn-flat btn-default btn-sm border"><i class="fa fa-eye"></i> View</a>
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
        });
		$('.table1').dataTable({
            columnDefs: [
                { orderable: false, targets: 1 }
            ],
        });
	})
    
</script>