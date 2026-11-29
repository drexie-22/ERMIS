<?php
require __DIR__.'/profile_context.php';
$levelName=$academicYear; $semValue=$semester; $yearValue=$yearLevel;
$course_name=$course['name'] ?? ''; $acadYear=$academicYear;
$yearForExcel=$yearValue;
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
        .uppercase {
            text-transform: uppercase;
        }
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

thead {
                display: table-row-group; /* Not table-header-group */
            }
        

@media print {


/* Optional: Adjust table width when columns are hidden */
table {
  width: 100%;
}
/* Set the page to landscape */
    @page {
    size: landscape; /* Ensure the correct page size and orientation */
    }


    #no-print, .no-print, .card-header, footer{
    display: none;
    }

    div{
    background-color: white;
    }

    .showInPrint{
    display: block;
    }

}

</style>

<div class="content py-4">
    <div class="card card-outline card-navy shadow rounded-0">
        <div class="card-header">
            
        <form method="POST" id="dropdownForm" class="col">
            <label for="dropdown">Choose Semester:</label>
            <select name="dropdownValue" id="dropdown" onchange="reloadPage()">
                <option value="First Semester" <?php echo ($semValue == 'First Semester') ? 'selected' : ''; ?>>1st Semester</option>
                <option value="Second Semester" <?php echo ($semValue == 'Second Semester') ? 'selected' : ''; ?>>2nd Semester</option>
                <option value="Summer" <?php echo ($semValue == 'Summer') ? 'selected' : ''; ?>>Summer</option>
            </select>
            
            <label for="dropdown">Choose Year Level:</label>
            <select name="ddYearValue" id="dropdown" onchange="reloadPage()">
                <option value="1st Year" <?php echo ($yearValue == '1st Year') ? 'selected' : ''; ?>>1st Year</option>
                <option value="2nd Year" <?php echo ($yearValue == '2nd Year') ? 'selected' : ''; ?>>2nd Year</option>
                <option value="3rd Year" <?php echo ($yearValue == '3rd Year') ? 'selected' : ''; ?>>3rd Year</option>
                <option value="4th Year" <?php echo ($yearValue == '4th Year') ? 'selected' : ''; ?>>4th Year</option>
            </select>
        </form>
            <div class="card-tools" style="line-height: 2;display: flex;gap:2mm;">            
            <button class="btn btn-sm btn-primary" type="submit" form="exportForm"><i class="fa fa-file-excel"></i> Export to Excel</button>
            <!-- <button class="btn btn-sm btn-primary" type="button" id="export-excel"><i class="fa fa-file-excel"></i> Export to Excel</button> -->
            <!-- <button class="btn btn-sm btn-success bg-success btn-flat" type="button" id="print"><i class="fa fa-print"></i> Print</button> -->
            <button class="btn btn-sm btn-success bg-success btn-flat" type="button" id="print"><i class="fa fa-print"></i> Print</button>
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

                    
        /* Reduce table padding, font size, and line height */
        .table {
            font-size: 12px; /* Decrease font size */
            line-height: 1.2; /* Decrease line height for compactness */
            width: 100%; /* Ensure table fills the available width */
        }

        .table th, .table td {
            padding: 5px 10px; /* Reduce padding in cells */
        }

        .table th {
            background-color: white;
            color: black;
            text-align: center; /* Center align headers */
        }

        .table td {
            vertical-align: middle; /* Center align data vertically */
        }

                    
                </style>
                <br>
                <div class="text-center uppercase" style="line-height: 1.0;">
                    <?php 
                    $i= 1;
                    $info = $conn->query("SELECT * FROM school_info");
                    while($inforow = $info->fetch_assoc()):
                    ?>
                            <p><b><?= isset($inforow['school_name']) ? $inforow['school_name'] : '' ?></b></p>
                    <?php endwhile;?>
                    <p><b>STUDENT PROFILE</b></p>
                    <?php 
                    $i= 1;
                    $info = $conn->query("SELECT `name` FROM course_list where id = '{$courseId}'");
                    while($inforow = $info->fetch_assoc()):
                    ?>
                        <p><b><?= isset($inforow['name']) ? $inforow['name'] : '' ?></b></p>
                        <?php $course_name = $inforow['name']; ?>
                    <?php endwhile;?>
                    <p><b><?= htmlspecialchars($semValue,ENT_QUOTES,"UTF-8") ?>, ACADEMIC YEAR <?= htmlspecialchars($academicYear,ENT_QUOTES,"UTF-8") ?></b></p>
                    
                    <?php $yearResult=$yearValue; $yearForExcel=$yearValue; ?>

                            <!-- <p><b><?= isset($yearResult) ? $yearResult : '' ?></b></p> -->
                            <p><b><?= isset($yearValue) ? $yearValue : '' ?></b></p>
                </div>
