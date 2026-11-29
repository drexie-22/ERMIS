
<?php
//require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/../../classes/PrerequisiteService.php');
require_once(__DIR__ . '/../../classes/AcademicGwa.php');
$prerequisite_checker = new PrerequisiteService($conn);

$id = $course_id = null; // Initialize variables
$studentId = 0;

if(isset($_GET['id'])){
	$studentId = (int)$_GET['id'];
	$qry = $conn->query("SELECT * from `subjects_history` where student_id = '{$studentId}'");
    if($qry->num_rows > 0){
        $res = $qry->fetch_array();
        foreach($res as $k => $v){
            if(!is_numeric($k))
            $$k = $v;
        }
    }
}
?>


<script src="<?php echo base_url ?>dist/js/script.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.7.1/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/docxtemplater/3.19.1/docxtemplater.min.js"></script>


<style>
table{
    border-collapse: collapse;
    border: 1px solid black;
}
thead, th {
    border: 1px solid black;
    border-collapse: collapse;
}
.bordered-table thead th {
    border: 1px solid black;
}
body{
    font-family: Arial;
    font-size: 11pt;
    line-height: 1;
}
.ulo{
    font-size: 11pt;
}
p {
    margin: 0;
}
.underlinetext {
    margin: 1px;border-bottom: 1px solid black; display: inline-block;width: 100%; 
}
.stinfo{
    background-color: white;
}
.card-header {
    background-color: whitesmoke;
}
.card-body {
  background-color: white;
}
.bordered-td {
    font-size: 11pt;
    border-collapse: collapse; /* Prevent double borders */
    border: 1px solid black; /* Outer border */
}

.bordered-table {
    border-collapse: collapse; /* Prevent double borders */
    border: 1px solid black; /* Outer border */
}
.bordered-table th, .bordered-table td {
    border-left: 1px solid black; /* Left border for each cell */
    border-right: 1px solid black; /* Right border for each cell */
    border: 1px solid black;
}
/* changed border here from none to 1px solid black */
.bordered-table th:first-child, .bordered-table td:first-child {
    border-left: 1px solid black; /* Remove left border for the first column */
}
.bordered-table th:last-child, .bordered-table td:last-child {
    border-right: none; /* Remove right border for the last column */
}
.bordered-table tr td {
    border-top: 1px solid black; /* Remove top border for rows */
    border-bottom: 1px solid black; /* Remove bottom border for rows */
}
        .printable {
            display: block; /* Hidden by default */
        }

        @media print {
            table {
                page-break-before: avoid;
            }
            
            thead {
                display: table-row-group; /* Not table-header-group */
            }

            tr {
                page-break-inside: auto;
                page-break-after: auto;
            }
            body * {
                visibility: hidden; /* Hide everything */
            }

            .printable, .printable * {
                padding-top: 0px;
                visibility: visible; /* Show printable content */
            }

            .printable {
                position: absolute;
                left: 0;
                top: 0;
            }
            
            /* table {
                page-break-before: avoid;
                border-collapse: collapse;
            } */

        }
        
</style>


<form id="exportForm" action="<?php echo base_url ?>admin/evaluate/export.php" method="post">
    <!-- Hidden input for the current URL -->
    <input type="hidden" name="currentUrl" id="currentUrl">
</form>

<div class="card-header">
    <h5 class="card-title"><b>EVALUATION</b></h5>
        <div class="card-tools">
            <a class="btn btn-sm btn-warning btn-flat" href="./?page=evaluate/eval_history&studentId=<?= isset($studentId) ? $studentId : '' ?><?php 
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
                        ?>"><i class="fa fa-tasks"></i> Evaluation History</a>
            <?php if ((int)$_settings->userdata('type') === 1): ?>
            <a class="btn btn-sm btn-primary btn-flat" href="./?page=evaluate/manage_eval&id=<?= isset($studentId) ? $studentId : '' ?><?php 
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
                        ?>"><i class="fa fa-edit"></i> Edit</a>
            <?php endif; ?>

                        <!-- <button id="downloadDocx">Download as DOCX</button> -->
                        <!-- Button to trigger the export -->
                        <!-- <button class="btn btn-sm bg-navy" type="submit" form="exportForm" onclick="setCurrentUrl()"><i class="fa fa-file-word"></i> Export to Word</button> -->
            <!-- <a href="/rmis/admin/evaluate/export.php" class="btn btn-sm bg-navy btn-flat"><i class="fa fa-file-word"></i>Export to Word</a> -->
            <button onclick="printContent()" class="btn btn-sm btn-success bg-success btn-flat"><i class="fa fa-print"></i> Print</button><!-- <button onclick="printContent()">Print Content</button> -->
            <a href="./?page=students/view_student&id=<?php echo $studentId; ?><?php 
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
                        ?>" class="btn btn-default border btn-sm btn-flat"><i class="fa fa-angle-left"></i> Back to Student Details</a>
        </div>
