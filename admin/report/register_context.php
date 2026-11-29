<?php
require_once __DIR__ . '/../../config.php';
if (!isset($reportKind) || !in_array($reportKind, array('promotion', 'enrollment'), true)) {
    http_response_code(400);
    exit('Invalid report.');
}
if (!in_array((int) $_settings->userdata('type'), $reportKind === 'promotion' ? array(1) : array(1, 2), true)) {
    http_response_code(403);
    exit('Access denied.');
}
require_once __DIR__ . '/report_data.php';
// Shared by the screen and XLSX endpoint; no independent export query.

$courseId = isset($_GET['courseId']) ? (int) $_GET['courseId'] : 0;
$reportId = isset($_GET['reportId']) ? (int) $_GET['reportId'] : ($reportKind === 'promotion' ? 1 : 2);
$academicYearLabel = isset($_GET['levelName']) ? trim((string) $_GET['levelName']) : '';
$academicYear = preg_replace('/\s+/', '', $academicYearLabel);
$semesterOptions = array('First Semester', 'Second Semester', 'Third Semester', 'Summer');
$yearOptions = array('1st Year', '2nd Year', '3rd Year', '4th Year');
$semester = isset($_GET['semester']) && in_array($_GET['semester'], $semesterOptions, true) ? $_GET['semester'] : 'First Semester';
$yearLevel = isset($_GET['year_level']) && in_array($_GET['year_level'], $yearOptions, true) ? $_GET['year_level'] : '';
$sectionId = 0;
$course = $courseId ? rmis_report_course($conn, $courseId) : null;
$school = rmis_report_school($conn);

$rows = array();
if ($course && $academicYear !== '') {
    $rows = $reportKind === 'promotion'
        ? rmis_report_promotion_rows($conn, $courseId, $course['name'], $academicYear, $semester, $yearLevel)
        : rmis_report_enrollment_rows($conn, $courseId, $course['name'], $academicYear, $semester, $yearLevel, 0);
}
$queryFailed = $rows === false;
$rows = $queryFailed ? array() : $rows;
$matrix = rmis_report_subject_matrix($conn, $rows, $academicYear, $semester, $reportKind === 'promotion');
$subjectSlots = max(1, count($matrix['subjects']));
$signatories = rmis_report_assigned_signatories($conn, $academicYear, $semester, $reportKind);
$preparer = $signatories['prepared']['name'] !== '' ? array(array('whole_name' => $signatories['prepared']['name'])) : array();
$checker = $signatories['checked']['name'] !== '' ? array(array('whole_name' => $signatories['checked']['name'])) : array();


$institutionCode = (string) $_settings->info('school_code');
