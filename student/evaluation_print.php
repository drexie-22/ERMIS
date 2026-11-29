<?php
require_once(__DIR__ . '/../config.php');

$request_id = (int)($_GET['request_id'] ?? 0);
$provided_token = (string)($_GET['token'] ?? '');
$user_id = (int)($_settings->userdata('id') ?? 0);
$user_type = (int)($_settings->userdata('type') ?? $_settings->userdata('login_type') ?? 0);
$session_token = (string)($_SESSION['enrollment_print_tokens'][$request_id] ?? '');
$has_submission_token = $request_id > 0 && $provided_token !== '' && $session_token !== '' && hash_equals($session_token, $provided_token);
$is_staff = $user_id > 0 && in_array($user_type, array(1, 2, 3), true);
$logged_student_id = $user_type === 5 ? (int)($_settings->userdata('student_list_id') ?? 0) : 0;

if ($request_id <= 0) {
    http_response_code(400);
    exit('<h2>Invalid enrollment request.</h2>');
}

$request_qry = $conn->query("SELECT er.*,
    CONCAT(st.lastname, ', ', st.firstname, IF(TRIM(COALESCE(st.middlename,'')) = '', '', CONCAT(' ', st.middlename))) AS student_name,
    st.student_id, st.course, st.year, st.college_name, st.course_name,
    CONCAT(ev_user.firstname,' ',ev_user.lastname) evaluator_name, ev.date_created AS evaluated_at
    FROM `enrollment_requests` er
    INNER JOIN `student_list` st ON er.student_id = st.id
    LEFT JOIN (
        SELECT e.request_id, e.actor_id, e.date_created
        FROM enrollment_evaluation_events e
        INNER JOIN (
            SELECT request_id, MAX(id) AS event_id
            FROM enrollment_evaluation_events
            WHERE event_type = 'completed_and_forwarded'
            GROUP BY request_id
        ) latest ON latest.event_id = e.id
    ) ev ON ev.request_id = er.id
    LEFT JOIN `users` ev_user ON ev_user.id = ev.actor_id
    WHERE er.id = '{$request_id}' LIMIT 1");
$request = $request_qry ? $request_qry->fetch_assoc() : null;

if (!$request) {
    http_response_code(404);
    exit('<h2>Enrollment request not found.</h2>');
}

$owns_request = $logged_student_id > 0 && $logged_student_id === (int)$request['student_id'];
if (!$is_staff && !$owns_request && !$has_submission_token) {
    http_response_code(403);
    exit('<h2>You are not authorized to print this enrollment assessment.</h2>');
}

// Both physical copies use this one saved-data query. No curriculum query or
// insert is performed when printing or reprinting.
$subjects = array();
$total_units = 0;
$subjects_qry = $conn->query("SELECT sbl.id, sbl.code, sbl.title, sbl.unit
    FROM `enrollment_request_subjects` ers
    INNER JOIN `subject_list` sbl ON ers.subject_code = sbl.id
    WHERE ers.request_id = '{$request_id}' AND ers.selection_status <> 'removed' ORDER BY ers.id");
if ($subjects_qry) {
    while ($subject = $subjects_qry->fetch_assoc()) {
        $subject['unit'] = (int)$subject['unit'];
        $total_units += $subject['unit'];
        $subjects[] = $subject;
    }
}

$school_name = $_settings->info('school_name') ?: $_settings->info('name');
$school_office = $_settings->info('school_office') ?: "Registrar's Office";
$school_address = $_settings->info('school_address') ?: '';
$logo = $_settings->info('logo') ? validate_image($_settings->info('logo')) : base_url . 'dist/img/logo.png';
$identifier_label = trim((string)$request['student_id']) !== '' ? 'Student ID' : 'Application No.';
$identifier_value = trim((string)$request['student_id']) !== '' ? $request['student_id'] : 'ENR-' . str_pad((string)$request_id, 6, '0', STR_PAD_LEFT);

function assessment_copy($copy_label, $request, $subjects, $total_units, $school_name, $school_office, $school_address, $logo, $identifier_label, $identifier_value) {
?>
<section class="assessment-copy">
    <header class="document-header">
        <img src="<?= htmlspecialchars($logo) ?>" alt="School logo">
        <div>
            <div class="school-name"><?= htmlspecialchars($school_name) ?></div>
            <div class="school-office"><?= htmlspecialchars($school_office) ?></div>
            <?php if ($school_address !== ''): ?><div class="school-address"><?= htmlspecialchars($school_address) ?></div><?php endif; ?>
        </div>
    </header>
    <div class="document-title"><?= ($request['student_type']??'regular')==='transferee' ? 'TRANSFEREE EVALUATION FORM' : 'ENROLLMENT SUBJECT ASSESSMENT' ?></div>
    <div class="copy-label"><?= htmlspecialchars($copy_label) ?></div>
    <div class="student-grid">
        <div><b><?= htmlspecialchars($identifier_label) ?>:</b> <?= htmlspecialchars($identifier_value) ?></div>
        <div><b>Student Name:</b> <?= htmlspecialchars($request['student_name']) ?></div>
        <div><b>Student Type:</b> <?= ($request['student_type']??'regular')==='transferee' ? 'Transferee' : 'Regular' ?></div>
        <div><b>Course/Program:</b> <?= htmlspecialchars($request['course']) ?></div>
        <div><b>Year Level:</b> <?= htmlspecialchars($request['year']) ?></div>
        <div><b>Academic Year:</b> <?= htmlspecialchars($request['academic_year']) ?></div>
        <div><b>Semester:</b> <?= htmlspecialchars($request['semester']) ?></div>
        <div><b>Status:</b> <?= htmlspecialchars($request['status']) ?></div>
        <?php if(($request['student_type']??'regular')==='transferee'): ?>
        <div><b>Previous School:</b> <?= htmlspecialchars($request['college_name'] ?: 'Not provided') ?></div>
        <div><b>Previous Course:</b> <?= htmlspecialchars($request['course_name'] ?: 'Not provided') ?></div>
        <div><b>Evaluator:</b> <?= htmlspecialchars($request['evaluator_name'] ?: 'Pending') ?></div>
        <div><b>Evaluation Date:</b> <?= $request['evaluated_at'] ? date('M d, Y',strtotime($request['evaluated_at'])) : 'Pending' ?></div>
        <?php endif; ?>
    </div>
    <table class="subject-table">
        <thead><tr><th class="check-col">Check</th><th class="code-col">Subject Code</th><th>Subject Description</th><th class="unit-col">Units</th></tr></thead>
        <tbody>
        <?php if (empty($subjects)): ?>
            <tr><td colspan="4" class="empty-row">No subjects are saved on this enrollment request.</td></tr>
        <?php else: foreach ($subjects as $subject): ?>
            <tr><td class="check-cell"><span class="print-checkbox" aria-hidden="true"></span></td><td><?= htmlspecialchars($subject['code']) ?></td><td><?= htmlspecialchars($subject['title']) ?></td><td class="units"><?= (int)$subject['unit'] ?></td></tr>
        <?php endforeach; endif; ?>
        </tbody>
        <tfoot><tr><td colspan="3">TOTAL UNITS</td><td class="units"><?= (int)$total_units ?></td></tr></tfoot>
    </table>
    <div class="verification">
        <div><span>Checked by:</span><span class="write-line"></span></div>
        <div class="coordinator-label">Enrollment Coordinator</div>
        <div><span>Date:</span><span class="date-line"></span></div>
    </div>
</section>
<?php } ?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Enrollment Subject Assessment - <?= htmlspecialchars($request['student_name']) ?></title>
<style>
*{box-sizing:border-box}body{margin:0;padding:18px;background:#eee;color:#000;font-family:Arial,Helvetica,sans-serif}.assessment-page{width:8in;min-height:10.5in;margin:0 auto;padding:.08in .18in;background:#fff;box-shadow:0 2px 12px rgba(0,0,0,.18)}.assessment-copy{height:5.08in;padding:.04in .08in;break-inside:avoid;page-break-inside:avoid;overflow:visible}.document-header{display:flex;align-items:center;justify-content:center;min-height:.48in;border-bottom:1.5px solid #000;padding-bottom:3px;text-align:center}.document-header img{width:.45in;height:.45in;object-fit:contain;margin-right:8px}.school-name{font-size:10pt;font-weight:700;text-transform:uppercase}.school-office{font-size:8pt;font-weight:700}.school-address{font-size:6.8pt}.document-title{margin-top:4px;text-align:center;font-size:9.5pt;font-weight:700;letter-spacing:.7px}.copy-label{text-align:center;font-size:8pt;font-weight:700;margin:1px 0 4px}.student-grid{display:grid;grid-template-columns:1fr 1.65fr;gap:2px 12px;margin-bottom:4px;font-size:7.4pt}.student-grid div{border-bottom:1px solid #999;padding:1px 2px;min-width:0}table{width:100%;border-collapse:collapse;table-layout:fixed}.subject-table{font-size:7.2pt}.subject-table th,.subject-table td{border:1px solid #000;padding:2px 4px;line-height:1.12;vertical-align:middle;overflow-wrap:anywhere}.subject-table th{text-align:center;font-weight:700}.check-col{width:.47in}.code-col{width:1.25in}.unit-col{width:.48in}.check-cell,.units{text-align:center}.print-checkbox{display:inline-block;width:10px;height:10px;border:1.5px solid #000;background:#fff;vertical-align:middle}.subject-table tfoot td{font-weight:700;text-align:right}.subject-table tfoot .units{text-align:center}.empty-row{text-align:center;padding:7px!important}.verification{display:grid;grid-template-columns:1fr .72in;column-gap:18px;margin-top:7px;font-size:7.2pt;align-items:end}.verification>div:first-child{grid-column:1;display:flex;gap:5px}.write-line{flex:1;border-bottom:1px solid #000}.coordinator-label{grid-column:1;text-align:center;padding-top:2px}.verification>div:last-child{grid-column:2;grid-row:1;display:flex;gap:4px}.date-line{flex:1;border-bottom:1px solid #000}.cut-line{height:.18in;border-top:1px dashed #000;display:flex;justify-content:center;align-items:flex-start;font-size:6.5pt;letter-spacing:1px}.cut-line span{background:#fff;padding:0 8px;transform:translateY(-50%)}.screen-actions{text-align:center;margin:16px}.screen-actions button{border:0;padding:10px 20px;margin:0 4px;cursor:pointer;color:#fff;background:#343a40}.screen-actions .close{background:#6c757d}
@page{size:letter portrait;margin:.25in}@media print{body{padding:0;background:#fff;print-color-adjust:exact;-webkit-print-color-adjust:exact}.assessment-page{width:8in;min-height:10.5in;margin:0;padding:.08in .18in;box-shadow:none}.screen-actions{display:none!important}.subject-table tr,.verification,.document-header{break-inside:avoid;page-break-inside:avoid}}
</style></head><body>
<main class="assessment-page">
<?php assessment_copy("REGISTRAR'S COPY", $request, $subjects, $total_units, $school_name, $school_office, $school_address, $logo, $identifier_label, $identifier_value); ?>
<div class="cut-line"><span>CUT HERE</span></div>
<?php assessment_copy("CASHIER'S COPY", $request, $subjects, $total_units, $school_name, $school_office, $school_address, $logo, $identifier_label, $identifier_value); ?>
</main>
<div class="screen-actions"><button type="button" onclick="window.print()">PRINT ASSESSMENT</button><button type="button" class="close" onclick="window.close()">CLOSE</button></div>
<script>window.addEventListener('load',function(){window.setTimeout(function(){window.print()},250)});</script>
</body></html>
