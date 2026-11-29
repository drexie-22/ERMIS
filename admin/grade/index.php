<?php
$userId = $_settings->userdata('id');
if((int)$_settings->userdata('type')!==4){http_response_code(403);echo 'Access denied.';return;}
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
        <!--
        <input type="" name="id" value="<?php echo isset($id) ? $id : '' ?>">
-->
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

<div class="card card-outline card-primary rounded-0 shadow">
	<div class="card-header">
		<h3 class="card-title">Subjects handled</h3>
        <!--<?= isset($userId) ? $userId : "" ?> <?= isset($userLastName) ? $userLastName : "" ?>-->
	</div>
	<div class="card-body">
		<div class="container-fluid">
        <div class="container-fluid">
			<table class="table table-bordered table-hover table-striped">
				<colgroup>
					<col width="5%">
					<col width="90%">
					<col width="5%">
				</colgroup>
				<thead>
					<tr class="bg-gradient-dark text-light">
						<th>#</th>
						<th>Subject</th>
						<th>Action</th>
					</tr>
				</thead>
				<tbody>
					<?php 
						$i = 1;
						$qry = $conn->query("SELECT MIN(fs.id) pass_id,CONCAT(s.code,' - ',s.title) class_name FROM faculty_subject fs JOIN subject_list s ON s.id=fs.subject_id WHERE fs.faculty_id='".(int)$userId."' GROUP BY s.id,s.code,s.title ORDER BY s.code");
                        while($row = $qry->fetch_assoc()):
					?>
						<tr>
							<td class="text-center"><?php echo $i++; ?></td>
							<td class=""><p class="m-0"><?php echo $row['class_name'] ?></p></td> <!--default: truncate-1 -->
							<td align="center">
                                  <a class="btn btn-flat btn-default btn-sm border" href="?page=grade/manage_grade&id=<?php echo $row['pass_id'] ?>"><span class="fa fa-eye text-dark"></span> View</a>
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
        /*
        $('#create_new').click(function(){
			uni_modal("Add Subject","faculty/manage_subject.php")
		})
        /*
		$('.delete_faculty_subject').click(function(){
			_conf("Are you sure to delete this Subject permanently?","delete_faculty_subject",[$(this).attr('data-id')])
		})
            */
		$('.table td, .table th').addClass('py-1 px-2 align-middle')
		$('.table').dataTable({
            columnDefs: [
                { orderable: false, targets: 2 }
            ],
        });
		$('.table1').dataTable({
            columnDefs: [
                { orderable: false, targets: 2 }
            ],
        });
	})
	/*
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
    */
</script>