<?php
require_once(__DIR__ . '/../../config.php');

if ((int)$_settings->userdata('type') !== 2) {
    http_response_code(403);
    echo '<div class="alert alert-danger">Access denied.</div>';
    exit;
}

function esc_stat($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
function stat_rows($result) {
    $rows = array();
    if ($result) while ($row = $result->fetch_assoc()) $rows[] = $row;
    return $rows;
}

$current = $conn->query("SELECT school_year, semester FROM acad_info ORDER BY id DESC LIMIT 1");
$current = $current ? $current->fetch_assoc() : array();
$currentAy = trim((string)($current['school_year'] ?? ''));
$currentSemester = trim((string)($current['semester'] ?? ''));
$academicYear = trim((string)($_GET['academic_year'] ?? $currentAy));
$semester = trim((string)($_GET['semester'] ?? $currentSemester));
$course = trim((string)($_GET['course'] ?? ''));
$yearLevel = trim((string)($_GET['year_level'] ?? ''));
$studentType = strtolower(trim((string)($_GET['student_type'] ?? '')));
$sex = strtolower(trim((string)($_GET['sex'] ?? '')));
if (!in_array($studentType, array('', 'regular', 'transferee'), true)) $studentType = '';
if (!in_array($sex, array('', 'male', 'female'), true)) $sex = '';

require_once __DIR__.'/../../classes/CoordinatorAcademicPopulation.php';
$population=CoordinatorAcademicPopulation::summary($conn,$academicYear,['semester'=>$semester,'course'=>$course,'year_level'=>$yearLevel,'student_type'=>$studentType,'sex'=>$sex]);
$total=$population['total'];$male=$population['male'];$female=$population['female'];
$regular=$population['regular'];$transferee=$population['transferee'];
$pending=$population['pending'];$rejected=$population['rejected'];$approvedThisSemester=$population['approved_semester'];
foreach(['courseRows','yearRows','typeRows','statusRows','groupRows','trendRows','provinceCounts','provinceUnclassified'] as $statistic)$$statistic=$population[$statistic];
$years=array_map(fn($value)=>['value'=>$value],array_values(AcademicHistory::years($conn)));
$semesters=stat_rows($conn->query("SELECT DISTINCT semester value FROM academic_history WHERE semester<>'' UNION SELECT semester FROM enrollment_requests WHERE semester<>'' UNION SELECT semester FROM acad_info WHERE semester<>'' ORDER BY value"));
$courses=stat_rows($conn->query('SELECT DISTINCT name AS value FROM course_list WHERE status=1 AND delete_flag=0 ORDER BY name'));
$yearLevels=stat_rows($conn->query("SELECT DISTINCT year value FROM academic_history WHERE year<>'' UNION SELECT year FROM student_list WHERE year<>'' ORDER BY value"));
$maxBar=function($rows){$max=0;foreach($rows as $row)$max=max($max,(int)$row['total']);return max(1,$max);};
$percent=function($count)use($total){return $total?number_format(($count/$total)*100,1):'0.0';};
?>
<style>
.statistics-bar { height: 11px; border-radius: 8px; background: #e9ecef; overflow: hidden; }
.statistics-bar > span { display:block; height:100%; background:linear-gradient(90deg,#007bff,#19b5fe); border-radius:inherit; }
.statistics-item { padding:.65rem 0; border-bottom:1px solid #edf0f2; }
.statistics-item:last-child { border-bottom:0; }
.stat-number { font-size:1.45rem; font-weight:700; }
</style>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
  <div><h2 class="mb-1">Enrollment Statistics</h2><p class="text-muted mb-0">Official enrollment data for the selected academic period.</p></div>
  <a class="btn btn-outline-primary mt-2 mt-sm-0" href="?page=enrollment"><i class="fas fa-clipboard-list mr-1"></i> Enrollment Requests</a>
</div>
<div class="card card-outline card-primary shadow-sm"><div class="card-body">
  <form method="get" class="row align-items-end">
    <input type="hidden" name="page" value="enrollment/statistics">
    <div class="col-md-3 mb-2"><label>Academic Year</label><select class="form-control" name="academic_year"><?php foreach($years as $row): ?><option value="<?=esc_stat($row['value'])?>" <?=$academicYear===$row['value']?'selected':''?>><?=esc_stat($row['value'])?></option><?php endforeach; ?></select></div>
    <div class="col-md-3 mb-2"><label>Semester</label><select class="form-control" name="semester"><?php foreach($semesters as $row): ?><option value="<?=esc_stat($row['value'])?>" <?=$semester===$row['value']?'selected':''?>><?=esc_stat($row['value'])?></option><?php endforeach; ?></select></div>
    <div class="col-md-3 mb-2"><label>Course</label><select class="form-control" name="course"><option value="">All Courses</option><?php foreach($courses as $row): ?><option value="<?=esc_stat($row['value'])?>" <?=$course===$row['value']?'selected':''?>><?=esc_stat($row['value'])?></option><?php endforeach; ?></select></div>
    <div class="col-md-3 mb-2"><label>Year Level</label><select class="form-control" name="year_level"><option value="">All Year Levels</option><?php foreach($yearLevels as $row): ?><option value="<?=esc_stat($row['value'])?>" <?=$yearLevel===$row['value']?'selected':''?>><?=esc_stat($row['value'])?></option><?php endforeach; ?></select></div>
    <div class="col-md-3 mb-2"><label>Student Type</label><select class="form-control" name="student_type"><option value="">All Types</option><option value="regular" <?=$studentType==='regular'?'selected':''?>>Regular</option><option value="transferee" <?=$studentType==='transferee'?'selected':''?>>Transferee</option></select></div>
    <div class="col-md-3 mb-2"><label>Sex</label><select class="form-control" name="sex"><option value="">All</option><option value="male" <?=$sex==='male'?'selected':''?>>Male</option><option value="female" <?=$sex==='female'?'selected':''?>>Female</option></select></div>
    <div class="col-md-3 mb-2"><button class="btn btn-primary btn-block"><i class="fas fa-filter mr-1"></i> Apply Filters</button></div>
  </form>
  <small class="text-muted d-block mt-2">Academic Year: <strong><?=esc_stat($academicYear ?: 'Not configured')?></strong> &middot; Semester: <strong><?=esc_stat($semester ?: 'Not configured')?></strong></small>
</div></div>

<div class="row">
<?php $cards=array(array('Total Enrolled',$total,'fas fa-user-graduate','primary'),array('Male',$male,'fas fa-mars','info'),array('Female',$female,'fas fa-venus','danger'),array('Regular',$regular,'fas fa-users','success'),array('Transferee',$transferee,'fas fa-exchange-alt','purple'),array('Pending Requests',$pending,'fas fa-clock','warning'),array('Approved This Semester',$approvedThisSemester,'fas fa-check-circle','teal'),array('Rejected',$rejected,'fas fa-times-circle','secondary')); foreach($cards as $card): ?>
  <div class="col-xl-3 col-md-4 col-sm-6"><div class="info-box shadow-sm"><span class="info-box-icon bg-<?=$card[3]?> elevation-1"><i class="<?=$card[2]?>"></i></span><div class="info-box-content"><span class="info-box-text"><?=esc_stat($card[0])?></span><span class="info-box-number"><?=$card[1]?></span></div></div></div>
<?php endforeach; ?>
</div>

<div class="row">
  <div class="col-lg-7"><div class="card card-outline card-primary shadow-sm"><div class="card-header"><h3 class="card-title">Enrollment by Course</h3></div><div class="card-body"><?php $max=$maxBar($courseRows); if($courseRows): foreach($courseRows as $row): ?><div class="statistics-item"><div class="d-flex justify-content-between"><span><?=esc_stat($row['label'])?></span><strong><?=$row['total']?></strong></div><div class="statistics-bar mt-1"><span style="width:<?=round($row['total']/$max*100)?>%"></span></div></div><?php endforeach; else: ?><p class="text-muted mb-0">No approved enrollments match these filters.</p><?php endif; ?></div></div></div>
  <div class="col-lg-5"><div class="card card-outline card-info shadow-sm"><div class="card-header"><h3 class="card-title">Sex Distribution</h3></div><div class="card-body"><div class="statistics-item"><div class="d-flex justify-content-between"><span><i class="fas fa-mars text-info mr-1"></i>Male</span><strong><?=$male?> <small class="text-muted">(<?=$percent($male)?>%)</small></strong></div><div class="statistics-bar mt-1"><span class="bg-info" style="width:<?=$total?round($male/$total*100):0?>%"></span></div></div><div class="statistics-item"><div class="d-flex justify-content-between"><span><i class="fas fa-venus text-danger mr-1"></i>Female</span><strong><?=$female?> <small class="text-muted">(<?=$percent($female)?>%)</small></strong></div><div class="statistics-bar mt-1"><span class="bg-danger" style="width:<?=$total?round($female/$total*100):0?>%"></span></div></div></div></div></div>
</div>
<div class="row">
  <div class="col-lg-6"><div class="card card-outline card-success shadow-sm"><div class="card-header"><h3 class="card-title">Enrollment by Year Level</h3></div><div class="card-body"><?php $max=$maxBar($yearRows); if($yearRows): foreach($yearRows as $row): ?><div class="statistics-item"><div class="d-flex justify-content-between"><span><?=esc_stat($row['label'])?></span><strong><?=$row['total']?></strong></div><div class="statistics-bar mt-1"><span class="bg-success" style="width:<?=round($row['total']/$max*100)?>%"></span></div></div><?php endforeach; else: ?><p class="text-muted mb-0">No data available.</p><?php endif; ?></div></div></div>
  <div class="col-lg-6"><div class="card card-outline card-warning shadow-sm"><div class="card-header"><h3 class="card-title">Student Type Distribution</h3></div><div class="card-body"><?php $max=$maxBar($typeRows); if($typeRows): foreach($typeRows as $row): ?><div class="statistics-item"><div class="d-flex justify-content-between"><span><?=esc_stat(ucfirst($row['label']))?></span><strong><?=$row['total']?></strong></div><div class="statistics-bar mt-1"><span class="bg-warning" style="width:<?=round($row['total']/$max*100)?>%"></span></div></div><?php endforeach; else: ?><p class="text-muted mb-0">No data available.</p><?php endif; ?></div></div></div>
</div>
<div class="row">
  <div class="col-lg-4"><div class="card card-outline card-secondary shadow-sm"><div class="card-header"><h3 class="card-title">Enrollment Status</h3></div><div class="card-body"><?php if($statusRows): foreach($statusRows as $row): ?><div class="statistics-item d-flex justify-content-between"><span><?=esc_stat($row['label']==='Approved'?'Approved / Enrolled':$row['label'])?></span><strong><?=$row['total']?></strong></div><?php endforeach; else: ?><p class="text-muted mb-0">No requests for this period.</p><?php endif; ?></div></div></div>
  <div class="col-lg-4"><div class="card card-outline card-teal shadow-sm"><div class="card-header"><h3 class="card-title">Enrollment Trend</h3></div><div class="card-body"><?php if($trendRows): foreach($trendRows as $row): ?><div class="statistics-item d-flex justify-content-between"><span><?=esc_stat($row['label'])?></span><strong><?=$row['total']?></strong></div><?php endforeach; else: ?><p class="text-muted mb-0">No approved enrollment activity yet.</p><?php endif; ?></div></div></div>
  <div class="col-lg-4"><div class="card card-outline card-primary shadow-sm"><div class="card-header"><h3 class="card-title">Students by Course / Year Level</h3></div><div class="card-body"><?php if($groupRows): foreach($groupRows as $row): ?><div class="statistics-item d-flex justify-content-between"><span><?=esc_stat($row['label'])?></span><strong><?=$row['total']?></strong></div><?php endforeach; else: ?><p class="text-muted mb-0">No approved enrollments match these filters.</p><?php endif; ?></div></div></div>
</div>
<div class="row">
  <div class="col-lg-6"><div class="card card-outline card-primary shadow-sm">
    <div class="card-header"><h3 class="card-title">Students by Province</h3></div>
    <div class="card-body">
      <table class="table table-bordered table-striped"><thead><tr><th>Province</th><th>Enrolled Students</th></tr></thead><tbody>
      <?php foreach ($provinceCounts as $province=>$count): ?><tr><td><?=esc_stat($province)?></td><td><?=(int)$count?></td></tr><?php endforeach; ?>
      </tbody></table>
      <p class="small text-muted mb-0">Based on explicit Region I province names in Present Address. Addresses without one identifiable Region I province are excluded (<?=(int)$provinceUnclassified?> students for these filters).</p>
    </div>
  </div></div>
</div>
