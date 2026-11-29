

<?php
// Get the URL of the previous page
$previous_page = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : './?page=inc/navigation.php';
?>

<?php
if(isset($_GET['courseId']) && ($_GET['levelName'])){
    $courseId = $_GET['courseId'];
    $levelName = $_GET['levelName'];
    $qry = $conn->query("SELECT *,MIN(YEAR(ah.dor)) AS dor_year,MIN(YEAR(ah.dor)) + 1 AS next_dor_year, CONCAT(lastname,', ', firstname,' ', middlename) as fullname, cl.name as course_name, REPLACE(REPLACE(REPLACE(ah.school_year, ' ', ''), '\n', ''), '\r', '') AS academic_year
                        FROM `student_list`
                        inner join course_list cl on student_list.course = cl.name
                        left join academic_history ah on student_list.id = ah.student_id
                        where cl.id = '{$courseId}'
                        GROUP BY ah.student_id
                        HAVING academic_year = '{$levelName}'");
    if($qry->num_rows > 0){
        $res = $qry->fetch_array();
        foreach($res as $k => $v){
            if(!is_numeric($k))
            $$k = $v;
        }
    }
}
?>


<?php

// Initialize the variable if it is not set
if (!isset($_SESSION['value'])) {
    $_SESSION['value'] = 'First Semester';
}

// Check if the form is submitted and update the value based on the selected dropdown option
if (isset($_POST['dropdownValue'])) {
    $_SESSION['value'] = $_POST['dropdownValue'];
}
$semValue = $_SESSION['value'];
?>


<head>
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>

<script>
        // Function to submit the form when the dropdown value changes
        function reloadPage() {
            document.getElementById('dropdownForm').submit();
        }
    </script>
</head>

<style>
/* Style the container to allow horizontal scrolling */

.table-container {
    width: 100%; /* Or set a fixed width for the container */
    overflow-x: auto;
    -webkit-overflow-scrolling: touch; /* For smooth scrolling on iOS */
}

table {
    width: 100%;
    border-collapse: collapse;
}

th, td{
    white-space: nowrap;
    word-break: normal;
    text-align: center;
}

/* add printing code here! */

.showInPrint{
    display: none;
  }


@media print {
  /* Set the page to landscape */
  @page {
    size: landscape; /* Ensure the correct page size and orientation */
  }
  
  #no-print, .no-print, .card-header, footer{
    display: none;
  }

  div{
    background-color: white;
    color: black;
  }

  .showInPrint{
    display: block;
  }
  
}

</style>


<div class="showInPrint">
    <div class="row justify-content-center align-items-center" id="addedHead" style="margin:auto;"><!--  -->
        <div class="d-flex justify-content-center align-items-center" style="margin-right: 2cm;"><!-- col-2  -->
            <img src="<?= validate_image($_settings->info('logo')) ?>" class="img-circle" id="sys_logo" alt="System Logo">
        </div>
        
        <div class="justify-content-center text-center" id="topper"><!-- col-8  -->
            <?php 
            $i= 1;
            $info = $conn->query("SELECT * FROM school_info");
            while($inforow = $info->fetch_assoc()):
            ?>
            <h3><b><?= $inforow['school_name'] ?></b></h3>
            <p><?= $inforow['address'] ?></p>
            <p>Email: <?= $inforow['email_ad'] ?></p>
            <p>Telefax: <?= $inforow['telephone_number'] ?></p>
            <p>Mobile: <?= $inforow['cp_number'] ?></p>
            <?php endwhile; ?>
            <br>
            <!--
            <h4 class="text-center"><b><?= $_settings->info('name') ?></b></h4>
            <h3 class="text-center"><b>Student Records</b></h3>
            -->
        </div>
    </div>
</div>

