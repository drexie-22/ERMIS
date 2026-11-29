<style>
  .user-img{
        position: absolute;
        height: 27px;
        width: 27px;
        object-fit: cover;
        left: -7%;
        top: -12%;
  }
  .btn-rounded{
        border-radius: 50px;
  }
  
</style>
<!-- Navbar -->

       <nav class="main-header navbar navbar-expand navbar-light border-top-0  border-left-0 border-right-0 text-sm shadow-sm bg-gradient-light">
        <!-- Left navbar links -->
        <ul class="navbar-nav">
          <li class="nav-item">
          <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
          </li>

          <li class="nav-item d-none d-sm-inline-block">
            <a href="<?php echo base_url ?>" class="nav-link"><b><?php echo (!isMobileDevice()) ? $_settings->info('name'):$_settings->info('short_name'); ?><!-- - Admin-->Registrar's Management Information System</b></a>
          </li>

        </ul>
        <!-- Right navbar links -->
        <ul class="navbar-nav ml-auto">
          <!-- Navbar Search -->
          <!-- <li class="nav-item">
            <a class="nav-link" data-widget="navbar-search" href="#" role="button">
            <i class="fas fa-search"></i>
            </a>
            <div class="navbar-search-block">
              <form class="form-inline">
                <div class="input-group input-group-sm">
                  <input class="form-control form-control-navbar" type="search" placeholder="Search" aria-label="Search">
                  <div class="input-group-append">
                    <button class="btn btn-navbar" type="submit">
                    <i class="fas fa-search"></i>
                    </button>
                    <button class="btn btn-navbar" type="button" data-widget="navbar-search">
                    <i class="fas fa-times"></i>
                    </button>
                  </div>
                </div>
              </form>
            </div>
          </li> -->
          <!-- Notifications Dropdown Menu -->
          <?php 
            $notif_count = 0;
            $notif_qry = $conn->query("SELECT COUNT(*) as cnt FROM `user_notifications` WHERE user_id = '{$_settings->userdata('id')}' AND is_read = 0");
            if($notif_qry && $notif_qry->num_rows > 0){
                $notif_count = $notif_qry->fetch_assoc()['cnt'];
            }
            $notif_list = $conn->query("SELECT * FROM `user_notifications` WHERE user_id = '{$_settings->userdata('id')}' ORDER BY date_created DESC LIMIT 5");
          ?>
          <li class="nav-item dropdown">
            <a class="nav-link" data-toggle="dropdown" href="#" aria-expanded="false">
              <i class="fas fa-bell"></i>
              <?php if($notif_count > 0): ?>
              <span class="badge badge-warning navbar-badge"><?php echo $notif_count ?></span>
              <?php endif; ?>
            </a>
            <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
              <span class="dropdown-item dropdown-header"><?php echo $notif_count ?> Notifications</span>
              <div class="dropdown-divider"></div>
              <?php if($notif_list && $notif_list->num_rows > 0): 
                while($notif = $notif_list->fetch_assoc()):
              ?>
              <a href="<?php echo base_url ?>admin/?page=notifications" class="dropdown-item">
                <i class="fas fa-<?php echo $notif['type'] == 'grade_verification' ? 'clipboard-check' : ($notif['type'] == 'grade_approval' ? 'check-circle' : ($notif['type'] == 'grade_deadline' ? 'clock' : ($notif['type'] == 'enrollment' ? 'file-alt' : 'info-circle'))) ?> mr-2 text-<?php echo $notif['type'] == 'grade_verification' ? 'warning' : ($notif['type'] == 'grade_approval' ? 'success' : ($notif['type'] == 'grade_deadline' ? 'primary' : ($notif['type'] == 'enrollment' ? 'info' : 'info'))) ?>"></i>
                <span class="text-muted float-right text-sm"><i><?php echo date("M d", strtotime($notif['date_created'])) ?></i></span>
                <p><?php echo htmlspecialchars($notif['title']) ?></p>
              </a>
              <div class="dropdown-divider"></div>
              <?php endwhile; ?>
              <?php else: ?>
              <span class="dropdown-item dropdown-header">No new notifications</span>
              <div class="dropdown-divider"></div>
              <?php endif; ?>
               <a href="<?php echo base_url ?>admin/?page=notifications" class="dropdown-item dropdown-footer">See All Notifications</a>
            </div>
          </li>
          <!-- Messages Dropdown Menu -->
            
          <li class="nav-item">
            <div class="btn-group nav-link">
                  <button type="button" class="btn btn-rounded badge badge-light dropdown-toggle dropdown-icon" data-toggle="dropdown">
                    <!--
                    <span><img src="<?php echo validate_image($_settings->userdata('avatar')) ?>" class="img-circle elevation-2 user-img" alt="User Image"></span>
-->
                    <span class="ml-3"><?php if ($_settings->userdata('type') == 1 )  { echo "Registrar" ;} elseif ($_settings->userdata('type') == 2 ) { echo "Enrollment Coordinator"; } elseif ($_settings->userdata('type') == 3 ) { echo "Academic Evaluator"; } elseif ($_settings->userdata('type') == 4 ) { echo "Faculty";} ?><!--<?php echo ucwords($_settings->userdata('firstname').' '.$_settings->userdata('lastname')) ?>--></span>
                    <span class="sr-only">Toggle Dropdown</span>
                  </button>
                  <div class="dropdown-menu" role="menu">
                    <a class="dropdown-item" href="<?php echo base_url.'admin/?page=user' ?>"><span class="fa fa-user"></span> My Account</a>
                    <div class="dropdown-divider"></div>
                    <a class="dropdown-item" href="<?php echo base_url.'/classes/Login.php?f=logout' ?>"><span class="fas fa-sign-out-alt"></span> Logout</a>
                  </div>
              </div>
          </li>
          <li class="nav-item">
            
          </li>
         <!--  <li class="nav-item">
            <a class="nav-link" data-widget="control-sidebar" data-slide="true" href="#" role="button">
            <i class="fas fa-th-large"></i>
            </a>
          </li> -->
        </ul>
      </nav>
      <!-- /.navbar -->
       
