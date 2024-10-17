<?php
require_once('./../../config.php');
if(isset($_GET['id'])){
    $qry = $conn->query("SELECT *, course_list.name as course FROM `year_level` inner join course_list on year_level.course_id = course_list.id where year_level.id = '{$_GET['id']}'");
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
    #uni_modal .modal-footer{
        display:none;
    }
</style>
<div class="container-fluid">
    <div class="row">
            <dl>
                <dt class="text-muted">Course</dt>
                <dd class='pl-4 fs-4 fw-bold'><?= isset($course) ? $course : 'N/A' ?></dd>
                <dt class="text-muted">Year</dt>
                <dd class='pl-4 fs-4 fw-bold'><?= isset($year) ? $year : 'N/A' ?></dd>
            </dl>
    </div>
    <div class="text-right">
        <button class="btn btn-dark btn-sm btn-flat" type="button" data-dismiss="modal"><i class="fa fa-close"></i> Close</button>
    </div>
</div>
