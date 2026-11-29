<?php
$reportKind = $_GET['kind'] ?? '';
if (!in_array($reportKind, array('promotion', 'enrollment'), true)) {
    http_response_code(400); exit('Invalid report.');
}
require __DIR__ . '/register_context.php';
if ($queryFailed) { http_response_code(500); exit('Report data could not be loaded.'); }
require_once __DIR__ . '/register_workbook.php';
$book = rmis_register_workbook($reportKind, $rows, $matrix, $subjectSlots, array(
    'school'=>$school, 'course'=>$course, 'academic_year'=>$academicYearLabel, 'semester'=>$semester,
    'year_level'=>$yearLevel, 'institution_code'=>$institutionCode, 'signatories'=>$signatories, 'logo'=>$_settings->info('logo')
));
if (ob_get_length()) ob_end_clean();
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="'.$reportKind.'_report.xlsx"');
header('Cache-Control: private, no-store');
(new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save('php://output');
$book->disconnectWorksheets();
exit;
