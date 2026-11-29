<?php
require_once('./../../config.php');
if(isset($_GET['id'])){
    $qry = $conn->query("SELECT * from credited_units cu left join subject_list sbl on cu.subject_id = sbl.id left join subjects_history sh on cu.student_id = sh.student_id and cu.subject_id = sh.subject_code where cu.id = '{$_GET['id']}'");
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
                <dt class="text-muted">Subject Code</dt>
                <dd class='pl-4 fs-4 fw-bold'><?= isset($code) ? $code : 'N/A' ?></dd>
                
                <dt class="text-muted">Descriptive Title</dt>
                <dd class='pl-4 fs-4 fw-bold'><small><?= isset($title) ? $title : 'N/A' ?></small></dd>

                <dt class="text-muted">Final Grade</dt>
                <dd class='pl-4 fs-4 fw-bold'><?= isset($final_grade_1) ? $final_grade_1 : 'N/A' ?></dd>

                <dt class="text-muted">Units</dt>
                <dd class='pl-4 fs-4 fw-bold'><?= isset($unit) ? $unit : 'N/A' ?></dd>
                
            </dl>
    </div>
    <div class="text-right">
        <button class="btn btn-dark btn-sm btn-flat" type="button" data-dismiss="modal"><i class="fa fa-close"></i> Close</button>
    </div>
</div>
