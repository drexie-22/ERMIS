<?php
require_once __DIR__ . '/report_export.php';

$conn = rmis_export_database();
if (!$conn) {
    http_response_code(500);
    exit('The promotional report could not be exported. Please try again.');
}

$config = array(
    'sheet_title' => 'Promotional Report',
    'report_title' => 'Promotional Report',
    'course_name' => rmis_export_post_value('course_name'),
    'academic_year' => rmis_export_post_value('acadYear'),
    'semester' => rmis_export_post_value('semValue'),
    'headers' => array('No.', 'Student ID', 'Student Name', 'Course / Program', 'Year Level', 'Academic Year', 'Semester', 'GWA / Final Academic Result', 'Promotion Status'),
    'rows' => rmis_export_table_rows(isset($_POST['tableData']) ? $_POST['tableData'] : '', 9),
    'widths' => array('A' => 6, 'B' => 16, 'C' => 27, 'D' => 34, 'E' => 13, 'F' => 16, 'G' => 18, 'H' => 23, 'I' => 20),
    'school' => rmis_export_school($conn),
    'prepared_by' => rmis_export_signatories($conn, 3),
    'checked_by' => rmis_export_signatories($conn, 1),
    'prepared_role' => 'Academic Evaluator',
    'footnote' => '— = No approved numeric grades available for this period.',
    'filename' => 'promotional_report_' . date('Y-m-d_H-i-s') . '.xlsx'
);
$conn->close();
rmis_export_download($config);
