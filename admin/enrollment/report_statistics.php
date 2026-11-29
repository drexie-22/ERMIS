<?php
require(__DIR__.'/statistics_context.php');
if (!isset($reportFilters)) return;
$reportRoute='enrollment/report_statistics';
foreach ($reportOptions['courses'] as $courseOption) if ((int)$courseOption['id']===$reportFilters['course']) $reportCourse=$courseOption;
$report=$reportService->report($reportFilters,$reportCourse,$reportEnrollees);
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
 <h2 class="mb-1">Enrollment Data</h2>
 <a class="btn btn-success" href="<?= base_url ?>admin/enrollment/export_statistics.php?<?= $reportEscape(http_build_query($reportFilters)) ?>"><i class="fas fa-file-excel mr-1"></i>Export to Excel</a>
</div>
<?php include(__DIR__.'/statistics_filters.php'); ?>
<div class="card card-outline card-primary shadow-sm"><div class="card-body">
 <div class="text-center mb-4"><h4>ENROLLMENT DATA</h4><h5><?= $reportEscape(strtoupper($reportCourse['name'])) ?></h5><div>Academic Year <?= $reportEscape($reportFilters['academic_year']) ?></div><div><?= $reportEscape($reportFilters['semester']) ?></div></div>
 <?php if (!$report['counts']): ?><p class="text-muted">No year levels are configured for this program.</p><?php endif; ?>
 <?php if ($report['totals']['unclassified']): ?><div class="alert alert-warning"><?= (int)$report['totals']['unclassified'] ?> enrolled student(s) have an unclassified Sex value. They are included in Total but cannot be assigned to Male or Female.</div><?php endif; ?>
 <div class="table-responsive"><table class="table table-sm table-bordered table-striped text-center" id="enrollment-statistics-report">
  <thead><tr class="bg-gradient-dark text-light"><?php foreach ($report['counts'] as $year=>$count): ?><th colspan="3"><?= $reportEscape(strtoupper($year)) ?></th><?php endforeach; ?><th colspan="2">SUBTOTAL ENROLLEES</th><th>TOTAL</th></tr>
  <tr><?php foreach ($report['counts'] as $count): ?><th>Male</th><th>Female</th><th>Total</th><?php endforeach; ?><th>Male</th><th>Female</th><th>Total</th></tr></thead>
  <tbody><tr><?php foreach ($report['counts'] as $count): ?><td><?= $count['male'] ?></td><td><?= $count['female'] ?></td><td class="table-success font-weight-bold"><?= $count['total'] ?></td><?php endforeach; ?><td><?= $report['totals']['male'] ?></td><td><?= $report['totals']['female'] ?></td><td class="table-success font-weight-bold"><?= $report['totals']['total'] ?></td></tr></tbody>
 </table></div>
 <div class="row mt-5"><div class="col-sm-6"><p>Prepared by:</p><p class="mt-4 mb-0 font-weight-bold"><?= $reportEscape($report['personnel']['prepared_by']) ?></p><p>Enrollment Coordinator</p></div><div class="col-sm-6"><p>Noted by:</p><p class="mt-4 mb-0 font-weight-bold"><?= $reportEscape($report['personnel']['noted_by']) ?></p><p>College Registrar</p></div></div>
</div></div>
