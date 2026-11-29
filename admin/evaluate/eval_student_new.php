<?php
if (!isset($_settings) || !in_array((int)$_settings->userdata('type'), array(1, 3), true)
    || (int)$_settings->userdata('login_type') !== (int)$_settings->userdata('type')) {
    http_response_code(403);
    echo '<p>Access denied.</p>';
    return;
}
require_once __DIR__ . '/../../classes/EvaluationFormData.php';
$studentId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, array('options' => array('min_range' => 1)));
$formData = $studentId ? EvaluationFormData::load($conn, $studentId) : null;
if (!$formData) {
    http_response_code(404);
    echo '<p>Student record not found.</p>';
    return;
}
$student = $formData['student'];
$isEvaluator = (int)$_settings->userdata('type') === 3;
$esc = static function ($value) { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8'); };
$identity = static function ($key, $fallback) {
    return isset($_SESSION['system_info'][$key]) && $_SESSION['system_info'][$key] !== ''
        ? $_SESSION['system_info'][$key] : $fallback;
};
$schoolName = $identity('school_name', 'SAINT JOHN BOSCO COLLEGE OF NORTHERN LUZON, INC.');
$schoolOffice = $identity('school_office', "Registrar's Office");
$schoolAddress = $identity('school_address', 'Lingsat, City of San Fernando, La Union 2500');
$schoolEmail = $identity('school_email', 'saintjohnbosco_registrar@yahoo.com');
$schoolTel = $identity('school_tel', '(072) 700 3014');
$schoolMobile = $identity('school_mobile', '+639081438871');
$schoolTagline = $identity('school_tagline', 'Excellence, Leadership and Service');
$evalLogo = validate_image($identity('logo', 'uploads/logo-1.png'));
$context = array();
foreach (array('year', 'yearId', 'courseId') as $key) {
    if (isset($_GET[$key]) && is_scalar($_GET[$key])) $context[$key] = (string)$_GET[$key];
}
$link = static function ($page, $parameters) use ($context) {
    return './?' . http_build_query(array_merge(array('page' => $page), $parameters, $context));
};
$nstpBlock = null;
foreach ($formData['blocks'] as $index => $block) {
    if (preg_match('/^(1|1st|first)(\s|$)/i', trim((string)$block['year_level']))
        && preg_match('/^(2|2nd|second)(\s|$)/i', trim((string)$block['semester']))) {
        $nstpBlock = $index;
        break;
    }
}
$birthDate = '';
if (!empty($student['dob']) && $student['dob'] !== '0000-00-00') {
    $birthTimestamp = strtotime($student['dob']);
    if ($birthTimestamp !== false) $birthDate = date('F j, Y', $birthTimestamp);
}
?>
<style>
#evaluation-workspace .eval-toolbar { display:flex; flex-wrap:wrap; gap:6px; align-items:center; padding:12px 0; }
#evaluation-workspace .eval-toolbar h1 { font-size:18px; margin:0 auto 0 0; }
#evaluation-workspace .eval-scroll { overflow-x:auto; background:#fff; }
#evaluation-workspace .eval-form { box-sizing:border-box; width:100%; min-width:980px; max-width:1180px; margin:0 auto; padding:22px; background:#fff; color:#000; font-family:'Arial Narrow',Arial,Helvetica,sans-serif; font-size:14px; line-height:1.2; }
#evaluation-workspace .eval-header { display:grid; grid-template-columns:120px 1fr 92px; gap:14px; align-items:center; padding:0 8px 10px; background:linear-gradient(to bottom,#fff 50%, #61eb5f 50%); }
#evaluation-workspace .eval-school { grid-column:1 / -1; grid-row:1; justify-self:center; display:grid; grid-template-columns:120px minmax(0,1fr); gap:14px; align-items:center; width:max-content; max-width:calc(100% - 212px); text-align:left; }
#evaluation-workspace .eval-logo { width:118px; height:118px; object-fit:contain; }
#evaluation-workspace .school-name { font-size:24px; font-weight:800; line-height:1.05; }
#evaluation-workspace .school-office { font-size:17px; text-decoration:underline; margin:4px 0; }
#evaluation-workspace .school-contact { font-size:11px; line-height:1.25; }
#evaluation-workspace .eval-qr { grid-column:3; grid-row:1; align-self:end; padding-bottom:7px; }
#evaluation-workspace #eval-qrcode { width:78px; height:78px; }
#evaluation-workspace .school-tagline { grid-column:2 / 4; font-size:11px; font-style:italic; text-align:right; margin-top:-12px; }
#evaluation-workspace .eval-program { margin:16px 0 0; font-size:17px; text-align:center; font-weight:bold; text-transform:uppercase; }
#evaluation-workspace .eval-title { margin:0 0 22px; font-size:17px; text-align:center; font-weight:bold; }
#evaluation-workspace .eval-student-info { display:grid; grid-template-columns:1.12fr 1fr; gap:22px; margin:0 8px 23px; }
#evaluation-workspace .info-column { display:grid; align-content:start; gap:5px; }
#evaluation-workspace .info-line { display:grid; grid-template-columns:175px minmax(0,1fr); gap:5px; align-items:baseline; }
#evaluation-workspace .info-column:last-child .info-line { grid-template-columns:145px minmax(0,1fr); }
#evaluation-workspace .info-label { font-weight:bold; }
#evaluation-workspace .info-value { border-bottom:1px solid #333; min-height:18px; overflow-wrap:anywhere; }
#evaluation-workspace .eval-block { position:relative; padding-left:27px; margin-bottom:12px; break-inside:avoid; page-break-inside:avoid; }
#evaluation-workspace .eval-block-short .eval-table { height:180px; }
#evaluation-workspace .eval-period { position:absolute; left:0; top:0; bottom:0; width:28px; border:1px solid #222; display:flex; justify-content:center; align-items:center; }
#evaluation-workspace .eval-period span { writing-mode:vertical-rl; transform:rotate(180deg); text-align:center; font-weight:bold; font-size:12px; padding:5px 0; }
#evaluation-workspace .eval-table { width:100%; border-collapse:collapse; table-layout:fixed; font-size:14px; line-height:1.15; margin:0; }
#evaluation-workspace .eval-table th, #evaluation-workspace .eval-table td { border:1px solid #222; padding:3px 4px; vertical-align:middle; word-break:normal; overflow-wrap:normal; hyphens:none; }
#evaluation-workspace .eval-table th { font-weight:bold; text-align:center; height:37px; }
#evaluation-workspace .eval-table td { height:24px; }
#evaluation-workspace .eval-table .ctr { text-align:center; }
#evaluation-workspace .eval-table .eval-total td { font-weight:bold; }
#evaluation-workspace .eval-table .eval-total .total-void { border:0; padding:0; }
#evaluation-workspace .eval-gwa { display:flex; align-items:end; gap:35px; margin:28px 8px 22px; font-weight:bold; break-inside:avoid; }
#evaluation-workspace .gwa-label { max-width:200px; }
#evaluation-workspace .gwa-value { display:inline-block; min-width:145px; min-height:20px; text-align:center; border-bottom:1px solid #222; }
#evaluation-workspace .eval-empty { margin:24px 8px; }
@media print {
    @page { size:A4 portrait; margin:9mm; }
    body.eval-print, body.eval-print .wrapper, body.eval-print .content-wrapper,
    body.eval-print .content, body.eval-print .container-fluid { margin:0 !important; padding:0 !important; width:auto !important; min-height:0 !important; height:auto !important; background:#fff !important; }
    body.eval-print > :not(.wrapper), body.eval-print .wrapper > :not(.content-wrapper),
    body.eval-print .content-wrapper > :not(.content), body.eval-print .content > :not(.container-fluid),
    body.eval-print .container-fluid > :not(#evaluation-workspace), #evaluation-workspace .eval-toolbar { display:none !important; }
    body.eval-print .content-wrapper { margin-left:0 !important; }
    #evaluation-workspace .eval-scroll { overflow:visible; }
    #evaluation-workspace .eval-form { min-width:0; max-width:none; padding:0; font-size:9.5pt; }
    #evaluation-workspace .eval-header { grid-template-columns:23mm 1fr 17mm; gap:2mm; padding:0 1mm 2mm; print-color-adjust:exact; -webkit-print-color-adjust:exact; }
    #evaluation-workspace .eval-school { grid-template-columns:23mm minmax(0,1fr); gap:2mm; max-width:calc(100% - 38mm); }
    #evaluation-workspace .eval-logo { width:23mm; height:25mm; }
    #evaluation-workspace .school-name { font-size:16pt; }
    #evaluation-workspace .school-office { font-size:10pt; margin:1mm 0; }
    #evaluation-workspace .school-contact { font-size:7.5pt; }
    #evaluation-workspace #eval-qrcode, #evaluation-workspace #eval-qrcode img, #evaluation-workspace #eval-qrcode canvas { width:16mm !important; height:16mm !important; }
    #evaluation-workspace .school-tagline { font-size:7.5pt; margin-top:-1mm; }
    #evaluation-workspace .eval-program, #evaluation-workspace .eval-title { font-size:11pt; }
    #evaluation-workspace .eval-program { margin-top:3mm; }
    #evaluation-workspace .eval-title { margin-bottom:4mm; }
    #evaluation-workspace .eval-student-info { gap:4mm; margin:0 1mm 4mm; font-size:8.5pt; }
    #evaluation-workspace .info-column { gap:1mm; }
    #evaluation-workspace .info-line { grid-template-columns:37mm minmax(0,1fr); gap:1mm; }
    #evaluation-workspace .info-column:last-child .info-line { grid-template-columns:31mm minmax(0,1fr); }
    #evaluation-workspace .info-value { min-height:3.8mm; }
    #evaluation-workspace .eval-block { padding-left:5mm; margin-bottom:2.5mm; }
    #evaluation-workspace .eval-block-short .eval-table { height:38mm; }
#evaluation-workspace .eval-period { width:calc(5mm + 1px); }
    #evaluation-workspace .eval-period span { font-size:8pt; }
    #evaluation-workspace .eval-table { font-size:9.5pt; }
    #evaluation-workspace .eval-table th, #evaluation-workspace .eval-table td { padding:0.6mm 0.7mm; height:auto; }
    #evaluation-workspace .eval-table th { height:7mm; font-size:8.5pt; }
    #evaluation-workspace .eval-table tr { break-inside:avoid; page-break-inside:avoid; }
    #evaluation-workspace .eval-table thead { display:table-header-group; }
    #evaluation-workspace .eval-gwa { margin-top:6mm; }
}
</style>
<div id="evaluation-workspace">
    <div class="eval-toolbar">
        <h1>EVALUATION</h1>
        <a class="btn btn-sm btn-warning btn-flat" href="<?= $esc($link('evaluate/eval_history', array('studentId' => $studentId))) ?>"><i class="fa fa-tasks" aria-hidden="true"></i> Evaluation History</a>
        <a class="btn btn-sm btn-primary btn-flat" href="<?= $esc($link('evaluate/manage_eval', array('id' => $studentId))) ?>"><i class="fa fa-edit" aria-hidden="true"></i> Edit</a>
        <?php if ($isEvaluator && ($student['student_type'] ?? '') === 'transferee'): ?>
        <button type="button" class="btn btn-sm btn-primary btn-flat" onclick="uni_modal('Transferred / Previous School Grades','evaluate/transferee_grades.php?student_id=<?= (int)$studentId ?>','large')">Edit Transferee Grades</button>
        <?php endif; ?>
        <button type="button" class="btn btn-sm btn-success btn-flat" onclick="window.print()"><i class="fa fa-print" aria-hidden="true"></i> Print</button>
        <a class="btn btn-default border btn-sm btn-flat" href="<?= $esc($isEvaluator ? './?page=students' : $link('students/view_student', array('id' => $studentId))) ?>"><?= $isEvaluator ? 'Back to Student Lists' : 'Back to Student Details' ?></a>
    </div>
    <div class="eval-scroll" tabindex="0" role="region" aria-label="Evaluation form">
    <article class="eval-form">
        <header class="eval-header">
            <div class="eval-school">
                <img class="eval-logo" src="<?= $esc($evalLogo) ?>" alt="School logo">
                <div>
                    <div class="school-name"><?= $esc($schoolName) ?></div>
                    <div class="school-office"><?= $esc($schoolOffice) ?></div>
                    <div class="school-contact"><?= $esc($schoolAddress) ?><br>Email: <?= $esc($schoolEmail) ?><br>Tel: <?= $esc($schoolTel) ?><br>Mobile: <?= $esc($schoolMobile) ?></div>
                </div>
            </div>
            <div class="eval-qr"><div id="eval-qrcode" aria-label="Evaluation record link"></div></div>
            <div class="school-tagline"><?= $esc($schoolTagline) ?></div>
        </header>
        <div class="eval-program"><?= $esc($student['course'] ?? '') ?></div>
        <h2 class="eval-title">EVALUATION</h2>
        <div class="eval-student-info">
            <div class="info-column">
                <div class="info-line"><span class="info-label">NAME:</span><span class="info-value"><?= $esc($student['fullname'] ?? '') ?></span></div>
                <div class="info-line"><span class="info-label">ADDRESS:</span><span class="info-value"><?= $esc($student['permanent_address'] ?? '') ?></span></div>
                <div class="info-line"><span class="info-label">DATE OF BIRTH:</span><span class="info-value"><?= $esc($birthDate) ?></span></div>
                <div class="info-line"><span class="info-label">ADMISSION CREDENTIAL/S:</span><span class="info-value"><?= $esc($student['admission_cred'] ?? '') ?></span></div>
            </div>
            <div class="info-column">
                <div class="info-line"><span class="info-label">STUDENT NO.:</span><span class="info-value"><?= $esc($student['student_id'] ?? '') ?></span></div>
                <div class="info-line"><span class="info-label">PLACE OF BIRTH:</span><span class="info-value"><?= $esc($student['birthplace'] ?? '') ?></span></div>
                <div class="info-line"><span class="info-label">DATE OF ADMISSION:</span><span class="info-value"><?= $esc($formData['admission']) ?></span></div>
                <?php if ($nstpBlock === null): ?>
                <div class="info-line"><span class="info-label">NSTP NO.:</span><span class="info-value"><?= $esc($student['nstp_number'] ?? '') ?></span></div>
                <?php endif; ?>
            </div>
        </div>
        <?php if (!$formData['blocks']): ?><p class="eval-empty">No applicable curriculum subjects are recorded for this student's program.</p><?php endif; ?>
        <?php foreach ($formData['blocks'] as $index => $block): ?>
        <section class="eval-block<?= count($block['rows']) <= 4 ? ' eval-block-short' : '' ?>" aria-label="<?= $esc($block['label']) ?>">
            <div class="eval-period"><span><?= $esc($block['label']) ?></span></div>
            <table class="eval-table" aria-label="<?= $esc($block['label']) ?> subjects">
                <colgroup><col style="width:10%"><col style="width:30%"><col style="width:5%"><col style="width:6%"><col style="width:5%"><col style="width:5%"><col style="width:10%"><col style="width:10%"><col style="width:9%"><col style="width:10%"></colgroup>
                <thead><tr><th scope="col">Course Code</th><th scope="col">Course Description</th><th scope="col">Units</th><th scope="col">Final Grade</th><th scope="colgroup" colspan="2">Re-Enrolled</th><th scope="colgroup" colspan="2">Semester, Academic Year</th><th scope="col">Completion</th><th scope="col">Pre-Requisite</th></tr></thead>
                <tbody>
                <?php foreach ($block['rows'] as $row): ?>
                    <tr>
                        <td><?= $esc($row['code']) ?></td><td><?= $esc($row['title']) ?></td>
                        <td class="ctr"><?= $esc($row['unit']) ?></td><td class="ctr"><?= $esc($row['final_grade']) ?></td>
                        <td class="ctr"><?= $esc($row['reenroll_1']) ?></td><td class="ctr"><?= $esc($row['reenroll_2']) ?></td>
                        <td class="ctr"><?= $esc($row['actual_semester']) ?></td><td class="ctr"><?= $esc($row['actual_academic_year']) ?></td>
                        <td class="ctr"><?= $esc($row['completion']) ?></td><td class="ctr"><?= $esc($row['prerequisite']) ?></td>
                    </tr>
                <?php endforeach; ?>
                    <tr class="eval-total"><td colspan="2"><?php if ($index === $nstpBlock): ?>NSTP NO: <?= $esc($student['nstp_number'] ?? '') ?><?php endif; ?></td><td class="ctr"><?= $esc($block['units']) ?></td><td class="ctr"><?= $esc($block['gwa']) ?></td><td colspan="6" class="total-void"></td></tr>
                </tbody>
            </table>
        </section>
        <?php endforeach; ?>
        <div class="eval-gwa"><span class="gwa-label">GENERAL WEIGHTED AVERAGE:</span><span class="gwa-value"><?= $esc($formData['overall_gwa']) ?></span></div>
    </article>
    </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
(function () {
    document.body.classList.add('eval-print');
    var element = document.getElementById('eval-qrcode');
    if (element && typeof QRCode !== 'undefined') {
        new QRCode(element, {text: window.location.href, width: 78, height: 78, correctLevel: QRCode.CorrectLevel.M});
    }
})();
</script>
<?php ?>