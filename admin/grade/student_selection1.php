
<?php
// Get the URL of the previous page
$previous_page = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : './?page=grade/student_selection.php';
?>

<?php
if(isset($_GET['courseId'],$_GET['trueyearId'])){
    $trueYear = (int)$_GET['trueyearId'];
    $nextYear = (int)$_GET['addedyearId'];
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
	.uppercase{
		text-transform: uppercase;
	}
    .img-thumb-path{
        width:100px;
        height:80px;
        object-fit:scale-down;
        object-position:center center;
    }
</style>


<div class="card card-outline card-primary rounded-0 shadow">
	<div class="card-header">
		<h3 class="card-title uppercase">Academic Year: <?= isset($trueYear) ? $trueYear : "" ?> - <?= isset($nextYear) ? $nextYear : "" ?></h3>
		<div class="card-tools">
			<a href="javascript:history.back()" class="btn btn-default border btn-sm btn-flat"><i class="fa fa-angle-left"></i> Back to List</a>
		</div>
	</div>
	<div class="card-body">
		<div class="container-fluid">
        <div class="container-fluid">
			<table class="table table-bordered table-hover table-striped">
				<colgroup>
					<col width="70%">
					<col width="50%">
				</colgroup>
				<thead>
					<tr class="bg-gradient-dark text-light">
						<th>Academic Year</th>
						<th>Action</th>
					</tr>
				</thead>
				<tbody>
                    
					<?php 
						$qry = $conn->query("SELECT *,ah.student_id as key_id,MIN(YEAR(dor)) AS 'year',MIN(YEAR(dor)) + 1 as yearAdded FROM academic_history ah INNER JOIN student_list sl ON ah.student_id = sl.id GROUP BY ah.student_id ORDER BY 'year' ASC");
                        while($row = $qry->fetch_assoc()):
					?>
						<tr>
							<td class=""><p class="m-0"><?php echo $row['year']; ?> - <?php echo ($row['yearAdded']); ?></p></td> <!--default: truncate-1 -->
							<td align="center">
                                <a href="./?page=grade/admin_grade&studentId=<?php echo $row['key_id']; ?>&courseId=<?= $courseId ?>" class="btn btn-flat btn-default btn-sm border"><i class="fa fa-eye"></i> View</a>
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