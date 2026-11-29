
<?php
// Existing Evaluation Edit workflow.  It is used by the Registrar and the
// Evaluator; the latter is limited to evaluation fields below.
if (!isset($_settings) || !in_array((int)$_settings->userdata('type'), array(1, 3), true)) {
    http_response_code(403);
    echo '<div class="alert alert-danger">You are not authorized to edit evaluation records.</div>';
    return;
}
$isEvaluatorEditor = (int)$_settings->userdata('type') === 3;
if ($isEvaluatorEditor && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['final_grades'])) {
    http_response_code(403);
    echo '<div class="alert alert-danger">Institutional grades cannot be edited by the Evaluator.</div>';
    return;
}

if (isset($_SESSION['message'])) {
    echo '<div class="alert alert-success">' . $_SESSION['message'] . '</div>';
    unset($_SESSION['message']); // Clear the message after displaying it
}
?>
<?php
//require_once(__DIR__ . '/../../config.php');

$id = $course_id = null; // Initialize variables

if(isset($_GET['id'])){
    $studentId = (int)$_GET['id'];
    $id = $studentId;
    $qry = $conn->query("SELECT *, CONCAT(lastname,', ', firstname,' ', COALESCE(middlename,'')) as fullname FROM student_list WHERE id = '{$studentId}'");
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
.bg-custom-orange {
    background-color: #ff7f50; /* Coral */
}
input{
    margin-bottom: 1mm;
}
.bordered-div {
    border: 1px solid black; /* Outer border */
    padding: 1cm;          /* Inner spacing */
    margin: 1mm;           /* Space outside the border */
    /*background-color: lightgray; /* Background color */
}

/* Style the buttons */
.scroll-btn {
    position: fixed;
    padding: 10px 20px;
    background-color: #007bff;
    color: white;
    border: none;
    border-radius: 5px;
    cursor: pointer;
    z-index: 1000;
}

#scrollToBottomBtn {
    right: 20px;
    bottom: 20px;
}

#scrollToTopBtn {
    right: 20px;
    bottom: 65px;
}

/* Make the buttons visible at the bottom of the page */
.scroll-btn:hover {
    background-color: #0056b3;
}

</style>


    <!-- Button to scroll to the top -->
    <button onclick="scrollToTop()" id="scrollToTopBtn" class="scroll-btn"><i class="fa fa-arrow-up"></i></button>

    <!-- Button to scroll to the bottom -->
    <button onclick="scrollToBottom()" id="scrollToBottomBtn" class="scroll-btn"><i class="fa fa-arrow-down"></i></button>

    <script src="<?php echo base_url ?>dist/js/script.js"></script>