</div>
<fieldset class="printable">
	<div class="card-body" style="padding-top: 0px;">
		<div class="container-fluid">
        <div class="container-fluid">
<?php 
    $i = 1;
    $studentqry = $conn->query("SELECT *, UPPER(CONCAT(lastname,', ', firstname,' ', middlename)) as fullname from `student_list` where id = '{$studentId}'");
    while($studentrow = $studentqry->fetch_assoc()):
?>
<div class="form-group ulo" style="margin-left: 10px;"><!--  -->
<div class="text-center"><b><?= strtoupper($studentrow['course']) ?></b></div><br>
    <div class="text-center"><b>EVALUATION</b></div><br>
    <div class="form-group">
    <div class="row g-0">
        <div class="col-7">
            <div class="row mb-2">
                <div class="col-6">
                    <p><b>NAME:</b></p>
                </div>
                <div class="col">
                    <p style="border-bottom: 1px solid black;height: 100%;"><?= isset($studentrow['fullname']) ? htmlspecialchars($studentrow['fullname']) : 'N/A' ?></p>
                </div>
            </div>
            <div class="row mb-2">
                <div class="col-6">
                    <p><b>ADDRESS:</b></p>
                </div>
                <div class="col">
                    <p style="border-bottom: 1px solid black;height: 100%;"><?= isset($studentrow['permanent_address']) ? htmlspecialchars($studentrow['permanent_address']) : 'N/A' ?></p>
                </div>
            </div>
            <div class="row mb-2">
                <div class="col-6">
                    <p><b>DATE OF BIRTH:</b></p>
                </div>
                <div class="col">
                    <p style="border-bottom: 1px solid black;height: 100%;"><?= isset($studentrow['dob']) ? date("F d, Y", strtotime($studentrow['dob'])) : 'N/A' ?></p>
                </div>
            </div>
            <div class="row mb-2">
                <div class="col-6">
                    <p><b>ADMISSION CREDENTIAL/S:</b></p>
                </div>
                <div class="col">
                    <p style="border-bottom: 1px solid black;height: 100%;"><?= isset($studentrow['admission_cred']) ? htmlspecialchars($studentrow['admission_cred']) : '' ?></p>
                </div>
            </div>
        </div>
        <div class="col-5">
            <div class="row mb-2">
                <div class="col-6">
                    <p><b>STUDENT NO.:</b></p>
                </div>
                <div class="col">
                    <p style="border-bottom: 1px solid black;height: 100%;"><?= isset($studentrow['student_id']) ? htmlspecialchars($studentrow['student_id']) : 'N/A' ?></p>
                </div>
            </div>
            <div class="row mb-2">
                <div class="col-6">
                    <p><b>PLACE OF BIRTH:</b></p>
                </div>
                <div class="col">
                    <p style="border-bottom: 1px solid black;height: 100%;"><?= isset($studentrow['birthplace']) ? htmlspecialchars($studentrow['birthplace']) : 'N/A' ?></p>
                </div>
            </div>
            <div class="row mb-2">
                <div class="col-6">
                    <p><b>DATE OF ADMISSION:</b></p>
                </div>
                <?php 
                    $oldateqry = $conn->query("SELECT MIN(dor) as oldest FROM `academic_history` WHERE student_id = '{$studentId}'");
                    $oldaterow = $oldateqry->fetch_assoc();
                ?>
                <div class="col">
                    <p style="border-bottom: 1px solid black;height: 100%;"><?= isset($oldaterow['oldest']) ? date("F d, Y", strtotime($oldaterow['oldest'])) : '' ?></p>
                </div>
            </div>
        </div>
    </div>
    </div>
