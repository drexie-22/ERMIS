<?php
require(__DIR__.'/statistics_context.php');
if (!isset($reportFilters)) return;
require_once(__DIR__.'/../report/report_export.php');
$school=rmis_export_school($conn);
$reportRoute='enrollment/tally';
$tally=$reportService->tally($reportOptions['courses'],$reportEnrollees);
$tallyWidth=1;
foreach ($tally['columns'] as $levels) $tallyWidth+=count($levels)+1;
?>
<h2 class="mb-3">Tally</h2>
<?php include(__DIR__.'/statistics_filters.php'); ?>
<div class="card card-outline card-primary shadow-sm"><div class="card-body">
 <div class="text-center mb-4"><h5><?= $reportEscape(strtoupper($school['school_name'] ?? '')) ?></h5><h4>DEGREE ENROLLEES – TALLY SHEET</h4><div><?= $reportEscape(strtoupper($reportFilters['semester']).', '.$reportFilters['academic_year']) ?></div></div>
 <?php if ($tally['undated']): ?><div class="alert alert-warning"><?= $tally['undated'] ?> approved enrollment(s) have no recorded approval date and cannot be placed on a dated row.</div><?php endif; ?>
 <?php if ($tally['unmapped']): ?><div class="alert alert-warning"><?= $tally['unmapped'] ?> approved enrollment(s) belong to a program outside the active Course List.</div><?php endif; ?>
 <div class="table-responsive"><table class="table table-bordered table-striped text-center" id="enrollment-tally">
  <thead><tr class="bg-gradient-dark text-light"><th rowspan="2" class="align-middle">DATE</th><?php foreach ($tally['columns'] as $courseName=>$levels): ?><th colspan="<?= count($levels)+1 ?>"><?= $reportEscape($courseName) ?></th><?php endforeach; ?></tr>
  <tr><?php foreach ($tally['columns'] as $levels): foreach ($levels as $level): ?><th class="text-nowrap"><?= $reportEscape(strtoupper($level)) ?></th><?php endforeach; ?><th class="table-success">TOTAL</th><?php endforeach; ?></tr></thead>
  <tbody><?php foreach ($tally['dates'] as $date=>$coursesOnDate): ?><tr><td class="text-nowrap text-left"><?= $reportEscape(date('F j, Y',strtotime($date))) ?></td><?php foreach ($tally['columns'] as $courseName=>$levels): $courseTotal=0; foreach ($levels as $level): $count=$coursesOnDate[$courseName][$level] ?? 0;$courseTotal+=$count; ?><td><?= $count ?></td><?php endforeach; ?><td class="table-success font-weight-bold"><?= $courseTotal ?></td><?php endforeach; ?></tr><?php endforeach; ?>
  <?php if (!$tally['dates']): ?><tr><td colspan="<?= $tallyWidth ?>" class="text-muted">No dated approved enrollments for this academic year and semester.</td></tr><?php endif; ?></tbody>
  <tfoot><tr class="font-weight-bold"><th>TOTAL</th><?php foreach ($tally['columns'] as $courseName=>$levels): $courseTotal=0;foreach ($levels as $level): $count=0;foreach ($tally['dates'] as $coursesOnDate) $count+=$coursesOnDate[$courseName][$level] ?? 0;$courseTotal+=$count; ?><td><?= $count ?></td><?php endforeach; ?><td class="table-success"><?= $courseTotal ?></td><?php endforeach; ?></tr></tfoot>
 </table></div>
 <p class="small text-muted mt-2 mb-0">Counts are based on successful enrollment approval dates for the selected academic period.</p>
</div></div>
