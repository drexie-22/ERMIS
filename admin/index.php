
<?php
require_once(__DIR__ . '/../config.php');

// Keep Evaluators on their evaluation workflow even when a retired menu URL is
// entered directly.  The underlying modules remain available to their owners.
$page = isset($_GET['page']) ? trim((string)$_GET['page']) : 'home';
// Retired Class pages are unavailable to every role, including bookmarked URLs.
if(preg_match('~^(?:\./)*(?:class|classes|classroom)(?:/|\.php$|$)~i',str_replace('\\','/',$page))){
  http_response_code(403); echo 'Access denied. The Class module is no longer available.'; return;
}
if (in_array($page,['grade/manage_grade','faculty/manage_students'],true)) {
  $subjectAccess=new FacultySubjectStudents($conn);
  if ((int)$_settings->userdata('type')!==4 || !$subjectAccess->assignment((int)($_GET['id']??0),(int)$_settings->userdata('id'))) {
    http_response_code(403); echo 'Access denied.'; return;
  }
}
if ((int)$_settings->userdata('type')===4 && strpos($page,'grade/')===0 && !in_array($page,['grade/manage_grade','grade/update_grade'],true)) {
  http_response_code(403); $page='grade'; $_GET['page']=$page;
}
if ($page==='section/enter_students') { $page='students'; $_GET['page']=$page; }
$evaluatorBlockedPages = array('section', 'classroom', 'faculty');
// The Faculty/Subject assignment area belongs to the Registrar.  Keep the
// module intact for that role, but do not allow Enrollment Coordinators to
// reach it through a bookmarked or manually entered front-controller URL.
if ((int)$_settings->userdata('type') === 2) {
  foreach (array('faculty', 'subjects') as $blockedPage) {
    if ($page === $blockedPage || strpos($page, $blockedPage . '/') === 0) {
      http_response_code(403);
      $page = 'home';
      $_GET['page'] = 'home';
      break;
    }
  }
}
if ((int)$_settings->userdata('type') === 3) {
  foreach ($evaluatorBlockedPages as $blockedPage) {
    if ($page === $blockedPage || strpos($page, $blockedPage . '/') === 0) {
      http_response_code(403);
      $page = 'home';
      $_GET['page'] = 'home';
      break;
    }
  }
  // There is no Student Details stop in the Evaluator workflow.
  if ($page === 'students/view_student') {
    $page = 'evaluate/eval_student_new';
    $_GET['page'] = $page;
  }
  // The legacy Evaluation page has the same destination but an older layout.
  if ($page === 'evaluate/eval_student') {
    $page = 'evaluate/eval_student_new';
    $_GET['page'] = $page;
  }
}
?>
 <!DOCTYPE html>
<html lang="en" class="" style="height: auto;">

<?php require_once('inc/header.php') ?>
  <body class="layout-fixed control-sidebar-slide-open layout-navbar-fixed" data-new-gr-c-s-check-loaded="14.991.0" data-gr-ext-installed="" style="height: auto;">
    <div class="wrapper">
     <?php require_once('inc/topBarNav.php') ?>
     <?php require_once('inc/navigation.php') ?>
     <?php if($_settings->chk_flashdata('success')): ?>
      <script>
        alert_toast("<?php echo $_settings->flashdata('success') ?>",'success')
      </script>
      <?php endif;?>    
     <?php if($_settings->userdata('type') == 5 && !isset($_GET['page'])) $page = 'students/manage_student'; ?>
      <!-- Content Wrapper. Contains page content -->
      <div class="content-wrapper pt-3" style="min-height: 567.854px;">
     
        <!-- Main content -->
        <section class="content ">
          <div class="container-fluid">
            <?php 
              if(!file_exists($page.".php") && !is_dir($page)){
                  include '404.html';
              }else{
                if(is_dir($page))
                  include $page.'/index.php';
                else
                  include $page.'.php';

              }
            ?>
          </div>
        </section>
        <!-- /.content -->
  <div class="modal fade" id="confirm_modal" role='dialog'>
    <div class="modal-dialog modal-md modal-dialog-centered rounded-0" role="document">
      <div class="modal-content">
        <div class="modal-header">
        <h5 class="modal-title">Confirmation</h5>
      </div>
      <div class="modal-body">
        <div id="delete_content"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-danger btn-flat" id='confirm' onclick="">Delete</button>
        <button type="button" class="btn btn-default border btn-flat" data-dismiss="modal">Cancel</button>
      </div>
      </div>
    </div>
  </div>
  <div class="modal fade rounded-0" id="uni_modal" role='dialog'>
    <div class="modal-dialog modal-md modal-dialog-centered rounded-0" role="document">
      <div class="modal-content rounded-0">
        <div class="modal-header rounded-0">
        <h5 class="modal-title"></h5>
      </div>
      <div class="modal-body rounded-0">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-primary btn-flat" id='submit' onclick="$('#uni_modal form').submit()">Save</button>
        <button type="button" class="btn btn-default border btn-flat" data-dismiss="modal">Cancel</button>
      </div>
      </div>
    </div>
  </div>
  <div class="modal fade rounded-0" id="uni_modal_right" role='dialog'>
    <div class="modal-dialog modal-full-height  modal-md rounded-0" role="document">
      <div class="modal-content">
        <div class="modal-header">
        <h5 class="modal-title"></h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span class="fa fa-arrow-right"></span>
        </button>
      </div>
      <div class="modal-body">
      </div>
      </div>
    </div>
  </div>
  <div class="modal fade rounded-0" id="viewer_modal" role='dialog'>
    <div class="modal-dialog modal-md rounded-0" role="document">
      <div class="modal-content">
              <button type="button" class="btn-close" data-dismiss="modal"><span class="fa fa-times"></span></button>
              <img src="" alt="">
      </div>
    </div>
  </div>
      </div>
      <!-- /.content-wrapper -->
      <?php require_once('inc/footer.php') ?>
  </body>
</html>
