<?php
require_once(__DIR__ . '/../../config.php');
$role=(int)$_settings->userdata('type');
if(!in_array($role,array(1,2),true)){echo '<div class="alert alert-danger">Access denied.</div>';exit;}
$filter=$_GET['status']??'pending';
$visibility=$role===1 ? "COALESCE(er.student_type,'regular')='regular'" : "(COALESCE(er.student_type,'regular')='regular' OR (er.student_type='transferee' AND er.status IN ('Forwarded to Enrollment Coordinator','Pending Approval','Approved','Rejected')))";
if($filter==='history') $scope="er.status IN ('Approved','Rejected')";
elseif($filter==='all') $scope='1=1';
else $scope=$role===2 ? "er.status IN ('Pending Review','Submitted','Under Review','Forwarded to Enrollment Coordinator','Pending Approval')" : "er.status IN ('Pending Review','Submitted','Under Review')";
$requests=$conn->query("SELECT er.*,CONCAT(st.lastname,', ',st.firstname) student_name,st.student_id,st.course,st.year FROM enrollment_requests er INNER JOIN student_list st ON st.id=er.student_id WHERE {$visibility} AND {$scope} ORDER BY er.date_created DESC");
function enrollment_badge($s){$m=array('Pending Review'=>'warning','Submitted'=>'warning','Under Review'=>'info','Forwarded to Enrollment Coordinator'=>'primary','Pending Approval'=>'primary','Approved'=>'success','Rejected'=>'danger');return $m[$s]??'secondary';}
?>
<div class="content py-4"><div class="card card-outline card-primary shadow rounded-0"><div class="card-header"><h5 class="card-title mb-0">Enrollment Requests</h5></div><div class="card-body">
<div class="alert alert-light border rounded-0 py-2"><i class="fas fa-route mr-2"></i><?= $role===2?'Regular reviews and evaluator-forwarded transferees':'Regular applicant review queue' ?></div>
<ul class="nav nav-tabs mb-3"><li class="nav-item"><a class="nav-link <?= $filter==='pending'?'active':'' ?>" href="?page=enrollment&status=pending">My Queue</a></li><li class="nav-item"><a class="nav-link <?= $filter==='history'?'active':'' ?>" href="?page=enrollment&status=history">History</a></li><li class="nav-item"><a class="nav-link <?= $filter==='all'?'active':'' ?>" href="?page=enrollment&status=all">All Visible</a></li></ul>
<?php if($requests&&$requests->num_rows): ?><div class="table-responsive"><table class="table table-sm table-hover table-striped"><thead class="bg-dark text-light"><tr><th>Date</th><th>Student</th><th>Type</th><th>Course / Year</th><th>Period</th><th>Units</th><th>Stage</th><th>Action</th></tr></thead><tbody>
<?php while($r=$requests->fetch_assoc()): $trans=$r['student_type']==='transferee'; ?><tr><td><?= date('M d, Y',strtotime($r['date_created'])) ?></td><td><strong><?= htmlspecialchars($r['student_name']) ?></strong><small class="d-block text-muted"><?= htmlspecialchars($r['student_id']?:'ID pending') ?></small></td><td><span class="badge <?= $trans?'badge-primary':'badge-light border' ?>"><?= $trans?'Transferee':'Regular' ?></span></td><td><?= htmlspecialchars($r['course']) ?><small class="d-block text-muted"><?= htmlspecialchars($r['year']) ?></small></td><td><?= htmlspecialchars($r['academic_year']) ?><small class="d-block text-muted"><?= htmlspecialchars($r['semester']) ?></small></td><td><?= (float)$r['total_units'] ?></td><td><span class="badge badge-<?= enrollment_badge($r['status']) ?>"><?= htmlspecialchars($r['status']) ?></span></td><td><a class="btn btn-sm btn-default border btn-flat" href="?page=enrollment/review&id=<?= (int)$r['id'] ?>"><i class="fa fa-eye"></i> Review</a></td></tr><?php endwhile; ?>
</tbody></table></div><?php else: ?><div class="alert alert-info rounded-0 mb-0">No requests are waiting in this queue.</div><?php endif; ?>
</div></div></div>
