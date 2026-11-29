<?php
require_once('./../../config.php');
if(isset($_GET['id'])){
    $qry = $conn->query("SELECT * FROM `student_subject_history`ssh where id = '{$_GET['id']}'");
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
                <dd class='pl-4 fs-4 fw-bold'><?= isset($subject_code) ? $subject_code : 'N/A' ?></dd>
                
                <dt class="text-muted">Descriptive Title</dt>
                <dd class='pl-4 fs-4 fw-bold'><small><?= isset($descriptive_title) ? $descriptive_title : 'N/A' ?></small></dd>

                <dt class="text-muted">Final Grade</dt>
                <dd class='pl-4 fs-4 fw-bold'><?= isset($final_grades) ? $final_grades : 'N/A' ?></dd>

                <dt class="text-muted">Units</dt>
                <dd class='pl-4 fs-4 fw-bold'><?= isset($units) ? $units : 'N/A' ?></dd>
                
            </dl>
    </div>
    <div class="text-right">
        <button class="btn btn-dark btn-sm btn-flat" type="button" data-dismiss="modal"><i class="fa fa-close"></i> Close</button>
    </div>
</div>
