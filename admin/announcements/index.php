<?php
require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/../../classes/Master.php');
$Master = new Master();
if((int)$_settings->userdata('type') !== 1){
    echo '<div class="content py-4"><div class="alert alert-danger rounded-0">Only the Registrar may manage announcements.</div></div>';
    return;
}
$announcements = $conn->query("SELECT a.*, CONCAT(u.firstname, ' ', u.lastname) as posted_by_name
                               FROM `announcements` a
                               INNER JOIN `users` u ON a.posted_by = u.id
                               ORDER BY a.date_created DESC");
$cat_badges = array(
    'General' => 'badge-secondary',
    'Enrollment' => 'badge-primary',
    'Requirements' => 'badge-info',
    'Grade Submission' => 'badge-warning',
    'Academic' => 'badge-success',
    'Deadline' => 'badge-danger',
    'System Notice' => 'badge-dark',
);
?>
<style>
  .announcement-content {
    max-height: 100px;
    overflow: hidden;
  }
</style>
<div class="content py-4">
  <div class="card card-outline card-primary shadow rounded-0">
    <div class="card-header">
      <h5 class="card-title">Announcements Management</h5>
      <div class="card-tools">
        <button class="btn btn-sm btn-primary btn-flat" type="button" id="create_new"><i class="fa fa-plus"></i> New Announcement</button>
      </div>
    </div>
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-hover table-striped">
          <thead>
            <tr class="bg-gradient-dark text-light">
              <th>#</th>
              <th>Title</th>
              <th>Category</th>
              <th>Audience</th>
              <th>Content</th>
              <th>Posted By</th>
              <th>Status</th>
              <th>Publish / Expires</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php if($announcements && $announcements->num_rows > 0):
              $i = 1;
              while($row = $announcements->fetch_assoc()):
                $cat = htmlspecialchars($row['category']);
                $badge = isset($cat_badges[$row['category']]) ? $cat_badges[$row['category']] : 'badge-secondary';
                $is_linked = !empty($row['source_type']);
            ?>
            <tr>
              <td><?= $i++ ?></td>
              <td>
                <?= htmlspecialchars($row['title']) ?>
                <?php if($is_linked): ?><span class="badge badge-light border" title="Automatically linked to a grade submission deadline"><i class="fa fa-link"></i> Auto</span><?php endif; ?>
              </td>
              <td><span class="badge <?= $badge ?>"><?= $cat ?></span></td>
              <td><?= htmlspecialchars($row['audience']) ?></td>
              <td>
                <div class="announcement-content"><?= nl2br(strip_tags(htmlspecialchars_decode($row['content']))) ?></div>
              </td>
              <td><?= htmlspecialchars($row['posted_by_name']) ?></td>
              <td>
                <?php $today=date('Y-m-d'); if(!empty($row['expiration_date']) && $row['expiration_date'] < $today): ?>
                  <span class="badge badge-danger">Expired</span>
                <?php elseif($row['status'] == 1 && !empty($row['publish_date']) && $row['publish_date'] > $today): ?>
                  <span class="badge badge-info">Scheduled</span>
                <?php elseif($row['status'] == 1): ?>
                  <span class="badge badge-success">Published</span>
                <?php else: ?>
                  <span class="badge badge-secondary">Unpublished</span>
                <?php endif; ?>
              </td>
              <td>
                <small>
                  <?= $row['publish_date'] ? date("M d, Y", strtotime($row['publish_date'])) : '<span class="text-muted">Immediate</span>' ?><br>
                  <?= $row['expiration_date'] ? 'until ' . date("M d, Y", strtotime($row['expiration_date'])) : '' ?>
                </small>
              </td>
              <td>
                <button type="button" class="btn btn-flat btn-default btn-sm dropdown-toggle dropdown-icon" data-toggle="dropdown">
                  Action <span class="sr-only">Toggle Dropdown</span>
                </button>
                <div class="dropdown-menu" role="menu">
                  <a class="dropdown-item view_announcement" href="javascript:void(0)" data-id="<?= $row['id'] ?>"><span class="fa fa-eye text-info"></span> View</a>
                  <?php if(!$is_linked): ?>
                  <a class="dropdown-item edit_announcement" href="javascript:void(0)" data-id="<?= $row['id'] ?>"><span class="fa fa-edit text-primary"></span> Edit</a>
                  <a class="dropdown-item toggle_status" href="javascript:void(0)" data-id="<?= $row['id'] ?>" data-status="<?= $row['status'] == 1 ? 0 : 1 ?>">
                    <?php if($row['status'] == 1): ?>
                      <span class="fa fa-eye-slash text-warning"></span> Unpublish
                    <?php else: ?>
                      <span class="fa fa-eye text-success"></span> Publish
                    <?php endif; ?>
                  </a>
                  <div class="dropdown-divider"></div>
                  <a class="dropdown-item delete_announcement" href="javascript:void(0)" data-id="<?= $row['id'] ?>" data-title="<?= htmlspecialchars($row['title']) ?>"><span class="fa fa-trash text-danger"></span> Delete</a>
                  <?php else: ?>
                  <span class="dropdown-item-text text-muted"><i class="fa fa-lock"></i> Managed by deadline</span>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
            <?php endwhile; else: ?><tr><td colspan="9" class="text-center text-muted py-4">No announcements have been created.</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<script>
  $(function(){
    $('#create_new').click(function(){
      $('#uni_modal #submit').show();
      uni_modal("New Announcement", "announcements/manage_announcement.php", 'large');
    });
    
    $('.edit_announcement').click(function(){
      $('#uni_modal #submit').show();
      uni_modal("Edit Announcement", "announcements/manage_announcement.php?id=" + $(this).attr('data-id'), 'large');
    });
    $('.view_announcement').click(function(){
      uni_modal("Announcement", "announcements/view_announcement.php?id=" + $(this).attr('data-id'), 'large');
      setTimeout(function(){ $('#uni_modal #submit').hide(); }, 0);
    });
    $('#uni_modal').on('hidden.bs.modal', function(){ $('#uni_modal #submit').show(); });

    $('.toggle_status').click(function(){
      var $el = $(this);
      start_loader();
      $.ajax({
        url: _base_url_ + "classes/Master.php?f=toggle_announcement_status",
        method: "POST",
        data: {id: $el.attr('data-id'), status: $el.attr('data-status')},
        dataType: "json",
        error: err => {
          console.log(err);
          alert_toast("An error occurred.", 'error');
          end_loader();
        },
        success: function(resp){
          if(typeof resp == 'object' && resp.status == 'success'){
            location.reload();
          }else{
            alert_toast(!!resp.msg ? resp.msg : "An error occurred.", 'error');
            end_loader();
          }
        }
      });
    });
    
    $('.delete_announcement').click(function(){
      var title = $(this).attr('data-title');
      _conf("Are you sure you want to delete the announcement '" + title + "'? This action cannot be undone.", "delete_announcement", [$(this).attr('data-id')]);
    });
  });
  
  function delete_announcement($id){
    start_loader();
    $.ajax({
      url: _base_url_ + "classes/Master.php?f=delete_announcement",
      method: "POST",
      data: {id: $id},
      dataType: "json",
      error: err => {
        console.log(err);
        alert_toast("An error occurred.", 'error');
        end_loader();
      },
      success: function(resp){
        if(typeof resp == 'object' && resp.status == 'success'){
          location.reload();
        }else{
          alert_toast("An error occurred.", 'error');
          end_loader();
        }
      }
    });
  }
</script>
