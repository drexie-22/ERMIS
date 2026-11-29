<?php
require_once(__DIR__ . '/../../config.php');
if($_settings->userdata('type') == 5){
    redirect('student');
}

$user_id = $_settings->userdata('id');

// Mark all as read when visiting
$conn->query("UPDATE `user_notifications` SET is_read = 1 WHERE user_id = '{$user_id}' AND is_read = 0");

$notifications = $conn->query("SELECT * FROM `user_notifications` WHERE user_id = '{$user_id}' ORDER BY date_created DESC");
?>
<div class="content py-4">
  <div class="card card-outline card-primary shadow rounded-0">
    <div class="card-header">
      <h5 class="card-title">Notifications</h5>
    </div>
    <div class="card-body">
      <?php if($notifications && $notifications->num_rows > 0): ?>
      <div class="table-responsive">
        <table class="table table-hover table-striped">
          <thead>
            <tr class="bg-gradient-dark text-light">
              <th>Date</th>
              <th>Title</th>
              <th>Message</th>
              <th>Type</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php while($row = $notifications->fetch_assoc()): ?>
            <tr class="<?php echo $row['is_read'] ? '' : 'table-warning' ?>">
              <td><?= date("M d, Y h:i A", strtotime($row['date_created'])) ?></td>
              <td><?= htmlspecialchars($row['title']) ?></td>
              <td><?= htmlspecialchars($row['message']) ?></td>
              <td>
                <?php if($row['type'] == 'grade_verification'): ?>
                  <span class="badge badge-warning">Grade Verification</span>
                <?php elseif($row['type'] == 'grade_approval'): ?>
                  <span class="badge badge-success">Grade Approval</span>
                <?php else: ?>
                  <span class="badge badge-info">System</span>
                <?php endif; ?>
              </td>
              <td>
                <?php if($row['is_read']): ?>
                  <span class="badge badge-secondary">Read</span>
                <?php else: ?>
                  <span class="badge badge-primary">New</span>
                <?php endif; ?>
              </td>
            </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
      <?php else: ?>
      <div class="alert alert-info">No notifications available.</div>
      <?php endif; ?>
    </div>
  </div>
</div>
