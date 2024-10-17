<?php
//require_once('../../config.php');
if(isset($_GET['id'])){
    $id = (int)$_GET['id']; // Cast to integer for safety
	$realId = $id;
    $userId = $_settings->userdata('id');

    //$qry = $conn->query("SELECT s.*, c.name as course from `subject_list` s inner join course_list c on s.course_id = c.id where s.id = '{$_GET['id']}'");
    $qry = $conn->query("SELECT *,CONCAT(course_list.description,' ',year_level.alt,' - ',section_list.section_name) as class_name,faculty_subject.subject_id as pass_id FROM faculty_subject INNER JOIN section_list on faculty_subject.section_id = section_list.id INNER JOIN course_list on section_list.course_id = course_list.id INNER join year_level on section_list.year_id = year_level.id WHERE faculty_subject.faculty_id = '{$userId}' GROUP BY faculty_subject.section_id, course_list.description, year_level.alt, section_list.section_name");//
    if($qry->num_rows > 0){
        $res = $qry->fetch_array();
        foreach($res as $k => $v){
            if(!is_numeric($k))
            $$k = $v;
        }
    }
}
/*
    echo 'Pass ID: ' . htmlspecialchars($pass_id);
    $subjectId = $pass_id;
    echo 'subject id:' .$subjectId;
*/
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
        <input type="hidden" value="<?php echo isset($realId) ? $realId : '' ?>">
        <input type="hidden" value="<?= isset($userId) ? $userId : "" ?>">
<div class="card card-outline card-primary rounded-0 shadow">
	<div class="card-header">
        <?php 
            $qry = $conn->query("SELECT *,CONCAT(course_list.description,' ',year_level.alt,' - ',section_list.section_name) as class_name,faculty_subject.subject_id as pass_id FROM faculty_subject INNER JOIN section_list on faculty_subject.section_id = section_list.id INNER JOIN course_list on section_list.course_id = course_list.id INNER join year_level on section_list.year_id = year_level.id WHERE faculty_subject.faculty_id = '{$userId}' GROUP BY faculty_subject.section_id, course_list.description, year_level.alt, section_list.section_name");// 
            while($row = $qry->fetch_assoc()):
        ?>
		<h3 class="card-title">Grades of 
		<?php echo $row['class_name'] ?></h3>
        <?php endwhile; ?>
		<div class="card-tools">
<!--			<a href="javascript:void(0)" id="create_new" class="btn btn-flat btn-sm btn-primary"><span class="fas fa-plus"></span>  Add Subject</a>-->
		</div>
    </div>
	<div class="card-body">
		<div class="container-fluid">
					<?php 
						$i = 1;
						$subjectqry = $conn->query("
                        SELECT DISTINCT subject_list.id AS pass_id, 
                                        CONCAT(subject_list.code, ' - ', subject_list.title) AS subject_fname 
                        FROM subjects_history 
                        LEFT JOIN subject_list ON subjects_history.subject_code = subject_list.code 
                        LEFT JOIN student_list ON subjects_history.student_id = student_list.id 
                        RIGHT JOIN faculty_subject ON faculty_subject.subject_id = subject_list.id 
                        WHERE student_list.section_id = '{$realId}' 
                        AND faculty_subject.faculty_id = '{$userId}'");
                    
						while($subjectrow = $subjectqry->fetch_assoc()):
					?>
		<h3 class="card-title"><b>
		<?php echo $subjectrow['subject_fname'] ?> :</b></h3><br><br>
        <?php $subjectId = $subjectrow['pass_id'] ?>
        <div class="container-fluid">
			<table class="table table-bordered table-hover table-striped">
				<colgroup>
					<col width="20%">
					<col width="80%">
					<col width="5%">
					<col width="5%">
					<col width="5%">
					<col width="5%">
				</colgroup>
				<thead>
					<tr class="bg-gradient-dark text-light">
						<th>Student Number</th>
						<th>Name</th>
                        <th>Prelim</th>
                        <th>Mid Term</th>
                        <th>Final</th>
						<th>Action</th>
					</tr>
				</thead>
				<tbody>
					<?php 
						$i = 1;
						$studentqry = $conn->query("SELECT *,subjects_history.id as read_id,CONCAT(student_list.lastname,', ',student_list.firstname) as student_fname from subjects_history left join subject_list on subjects_history.subject_code = subject_list.code left join student_list on subjects_history.student_id = student_list.id right join faculty_subject on faculty_subject.subject_id = subject_list.id where student_list.section_id = '{$realId}' AND faculty_subject.faculty_id = '{$userId}' AND subject_list.id = '{$subjectId}' order by student_fname");// othrs 
						while($studentrow = $studentqry->fetch_assoc()):
					?>
						<tr>
							<td class=""><p class="m-0"><?php echo $studentrow['student_id'] ?></td>
							<td class=""><p class="m-0"><?php echo $studentrow['student_fname'] ?></p></td> <!--default: truncate-1 -->
							<td class=""><p class="m-0"><?php echo $studentrow['prelim_grade'] ?></p></td>
							<td class=""><p class="m-0"><?php echo $studentrow['midterm_grade'] ?></td>
							<td class=""><p class="m-0"><?php echo $studentrow['initial_grade'] ?></td>
							<td align="center">
							<button type="button" class="btn btn-flat btn-default btn-sm dropdown-toggle dropdown-icon" data-toggle="dropdown">
				                  		Action
				                    <span class="sr-only">Toggle Dropdown</span>
				                  </button>
				                  <div class="dropdown-menu" role="menu">
				                    <a class="dropdown-item edit_grade" href="javascript:void(0)" data-id="<?php echo $studentrow['read_id'] ?>"><span class="fa fa-edit text-primary"></span> Edit</a>
				                  </div>
							</td>
						</tr>
					<?php endwhile; ?>
				</tbody>
			</table>
		</div>
        <hr><hr>
					<?php endwhile; ?>
		</div>
	</div>
</div>


<script>
    
	$(document).ready(function(){
        /*
        $('#create_new').click(function(){
			uni_modal("Add Subject for <b><?= isset($faculty_name) ? $faculty_name : "" ?></b>","faculty/manage_subject.php?id=<?= isset($realId) ? $realId : "" ?>",'mid-large')
		})
*/
        $('.edit_grade').click(function(){
			uni_modal("Update Grade","grade/update_grade.php?id="+$(this).attr('data-id'))
		})
/*
		$('.delete_faculty_subject').click(function(){
			_conf("Are you sure to delete this Subject permanently?","delete_faculty_subject",[$(this).attr('data-id')])
		})
            */
		$('.table td, .table th').addClass('py-1 px-2 align-middle')
		$('.table').dataTable({
            columnDefs: [
                { orderable: false, targets: 5 }
            ],
            order: [[1, 'asc']] // Set default sort to the second column (Name)
        });
        /*
		$('.table1').dataTable({
            columnDefs: [
                { orderable: false, targets: 2 }
            ],
        });
        */
	})
	/*
	function edit_grade($id){
		start_loader();
		$.ajax({
			url:_base_url_+"classes/Master.php?f=edit_grade",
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