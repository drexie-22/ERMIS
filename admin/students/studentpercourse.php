
<?php
require_once __DIR__.'/../report/report_data.php';
if (!isset($_GET['courseId']) || !is_string($_GET['courseId']) || !ctype_digit($_GET['courseId']) || (int)$_GET['courseId'] < 1) {
    echo '<div class="alert alert-danger">Select a valid course.</div>';
    return;
}
if(isset($_GET['courseId'])){
    $courseId = (int)$_GET['courseId']; // Cast to integer for safety
    // Now you can use the $id variable in your code
    // For example, to query the database using the id
    $qry = $conn->query("SELECT `name` from course_list  where id = '{$courseId}'");
    if($qry->num_rows > 0){
        $res = $qry->fetch_array();
        foreach($res as $k => $v){
            if(!is_numeric($k))
            $$k = $v;
        }
    } else {
        echo '<div class="alert alert-danger">Course not found.</div>';
        return;
    }
}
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
		<div class="card-title">List of Batch in <?php echo $name;?></h3></div>
		<div class="card-tools">
		<?php if($_settings->userdata('type') == 1 || $_settings->userdata('type') == 2): ?>
			<a href="./?page=students/manage_student" class="btn btn-flat btn-sm btn-primary"><span class="fas fa-plus"></span>  Add New Student</a>
		<?php endif; ?>
		</div>
	</div>
	<div class="card-body">
		<div class="container-fluid">
        <div class="container-fluid">
			<table class="table table-bordered table-hover table-striped text-center">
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
						<th>BATCH</th>
						<th>Action</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach (rmis_report_batch_years($conn,3,$courseId,$name) as $academicYear): $row=["academic_year"=>$academicYear]; ?>
					
						<tr>
							<td class=""><p class="m-0 truncate-1"><?php echo "Academic Year ". $row['academic_year'];?></p></td>
							<td align="center">
								 <a href=".?page=students/studentperyear&courseId=<?php echo $courseId ?>&yearId=<?php echo $row['academic_year'] ?>" class="btn btn-flat btn-default btn-sm border"><i class="fa fa-eye"></i> View</a>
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
