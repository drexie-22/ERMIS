<?php
// Internal compatibility template for the existing Evaluator routes only.
if (!isset($_settings) || (int)$_settings->userdata('type')!==3) { http_response_code(403); return; }
require_once __DIR__.'/../../../classes/StudentAcademicProfile.php';
require_once __DIR__.'/../../report/report_data.php';
$studentCourse=(int)($_GET['courseId'] ?? 0);
$studentYear=preg_replace('/\s+/','',(string)($_GET['yearId'] ?? ''));
$course=rmis_report_course($conn,$studentCourse);
if (!$course || $studentYear==='') { echo '<div class="alert alert-danger">Select a course and academic year.</div>'; return; }
$semester=StudentAcademicProfile::canonicalSemester((string)($_GET['semester'] ?? $_POST['dropdownValue'] ?? ''));
if (!in_array($semester,StudentAcademicProfile::SEMESTERS,true)) $semester='';
$yearLevel=(string)($_GET['year_level'] ?? $_POST['ddYearValue'] ?? '');
if (!in_array($yearLevel,StudentAcademicProfile::LEVELS,true)) $yearLevel='';
$rows=StudentAcademicProfile::students($conn,$studentYear,$semester,$course['name'],$yearLevel);
?>
<div class="card card-outline card-primary rounded-0 shadow">
<div class="card-header"><h3 class="card-title">Academic Year <?= rmis_report_h($studentYear) ?> — <?= rmis_report_h($course['name']) ?></h3>
<div class="card-tools">
<?php if (in_array((int)$_settings->userdata('type'),[1,2],true)): ?><a href="./?page=students/manage_student" class="btn btn-sm btn-primary">Add New Student</a><?php endif; ?>
<a href="./?page=students/studentpercourse&amp;courseId=<?= $studentCourse ?>" class="btn btn-sm btn-default border">Back</a>
</div></div>
<div class="card-body">
<form method="get" class="mb-3">
<input type="hidden" name="page" value="students/studentperyear"><input type="hidden" name="courseId" value="<?= $studentCourse ?>">
<label>Academic Year <select name="yearId" onchange="this.form.submit()"><?php foreach (rmis_report_batch_years($conn,3,$studentCourse,$course['name']) as $option): ?><option <?= $studentYear===$option?'selected':'' ?>><?= rmis_report_h($option) ?></option><?php endforeach; ?></select></label>
<label>Semester <select name="semester" onchange="this.form.submit()"><option value="">All semesters</option><?php foreach (StudentAcademicProfile::SEMESTERS as $option): ?><option <?= $semester===$option?'selected':'' ?>><?= rmis_report_h($option) ?></option><?php endforeach; ?></select></label>
<label>Year Level <select name="year_level" onchange="this.form.submit()"><option value="">All year levels</option><?php foreach (StudentAcademicProfile::LEVELS as $option): ?><option <?= $yearLevel===$option?'selected':'' ?>><?= rmis_report_h($option) ?></option><?php endforeach; ?></select></label>
</form>
<div class="table-responsive"><table id="batch-students" class="table table-bordered table-striped">
<thead><tr><th>#</th><th>Student ID</th><th>Name</th><th>Course</th><th>Year</th><th>Status</th><th>Enrollment Status</th><th>Semester</th><th>Action</th></tr></thead>
<tbody><?php foreach ($rows as $i=>$row): ?><tr>
<td><?= $i+1 ?></td><?php foreach (['student_id','fullname','course','year','academic_status','enrollment_status','semester'] as $field): ?><td><?= rmis_report_h($row[$field]) ?></td><?php endforeach; ?>
<td><a class="btn btn-default btn-sm border" href="./?<?= rmis_report_h(http_build_query(['page'=>(int)$_settings->userdata('type')===3?'evaluate/eval_student_new':'students/view_student','id'=>$row['id'],'courseId'=>$studentCourse,'yearId'=>$studentYear,'year'=>$studentYear,'semester'=>$semester])) ?>">View</a></td>
</tr><?php endforeach; ?></tbody>
</table></div>
</div></div>
<script>$(function(){ $('#batch-students').DataTable({columnDefs:[{orderable:false,targets:8}]}); });</script>