<div class="content py-4">
    <div class="card card-outline rounded-0">
        <div class="card-header row">
        <form method="POST" id="dropdownForm" class="col">
            <label for="dropdown">Choose Semester:</label>
            <select name="dropdownValue" id="dropdown" onchange="reloadPage()">
                <option value="First Semester" <?php echo ($_SESSION['value'] == 'First Semester') ? 'selected' : ''; ?>>1st Semester</option>
                <option value="Second Semester" <?php echo ($_SESSION['value'] == 'Second Semester') ? 'selected' : ''; ?>>2nd Semester</option>
            </select>
        </form>
            <div class="card-tools" style="line-height: 2;display: flex;gap:2mm;">
            <!--<button class="btn btn-sm btn-primary" type="button" id="export-excel"><i class="fa fa-file-excel"></i> Export to Excel</button>-->
            <button class="btn btn-sm btn-success bg-success btn-flat" type="button" onclick="window.print()" id="print"><i class="fa fa-print"></i> Print</button>
            <a href="./?page=report<?php 
                                        if(isset($_GET['reportId']) && ($_GET['courseId'])){
                                            $reportId = $_GET['reportId']; // Cast to integer for safety
                                            $studentCourse = $_GET['courseId']; // Cast to integer for safety
                                            echo "/student_selection&reportId=" . $reportId ."&courseId=". $studentCourse;
                                        }
                                        ?>"
                                        class="btn btn-default border btn-sm btn-flat"><i class="fa fa-angle-left"></i> Back to List</a>
            </div>
        </div>
            <div class="card-body">
                <div class="container-fluid printable" id="outprint">
                <style>
                    #sys_logo{
                        width:10em;
                        height:10em;
                        object-fit:scale-down;
                        object-position:center center;
                    }

                    .resizable {
                        position: relative;
                    }
                    .resizer {
                        position: absolute;
                        right: 0;
                        top: 0;
                        width: 10px; /* Width of the drag handle */
                        height: 100%;
                        cursor: ew-resize;
                        z-index: 1;
                    }
                    .container {
                        display: flex;               /* Make the container a flex container */
                        justify-content: center;     /* Center content horizontally */
                        align-items: center;         /* Center content vertically */
                    }
                    .form-group {
                        column-width: 50%;
                    }

                    
                </style>
                
                <?php 
                $i= 1;
                $info = $conn->query("SELECT * FROM school_info");
                while($inforow = $info->fetch_assoc()):
                ?>
                <div class="form-group row">
                    <div class="col-md-9">
                        <p><b>School: </b><?= isset($inforow['school_name']) ? $inforow['school_name'] : '' ?></p>
                        <p><b>Address: </b><?= isset($inforow['address']) ? $inforow['address'] : '' ?></p>
                <?php endwhile;?>
                        <p><b>Course: </b><?= isset($course_name) ? $course_name : '' ?></p>
                        <p><b>Major: </b></p>
                    </div>
                    <div class="col-md-3">
                        
                    <?php
                                // Assuming $conn is your database connection (mysqli or PDO)
                                $query = "SELECT LEFT(REPLACE(school_year, ' ', ''), 4) AS result FROM acad_info";

                                // Execute the query
                                $result = $conn->query($query);

                                // Check if the query was successful
                                if ($result) {
                                    // Fetch the result as an associative array
                                    $row = $result->fetch_assoc();
                                    
                                    // Store the first four characters in a variable
                                    $first_four_chars = $row['result'];
                                }
                                
                                // Remove left whitespace
                                $cleaned_levelName = ltrim($levelName);

                                // Get the first four characters
                                $first_four_levelName = substr($cleaned_levelName, 0, 4);

                                //echo $first_four_levelName; // Outputs the first four characters

                                $yearDiff = $first_four_chars - $first_four_levelName;
                                if ($yearDiff < 0){
                                    $yearDiff = 0;
                                }else if ($yearDiff > 3){
                                    $yearDiff = 3;
                                }
                                switch($yearDiff){
                                    case 0:
                                        $yearResult = '1';
                                        break;
                                    case 1:
                                        $yearResult = '2';
                                        break;
                                    case 2:
                                        $yearResult = '3';
                                        break;
                                    case 3:
                                        $yearResult = '4';
                                        break;
                                    default:
                                    echo "Invalid";
                                    break;
                                }
                                ?>
                        <p><b>Year Level: </b><?= isset($yearResult) ? $yearResult : '' ?></p>
                        <p><b>Page No.: </b></p>
                    </div>
                </div>