<div class="content py-3">
    <div class="card card-outline card-primary shadow rounded-0">
        <div class="card-header">
            <div class="card-tools">
                <a class="btn btn-md btn-edit btn-flat border" href="./?page=evaluate/eval_student_new&id=<?= isset($id) ? $id : '' ?><?php 
                            if(isset($_GET['year'])){
                                $keyYear = $_GET['year'];
                                echo "&year=". $keyYear;
                            }elseif(isset($_GET['yearId']) && ($_GET['courseId'])){
                                $studentYear = $_GET['yearId']; // Cast to integer for safety
                                $studentCourse = $_GET['courseId']; // Cast to integer for safety
                                echo "&courseId=". $studentCourse . "&yearId=" . $studentYear;
                            }elseif(isset($_GET['year'])){
                                $acadYear = $_GET['year']; // Cast to integer for safety
                                echo "&year=". $acadYear;
                            }
                        ?>"><i class="fa fa-angle-left"></i> Cancel</a>
                <button class="btn btn-flat btn-primary btn-md" type="submit" form="eval_form">
                <i class="fas fa-arrow-circle-up"></i>  UPDATE</button>
            </div>
        </div>
        <div class="card-body">
            <div class="container-fluid">
                <!-- form attributes -->
                <form action="" method="POST" id="eval_form">
                    <div class="form-group ulo" style="margin-left: 10px;"><!--  -->
                        <div class="form-group">
                        <div class="row g-0">
                            <div class="form-group col-6">
                                <label for="fullname" class="control-label">NAME:</label>
                                <input type="text" id="fullname" value="<?= isset($fullname) ? $fullname : "" ?>" class="form-control form-control-sm rounded-0" disabled>
                            </div>
                            <div class="form-group col-6">
                                <label for="student_id" class="control-label">STUDENT NO.:</label>
                                <input type="text" id="student_id" value="<?= isset($student_id) ? $student_id : "" ?>" class="form-control form-control-sm rounded-0"disabled>
                            </div>
                            <div class="form-group col-6">
                                <label for="permanent_address" class="control-label">ADDRESS:</label>
                                <input type="text" id="permanent_address" value="<?= isset($permanent_address) ? $permanent_address : "" ?>" class="form-control form-control-sm rounded-0"disabled>
                            </div>
                            <div class="form-group col-6">
                                <label for="birthplace" class="control-label">PLACE OF BIRTH:</label>
                                <input type="text" id="birthplace" value="<?= isset($birthplace) ? $birthplace : "" ?>" class="form-control form-control-sm rounded-0"disabled>
                            </div>
                            <div class="form-group col-6">
                                <label for="dob" class="control-label">DATE OF BIRTH:</label>
                                <input type="date" name="dob" id="dob" value="<?= isset($dob) ? $dob : "" ?>" class="form-control form-control-sm rounded-0" disabled>
                            </div>
                            <div class="form-group col-6">
                                <label for="oldest" class="control-label">DATE OF ADMISSION:</label>
                                    <?php 
                                        $oldateqry = $conn->query("SELECT id,MIN(dor) as oldest FROM `academic_history` WHERE student_id = '{$studentId}'");
                                        $oldaterow = $oldateqry->fetch_assoc();
                                    ?>
                                <input type="date" name="oldest" id="oldest" value="<?= isset($oldaterow['oldest']) ? $oldaterow['oldest'] : "" ?>" class="form-control form-control-sm rounded-0" <?= $isEvaluatorEditor ? 'disabled' : '' ?>>
                                <input type="hidden" name="acad_id" value="<?= isset($oldaterow['id']) ? $oldaterow['id'] : "" ?>">
                            </div>
                            <div class="form-group col-6">
                                <input type="hidden" name="student_id" value="<?= isset($studentId) ? $studentId : "" ?>">
                                <label for="admission_cred" class="control-label">ADMISSION CREDENTIAL/S:</label>
                                <input type="text" name="admission_cred" id="admission_cred" value="<?= htmlspecialchars((string)($admission_cred ?? ''), ENT_QUOTES, 'UTF-8') ?>" class="form-control form-control-sm rounded-0">
                            </div>
                            <div class="form-group col-6">
                                <label for="nstp_number" class="control-label">NSTP NO.:</label>
                                <input type="text" name="nstp_number" id="nstp_number" value="<?= htmlspecialchars((string)($nstp_number ?? ''), ENT_QUOTES, 'UTF-8') ?>" class="form-control form-control-sm rounded-0">
                            </div>
                        </div>
                        </div>
                    </div>

                    <div class="bordered-div">
                    <?php
                        $loopNumber = 1;
                        $i = 1;
                        $previousSem = '';
                        $qry = $conn->query("SELECT *,sh.id as subject_id from `subjects_history` sh inner join subject_list sl on sh.subject_code = sl.id where sh.student_id = '{$studentId}' order by sl.year_level, sl.semester asc");
                        while($row1 = $qry->fetch_assoc()):
                        $subjectId = $row1['subject_id'];
                    ?>
                        <?php
                            $qry2 = $conn->query("SELECT *,sh.semester as semid,sh.input_semester as in_sem, sh.input_academic_year as in_ay, sl.semester AS distinct_sem
                                                  from `subjects_history` sh
                                                  inner join subject_list sl on sh.subject_code = sl.id
                                                  where sh.student_id = '{$studentId}'
                                                  and sh.id = '{$subjectId}'");
                            while($row = $qry2->fetch_assoc()):
                        ?>
                        
                        <?php
                        if ($row['distinct_sem'] != $previousSem){
                            echo "<h3 class='text-center' style='background-color: lime; border: 2px solid #000; padding: 10px;'> " . $row['distinct_sem'] . "</h3>";
                            $previousSem = $row['distinct_sem'];
                        }
                        ?>

                        <div class="form-group row">
                            <div class="form-group col-4">
                            <input type="hidden" name="subject_ids[]" value="<?php echo isset($subjectId) ? $subjectId : '' ?>">
                            <td class="px-2 py-1 align-middle text-center"><?= $row['code'] ?></td><br>
                                <td class="px-2 py-1 align-middle"style="text-decoration:underline;"><?= $row['title'] ?>:</td>
                                <!--<small><span style="border-bottom: 1px solid black; display: inline-block; width: 45%;"><?= $row['final_grade_2'] ?: '&nbsp;' ?></span></small>-->
                            </td>
                            </div>
                            <div class="form-group col-1">
                                <label for="final_grade_1<?php echo $loopNumber;?>" class="control-label">Final Grade:</label>
                                <input type="text" name="final_grades[]" id="final_grade_1<?php echo $loopNumber;?>" value="<?= $row['final_grade_1'] ?>" class="form-control form-control-sm rounded-0" <?= $isEvaluatorEditor ? 'disabled' : '' ?>>
                            </div>
                            <div class="form-group col-2">
                                <label for="" class="control-label">Re-Enrolled:</label>
                                <input type="text" name="reenroll_1[]" id="reenroll_1" value="<?= $row['reenroll_1'] ?>" class="form-control form-control-sm rounded-0">
                                <input type="text" name="reenroll_2[]" id="reenroll_2" value="<?= $row['reenroll_2'] ?>" class="form-control form-control-sm rounded-0">
<!--<input type="text" name="reenroll_3[]" id="reenroll_3" value="<?= $row['reenroll_3'] ?>" class="form-control form-control-sm rounded-0">
                                <input type="text" name="reenroll_4[]" id="reenroll_4" value="<?= $row['reenroll_4'] ?>" class="form-control form-control-sm rounded-0"> -->
                            </div>
                            <div class="form-group col-3">
                                <label for="in_sem<?php echo $loopNumber;?>" class="control-label">Semester/Academic Year:</label>

                                <!-- <input type="text" name="in_sem[]" id="in_sem<?php echo $loopNumber;?>" value="<?= $row['in_sem'] ?>" class="form-control form-control-sm rounded-0"> -->

                                <!-- <select name="in_sem[]" id="<?php echo $loopNumber;?>" class="form-control form-control-sm rounded-0" >
                                    <!-- <option value="" <?= (empty($row['in_sem'])) ? 'selected' : '' ?>>Please select a semester</option> 
                                    <option value="" <?= (isset($row['in_sem']) && $row['in_sem'] == '') ? 'selected' : '' ?>></option>
                                    <option value="First Semester" <?= (isset($row['in_sem']) && $row['in_sem'] == 'First Semester') ? 'selected' : '' ?>>First Semester</option>
                                    <option value="Second Semester" <?= (isset($row['in_sem']) && $row['in_sem'] == 'Second Semester') ? 'selected' : '' ?>>Second Semester</option>
                                    <option value="Summer" <?= (isset($row['in_sem']) && $row['in_sem'] == 'Summer') ? 'selected' : '' ?>>Summer</option>
                                </select> -->

                                <input type="text" name="in_sem[]" id="<?php echo $loopNumber;?>" value="<?= $row['in_sem'] ?>" class="form-control form-control-sm rounded-0">

                                <!-- <select name="in_sem[]" id="<?php echo $loopNumber;?>" class="form-control form-control-sm rounded-0" required>
                                    <option value="First Semester" <?= (isset($row['in_sem']) && $row['in_sem'] == 'First Semester') ? 'selected' : '' ?>>First Semester</option>
                                    <option value="Second Semester" <?= (isset($row['in_sem']) && $row['in_sem'] == 'Second Semester') ? 'selected' : '' ?>>Second Semester</option>
                                    <option value="Summer" <?= (isset($row['in_sem']) && $row['in_sem'] == 'Summer') ? 'selected' : '' ?>>Summer</option>
                                </select> -->

                                <!--<input type="text" name="semester[]" id="semester" value="<?= $row['semester'] ?>" class="form-control form-control-sm rounded-0">-->
                                <!-- <label for="in_ay<?php echo $loopNumber;?>" class="control-label">Academic Year:</label> -->
                                <input type="text" name="in_ay[]" id="in_ay<?php echo $loopNumber;?>" value="<?= $row['in_ay'] ?>" class="form-control form-control-sm rounded-0">
                            </div>
                            <div class="form-group col-2">
                                <label for="" class="control-label">Completion:</label>
                                <input type="text" name="completion_1[]" id="completion_1" value="<?= $row['completion_1'] ?>" class="form-control form-control-sm rounded-0">
                                <!-- <input type="text" name="completion_2[]" id="completion_2" value="<?= $row['completion_2'] ?>" class="form-control form-control-sm rounded-0"> -->
                            </div>
                        </div>
                        <!--<hr style="border:1px solid black;">-->
                        <?php
                        $loopNumber++;
                        endwhile;?>
                    <?php endwhile;?>
                    </table>
                </form>
            </div>
                    <div class="card-header">
                        <div class="card-tools">
                            <button class="btn btn-flat btn-primary btn-lg" type="submit" form="eval_form">
                        <i class="fas fa-arrow-circle-up"></i>  UPDATE</button>
                        </div>
                    </div>
        </div>
    </div>
</div>

<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Assume you have a database connection in $conn
    $studentId = $_POST['student_id']; // Get the student ID
    $admissionCred = $_POST['admission_cred']; // Get admission credentials
    $nstpNumber = $_POST['nstp_number'];
    $oldestAcademic = $_POST['oldest'] ?? '';
    $acadId = $_POST['acad_id'];

    // Start a transaction
    $conn->begin_transaction();

    try {
        // Both existing editors may update these student-information fields.
        $updateStudentQuery = "UPDATE student_list SET admission_cred = ?, nstp_number = ? WHERE id = ?";
        $stmt = $conn->prepare($updateStudentQuery);
        $stmt->bind_param('ssi', $admissionCred, $nstpNumber, $studentId);
        $stmt->execute();

        // Admission date retains its existing Registrar-only permission.
        if (!$isEvaluatorEditor) {
        $updateAcademicQuery = "UPDATE academic_history SET dor = ? WHERE id = ?";
        $stmt = $conn->prepare($updateAcademicQuery);
        $stmt->bind_param('si', $oldestAcademic, $acadId);
        $stmt->execute();
        }

        // Update subjects_history
        // Get the arrays from POST data
        $subjectIds = $_POST['subject_ids'] ?? array(); // No rows for a student without subject history.
        $finalGrades = $_POST['final_grades'] ?? array(); // Array of final grades
        $reenroll1 = $_POST['reenroll_1'] ?? array(); // Array of reenroll_1 values
        $reenroll2 = $_POST['reenroll_2'] ?? array(); // Array of reenroll_2 values
    
        // Add more as needed
        $reenroll3 = $_POST['reenroll_3'] ?? array();
        $reenroll4 = $_POST['reenroll_4'] ?? array();
        
        $semesterval = $_POST['in_sem'] ?? array();
        $academicYear = $_POST['in_ay'] ?? array();
        
        $completion1 = $_POST['completion_1'] ?? array();
        $completion2 = $_POST['completion_2'] ?? array();

        foreach ($subjectIds as $index => $subjectId) {
            $finalGrade = $finalGrades[$index] ?? '';
            $reenrollVal1 = $reenroll1[$index];
            $reenrollVal2 = $reenroll2[$index];
            // Add more as needed
            $reenrollVal3 = $reenroll3[$index] ?? '';
            $reenrollVal4 = $reenroll4[$index] ?? '';
            $semesterVal = $semesterval[$index];
            $academicYearVal = $academicYear[$index];
            $completionval1 = $completion1[$index];
            $completionval2 = $completion2[$index] ?? '';

            if ($isEvaluatorEditor) {
                $updateSubjectQuery = "UPDATE subjects_history SET reenroll_1 = ?, reenroll_2 = ?, input_semester = ?, input_academic_year = ?, completion_1 = ? WHERE id = ? AND student_id = ?";
                $stmt = $conn->prepare($updateSubjectQuery);
                $stmt->bind_param('sssssii', $reenrollVal1, $reenrollVal2, $semesterVal, $academicYearVal, $completionval1, $subjectId, $studentId);
            } else {
                $updateSubjectQuery = "UPDATE subjects_history SET final_grade_1 = ?, reenroll_1 = ?, reenroll_2 = ?, reenroll_3 = ?, reenroll_4 = ?, input_semester = ?, input_academic_year = ?, completion_1 = ?, completion_2 = ? WHERE id = ? AND student_id = ?";
                $stmt = $conn->prepare($updateSubjectQuery);
                $stmt->bind_param('sssssssssii', $finalGrade, $reenrollVal1, $reenrollVal2, $reenrollVal3, $reenrollVal4, $semesterVal, $academicYearVal, $completionval1, $completionval2, $subjectId, $studentId);
            }
            $stmt->execute();
        }

        // Commit the transaction
        $conn->commit();

        // Set success message and redirect
        $_settings->set_flashdata('success', 'Evaluation updated successfully.');
        // On success
        //header("Location: " . $_SERVER['PHP_SELF']);
        //exit(); // Ensure no further code is executed after the redirect
    } catch (Exception $e) {
        // An error occurred; rollback the transaction
        $conn->rollback();

        // Set error message and redirect
        $_settings->set_flashdata('error', 'Failed to update evaluation: ' . $e->getMessage());
        //exit();
    }

    // Check if there's a message to display
    if (isset($_SESSION['message'])) {
        $message = htmlspecialchars($_SESSION['message']);
        unset($_SESSION['message']); // Clear the message after storing it in a variable
    }
        
}

