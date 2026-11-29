<?php
require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/../../classes/Master.php');
$Master = new Master();

// Activity Logs are reserved for the Registrar (type = 1 mapping is preserved).
if((int)$_settings->userdata('type') !== 1){
    echo '<div class="content py-4"><div class="alert alert-danger rounded-0">You are not authorized to view the Activity Logs.</div></div>';
    return;
}

$role_labels = array('Registrar', 'Enrollment Coordinator', 'Evaluator', 'Faculty', 'Student');
$tab = isset($_GET['tab']) ? $_GET['tab'] : 'all';
if(!in_array($tab, array('all','student','faculty','staff','system'), true)) $tab = 'all';

$q        = isset($_GET['q']) ? trim($_GET['q']) : '';
$date_from = isset($_GET['date_from']) && $_GET['date_from'] !== '' ? $_GET['date_from'] : '';
$date_to   = isset($_GET['date_to']) && $_GET['date_to'] !== '' ? $_GET['date_to'] : '';
$f_user    = isset($_GET['user_id']) && (int)$_GET['user_id'] > 0 ? (int)$_GET['user_id'] : 0;
$f_role    = isset($_GET['role']) ? $_GET['role'] : '';
$f_module  = isset($_GET['module']) ? $_GET['module'] : '';
$f_action  = isset($_GET['action']) ? $_GET['action'] : '';
$page_no   = isset($_GET['p']) && (int)$_GET['p'] > 0 ? (int)$_GET['p'] : 1;
$per_page  = 20;
$offset    = ($page_no - 1) * $per_page;

$where = array();
if($tab !== 'all'){
    $where[] = "ua.user_category = '".$conn->real_escape_string($tab)."'";
}
if($q !== ''){
    $qe = $conn->real_escape_string($q);
    $where[] = "(ua.action LIKE '%{$qe}%' OR ua.remarks LIKE '%{$qe}%' OR ua.affected_record LIKE '%{$qe}%' OR ua.module LIKE '%{$qe}%')";
}
if($date_from !== ''){
    $where[] = "ua.date_created >= '".$conn->real_escape_string($date_from)." 00:00:00'";
}
if($date_to !== ''){
    $where[] = "ua.date_created <= '".$conn->real_escape_string($date_to)." 23:59:59'";
}
if($f_user > 0){
    $where[] = "ua.user_id = '{$f_user}'";
}
if($f_role !== ''){
    $where[] = "ua.role_label = '".$conn->real_escape_string($f_role)."'";
}
if($f_module !== ''){
    $where[] = "ua.module = '".$conn->real_escape_string($f_module)."'";
}
if($f_action !== ''){
    $where[] = "ua.action = '".$conn->real_escape_string($f_action)."'";
}
$where_sql = count($where) ? 'WHERE '.implode(' AND ', $where) : '';

$total_rows = (int)($conn->query("SELECT COUNT(*) c FROM `user_actions` ua {$where_sql}")->fetch_assoc()['c'] ?? 0);
$total_pages = max(1, ceil($total_rows / $per_page));
if($page_no > $total_pages){ $page_no = $total_pages; $offset = ($page_no - 1) * $per_page; }

