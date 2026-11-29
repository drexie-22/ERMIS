<?php
require_once(__DIR__.'/../../config.php');
if ((int)$_settings->userdata('type')!==2 || (int)$_settings->userdata('login_type')!==2) {
    http_response_code(403);exit('Access denied.');
}
require_once(__DIR__.'/../../classes/EnrollmentStatisticsReport.php');
$reportService=new EnrollmentStatisticsReport($conn);
$reportOptions=$reportService->options();
try { $reportFilters=$reportService->filters($_GET,$reportOptions); }
catch (InvalidArgumentException $error) {
    http_response_code(400);echo '<div class="alert alert-danger">'.htmlspecialchars($error->getMessage(),ENT_QUOTES,'UTF-8').'</div>';return;
}
$reportEnrollees=$reportService->enrollees($reportFilters['academic_year'],$reportFilters['semester']);
$reportEscape=function($value) { return htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8'); };
