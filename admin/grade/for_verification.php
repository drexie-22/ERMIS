<?php
$userId = $_settings->userdata('id');
if($_settings->userdata('type') != 1){
    echo '<div class="container-fluid"><div class="alert alert-danger">Access denied.</div></div>';
    return;
}

$strictFinalGradeDisplay = static function(array $row): string {
    foreach(array('prelim_grade', 'midterm_grade', 'initial_grade') as $field){
        $value = $row[$field] ?? null;
        if($value === null || trim((string)$value) === '' || !is_numeric($value) || !(((float)$value >= 50 && (float)$value <= 100) || ((float)$value >= 1 && (float)$value <= 5))) return '';
    }
    return number_format(((float)$row['prelim_grade'] + (float)$row['midterm_grade'] + (float)$row['initial_grade']) / 3, 2, '.', '');
};

$verified_count = $conn->query("SELECT COALESCE(SUM((prelim_verification_status = 'submitted') + (midterm_verification_status = 'submitted') + (finals_verification_status = 'submitted')), 0) as cnt FROM `subjects_history`")->fetch_assoc()['cnt'] ?? 0;

$qry = $conn->query("SELECT DISTINCT sh.id as read_id, sh.prelim_grade, sh.midterm_grade, sh.initial_grade, sh.final_grade_1, sh.remarks, sh.verification_status, sh.subject_code, sh.student_id,
                            sl.code, sl.title,
                            CONCAT(st.lastname,', ',st.firstname) as student_fname,
                            CONCAT(f.firstname,' ',f.lastname) as faculty_name,
                            f.id as faculty_id,
							CONCAT(cl.description,' ',COALESCE(yl.alt,sh.year_level)) as class_name,
							sh.academic_year, sh.semester, periods.period_key, periods.period_label
                        FROM subjects_history sh
                        JOIN student_list st ON sh.student_id = st.id
                        JOIN subject_list sl ON sh.subject_code = sl.id
						JOIN subject_for_report sfr ON sfr.student_id = sh.student_id AND sfr.subject_code = sh.subject_code AND sfr.academic_year = sh.academic_year AND sfr.semester = sh.semester
						JOIN course_list cl ON sl.course_id=cl.id
 LEFT JOIN year_level yl ON yl.year=sh.year_level
						CROSS JOIN (
							SELECT 'prelim' AS period_key, 'Prelim' AS period_label
							UNION ALL SELECT 'midterm', 'Midterm'
							UNION ALL SELECT 'final', 'Finals'
						) periods
						JOIN users f ON f.id = CASE periods.period_key
							WHEN 'prelim' THEN sh.prelim_submitted_by
							WHEN 'midterm' THEN sh.midterm_submitted_by
							ELSE sh.finals_submitted_by
						END
						WHERE CASE periods.period_key
							WHEN 'prelim' THEN sh.prelim_verification_status
							WHEN 'midterm' THEN sh.midterm_verification_status
							ELSE sh.finals_verification_status
						END = 'submitted'
						ORDER BY class_name, sl.code, sh.academic_year, sh.semester, periods.period_key, student_fname");

$groups = array();
while($row = $qry->fetch_assoc()){
	$class_key = $row['class_name'];
	$subj_key = implode('|', array($row['subject_code'], $row['academic_year'], $row['semester'], $row['period_key'],$row['faculty_id']));
    if(!isset($groups[$class_key])) $groups[$class_key] = array();
    if(!isset($groups[$class_key][$subj_key])){
        $groups[$class_key][$subj_key] = array(
            'subject' => $row['code'].' - '.$row['title'],
            'faculty' => $row['faculty_name'],
            'faculty_id' => $row['faculty_id'],
			'academic_year' => $row['academic_year'],
			'semester' => $row['semester'],
			'period_key' => $row['period_key'],
			'period_label' => $row['period_label'],
            'students' => array()
        );
    }
    $groups[$class_key][$subj_key]['students'][] = $row;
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
<div class="card card-outline card-primary rounded-0 shadow">
<div class="card-header d-flex justify-content-between align-items-center">
    <h3 class="card-title">Grades For Verification <span class="badge badge-info ml-2"><?php echo $verified_count ?> pending</span></h3>
    <div>
        <button type="button" class="btn btn-flat btn-primary btn-sm border mr-2" id="approve_all_global"><i class="fa fa-check-double"></i> Approve All Submitted</button>
    </div>
</div>
    <div class="card-body">
        <div class="container-fluid">
            <?php if(empty($groups)): ?>
                <div class="alert alert-success">No grades are currently awaiting verification.</div>
            <?php else: ?>
            <?php foreach($groups as $class_name => $subjects): ?>
                <h4 class="text-uppercase mt-3"><?php echo $class_name ?></h4>
                <?php foreach($subjects as $subject_code => $data): ?>
                    <div class="card card-outline card-info rounded-0 shadow-sm">
                        <div class="card-header d-flex justify-content-between align-items-center py-2">
							<h5 class="m-0"><b><?php echo htmlspecialchars($data['subject']) ?></b> <span class="badge badge-info"><?php echo htmlspecialchars($data['period_label']) ?></span> <small><?php echo htmlspecialchars($data['semester'].' / '.$data['academic_year']) ?></small></h5>
                            <span class="text-muted small">Submitted by: <?php echo $data['faculty'] ?></span>
							<button type="button" class="btn btn-flat btn-success btn-sm border approve_subject" data-subject="<?php echo (int)$data['students'][0]['subject_code'] ?>" data-faculty="<?php echo (int)$data['faculty_id'] ?>" data-ay="<?php echo htmlspecialchars($data['academic_year']) ?>" data-semester="<?php echo htmlspecialchars($data['semester']) ?>" data-period="<?php echo htmlspecialchars($data['period_key']) ?>"><i class="fa fa-check"></i> Approve All</button>
                        </div>
                        <div class="card-body py-2">
                            <table class="table table-bordered table-hover table-striped mb-0">
                                <colgroup>
                                    <col width="20%">
                                    <col width="60%">
                                    <col width="5%">
                                    <col width="5%">
                                    <col width="5%">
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
                                        <th>Final Grade</th>
                                        <th>Remarks</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($data['students'] as $studentrow): ?>
                                    <tr>
                                        <td class=""><p class="m-0"><?php echo $studentrow['student_id'] ?></p></td>
                                        <td class=""><p class="m-0"><?php echo $studentrow['student_fname'] ?></p></td>
                                        <td class=""><p class="m-0"><?php echo $studentrow['prelim_grade'] ?></p></td>
                                        <td class=""><p class="m-0"><?php echo $studentrow['midterm_grade'] ?></p></td>
                                        <td class=""><p class="m-0"><?php echo $studentrow['initial_grade'] ?></p></td>
										<td class=""><p class="m-0"><?php echo $strictFinalGradeDisplay($studentrow) ?></p></td>
                                        <td class=""><p class="m-0"><?php echo $studentrow['remarks'] ?></p></td>
                                        <td class="text-center">
											<?php require_once('status_view.php'); echo getPeriodVerificationBadge('submitted'); ?>
                                        </td>
                                        <td align="center">
											<button type="button" class="btn btn-default border btn-sm btn-flat approve_grade" data-id="<?php echo $studentrow['read_id'] ?>" data-period="<?php echo htmlspecialchars($studentrow['period_key']) ?>"><span class="fa fa-check text-success"></span> Approve <?php echo htmlspecialchars($studentrow['period_label']) ?></button>
                    <button type="button" class="btn btn-sm bg-custom-darkcyan text-white btn-flat disapprove_grade" data-id="<?php echo $studentrow['read_id'] ?>" data-period="<?php echo htmlspecialchars($studentrow['period_key']) ?>" data-remarks="<?php echo htmlspecialchars($studentrow['remarks'] ?? '') ?>"><i class="fa fa-undo text-warning"></i> Disapprove</button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
</div>

<script>
    $(document).ready(function(){
        $('.table td, .table th').addClass('py-1 px-2 align-middle')
        $('.approve_grade').click(function(){
            var _this = $(this);
            var grade_id = _this.attr('data-id');
			var period = _this.attr('data-period');
			_conf("Are you sure to approve this grading-period grade?","approve_grade",[grade_id, period])
        })
        $('.approve_subject').click(function(){
            var _this = $(this);
            var subject_code = _this.attr('data-subject');
            var faculty_id = _this.attr('data-faculty');
			var academic_year = _this.attr('data-ay');
			var semester = _this.attr('data-semester');
			var period = _this.attr('data-period');
			_conf("Are you sure to approve all submitted grades for this subject and period?","approve_subject",[subject_code, faculty_id, academic_year, semester, period])
        })
        $('#approve_all_global').click(function(){
            approve_all_global();
        })
    })
	
        start_loader();
        $.ajax({
            url:_base_url_+"classes/Master.php?f=approve_grade",
            method:"POST",
			data:{id: $id, period: $period},
            dataType:"json",
            error:err=>{
                console.log(err)
                alert_toast("An error occured.",'error');
                end_loader();
            },
            success:function(resp){
                if(typeof resp== 'object' && resp.status == 'success'){
                    location.reload();
                }else if(!!resp.msg){
                    alert_toast(resp.msg,'error');
                    end_loader();
                }else{
                    alert_toast("An error occured.",'error');
                    end_loader();
                }
            }
        })
    }
	function approve_subject($subject_code, $faculty_id, $academic_year, $semester, $period){
        start_loader();
        $.ajax({
            url:_base_url_+"classes/Master.php?f=approve_subject",
            method:"POST",
			data:{subject_code: $subject_code, faculty_id: $faculty_id, academic_year: $academic_year, semester: $semester, period: $period},
            dataType:"json",
            error:err=>{
                console.log(err)
                alert_toast("An error occured.",'error');
                end_loader();
            },
            success:function(resp){
                if(typeof resp== 'object' && resp.status == 'success'){
                    location.reload();
                }else if(!!resp.msg){
                    alert_toast(resp.msg,'error');
                    end_loader();
                }else{
                    alert_toast("An error occured.",'error');
                    end_loader();
                }
            }
        })
    }
    function approve_all_global(){
		_conf("Are you sure to approve ALL submitted grading-period grades?","approve_all_grades",[])
    }
    function approve_all_grades(){
        start_loader();
        $.ajax({
            url:_base_url_+"classes/Master.php?f=approve_all_grades",
            method:"POST",
            dataType:"json",
            error:err=>{
                console.log(err)
                alert_toast("An error occured.",'error');
                end_loader();
            },
            success:function(resp){
                if(typeof resp== 'object' && resp.status == 'success'){
                    location.reload();
                }else if(!!resp.msg){
                    alert_toast(resp.msg,'error');
                    end_loader();
                }else{
                    alert_toast("An error occured.",'error');
                    end_loader();
                }
            }
        })
    }
</script>