<!-- promoional report goes here! and so is the semester -->
                <div class="text-center">
                    <p style="margin-bottom:0;"><b>PROMOTIONAL REPORT</b></p>
                    
                    <?php 
                                $qry = $conn->query("SELECT * FROM acad_info");
                                while($acadinforow = $qry->fetch_assoc()):
                                ?>
                    <p><?php echo $semValue;?>, AY: <?php echo $acadinforow['school_year']; ?></p>
                    <?php endwhile;?>
                </div>
                

                <div class="table-container"><!--  -->
                    <table class="table-stripped table-bordered">
                        <thead>
                            <tr>
                                <th class="py-1 text-center">NameOfStudent</th>
                                <th class="py-1 text-center">Address</th>
                                <th class="py-1 text-center">Gender</th>

                                <?php 
                                $highest_sub_count = 0;
                                $yrQry = $conn->query("SELECT *,YEAR(student_list.date_created) AS created_year,REGEXP_REPLACE(student_list.year, '[^0-9]', '') AS extracted_numbers,MIN(YEAR(ah.dor)) as dor_year, CONCAT(lastname,', ', firstname,' ', middlename) as fullname, cl.name as course_name, student_list.id as key_id, REPLACE(REPLACE(REPLACE(ah.school_year, ' ', ''), '\n', ''), '\r', '') AS academic_year
                                                        FROM `student_list`
                                                        inner join course_list cl on student_list.course = cl.name
                                                        left join academic_history ah on student_list.id = ah.student_id
                                                        where cl.id = '{$courseId}'
                                                        GROUP BY ah.student_id
                                                        HAVING academic_year = '{$levelName}'
                                                        ");
                                while ($yrRow = $yrQry->fetch_assoc()){
                                    $keyId = $yrRow['key_id'];
                                    $dor_ay = $yrRow['dor_year'] + $yrRow['extracted_numbers'] - 1;
                                    if($semValue == 'Second Semester'){
                                        $dor_ay = $yrRow['dor_year'] + $yrRow['extracted_numbers'];
                                        }
                                    $qry1 = $conn->query("SELECT COUNT(subject_code) AS max_subject_count 
                                                            FROM subjects_history sh
                                                            LEFT JOIN subject_list sbl ON sh.subject_code = sbl.id
                                                            LEFT JOIN course_list cl ON sbl.course_id = cl.id
                                                            LEFT JOIN student_list sl ON sh.student_id = sl.id 
                                                            WHERE sl.id = '{$keyId}'
                                                            AND sh.semester = '{$semValue}'
                                                            AND sh.academic_year = '{$dor_ay}'
                                                    ");
                                    while ($qryRow = $qry1->fetch_assoc()){
                                        if ($qryRow['max_subject_count'] > $highest_sub_count){
                                            $highest_sub_count = $qryRow['max_subject_count'];
                                        }
                                    }
                                }
                            ?>
                            
                                <?php 
                                    $max_sub = 1;
                                    while ($max_sub <= $highest_sub_count):
                                ?>
                                    <th class="py-1 text-center">Subject<?= $max_sub; ?></th>
                                    <th class="py-1 text-center">Units<?= $max_sub; ?></th>
                                    <th class="py-1 text-center">Grade<?= $max_sub++; ?></th>
                                <?php endwhile;?>
                                <th class="py-1 text-center">Remarks</th>
                                <th class="py-1 text-center">Year_Level</th>
                                <th class="py-1 text-center">Semester</th>
                                <th class="py-1 text-center">School_Year</th>
                                <th class="py-1 text-center">Institution Code</th>
                                <th class="py-1 text-center">Course</th>
                                
                            </tr>
                        </thead>
                        <tbody>
                            
                            <?php 
                                $nameQry = $conn->query("SELECT *,YEAR(student_list.date_created) AS created_year,REGEXP_REPLACE(student_list.year, '[^0-9]', '') AS extracted_numbers,MIN(YEAR(ah.dor)) as dor_year, CONCAT(lastname,', ', firstname,' ', middlename) as fullname, cl.name as course_name, student_list.id as key_id, student_list.year as currentYear, REPLACE(REPLACE(REPLACE(ah.school_year, ' ', ''), '\n', ''), '\r', '') AS academic_year
                                                        FROM `student_list`
                                                        inner join course_list cl on student_list.course = cl.name
                                                        left join academic_history ah on student_list.id = ah.student_id
                                                        where cl.id = '{$courseId}'
                                                        GROUP BY ah.student_id
                                                        HAVING academic_year = '{$levelName}'");
                                while ($studentInfo = $nameQry->fetch_assoc()):
                                    $keyId = $studentInfo['key_id'];
                                    $dor_ay = $studentInfo['dor_year'] + $studentInfo['extracted_numbers'] - 1;
                                    if($semValue == 'Second Semester'){
                                        $dor_ay = $studentInfo['dor_year'] + $studentInfo['extracted_numbers'];
                                        }
                            ?>

                            <tr>
                                <td class="px-2 py-1 align-middle"><?= $studentInfo['fullname'] ?></td>
                                <td class="px-2 py-1 align-middle"><?= $studentInfo['permanent_address'] ?></td>
                                <td class="px-2 py-1 align-middle"><?= $studentInfo['gender'] ?></td>
                                <?php 
                                $info = $conn->query("SELECT *, CONCAT(lastname,', ', firstname,' ', middlename) as fullname,sbl.code as key_code, sbl.unit as key_unit, sh.final_grade_1 as key_grade
                                    FROM subjects_history sh
                                    INNER JOIN student_list sl ON sh.student_id = sl.id
                                    LEFT JOIN course_list cl ON sl.course = cl.name
                                    LEFT JOIN subject_list sbl ON sbl.id = sh.subject_code
                                    WHERE sbl.course_id = '{$courseId}'
                                    AND sl.id = '{$keyId}'
                                    AND sh.academic_year = '{$dor_ay}'
                                    AND sh.semester = '{$semValue}'
                                ");
                                while ($inforow = $info->fetch_assoc()):
                                ?>
                                    <td class="px-2 py-1 align-middle"><?= $inforow['key_code'] ?></td>
                                    <td class="px-2 py-1 align-middle"><?= $inforow['key_unit'] ?></td>
                                    <td class="px-2 py-1 align-middle"><?= $inforow['key_grade'] ?></td>
                                <?php endwhile; ?>
                                
                                <?php
                                    $info_num = $info->num_rows;
                                    if($info_num < $max_sub - 1):
                                        while ($info_num < $max_sub - 1):
                                            $info_num++;
                                    ?>
                                    <td class="px-2 py-1 align-middle"></td>
                                    <td class="px-2 py-1 align-middle"></td>
                                    <td class="px-2 py-1 align-middle"></td>
                                    <?php endwhile;endif; ?>

                                <td class="px-2 py-1 align-middle">Enrolled</td>
                                
                                <?php 
                                $i= 1;
                                $qry = $conn->query("SELECT * FROM acad_info");
                                while($acadinforow = $qry->fetch_assoc()):
                                ?>
                                <td class="px-2 py-1 align-middle"><?= $studentInfo['currentYear'] ?></td>
                                <td class="px-2 py-1 align-middle"><?= $semValue; ?></td>
                                <td class="px-2 py-1 align-middle"><?= $dor_year." - ".$next_dor_year; ?></td>
                                <?php endwhile; ?>
                                <?php 
                                $i= 1;
                                $qry = $conn->query("SELECT institution_code FROM school_info");
                                while($acadinforow = $qry->fetch_assoc()):
                                ?>
                                <td class="px-2 py-1 align-middle"><?= isset($acadinforow['institution_code']) ? $acadinforow['institution_code'] : '' ?></td>
                                <?php endwhile; ?>

                                <td class="px-2 py-1 align-middle"><?= $studentInfo['course_name'] ?></td>
                                <?php endwhile; ?>
                            </tr>
                            <?php //endwhile; ?>
                        </tbody>
                    </table>
                </div>



                <p class="text-center">********Nothing follows*******</p>
                <!--<div id="no-print">-->
                    <br><br>
                <div class="form-group row text-center">
                    <div class="col-md-4">
                        <p><b>Prepared by: </b></p>
                        <br>
                        <b>
                        <?php
                        $qry = $conn->query("SELECT 
                            *, 
                            UPPER(CONCAT(firstname, 
                                ' ', 
                                IFNULL(UPPER(SUBSTRING(middlename, 1, 1)), ''), 
                                IF(middlename IS NOT NULL AND LENGTH(middlename) > 0, '. ', ''), 
                                lastname)) AS whole_name
                        FROM 
                            users 
                        WHERE 
                            `type` = 2;
                        ");

                        if ($qry === false) {
                            die("Query failed: " . $conn->error);
                        }

                        if ($qry->num_rows > 0) {
                            while ($userinforow = $qry->fetch_assoc()) {
                                echo $userinforow['whole_name'] . "<br>";
                            }
                        } else {
                            echo "No records found.";
                        }
                        ?>
                        </b>
                        <p>Enrollment Coordinator </p>
                    </div>
                    <div class="col-md-4">
                        <p><b>Checked by: </b></p>
                        <br>
                        <b>
                        <?php
                        $qry = $conn->query("SELECT 
                            *, 
                            UPPER(CONCAT(firstname, 
                                ' ', 
                                IFNULL(UPPER(SUBSTRING(middlename, 1, 1)), ''), 
                                IF(middlename IS NOT NULL AND LENGTH(middlename) > 0, '. ', ''), 
                                lastname)) AS whole_name
                        FROM 
                            users 
                        WHERE 
                            `type` = 1;
                        ");

                        if ($qry === false) {
                            die("Query failed: " . $conn->error);
                        }

                        if ($qry->num_rows > 0) {
                            while ($userinforow = $qry->fetch_assoc()) {
                                echo $userinforow['whole_name'] . "<br>";
                            }
                        } else {
                            echo "No records found.";
                        }
                        ?>
                        </b>
                        <p>Registrar </p>
                    </div>
                    <div class="col-md-4">
                        <p><b>Noted by: </b></p>
                        <br>
                        <b>
                        HON. RODOLFO M. ABAT
                        </b>
                        <br>
                        <p>President </p>
                    </div>
                </div>
                </div>
            </div>
            </div>
            <!--</div>-->
        </div>
    </div>
</div>
<noscript id="print-header">
    <div class="row justify-content-center align-items-center" style="margin:auto;"><!--  -->
        <div class="d-flex justify-content-center align-items-center" style="margin-right: 2cm;"><!-- col-2  -->
            <img src="<?= validate_image($_settings->info('logo')) ?>" class="img-circle" id="sys_logo" alt="System Logo">
        </div>
        
        <div class="justify-content-center text-center"><!-- col-8  -->
            <?php 
            $i= 1;
            $info = $conn->query("SELECT * FROM school_info");
            while($inforow = $info->fetch_assoc()):
            ?>
            <h3><b><?= $inforow['school_name'] ?></b></h3>
            <p><?= $inforow['address'] ?></p>
            <p>Email: <?= $inforow['email_ad'] ?></p>
            <p>Telefax: <?= $inforow['telephone_number'] ?></p>
            <p>Mobile: <?= $inforow['cp_number'] ?></p>
            <?php endwhile; ?>
            <br>
            <!--
            <h4 class="text-center"><b><?= $_settings->info('name') ?></b></h4>
            <h3 class="text-center"><b>Student Records</b></h3>
            -->
        </div>
    </div>
</noscript>
<script>

/*
    // Function to export content to Excel (entire printable area)
    document.getElementById('export-excel').addEventListener('click', function() {
        // Get the HTML content from the printable area
        var printableArea = document.getElementById('outprint');

        // Create a new workbook
        var wb = XLSX.utils.book_new();
        
        // Add the printable area content as a sheet
        XLSX.utils.book_append_sheet(wb, XLSX.utils.table_to_sheet(printableArea), "Sheet1");

        // Export to Excel (with filename 'printable_area.xlsx')
        XLSX.writeFile(wb, 'printable_area.xlsx');
    });
*/


    $(function() {
        $('.table td, .table th').addClass('py-1 px-2 align-middle')

    /*
        $('#print').click(function() {
                //add print function here!


            start_loader();

            var _h = $('head').clone();
            var _p = $('#outprint').clone();
            var _p3 = $('#no-print').clone();
            var _ph = $($('noscript#print-header').html()).clone();
            var _el = $('<div>');

            _p.find('tr.bg-gradient-dark').removeClass('bg-gradient-dark');
            _p.find('.badge').css({'border':'unset'});
            _p.find('.no-print').remove();
            _p.find('#no-print').remove();

            _el.append(_h);
            _el.append(_ph);
            _el.find('title').text('Student Records - Print View');
            _el.append(_p);
            
            var nw = window.open('', '_blank', 'width=1000,height=900,top=50,left=200');
            nw.document.write(_el.html());
            nw.document.close();

            nw.onload = function() {
                nw.print();
                nw.close();
                end_loader();
            };
            
        });
    */

    })

    $(function() {
            $('.resizer').on('mousedown', function(e) {
                const $th = $(this).parent();
                const startWidth = $th.width();
                const startX = e.pageX;

                $(document).on('mousemove', function(e) {
                    const newWidth = startWidth + (e.pageX - startX);
                    $th.width(newWidth);
                });

                $(document).on('mouseup', function() {
                    $(document).off('mousemove');
                    $(document).off('mouseup');
                });

                return false; // Prevent text selection
            });
        });

</script>
