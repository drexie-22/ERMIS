<?php if (!isset($reportFilters,$reportOptions,$reportRoute,$reportEscape)) return; ?>
<div class="card card-outline card-primary shadow-sm"><div class="card-body">
 <form method="get" class="row align-items-end">
  <input type="hidden" name="page" value="<?= $reportEscape($reportRoute) ?>">
  <?php foreach (array('academic_year'=>array('Academic Year','years'),'semester'=>array('Semester','semesters')) as $key=>$option): ?>
  <div class="col-md-3 mb-2"><label for="report-<?= $key ?>"><?= $option[0] ?></label><select class="form-control" id="report-<?= $key ?>" name="<?= $key ?>">
   <?php foreach ($reportOptions[$option[1]] as $row): ?><option value="<?= $reportEscape($row['value']) ?>" <?= $reportFilters[$key]===$row['value']?'selected':'' ?>><?= $reportEscape($row['value']) ?></option><?php endforeach; ?>
  </select></div>
  <?php endforeach; ?>
  <?php if ($reportRoute==='enrollment/report_statistics'): ?>
  <div class="col-md-4 mb-2"><label for="report-course">Course / Program</label><select class="form-control" id="report-course" name="course">
   <?php foreach ($reportOptions['courses'] as $row): ?><option value="<?= (int)$row['id'] ?>" <?= $reportFilters['course']===(int)$row['id']?'selected':'' ?>><?= $reportEscape($row['name']) ?></option><?php endforeach; ?>
  </select></div>
  <?php endif; ?>
  <div class="col-md-2 mb-2"><button class="btn btn-primary btn-block"><i class="fas fa-filter mr-1"></i>Apply Filters</button></div>
 </form>
</div></div>
