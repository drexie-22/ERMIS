<?php
require_once __DIR__.'/../../config.php';
require_once __DIR__.'/../../classes/FacultySubjectStudents.php';
$faculty=(int)$_settings->userdata('id');
if ((int)$_settings->userdata('type')!==4 || !$faculty) { http_response_code(403); echo 'Access denied.'; return; }
$service=new FacultySubjectStudents($conn);
$assignment=(int)($_GET['id'] ?? $_POST['assignment_id'] ?? 0);
if (empty($_SESSION['faculty_students_token'])) $_SESSION['faculty_students_token']=bin2hex(random_bytes(24));
if ($_SERVER['REQUEST_METHOD']==='POST') {
    header('Content-Type: application/json');
    try {
        if (!is_string($_POST['token'] ?? null) || !hash_equals($_SESSION['faculty_students_token'],$_POST['token'])) throw new RuntimeException('Refresh the page and try again.');
        if (!is_array($_POST['students'] ?? null) || !in_array($_POST['action'] ?? '',['add','remove'],true)) throw new RuntimeException('Select students and an action.');
        $service->change($assignment,$faculty,$_POST['students'],$_POST['action']==='remove');
        echo json_encode(['status'=>'success','msg'=>'Subject student assignments updated.']);
    } catch (Throwable $e) { echo json_encode(['status'=>'failed','msg'=>$e->getMessage()]); }
    return;
}
$fs=$service->assignment($assignment,$faculty);
if (!$fs) { http_response_code(403); echo 'You are not assigned to this subject.'; return; }
$assigned=$service->students($assignment,$faculty);
$available=$service->students($assignment,$faculty,true);
$period=$service->period($assignment,$faculty);
$e=fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');
?>
<div class="card card-outline card-primary"><div class="card-header"><h3 class="card-title">Manage Students: <?= $e($fs['code'].' - '.$fs['title']) ?></h3></div><div class="card-body">
<p><?= $e($period['school_year'].' / '.$period['semester']) ?></p><div id="assignment-message" role="alert"></div>
<?php foreach (['add'=>['Available students',$available],'remove'=>['Assigned students',$assigned]] as $action=>$group): ?>
<form class="faculty-students-form">
<input type="hidden" name="assignment_id" value="<?= $assignment ?>"><input type="hidden" name="action" value="<?= $action ?>"><input type="hidden" name="token" value="<?= $e($_SESSION['faculty_students_token']) ?>">
<h5><?= $group[0] ?></h5><table class="table table-bordered"><thead><tr><th>Select</th><th>Student ID</th><th>Name</th><th>Course / Year Level</th></tr></thead><tbody>
<?php foreach ($group[1] as $st): ?><tr><td><input type="checkbox" name="students[]" value="<?= (int)$st['id'] ?>" aria-label="Select <?= $e($st['firstname'].' '.$st['lastname']) ?>"></td><td><?= $e($st['student_id']) ?></td><td><?= $e($st['lastname'].', '.$st['firstname']) ?></td><td><?= $e($st['course'].' / '.$st['year']) ?></td></tr><?php endforeach; ?>
<?php if (!$group[1]): ?><tr><td colspan="4">No students available.</td></tr><?php endif; ?></tbody></table>
<button class="btn btn-sm <?= $action==='add'?'btn-primary':'btn-outline-danger' ?>" <?= !$group[1]?'disabled':'' ?>><?= $action==='add'?'Add Students':'Remove Selected' ?></button></form><hr>
<?php endforeach; ?></div></div>
<script>
$('.faculty-students-form').on('submit',function(e){e.preventDefault();var f=this;$.ajax({url:_base_url_+'admin/faculty/manage_students.php',method:'POST',data:$(f).serialize(),dataType:'json'}).done(function(r){if(r.status==='success')location.reload();else $('#assignment-message').addClass('alert alert-danger').text(r.msg);}).fail(function(){$('#assignment-message').addClass('alert alert-danger').text('Unable to update assignments.');});});
</script>
