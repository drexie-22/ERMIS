<?php
require_once(__DIR__.'/../../config.php');
if (!in_array((int)$_settings->userdata('type'), [1,2], true) || (int)$_settings->userdata('login_type') !== (int)$_settings->userdata('type')) {
    http_response_code(403);
    echo '<div class="alert alert-danger">Access denied.</div>';
    return;
}
require_once(__DIR__.'/../../classes/StudentRequirements.php');
$requirements = new StudentRequirements($conn);
$batch = str_replace(' ', '', trim((string)($_GET['batch'] ?? '')));
$course = trim((string)($_GET['course'] ?? ''));
$studentId = 0;
$batches = $requirements->batches();
$e = function($value) { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8'); };
$students = $batch !== '' ? $requirements->students($batch, $studentId, $course) : array();
if ($studentId && !$students) {
    http_response_code(404);
    echo '<div class="alert alert-danger">Student not found in the selected batch.</div>';
    return;
}
$types = $requirements->types();
$records = $requirements->records(array_column($students, 'id'));
?>

    
      <option value="">All Courses</option>
      <?php foreach ($requirements->courses() as $item): 
        $courseName = trim($item['name']);
        $isSelected = ($course === $courseName);
      ?>
        <option value="<?= $e($courseName) ?>" <?= $isSelected ? 'selected' : '' ?> data-year="<?= $e($item['year'] ?? '') ?>><?= $e($courseName) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="col-md-6">
    <label>Academic Year</label>
    
      <option value="">All Academic Years</option>
      <?php foreach ($batches as $item): 
        $isSelected = ($batch === $item['batch']);
      ?>
        <option value="<?= $e($item['batch']) ?>" <?= $isSelected ? 'selected' : '' ?> data-course="<?= $e($item['course'] ?? '') ?>><?= $e($item['batch']) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
</div>

<div class="card card-outline card-primary rounded-0 shadow">
if (($batch !== '' && !in_array($batch, array_column($batches, 'batch'), true)) || ($studentId && $batch === '')) {
    http_response_code(404);
    echo '<div class="alert alert-danger">Batch not found.</div>';
    return;
}
$students = $batch !== '' ? $requirements->students($batch, $studentId, $course) : array();
if ($studentId && !$students) {
    http_response_code(404);
    echo '<div class="alert alert-danger">Student not found in the selected batch.</div>';
    return;
}
$types = $requirements->types();
$records = $requirements->records(array_column($students, 'id'));
?>
<div class="card card-outline card-primary rounded-0 shadow">
 <div class="card-header">
  <h3 class="card-title">Student Requirements<?= $batch !== '' ? ' â€” Batch '.$e($batch) : '' ?></h3>
  <?php if ($batch !== ''): ?><div class="card-tools"><a class="btn btn-flat btn-sm btn-default border" href="<?= $e($url.($studentId ? '&batch='.urlencode($batch) : '')) ?>">Back to <?= $studentId ? 'Student List' : 'Batches' ?></a></div><?php endif; ?>
 </div>
 <div class="card-body">
 <?php if ($batch === ''): ?>
  <table id="student-requirements-table" class="table table-bordered table-hover table-striped"><thead><tr class="bg-gradient-dark text-light"><th>Batch / Academic Year</th><th>Action</th></tr></thead><tbody>
  <?php foreach ($batches as $item): ?><tr><td><?= $e($item['batch']) ?></td><td><a class="btn btn-flat btn-default btn-sm border" href="<?= $e($url.'&batch='.urlencode($item['batch'])) ?>"><i class="fa fa-eye"></i> View</a></td></tr><?php endforeach; ?>
  </tbody></table>
 <?php elseif (!$studentId): ?>
  <div class="table-responsive"><table id="student-requirements-table" class="table table-bordered table-hover table-striped"><thead><tr class="bg-gradient-dark text-light"><th>Student ID</th><th>Student Name</th><th>Student Type</th><th>Course</th><th>Year Level</th><th>Requirements Status</th><th>Action</th></tr></thead><tbody>
  <?php foreach ($students as $student): $summary = StudentRequirements::summary($requirements->checklist($student,$types,$records)); ?>
   <tr><td><?= $e($student['student_id'] ?: 'Not assigned') ?></td><td><?= $e($student['lastname'].', '.$student['firstname'].' '.$student['middlename']) ?></td><td><?= $e(ucfirst($student['student_type'])) ?></td><td><?= $e($student['course']) ?></td><td><?= $e($student['year']) ?></td><td><span class="badge badge-<?= $summary['status']==='Complete' ? 'success' : 'warning' ?>"><?= $summary['status'] ?></span></td><td><a class="btn btn-flat btn-default btn-sm border" href="<?= $e($url.'&batch='.urlencode($batch).'&student_id='.(int)$student['id']) ?>"><i class="fa fa-eye"></i> View Requirements</a></td></tr>
  <?php endforeach; ?>
  </tbody></table></div>
 <?php else:
    $student = $students[0];
    $list = $requirements->checklist($student,$types,$records);
    $summary = StudentRequirements::summary($list);
 ?>
  <dl class="row">
   <?php foreach (array('Student ID'=>$student['student_id'] ?: 'Not assigned', 'Student Name'=>$student['lastname'].', '.$student['firstname'].' '.$student['middlename'], 'Student Type'=>ucfirst($student['student_type']), 'Course'=>$student['course'], 'Year Level'=>$student['year'], 'Batch / Academic Year'=>$batch) as $label=>$value): ?>
    <dt class="col-sm-3"><?= $e($label) ?></dt><dd class="col-sm-9"><?= $e($value) ?></dd>
   <?php endforeach; ?>
  </dl>
  <div class="alert alert-light border">
   <?php foreach ($summary as $label=>$value): if ($label==='status') continue; ?><span class="mr-3"><?= $e($label) ?>: <strong><?= (int)$value ?></strong></span><?php endforeach; ?>
   <span class="badge badge-<?= $summary['status']==='Complete' ? 'success' : 'warning' ?>"><?= $summary['status'] ?></span>
  </div>
  <p class="text-muted small">Submitted includes Verified. Pending includes Under Review and Not Applicable. Missing includes Not Submitted, Rejected and Needs Resubmission. All required documents must be submitted or verified for completion.</p>
  <div class="table-responsive"><table class="table table-bordered table-hover table-striped"><thead><tr class="bg-gradient-dark text-light"><th>Requirement</th><th>Status</th><th>File</th><th>Remarks</th><th>Action</th></tr></thead><tbody>
  <?php foreach ($list as $item): $record=$item['record']; $type=$item['type']; ?>
   <tr><td><?= $e($item['name']) ?><?= $item['name']==='OTR' ? '<small class="d-block text-muted">Official Transcript of Records</small>' : '' ?></td><td><?= $e($item['category']) ?><small class="d-block text-muted"><?= $e($record['status'] ?? 'Not Submitted') ?></small></td><td><?php if (!empty($record['file_path'])): ?><a href="<?= base_url ?>admin/requirements/download.php?id=<?= (int)$record['id'] ?>"><?= $e($record['original_filename']) ?></a><?php else: ?>â€”<?php endif; ?></td><td><?= nl2br($e($record['remarks'] ?? '')) ?></td><td>
   <?php if ($type && (int)$type['status']===1 && (int)$type['delete_flag']===0): ?><button class="btn btn-sm btn-primary manage-student-requirement" data-type="<?= (int)$type['id'] ?>">Manage / Upload</button><?php else: ?><span class="text-muted">Requirement type unavailable. Configure it in Requirements.</span><?php endif; ?>
   </td></tr>
  <?php endforeach; ?>
  </tbody></table></div>
 <?php endif; ?>
 </div>
  <div class="card-footer">
    <div class="row">
      <div class="col-md-6">
        <div class="form-group">
          <label>Academic Year / Batch</label>
          <select class="custom-select custom-select-sm" onchange="window.location='?page=requirements/students&batch=' + this.value + '&course=' + (this.options[this.selectedIndex].getAttribute('data-course') || '')">
            <option value="">--- Select Batch ---</option>
            <?php foreach ($batches as $item): ?>
              <option value="<?= $e($item['batch']) ?>" data-course="<?= $e($item['batch']) ?>"><?= $e($item['batch']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="col-md-6">
        <div class="form-group">
          <label>Course</label>
          <select class="custom-select custom-select-sm" onchange="this.form.submit()">
            <option value="">All Students</option>
            <?php $courses = $requirements->courses(); ?>
            <?php foreach ($courses as $item): ?>
              <option value="<?= $e(trim($item['name'])) ?>" <?= $course === trim($item['name']) ? 'selected' : '' ?>><?= $e(trim($item['name'])) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
$(function(){
 $('#student-requirements-table').DataTable({columnDefs:[{orderable:false,targets:-1}]});
 $('.manage-student-requirement').on('click',function(){
  uni_modal('Student Requirement','requirements/manage_student_requirement.php?student_id=<?= $studentId ?>&batch='+encodeURIComponent(<?= json_encode($batch, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>)+'&requirement_type_id='+$(this).data('type'),'large');
 });
});
</script>
?>
