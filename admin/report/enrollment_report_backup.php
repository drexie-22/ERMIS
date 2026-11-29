

<?php
// Get the URL of the previous page
$previous_page = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : './?page=inc/navigation.php';
?>

<?php
if(isset($_GET['courseId']) && ($_GET['levelName'])){
    $courseId = $_GET['courseId'];
    $levelName = $_GET['levelName'];
    $qry = $conn->query("SELECT *, CONCAT(lastname,', ', firstname,' ', middlename) as fullname, cl.name as course_name FROM `student_list` inner join course_list cl on student_list.course = cl.name where cl.id = '{$courseId}' && `year` = '{$levelName}'");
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
/* Style the container to allow horizontal scrolling */
.table-container {
    width: 100%; /* Or set a fixed width for the container */
    overflow-x: auto;
    -webkit-overflow-scrolling: touch; /* For smooth scrolling on iOS */
}

table {
    width: 100%; /* Table takes up full width of the container */
    border-collapse: collapse; /* Remove spacing between table cells */
}

th, td{
    white-space: nowrap; /* Prevent wrapping */
    word-break: normal; /* Avoid breaking words */
    text-align: center;
}

/* add printing code here! */



</style>

<div class="content py-4">
    <div class="card card-outline card-navy shadow rounded-0">
        <div class="card-header">
            <div class="card-tools" style="line-height: 2;display: flex;gap:2mm;">            
            <button class="btn btn-sm btn-success bg-success btn-flat" type="button" id="print"><i class="fa fa-print"></i> Print</button>
            <a href="javascript:history.back()" class="btn btn-default border btn-sm btn-flat"><i class="fa fa-angle-left"></i> Back to List</a>
            </div>
        </div>
            <div class="card-body">
                <div class="container-fluid printable" id="outprint">
                <style>
                    #sys_logo{
                        width:5em;
                        height:5em;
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
                
                <?php 
                $i= 1;
                $info = $conn->query("SELECT `name` FROM course_list where id = '{$courseId}'");
                while($inforow = $info->fetch_assoc()):
                ?>
                        <p><b>Course: </b><?= isset($inforow['name']) ? $inforow['name'] : '' ?></p>
                        <p><b>Major: </b></p>
                    </div>
                <?php endwhile;?>
                    <div class="col-md-3">
                        <p><b>Year Level: </b><?= isset($levelName) ? $levelName : '' ?></p>
                        <p><b>Page No.: </b></p>
                    </div>
                </div>
<!-- promoional report goes here! and so is the semester -->
                <div class="text-center">
                    <p style="margin-bottom:0;"><b>REPORTS ON ENROLLMENT</b></p>
                    
                <?php 
                $i= 1;
                $qry = $conn->query("SELECT * FROM acad_info");
                while($acadinforow = $qry->fetch_assoc()):
                ?>
                    <p><?= isset($acadinforow['semester']) ? $acadinforow['semester'] : '' ?>, AY: <?= isset($acadinforow['school_year']) ? $acadinforow['school_year'] : '' ?></p>
                <?php endwhile; ?>
                </div>

                <div class="table-container">
                    <table class="table-stripped table-bordered">
                        <thead>
                            <tr>
                                <th class="py-1 text-center">#</th>
                                <th class="py-1 text-center">Name</th>
                                <th class="py-1 text-center">Address</th>
                                <th class="py-1 text-center">Gender</th>
                                <?php 
                                $info = $conn->query("SELECT MAX(sbj_count) AS max_subject_count
                                                            FROM (
                                                                SELECT COUNT(sh.subject_code) AS sbj_count
                                                                FROM subjects_history sh
                                                                INNER JOIN student_list sl ON sh.student_id = sl.id
                                                                LEFT JOIN course_list cl ON sl.course = cl.name
                                                                LEFT JOIN subject_list sbl ON sbl.id = sh.subject_code
                                                                RIGHT JOIN acad_info ai ON sbl.semester = ai.semester
                                                                WHERE sbl.course_id = '{$courseId}'
                                                                AND sbl.year_level = '{$levelName}'
                                                                AND sl.year = '{$levelName}'
                                                                GROUP BY sh.student_id
                                                            ) AS subquery");
                                $i = 1;
                                $inforow = $info->fetch_assoc();
                                while ($i <= $inforow['max_subject_count']):
                                ?>
                                    <th class="py-1 text-center">Subject<?= $i; ?></th>
                                    <th class="py-1 text-center">Units<?= $i++; ?></th>
                                <?php endwhile; ?>
                                <th class="py-1 text-center">Remarks</th>
                                <th class="py-1 text-center">Year Level</th>
                                <th class="py-1 text-center">Semester</th>
                                <th class="py-1 text-center">School Year</th>
                                <th class="py-1 text-center">Institution Code</th>
                                <th class="py-1 text-center">Course</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php 
                            $stinfo = $conn->query("SELECT *, CONCAT(lastname,', ', firstname,' ', middlename) as fullname, cl.name as course_name, student_list.id as key_id FROM `student_list` inner join course_list cl on student_list.course = cl.name where cl.id = '{$courseId}' && `year` = '{$levelName}'");
                            $i = 1;
                            while ($stinforow = $stinfo->fetch_assoc()):
                                $keyId = $stinforow['key_id'];
                        ?>
                            <tr>
                                <td class="px-2 py-1 align-middle"><?= $i++ ?></td>
                                <td class="px-2 py-1 align-middle"><?= $stinforow['fullname'] ?></td>
                                <td class="px-2 py-1 align-middle"><?= $stinforow['permanent_address'] ?></td>
                                <td class="px-2 py-1 align-middle"><?= $stinforow['gender'] ?></td>
                                <?php 
                                $info = $conn->query("SELECT *, CONCAT(lastname,', ', firstname,' ', middlename) as fullname,sbl.code as key_code, sbl.unit as key_unit, sh.final_grade_1 as key_grade
                                    FROM subjects_history sh
                                    INNER JOIN student_list sl ON sh.student_id = sl.id
                                    LEFT JOIN course_list cl ON sl.course = cl.name
                                    LEFT JOIN subject_list sbl ON sbl.id = sh.subject_code
                                    RIGHT JOIN acad_info ai ON sbl.semester = ai.semester
                                    WHERE sbl.course_id = '{$courseId}'
                                    AND sbl.year_level = '{$levelName}'
                                    AND sl.year = '{$levelName}'
                                    AND sl.id = '{$keyId}'
                                ");
                                while ($inforow = $info->fetch_assoc()):
                                ?>
                                    <td class="px-2 py-1 align-middle"><?= $inforow['key_code'] ?></td>
                                    <td class="px-2 py-1 align-middle"><?= $inforow['key_unit'] ?></td>
                                <?php endwhile; ?>
                                <td class="px-2 py-1 align-middle">remarks</td>

                                <?php 
                                $i= 1;
                                $qry = $conn->query("SELECT * FROM acad_info");
                                while($acadinforow = $qry->fetch_assoc()):
                                ?>
                                <td class="px-2 py-1 align-middle"><?= $stinforow['year'] ?></td>
                                <td class="px-2 py-1 align-middle"><?= isset($acadinforow['semester']) ? $acadinforow['semester'] : '' ?></td>
                                <td class="px-2 py-1 align-middle"><?= isset($acadinforow['school_year']) ? $acadinforow['school_year'] : '' ?></td>
                                <?php endwhile; ?>
                                
                                <td class="px-2 py-1 align-middle">1135</td>
                                <td class="px-2 py-1 align-middle"><?= $stinforow['course_name'] ?></td>
                            </tr>
                        <?php endwhile; ?>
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

                        <p><b>Enrollment Coordinator </b></p>
                    </div>
                    <div class="col-md-4">
                        <p><b>Checked by: </b></p>
                        <br>
                        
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
                        
                        <p><b>Registrar </b></p>
                    </div>
                    <div class="col-md-4">
                        <p><b>Noted by: </b></p>
                        <br>
                        RODOLFO M. ABAT
                        <br>
                        <p><b>President </b></p>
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
        <div class="d-flex justify-content-center align-items-center" style="margin-right: 1cm;"><!-- col-2  -->
            <img src="<?= validate_image($_settings->info('logo')) ?>" class="img-circle" id="sys_logo" alt="System Logo">
            <div></div><div></div><div></div>
        </div>
        
        <div class="justify-content-center text-center"><!-- col-8  -->
            <?php 
            $i= 1;
            $info = $conn->query("SELECT * FROM school_info");
            while($inforow = $info->fetch_assoc()):
            ?>
            <h3><b><?= $inforow['school_name'] ?></b></h3>
            <p><?= $inforow['address'] ?></p>
            <p><?= $inforow['telephone_number'] ?></p>
            <p><?= $inforow['email_ad'] ?></p>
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



    $(function() {
        $('.table td, .table th').addClass('py-1 px-2 align-middle')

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