</div>
<?php endwhile;?>

			<table class="table bordered-table table-hover">
				<colgroup>
					<col width="10%">
					<col width="35%">
					<col width="5%">
					<col width="5%">
					<col width="5%">
                    <col width="5%">
                    <col width="10%">
					<col width="10%">
					<col width="10%">
                    <col width="5%">
				</colgroup>
                    <?php 
                        $addedYear = 0;
                        $i = 1;
                        // Per-year-level GWA accumulators: GWA = Σ(Grade × Units) / Σ(Units)
                        $year_gwa = array();
                        $overall_gwa = AcademicGwa::emptyAccumulator();
                        $yearqry = $conn->query("SELECT year AS y from `year_level`");
                        while($yearrow = $yearqry->fetch_assoc()):
                        $i = 1;
                        $semqry = $conn->query("SELECT DISTINCT sh.semester AS ds, sh.academic_year AS ay
                                               FROM `subjects_history` sh
                                               INNER JOIN subject_list sl ON sh.subject_code = sl.id
                                               WHERE sh.student_id = '{$studentId}'
                                               AND sl.year_level = '{$yearrow['y']}'
                                               ORDER BY sh.academic_year,
                                                   CASE sh.semester WHEN 'First Semester' THEN 1 WHEN 'Second Semester' THEN 2 WHEN 'Summer' THEN 3 ELSE 4 END");
                        while($semrow = $semqry->fetch_assoc()):
                        $recordAy = (string)($semrow['ay'] ?? '');
                        $recordAySql = $conn->real_escape_string($recordAy);
                        $recordAyCondition = $semrow['ay'] === null
                            ? 'sh.academic_year IS NULL'
                            : "sh.academic_year = '{$recordAySql}'";
                    ?>
                    <?php
                        $i = 1;
                        $disqry = $conn->query("SELECT DISTINCT sh.semester from `subjects_history` sh inner join subject_list sl on sh.subject_code = sl.id where sh.student_id = '{$studentId}' AND sl.year_level = '{$yearrow['y']}' AND sh.semester = '{$semrow['ds']}' AND {$recordAyCondition}");
                        while($disrow = $disqry->fetch_assoc()):
                    ?>
                    <?php
                        $acadYear = $conn->query("SELECT MIN(YEAR(ah.dor)) AS year_dor, LEFT(REPLACE(ah.school_year, ' ', ''), 4) AS result
                                                FROM `academic_history` ah where student_id = '{$studentId}'");
                                                // Changed second alias -- YEAR(ah.dor)
                        while($acadrow = $acadYear->fetch_assoc()):
                            ?>
                <thead>
                <tr class="bordered-td">
                <?php 
                    $acadYr = $acadrow['result'] - 1;
                    if($semrow['ds'] == "First Semester"){
                        $addedYear += 1;
                    }
                    $acadYr += $addedYear;
                ?>
                <td colspan="10" class="py-1 text-center table-bordered text-center"><b><?= htmlspecialchars($semrow['ds'] ?? '') ?>, Academic Year <?= htmlspecialchars($recordAy !== '' ? $recordAy : (isset($acadYr) ? $acadYr . '-' . ($acadYr + 1) : '')) ?></b></td>
                </tr>
                    <tr class="bg-white">
                        <th class="py-1 align-middle text-center">Course Code</th>
                        <th class="py-1 align-middle text-center">Course Description</th>
                        <th class="py-1 align-middle text-center">Units</th>
                        <th class="py-1 align-middle text-center">Final Grade</th>
                        <th class="py-1 align-middle text-center" colspan="2" >Re-Enrolled</th> 
                        <th class="py-1 align-middle text-center" colspan="2">Sem,AY</th>
                        <th class="py-1 align-middle text-center">Completion</th>
                        <th class="py-1 align-middle text-center">Pre-Requisite</th>
                    </tr>
                </thead>
                <?php endwhile;?>
                <?php endwhile;?>
                <tbody style="border: 1px solid black";>
                    <?php
                        $total_grade = 0;
                        $i = 1;
                        $semester_gwa = AcademicGwa::emptyAccumulator();
                        $qry = $conn->query("SELECT *, sl.id AS curriculum_subject_id, sh.semester as semid,final_grade_1 * unit as total_grade, sh.input_semester as in_sem, sh.input_academic_year as in_ay
                                            from `subjects_history` sh
                                            inner join subject_list sl on sh.subject_code = sl.id
                                            where sh.student_id = '{$studentId}'
                                            AND sl.year_level = '{$yearrow['y']}'
											AND sh.semester = '{$semrow['ds']}'
											AND {$recordAyCondition}");
                        while($row = $qry->fetch_assoc()):
                    ?>
                    <tr>
                        <td class="px-2 py-1 align-left" style = "font-size: 11pt"><?= $row['code'] ?></td>
                        <td class="px-2 py-1 align-middle"style = "font-size: 11pt"><?= $row['title'] ?></td>
                        <td class="px-2 py-1 align-middle text-center"style = "font-size: 11pt"><?= $row['unit'] ?></td>
                        <td class="px-2 py-1 align-middle" style="text-align: center;font-size: 11pt">
						<span><?= AcademicGwa::isApplicable($row['final_grade_1'] ?? null, $row['unit'] ?? null, $row['final_approval_status'] ?? 'pending') ? htmlspecialchars($row['final_grade_1']) : '&nbsp;' ?></span>
                        <!--<small><span 45%;"><?= $row['final_grade_2'] ?: '&nbsp;' ?></span></small>-->
                        </td>
                        <td class="px-2 py-1 align-middle" style="text-align: center;font-size: 11pt">
                            <small>
                                <span>
                                    <?= $row['reenroll_1'] ?: '&nbsp;' ?>
                                </span>
                            </small>
                        </td>
                        <td class="px-2 py-1 align-middle" style="text-align: center; font-size: 11pt">
                            <small>
                                <span>
                                    <?= $row['reenroll_2'] ?: '&nbsp;' ?>
                                </span>
                            </small>
<!--<span 20%; text-align: center; margin-left: 5px;"><?= $row['reenroll_3'] ?: '&nbsp;' ?></span>
                            <span 20%; text-align: center;"><?= $row['reenroll_4'] ?: '&nbsp;' ?></span>>-->
                        </td>
                        <td class="px-2 py-1 align-middle" style="text-align: center;font-size: 11pt">
                        <small><span><?= $row['in_sem'] ?: '&nbsp;' ?></span></small>
                        </td>
                        <!-- <?= $row['semid'] ?: '&nbsp;' ?> -->
                        <td class="px-2 py-1 align-middle" style="text-align: center;font-size: 11pt">
                        <small><span><?= $row['in_ay'] ?: '&nbsp;' ?></span></small>
                        </td>
                        <!-- <?= $row['academic_year'] ?: '&nbsp;' ?> -->
                        </td>
                        <td class="px-2 py-1 align-middle" style="text-align: center;font-size: 11pt">
                            <span><?= $row['completion_1'] ?: '&nbsp;' ?></span>
                            <span><?= $row['completion_2'] ?: '&nbsp;' ?></span>
                        </td>
                        <?php
                            $prerequisite_eligibility = $prerequisite_checker->check($studentId, (int)$row['curriculum_subject_id']);
                            $prerequisite = trim((string)$row['prerequisite']);
                            $has_prerequisite = $prerequisite !== '' && !in_array(strtolower($prerequisite), array('none', 'not required'), true);
                        ?>
                        <td class="px-2 py-1 align-middle text-center" style="font-size: 11pt">
                            <?= $has_prerequisite ? htmlspecialchars($prerequisite) : '&mdash;' ?>
                            <?php if ($has_prerequisite && !$prerequisite_eligibility['eligible']): ?><small class="d-block text-danger">Incomplete</small><?php endif; ?>
                        </td>
                    </tr>
                    <?php 
                        // Accumulate weighted grades for THIS year level only.
                        // Subjects with missing/invalid grades or zero units are excluded
                        // (a missing grade is not treated as 0).
                        AcademicGwa::add(
                            $semester_gwa,
                            $row['final_grade_1'] ?? null,
                            $row['unit'] ?? null,
                            $row['final_approval_status'] ?? 'pending'
                        );
                    ?>
                    <?php endwhile;?>
<?php
// Loop through the distinct semesters for the student
$difqry = $conn->query("SELECT DISTINCT sh.semester 
                        FROM `subjects_history` sh 
                        INNER JOIN subject_list sl ON sh.subject_code = sl.id 
                                 WHERE sh.student_id = '{$studentId}'
                                 AND sl.year_level = '{$yearrow['y']}'
								 AND sh.semester = '{$semrow['ds']}'
								 AND {$recordAyCondition}");

while ($difrow = $difqry->fetch_assoc()) :

    // Fetch the NSTP number
    $nstpqry = $conn->query("SELECT nstp_number FROM `student_list` WHERE id = '{$studentId}'");
    $nstprow = $nstpqry->fetch_assoc();
    $nstp_number = $nstprow ? $nstprow['nstp_number'] : ''; // Get NSTP number or set to an empty string if not found
?>

<tr class="bordered-td">
    <td class="px-2 py-1 align-middle text-center">
        <?php if ($yearrow['y'] == '1st Year' && $semrow['ds'] == 'Second Semester') {
            echo "<small><b>NSTP No.: </b></small>";
        } ?>
    </td>
    <td class="px-2 py-1 align-middle">
        <?php if ($yearrow['y'] == '1st Year' && $semrow['ds'] == 'Second Semester') {
            echo $nstp_number;
        } ?>
    </td>

    <?php
    // Query to get the sum of units for the student in the current semester
    $sumqry = $conn->query("SELECT SUM(unit) as unit_count ,unit as crtunit
                            FROM `subjects_history` sh 
                            INNER JOIN subject_list sl ON sh.subject_code = sl.id 
                            WHERE sh.student_id = '{$studentId}' 
                            AND sl.year_level = '{$yearrow['y']}' 
							AND sh.semester = '{$semrow['ds']}'
							AND {$recordAyCondition}");

    $sumrow = $sumqry->fetch_assoc();
    ?>

    <td class="px-2 py-1 align-middle text-center"><?= $sumrow['unit_count'] ?></td>

    <?php
    // Per-semester weighted GPA: Σ(Grade × Units) / Σ(Units) for THIS semester only.
    // Missing/invalid grades and zero-unit subjects are excluded (not treated as 0).
    if (!isset($year_gwa[$yearrow['y']])) {
        $year_gwa[$yearrow['y']] = AcademicGwa::emptyAccumulator();
    }
    AcademicGwa::merge($year_gwa[$yearrow['y']], $semester_gwa);
    AcademicGwa::merge($overall_gwa, $semester_gwa);
    $total_gpa = AcademicGwa::value($semester_gwa);
    ?>

<td class="px-2 py-1 align-middle" style="text-align: center;">
    <?= ($total_gpa !== null) ? number_format($total_gpa, 2, '.', '') : ''; ?>  
</td>

                        <td class="px-2 py-1 align-middle text-center"></td>
                        <!-- <td class="px-2 py-1 align-middle" style="text-align: center;"></td>
                        <td class="px-2 py-1 align-middle" style="text-align: center;"></td>
                        <td class="px-2 py-1 align-middle text-center"></td> -->
                    </tr>
                    <?php
                    endwhile;?>
                    <?php
                    endwhile;
                    ?>
                    
                    <?php
                    // GWA per year level: GWA = Σ(Grade × Units) / Σ(Units)
                    // Calculated from the individual subject grades and units of each
                    // year level (all its semesters combined) — semester GWAs are NOT averaged.
                    // Rounded only at the end, displayed to two decimal places.
                    $current_year_gwa = $year_gwa[$yearrow['y']] ?? null;
                    if ($current_year_gwa && $current_year_gwa['units'] > 0):
                        $ygwa = AcademicGwa::value($current_year_gwa);
                    ?>
                    <tr class="bordered-td">
                        <td class="px-2 py-1 align-middle text-center" colspan="8"></td>
                        <td class="px-2 py-1 align-middle text-center"><b>GWA (<?= htmlspecialchars($yearrow['y']) ?>)</b></td>
                        <td class="px-2 py-1 align-middle text-center"><?= number_format($ygwa, 2, '.', '') ?></td>
                    </tr>
                    <?php
                    endif;
                    endwhile;

                    $final_gwa = AcademicGwa::format($overall_gwa);
                    ?>

                    <tr class="bordered-td">
                        <td class="px-2 py-1 align-middle text-center" colspan="8"></td>
                        <td class="px-2 py-1 align-middle text-center"><b>OVERALL GWA</b></td>
                        <td class="px-2 py-1 align-middle text-center"><?= $final_gwa ?></td>
                    </tr>

                </tbody>
            </table>
        </div>
        </div>
    </div>
</fieldset>

<script>
    function printContent() {
        window.print();
    }
    
    // Function to set the current URL to the hidden input
    function setCurrentUrl() {
        document.getElementById('currentUrl').value = window.location.href;
    }

    document.getElementById('downloadDocx').addEventListener('click', function() {
        // Get the content of the printable fieldset
        var content = document.querySelector('.printable').innerHTML;

        // Create a new DOCX document
        var doc = new docxtemplater();

        // Define a template for the DOCX (you can customize this template later)
        var template = `<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">
                          <w:body>
                            <w:p>
                              <w:r>
                                <w:t>${content}</w:t>
                              </w:r>
                            </w:p>
                          </w:body>
                        </w:document>`;

        // Generate the DOCX file
        doc.loadZip(new JSZip());
        doc.setData({ content: content });

        try {
            doc.render();
            var out = doc.getZip().generate({ type: "blob" });

            // Create a download link and trigger the download
            var link = document.createElement("a");
            link.href = URL.createObjectURL(out);
            link.download = "download.docx";
            link.click();
        } catch (error) {
            console.error(error);
        }
    });

</script>
