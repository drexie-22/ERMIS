<?php echo '<div class="alert alert-info">Student grouping uses Course and Year Level. <a href="./?page=students">Open Student Lists</a></div>'; return; ?>

<?php
require_once('./../../config.php');
if(isset($_GET['id'])){

    $id = (int)$_GET['id']; // Cast to integer for safety
    $qry = $conn->query("SELECT *,cl.name as course_name from `section_list` sl inner join course_list cl on sl.course_id = cl.id inner join year_level yl on sl.year_id = yl.id where sl.id = '{$id}'");
    if($qry->num_rows > 0){
        $res = $qry->fetch_array();
        foreach($res as $k => $v){
            if(!is_numeric($k))
            $$k = $v;
        }
    }
}
$urlId = (int)($_GET['id'] ?? 0);
$active_qry = $conn->query("SELECT school_year, semester FROM `acad_info` ORDER BY id DESC LIMIT 1");
$active_period = $active_qry ? $active_qry->fetch_assoc() : array('school_year' => '', 'semester' => '');
//echo $urlId;
?>
<!--
    $qry = $conn->query("SELECT *,CONCAT(`description`,' ',alt,' - ',section_name) as class_name from `section_list` sl inner join course_list cl on sl.course_id = cl.id inner join year_level yl on sl.year_id = yl.id order by cl.description asc ");
    
-->

<style>
    #uni_modal .modal-footer{
        display:none;
    }
</style>


<div class="container-fluid">
    
<input type="hidden" name="id" value="<?php echo isset($urlId) ? $urlId : '' ?>">
    <div class="row">
            <dl>
                <dt class="text-muted">Course</dt>
                <dd class='pl-4 fs-4 fw-bold'><?= isset($course_name) ? $course_name : 'N/A' ?></dd>
                <dt class="text-muted">Year</dt>
                <dd class='pl-4 fs-4 fw-bold'><?= isset($year) ? $year : 'N/A' ?></dd>
                <dt class="text-muted">Section</dt>
                <dd class='pl-4 fs-4 fw-bold'><?= isset($section_name) ? $section_name : 'N/A' ?></dd>
            </dl>
    </div>
    <div class="row">
        <div class="col-md-12">
            <h6 class="text-muted"><b>Students Assigned to this Section</b></h6>
            <?php
            $ay = $conn->real_escape_string(trim((string)($active_period['school_year'] ?? '')));
            $sem = $conn->real_escape_string(trim((string)($active_period['semester'] ?? '')));
            $students_qry = $conn->query("SELECT st.student_id, CONCAT(st.firstname,' ',IFNULL(st.middlename,''),' ',st.lastname) AS fullname, st.course, st.`year`, ssa.academic_year, ssa.semester
                FROM `student_section_assignments` ssa
                INNER JOIN `student_list` st ON st.id = ssa.student_id AND st.delete_flag = 0
                WHERE ssa.section_id = '".(int)$urlId."' AND ssa.academic_year = '{$ay}' AND ssa.semester = '{$sem}'
                ORDER BY st.lastname ASC, st.firstname ASC");
            if($students_qry && $students_qry->num_rows > 0):
            ?>
            <table class="table table-bordered table-striped table-sm">
                <thead>
                    <tr class="bg-gradient-dark text-light">
                        <th width="5%">#</th>
                        <th width="25%">Student ID</th>
                        <th width="40%">Student Name</th>
                        <th width="15%">Course</th>
                        <th width="15%">Year Level</th>
                        <th width="20%">Enrollment Period</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $i = 1; while($st = $students_qry->fetch_assoc()): ?>
                    <tr>
                        <td class="text-center"><?php echo $i++; ?></td>
                        <td><?php echo $st['student_id'] ? $st['student_id'] : '<em class="text-muted">Pending</em>' ?></td>
                        <td><?php echo htmlspecialchars($st['fullname']) ?></td>
                        <td><?php echo htmlspecialchars($st['course']) ?></td>
                        <td><?php echo htmlspecialchars($st['year']) ?></td>
                        <td><?php echo htmlspecialchars($st['academic_year'].' / '.$st['semester']) ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <?php else: ?>
            <p class="text-muted"><em>No students assigned to this section yet.</em></p>
            <?php endif; ?>
        </div>
    </div>
    <div class="text-right">
        <button class="btn btn-dark btn-sm btn-flat" type="button" data-dismiss="modal"><i class="fa fa-close"></i> Close</button>
    </div>
</div>
