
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
$urlId = htmlspecialchars($_GET['id']);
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
    <div class="text-right">
        <button class="btn btn-dark btn-sm btn-flat" type="button" data-dismiss="modal"><i class="fa fa-close"></i> Close</button>
    </div>
</div>