<!-- promoional report goes here! and so is the semester -->

<div class="card-body">
		<div class="container-fluid">
        <div class="container-fluid table-container">
			<table class="table table-bordered table-hover table-striped" id="myTable">
                <!--
				<colgroup>
					<col width="5%">
					<col width="10%">
					<col width="35%">
					<col width="5%">
					<col width="10%">
					<col width="35%">
					<col width="5%">
					<col width="10%">
					<col width="5%">
					<col width="5%">
					<col width="5%">
					<col width="5%">
					<col width="5%">
				</colgroup>
                    -->
				<thead>
					<tr class="bg-gradient-dark text-light">
						<th>LAST NAME</th>
						<th>FRIST NAME</th>
						<th>MIDDLE NAME</th>
                        <th>STUDENT NO.</th>
						<th>SEX</th>
						<th>ADDRESS</th>
						<th>CONTACT NO.</th>
						<th>GMAIL ACCOUNT</th> 
						<th>FB NAME</th>
						<th>BIRTHDATE</th>
						<th>PARENT/GUARDIAN</th>
						<th>CONTACT NO.</th>
					</tr>
				</thead>
				<tbody>
					<?php 
						$i = 1;

						foreach ($rows as $row): $row["main_student_id"]=$row["student_id"]; $row["short_gender"]=strtoupper(substr((string)$row["gender"],0,1));
					?>
						<tr>
							<td class=""><p class="m-0"><?php echo $row['lastname'] ?></p></td>
							<td class=""><p class="m-0"><?php echo $row['firstname'] ?></p></td> <!--default: truncate-1 -->
							<td class=""><p class="m-0"><?php echo $row['middlename'] ?></p></td>
							<td class=""><p class="m-0"><?php echo $row['main_student_id'] ?></p></td>
							<td class=""><p class="m-0"><?php echo $row['short_gender'] ?></p></td>
							<td class=""><p class="m-0"><?php echo $row['permanent_address'] ?></p></td>
							<td class=""><p class="m-0"><?php echo $row['contact'] ?></p></td>
							<td class=""><p class="m-0"><?php echo $row['email'] ?></p></td>
							<td class=""><p class="m-0"><?php echo $row['fb_name'] ?></p></td>
							<td class=""><p class="m-0"><?php echo StudentAcademicProfile::cells($row)[9] ?></p></td>
                            <?php
                            $contact_choice = $row['preferred_contact'];
                                if ($contact_choice == 1) {
                                    echo "<td class=''><p class='m-0'>" . $row['father_name'] . "</p></td>
                                        <td class=''><p class='m-0'>" . $row['father_number'] . "</p></td>";
                                }
                                elseif($contact_choice == 2) {
                                    echo "<td class=''><p class='m-0'>" . $row['mother_name'] . "</p></td>
                                        <td class=''><p class='m-0'>" . $row['mother_number'] . "</p></td>";
                                }
                                elseif($contact_choice == 3) {
                                    echo "<td class=''><p class='m-0'>" . $row['guardian_name'] . "</p></td>
                                        <td class=''><p class='m-0'>" . $row['guardian_number'] . "</p></td>";
                                }
                                else{
                                    echo "<td class=''><p class='m-0'></p></td><td class=''><p class='m-0'></p></td>";
                                }
                            ?>
						</tr>
					<?php endforeach; ?></tbody>
			</table>
		</div>
		</div>
	</div>
                
                </div>
            </div>
            </div>
            <!--</div>-->
        </div>
    </div>
</div>