?>

<script>
document.addEventListener("DOMContentLoaded", function() {
    // Display the pop-up message if it exists
    /*
    <?php if (!empty($message)): ?>
        alert("<?php echo $message; ?>");
    <?php endif; ?>
*/

    // Handle the form submission
    document.getElementById("eval_form").onsubmit = function(event) {
        event.preventDefault(); // Prevent the default form submission

        const formData = new FormData(this); // Get form data

        fetch(this.action, {
            method: 'POST',
            body: formData,
        })
        .then(response => response.text()) // Handle the response if needed
        .then(() => {
            // Reload and scroll to the top after submission
            reloadAndScrollToTop();
        })
        .catch(error => console.error('Error:', error));
    };
});

// Function to reload the page and scroll to the top
function reloadAndScrollToTop() {
    // Scroll to the top immediately
    //location.reload();
    window.scrollTo(0, 0);
    // Optionally, you can navigate to a specific page
    window.location.href = "./?page=evaluate/eval_student_new&id=<?= isset($studentId) ? $studentId : '' ?><?php 
                            if(isset($_GET['year'])){
                                $keyYear = $_GET['year'];
                                echo "&year=". $keyYear;
                            }elseif(isset($_GET['yearId']) && ($_GET['courseId'])){
                                $studentYear = $_GET['yearId']; // Cast to integer for safety
                                $studentCourse = $_GET['courseId']; // Cast to integer for safety
                                echo "&courseId=". $studentCourse . "&yearId=" . $studentYear;
                            }elseif(isset($_GET['year'])){
                                $acadYear = $_GET['year']; // Cast to integer for safety
                                echo "&year=". $acadYear;
                            }
                        ?>";
}

// Function to scroll to the top of the page
function scrollToTop() {
    window.scrollTo({
        top: 0,
        behavior: "smooth"  // Smooth scroll animation
    });
}

// Function to scroll to the bottom of the page
function scrollToBottom() {
    window.scrollTo({
        top: document.body.scrollHeight,
        behavior: "smooth"  // Smooth scroll animation
    });
}


</script>
