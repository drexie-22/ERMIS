<?php
require(__DIR__.'/statistics_context.php');
if (!isset($reportFilters)) exit;
require_once(__DIR__.'/statistics_workbook.php');
foreach ($reportOptions['courses'] as $courseOption) if ((int)$courseOption['id']===$reportFilters['course']) $reportCourse=$courseOption;
$report=$reportService->report($reportFilters,$reportCourse,$reportEnrollees);
$book=enrollment_statistics_workbook($report);
if (ob_get_length()) ob_end_clean();
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="enrollment_statistics_'.(int)$reportCourse['id'].'_'.preg_replace('/[^a-zA-Z0-9_-]/','_',$reportFilters['academic_year'].'_'.$reportFilters['semester']).'.xlsx"');
header('Cache-Control: private, no-store');
(new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save('php://output');
$book->disconnectWorksheets();
exit;
