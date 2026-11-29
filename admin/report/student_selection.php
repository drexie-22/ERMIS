<?php
require_once __DIR__ . '/report_data.php';

$reportId = isset($_GET['reportId']) ? (int)$_GET['reportId'] : 0; if ($reportId===3) { require __DIR__.'/profile_selection.php'; return; }
$courseId = isset($_GET['courseId']) ? (int)$_GET['courseId'] : 0;
$allowedReports = array(1 => 'promotional_report', 2 => 'enrollment_report', 3 => 'student_profile');
$course = $courseId > 0 ? rmis_report_course($conn, $courseId) : null;
$years = ($course && isset($allowedReports[$reportId]))
    ? rmis_report_batch_years($conn, $reportId, $courseId, $course['name'])
    : array();
?>

<style>
.report-batch-card .card-header { border-bottom: 2px solid #244b74; }
.report-batch-table thead th {
    background: #23384d;
    color: #fff;
    border-color: #40566d;
    font-size: .78rem;
    letter-spacing: .04em;
    text-transform: uppercase;
}
.report-batch-table td { vertical-align: middle; }
.report-batch-table tbody tr:hover { background: #f1f6fb; }
</style>

<div class="card card-outline card-primary rounded-0 shadow-sm report-batch-card">
    <div class="card-header">
        <h3 class="card-title mb-0"><?= rmis_report_h($course ? $course['name'] : 'Report batches') ?></h3>
    </div>
    <div class="card-body">
        <?php if (!$course || !isset($allowedReports[$reportId])): ?>
            <div class="alert alert-warning mb-0" role="alert">The requested report or course could not be found.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-bordered table-hover report-batch-table mb-0">
                    <colgroup><col><col style="width: 8rem"></colgroup>
                    <thead>
                        <tr><th scope="col">Batch</th><th scope="col" class="text-center">Action</th></tr>
                    </thead>
                    <tbody>
                        <?php if (empty($years)): ?>
                            <tr><td colspan="2" class="text-center text-muted py-4">No academic-year batches are available for this course.</td></tr>
                        <?php else: ?>
                            <?php foreach ($years as $academicYear): ?>
                                <tr>
                                    <td>Academic Year, <?= rmis_report_h($academicYear) ?></td>
                                    <td class="text-center">
                                        <a class="btn btn-flat btn-default btn-sm border"
                                           href="./?page=report/<?= rmis_report_h($allowedReports[$reportId]) ?>&amp;courseId=<?= $courseId ?>&amp;levelName=<?= rawurlencode($academicYear) ?>&amp;reportId=<?= $reportId ?>">
                                            <i class="fa fa-eye" aria-hidden="true"></i> View
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
$(function () {
    var $table = $('.report-batch-table');
    if ($table.length && $table.find('tbody tr').length > 1 && $.fn.DataTable) {
        $table.DataTable({
            columnDefs: [{ orderable: false, targets: 1 }],
            order: [[0, 'desc']],
            pageLength: 25
        });
    }
});
</script>
