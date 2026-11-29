<!--
<?php
require_once('./../../config.php');
if(isset($_GET['id'])){
    $qry = $conn->query("SELECT * FROM `subject_list` inner join course_list on subject_list.course_id = course_list.id where subject_list.id = '{$_GET['id']}'");
    if($qry->num_rows > 0){
        $res = $qry->fetch_array();
        foreach($res as $k => $v){
            if(!is_numeric($k))
            $$k = $v;
        }
    }
}
?>
-->
<?php
require_once('./../../config.php');

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = (int)$_GET['id']; // Cast to integer for safety

//    echo "Requested Subject ID: " . htmlspecialchars($id) . "<br>";

    // Use prepared statements to prevent SQL injection
    $stmt = $conn->prepare("SELECT * FROM `subject_list` INNER JOIN course_list ON subject_list.course_id = course_list.id WHERE subject_list.id = ?");
    $stmt->bind_param("i", $id); // 'i' indicates the parameter is an integer

    if ($stmt->execute()) {
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $res = $result->fetch_assoc(); // Fetch as associative array
            // Use $res directly or handle it as needed
        } else {
            // Handle case where no results are found
            echo "No subject found with that ID.";
        }
    } else {
        // Handle query execution error
        echo "Error executing query: " . $stmt->error;
    }

    $stmt->close(); // Close the statement
} else {
    // Handle invalid or missing ID
    echo "Invalid subject ID.";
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
                <dt class="text-muted">Units</dt>
                <dd class='pl-4 fs-4 fw-bold'><small><?= isset($unit) ? $unit : 'N/A' ?></small></dd>
                <dt class="text-muted">Pre-Requisite</dt>
                <dd class='pl-4 fs-4 fw-bold'><small><?= isset($prerequisite) ? $prerequisite : 'N/A' ?></small></dd>
                <dt class="text-muted">Course</dt>
                <dd class='pl-4 fs-4 fw-bold'><small><?= isset($name) ? $name : 'N/A' ?></small></dd>
                <dt class="text-muted">Year</dt>
                <dd class='pl-4 fs-4 fw-bold'><small><?= isset($year_level) ? $year_level : 'N/A' ?></small></dd>
                <dt class="text-muted">Semester</dt>
                <dd class='pl-4 fs-4 fw-bold'><small><?= isset($semester) ? $semester : 'N/A' ?></small></dd>
                <dt class="text-muted">Status</dt>
                <dd class='pl-4 fs-4 fw-bold'>
                    <?php 
                        if(isset($status)){
                            switch($status){
                                case 0:
                                    echo '<span class="rounded-pill badge badge-danger bg-gradient-danger px-3">Inactive</span>';
                                    break;
                                case 1:
                                    echo '<span class="rounded-pill badge badge-success bg-gradient-primatealry px-3">Active</span>';
                                    break;
                            }
                        }
                    
                    ?>
                </dd>
            </dl>
    </div>
    <div class="text-right">
        <button class="btn btn-dark btn-sm btn-flat" type="button" data-dismiss="modal"><i class="fa fa-close"></i> Close</button>
    </div>
</div>