<form id="exportForm" action="<?php echo base_url ?>admin/report/excel_profile.php" method="post">
    <input type="hidden" name="courseId" value="<?= (int)$courseId ?>">
    <input type="hidden" name="academic_year" value="<?= htmlspecialchars($academicYear,ENT_QUOTES,'UTF-8') ?>">
    <input type="hidden" name="semester" value="<?= htmlspecialchars($semester,ENT_QUOTES,'UTF-8') ?>">
    <input type="hidden" name="year_level" value="<?= htmlspecialchars($yearLevel,ENT_QUOTES,'UTF-8') ?>">
    <input type="hidden" name="yearForExcel" value="<?php echo $yearForExcel; ?>">
    <input type="hidden" name="course_name" value="<?php echo $course_name; ?>">
    <input type="hidden" name="semValue" value="<?php echo $semValue; ?>">
    <input type="hidden" name="acadYear" value="<?php echo $acadYear; ?>">
    <input type="hidden" name="tableData" id="tableData">
</form>


<!--
<noscript id="print-header">
    <div class="row justify-content-center align-items-center" style="margin:auto;">
        <div class="d-flex justify-content-center align-items-center" style="margin-right: 2cm;">
            <img src="<?= validate_image($_settings->info('logo')) ?>" class="img-circle" id="sys_logo" alt="System Logo">
        </div>
        <div class="justify-content-center text-center">
            <?php 
            $i= 1;
            $info = $conn->query("SELECT * FROM school_info");
            while($inforow = $info->fetch_assoc()):
            ?>
            <h3><b><?= $inforow['school_name'] ?></b></h3><br>
            <p><?= $inforow['address'] ?><br></p>
            <p><?= $inforow['telephone_number'] ?><br></p>
            <p><?= $inforow['email_ad'] ?></p>
            <?php endwhile; ?>
            <br>
            <h4 class="text-center"><b><?= $_settings->info('name') ?></b></h4>
            <h3 class="text-center"><b>Student Records</b></h3>
            -->
        </div>
    </div>
</noscript>
<script>

const form = document.getElementById('exportForm');
const tableDataInput = document.getElementById('tableData');

form.addEventListener('submit', function(e) {
    const table = document.getElementById('myTable');
    let data = [];

    // Get headers, omitting the last header
    let headers = [];
    let headerCells = table.querySelectorAll("thead th");

    // Push the modified headers into data
    data.push(headers);

    // Get rows, omitting the last column
    table.querySelectorAll("tbody tr").forEach(tr => {
        let row = [];
        let cells = tr.querySelectorAll("td");

        // Loop through the cells, but omit the last column
        cells.forEach((td, index) => {
            if (index < cells.length) { // Skip the last column
                row.push(td.innerText.trim());
            }
        });

        // Push the row into data
        data.push(row);
    });

    // Convert to JSON string and send
    tableDataInput.value = JSON.stringify(data);
});


document.getElementById('export-excel')?.addEventListener('click', function() {
    // Get the HTML content from the printable area
    var printableArea = document.getElementById('outprint');

    // Create a new workbook
    var wb = XLSX.utils.book_new();

    // Convert the table to sheet
    var ws = XLSX.utils.table_to_sheet(printableArea);

    // Adjust column widths to fit content (you can adjust this for specific columns if needed)
    var range = XLSX.utils.decode_range(ws['!ref']);  // Get range of the sheet (e.g., 'A1:Z100')
    for (var col = range.s.c; col <= range.e.c; col++) {
        var colWidth = 10; // Default width
        for (var row = range.s.r; row <= range.e.r; row++) {
            var cell = ws[XLSX.utils.encode_cell({r: row, c: col})];
            if (cell && cell.v) {
                // Set the column width based on the longest value in the column
                colWidth = Math.max(colWidth, (cell.v.toString().length + 2));  // Length of content + padding
            }
        }
        // Set the column width for the column (e.g., column 'A' would be 10, 'B' 12, etc.)
        ws['!cols'] = ws['!cols'] || [];
        ws['!cols'][col] = { wpx: colWidth * 7 };  // Adjust wpx for better fit
    }

    // Add the printable area content as a sheet
    XLSX.utils.book_append_sheet(wb, ws, "Sheet1");

    // Export to Excel (with filename 'student_profile.xlsx')
    XLSX.writeFile(wb, 'student_profile.xlsx');
});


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