$logs = $conn->query("SELECT ua.*, CONCAT(u.firstname, ' ', u.lastname) as user_name
                      FROM `user_actions` ua
                      LEFT JOIN `users` u ON ua.user_id = u.id
                      {$where_sql}
                      ORDER BY ua.date_created DESC, ua.id DESC
                      LIMIT {$offset}, {$per_page}");

$modules = array();
$mres = $conn->query("SELECT DISTINCT module FROM `user_actions` ORDER BY module");
while($m = $mres->fetch_assoc()){ $modules[] = $m['module']; }
$actions = array();
$ares = $conn->query("SELECT DISTINCT action FROM `user_actions` ORDER BY action");
while($a = $ares->fetch_assoc()){ $actions[] = $a['action']; }
$user_res = $conn->query("SELECT DISTINCT ua.user_id, CONCAT(u.firstname, ' ', u.lastname) uname
                          FROM `user_actions` ua LEFT JOIN `users` u ON ua.user_id = u.id
                          WHERE u.id IS NOT NULL ORDER BY uname");
$users = array();
while($u = $user_res->fetch_assoc()){ $users[$u['user_id']] = $u['uname']; }

// Active Users: sessions considered valid when the user performed activity
// within the last 15 minutes and the account is still enabled.
$active_users = $conn->query("SELECT u.id, u.firstname, u.lastname, u.type, u.last_login, u.last_activity
                              FROM `users` u
                              WHERE u.status = 1 AND u.last_activity IS NOT NULL
                                AND u.last_activity >= (NOW() - INTERVAL 15 MINUTE)
                              ORDER BY u.last_activity DESC");

function log_time_fmt($dt){
    if(empty($dt)) return '';
    return date('M d, Y h:i A', strtotime($dt));
}
function ago_fmt($dt){
    if(empty($dt)) return 'Never';
    $diff = time() - strtotime($dt);
    if($diff < 60) return 'Just now';
    if($diff < 3600) return floor($diff / 60) . ' minute(s) ago';
    if($diff < 86400) return floor($diff / 3600) . ' hour(s) ago';
    return floor($diff / 86400) . ' day(s) ago';
}
$tabs = array('all' => 'All Activities', 'student' => 'Students', 'faculty' => 'Faculty', 'staff' => 'Staff', 'system' => 'System Activities');
$cat_badges = array('student' => 'badge-info', 'faculty' => 'badge-warning', 'staff' => 'badge-primary', 'system' => 'badge-dark');
$qs = $_GET;
function page_link($n){
    global $qs;
    $qs['p'] = $n;
    return '?' . http_build_query($qs);
}
?>
<style>
  .audit-summary{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin-bottom:18px}
  .audit-stat{background:#fff;border:1px solid #e9ecef;border-radius:8px;padding:14px 16px}
  .audit-stat strong{display:block;font-size:1.35rem;color:#343a40}.audit-stat small{color:#6c757d}
  .audit-description{min-width:280px;max-width:480px;white-space:normal}.active-dot{width:9px;height:9px;border-radius:50%;background:#28a745;display:inline-block;margin-right:6px}
</style>
<div class="content py-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <div><h4 class="mb-1"><i class="fas fa-history text-primary"></i> Activity Logs</h4><p class="text-muted mb-0">Meaningful user and system events, newest first.</p></div>
  </div>

  <div class="audit-summary">
    <div class="audit-stat"><strong><?= number_format($total_rows) ?></strong><small>Matching activities</small></div>
    <div class="audit-stat"><strong><?= $active_users ? number_format($active_users->num_rows) : 0 ?></strong><small>Active users (last 15 minutes)</small></div>
    <div class="audit-stat"><strong><?= count($modules) ?></strong><small>Logged modules</small></div>
  </div>

  <div class="card card-outline card-success shadow-sm">
    <div class="card-header"><h5 class="card-title"><i class="fas fa-user-clock mr-2"></i>Active Users</h5></div>
    <div class="card-body p-0 table-responsive">
      <table class="table table-sm table-hover mb-0">
        <thead><tr><th>User</th><th>Role</th><th>Login Time</th><th>Last Activity</th><th>Status</th></tr></thead>
        <tbody>
        <?php if($active_users && $active_users->num_rows): while($au = $active_users->fetch_assoc()):
          $active_role = array(1=>'Registrar',2=>'Enrollment Coordinator',3=>'Evaluator',4=>'Faculty',5=>'Student')[(int)$au['type']] ?? 'User'; ?>
          <tr><td><?= htmlspecialchars(trim($au['firstname'].' '.$au['lastname'])) ?></td><td><?= htmlspecialchars($active_role) ?></td>
          <td><?= $au['last_login'] ? htmlspecialchars(log_time_fmt($au['last_login'])) : '—' ?></td><td><?= htmlspecialchars(ago_fmt($au['last_activity'])) ?></td>
          <td><span class="badge badge-success"><span class="active-dot"></span>Active</span></td></tr>
        <?php endwhile; else: ?><tr><td colspan="5" class="text-center text-muted py-3">No users are currently active.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card card-outline card-primary shadow-sm">
    <div class="card-header p-0 border-bottom-0">
      <ul class="nav nav-tabs">
        <?php foreach($tabs as $key=>$label): $tab_qs=$_GET; $tab_qs['tab']=$key; $tab_qs['p']=1; ?>
        <li class="nav-item"><a class="nav-link <?= $tab===$key?'active':'' ?>" href="?<?= htmlspecialchars(http_build_query($tab_qs)) ?>"><?= htmlspecialchars($label) ?></a></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <div class="card-body">
      <form method="get" class="mb-3">
        <input type="hidden" name="page" value="activity_logs"><input type="hidden" name="tab" value="<?= htmlspecialchars($tab) ?>">
        <div class="row">
          <div class="col-lg-3 col-md-6 form-group"><label for="audit_q">Search</label><input id="audit_q" class="form-control" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Activity, description, record..."></div>
          <div class="col-lg-2 col-md-3 form-group"><label for="audit_from">Date from</label><input id="audit_from" type="date" class="form-control" name="date_from" value="<?= htmlspecialchars($date_from) ?>"></div>
          <div class="col-lg-2 col-md-3 form-group"><label for="audit_to">Date to</label><input id="audit_to" type="date" class="form-control" name="date_to" value="<?= htmlspecialchars($date_to) ?>"></div>
          <div class="col-lg-2 col-md-4 form-group"><label for="audit_user">User</label><select id="audit_user" class="form-control" name="user_id"><option value="">All users</option><?php foreach($users as $uid=>$uname): ?><option value="<?= (int)$uid ?>" <?= $f_user==(int)$uid?'selected':'' ?>><?= htmlspecialchars($uname) ?></option><?php endforeach; ?></select></div>
          <div class="col-lg-3 col-md-4 form-group"><label for="audit_role">Role</label><select id="audit_role" class="form-control" name="role"><option value="">All roles</option><?php foreach($role_labels as $role): ?><option <?= $f_role===$role?'selected':'' ?>><?= htmlspecialchars($role) ?></option><?php endforeach; ?></select></div>
          <div class="col-lg-3 col-md-4 form-group"><label for="audit_module">Module</label><select id="audit_module" class="form-control" name="module"><option value="">All modules</option><?php foreach($modules as $module): ?><option <?= $f_module===$module?'selected':'' ?>><?= htmlspecialchars($module) ?></option><?php endforeach; ?></select></div>
          <div class="col-lg-4 col-md-6 form-group"><label for="audit_action">Activity type</label><select id="audit_action" class="form-control" name="action"><option value="">All activities</option><?php foreach($actions as $act): ?><option <?= $f_action===$act?'selected':'' ?>><?= htmlspecialchars($act) ?></option><?php endforeach; ?></select></div>
          <div class="col-lg-5 col-md-6 form-group d-flex align-items-end"><button class="btn btn-primary mr-2"><i class="fas fa-filter"></i> Apply Filters</button><a class="btn btn-default border" href="?page=activity_logs&tab=<?= urlencode($tab) ?>">Reset</a></div>
        </div>
      </form>
      <div class="table-responsive">
        <table class="table table-striped table-hover">
          <thead><tr><th>Date / Time</th><th>User</th><th>Role</th><th>Module</th><th>Activity</th><th>Description</th><th>Related Record</th><th>IP Address</th><th>Status</th></tr></thead>
          <tbody>
          <?php if($logs && $logs->num_rows): while($row=$logs->fetch_assoc()): $category=$row['user_category'] ?: 'system'; ?>
            <tr><td class="text-nowrap"><?= htmlspecialchars(log_time_fmt($row['date_created'])) ?></td>
            <td><?= htmlspecialchars(trim($row['user_name'] ?: ($category==='system'?'System':'Unknown User'))) ?></td>
            <td><span class="badge <?= $cat_badges[$category] ?? 'badge-secondary' ?>"><?= htmlspecialchars($row['role_label'] ?: 'System') ?></span></td>
            <td><?= htmlspecialchars($row['module']) ?></td><td><?= htmlspecialchars($row['action']) ?></td>
            <td class="audit-description"><?= nl2br(htmlspecialchars($row['remarks'] ?: '—')) ?></td>
            <td><?= htmlspecialchars($row['affected_record'] ?: ($row['related_record_id'] ? ($row['related_record_type'].' #'.$row['related_record_id']) : '—')) ?></td>
            <td><?= htmlspecialchars($row['ip_address'] ?: '—') ?></td><td><?= $row['status'] ? '<span class="badge badge-light border">'.htmlspecialchars($row['status']).'</span>' : '—' ?></td></tr>
          <?php endwhile; else: ?><tr><td colspan="9" class="text-center text-muted py-4">No activities match the selected filters.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
      <?php if($total_pages>1): ?><nav><ul class="pagination pagination-sm justify-content-end mb-0">
        <li class="page-item <?= $page_no<=1?'disabled':'' ?>"><a class="page-link" href="<?= htmlspecialchars(page_link(max(1,$page_no-1))) ?>">Previous</a></li>
        <?php for($n=max(1,$page_no-2);$n<=min($total_pages,$page_no+2);$n++): ?><li class="page-item <?= $n===$page_no?'active':'' ?>"><a class="page-link" href="<?= htmlspecialchars(page_link($n)) ?>"><?= $n ?></a></li><?php endfor; ?>
        <li class="page-item <?= $page_no>=$total_pages?'disabled':'' ?>"><a class="page-link" href="<?= htmlspecialchars(page_link(min($total_pages,$page_no+1))) ?>">Next</a></li>
      </ul></nav><?php endif; ?>
    </div>
  </div>
</div>
