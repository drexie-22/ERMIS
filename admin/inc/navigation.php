
<style>

.right {
    transition: transform 0.3s ease; /* Smooth transition */
}

.rotate {
    transform: rotate(-90deg); /* Rotate arrow */
}
.dropdownNav {
    display: none; /* Initially hidden */
    position: absolute; /* Keep it positioned */
    background-color: #333;
    list-style: none;
    padding: 0;
    margin: 0;
    z-index: 1000; /* Ensure it appears above other elements */
}

.dropdownNav.show {
    display: block; /* Show when the class is added */
}



</style>
<!-- Main Sidebar Container -->
      <aside class="main-sidebar sidebar-dark-primary elevation-4 sidebar-no-expand bg-dark">
        <!-- Brand Logo -->
        <a href="<?php echo base_url ?>admin" class="brand-link bg-transparent text-sm border-0 shadow-sm">
        <img src="<?php echo validate_image($_settings->info('logo'))?>" alt="Store Logo" class="brand-image img-circle elevation-3 bg-black" style="width: 1.8rem;height: 1.8rem;max-height: unset;object-fit:scale-down;object-position:center center">
        <span class="brand-text font-weight-light"><?php echo $_settings->info('short_name') ?></span>
        </a>
        <!-- Sidebar -->
        <div class="sidebar os-host os-theme-light os-host-overflow os-host-overflow-y os-host-resize-disabled os-host-transition os-host-scrollbar-horizontal-hidden">
          <div class="os-resize-observer-host observed">
            <div class="os-resize-observer" style="left: 0px; right: auto;"></div>
          </div>
          <div class="os-size-auto-observer observed" style="height: calc(100% + 1px); float: left;">
            <div class="os-resize-observer"></div>
          </div>
          <div class="os-content-glue" style="margin: 0px -8px; width: 249px; height: 646px;"></div>
          <div class="os-padding">
            <div class="os-viewport os-viewport-native-scrollbars-invisible" style="overflow-y: scroll;">
              <div class="os-content" style="padding: 0px 8px; height: 100%; width: 100%;">
                <!-- Sidebar user panel (optional) -->
                <div class="clearfix"></div>
                <!-- Sidebar Menu -->
                <nav class="mt-4">
                   <ul class="nav nav-pills nav-sidebar flex-column text-sm nav-compact nav-flat nav-child-indent nav-collapse-hide-child" data-widget="treeview" role="menu" data-accordion="false">
                    <li class="nav-item">
                      <a href="./" class="nav-link nav-home">
                        <i class="nav-icon fas fa-tachometer-alt"></i>
                        <p>
                          Dashboard
                        </p>
                      </a>
                    </li>
                    <li class="nav-header">Students</li>
                    <?php if($_settings->userdata('type') == 1 || $_settings->userdata('type') == 2): ?>
                    <li class="nav-item">
                      <a href="<?php echo base_url ?>admin/?page=students/manage_student" class="nav-link nav-students_manage_student">
                        <i class="nav-icon fas fa-plus"></i>
                        <p>
                          New Student
                        </p>
                      </a>
                    </li>
                    <?php endif; ?>
                    <li class="nav-item">
                      <a href="<?php echo base_url ?>admin/?page=students" class="nav-link nav-students">
                        <i class="nav-icon fas fa-user-friends"></i>
                        <p>
                          Student List
                        </p>
                      </a>
                    </li>
                    <li class="nav-item">
                      <a href="<?php echo base_url ?>admin/?page=classroom" class="nav-link nav-classroom">
                      <i class="nav-icon fas fa-building"></i>
                        <p>
                         Class
                        </p>
                      </a>
                    </li>
                    <li class="nav-header">Task List</li>
                    <?php if($_settings->userdata('type') == 4): ?>
                    <li class="nav-item">
                      <a href="<?php echo base_url ?>admin/?page=faculty" class="nav-link nav-faculty">
                      <i class="nav-icon fas fa-book-open"></i>
                        <p>
                         Subjects
                        </p>
                      </a>
                    </li>
                    <li class="nav-item">
                      <a href="<?php echo base_url ?>admin/?page=grade" class="nav-link nav-grade">
                      <i class="nav-icon fas fa-pen"></i>
                        <p>
                         Grades
                        </p>
                      </a>
                    </li>
                    <?php endif; ?>
                    <?php if($_settings->userdata('type') == 1): ?>
                    <li class="nav-item">
                      <a href="<?php echo base_url ?>admin/?page=faculty" class="nav-link nav-faculty">
                      <i class="nav-icon fas fa-chalkboard-teacher"></i>
                        <p>
                         Faculties & Subjects
                        </p>
                      </a>
                    </li>
                        <li class="nav-item">
                        <a href="<?php echo base_url ?>admin/?page=grade/admin_grade" class="nav-link nav-grade_admin_grade">
                      <i class="nav-icon fas fa-pen"></i>
                        <p>
                         Grades
                        </p>
                      </a>
                    </li>
                      <?php endif; ?>

                      
                    
                    <!--user type 1 here--><?php if($_settings->userdata('type') == 1): ?>
                    <li class="nav-header">Maintenance</li>
                    <li class="nav-item">
                      <a href="<?php echo base_url ?>admin/?page=courses" class="nav-link nav-courses">
                        <i class="nav-icon fas fa-sitemap"></i>
                        <p>
                         Course List
                        </p>
                      </a>
                    </li>

                    <li class="nav-item">
                      <a href="<?php echo base_url ?>admin/?page=section" class="nav-link nav-section">
                        <i class="nav-icon fas fa-columns "></i>
                        <p>
                         Section List
                        </p>
                      </a>
                    </li>
                    <!--
                    <li class="nav-item dropdown">
                      <a href="<?php echo base_url ?>admin/?page=year" class="nav-link nav-year">
                        <i class="nav-icon fas fa-sort"></i>
                        <p>
                         Year Level
                        </p>
                      </a>
                    </li>
                    -->
                    <?php if($_settings->userdata('type') == 1): ?><li class="nav-item dropdown">
                    <a href="#" class="nav-link nav-subject-list">
                        <i class="nav-icon fas fa-book"></i>
                        <p>
                            Subject List
                            <i class="right fas fa-angle-left"></i> <!-- Arrow indicator -->
                        </p>
                    </a>
                    <ul class="dropdownNav">
                        <li class="nav-item">
                            <a href="<?php echo base_url ?>admin/?page=subjects" class="nav-link nav-subjects">
                                <p>All Subjects</p>
                            </a>
                        </li>

                      <?php 
                        $i = 1;
                        $qry = $conn->query("SELECT `name`, id as key_id from course_list ");
                        while($row = $qry->fetch_assoc()):
                      ?>
                      <li class="nav-item">
                        <a href="<?php echo base_url ?>admin/?page=subjects/subjectpercourse&course_id=<?php echo $row['key_id'] ?>" class="nav-link">
                          <p><?php echo $row['name'] ?></p>
                        </a>
                      </li>
                      <?php endwhile; ?>
                    </ul>
                  </li>

                    <li class="nav-item">
                      <a href="<?php echo base_url ?>admin/?page=user/list" class="nav-link nav-user_list">
                        <i class="nav-icon fas fa-users-cog"></i>
                        <p>
                          User List
                        </p>
                      </a>
                    </li>
                    <?php endif; ?>
                    <!--
                    <li class="nav-item dropdown">
                      <a href="<?php echo base_url ?>admin/?page=system_info" class="nav-link nav-system_info">
                        <i class="nav-icon fas fa-cogs"></i>
                        <p>
                          Settings
                        </p>
                      </a>
                    </li>
                    -->
                    <?php endif; ?>

                  </ul>
                </nav>
                <!-- /.sidebar-menu -->
              </div>
            </div>
          </div>
          <div class="os-scrollbar os-scrollbar-horizontal os-scrollbar-unusable os-scrollbar-auto-hidden">
            <div class="os-scrollbar-track">
              <div class="os-scrollbar-handle" style="width: 100%; transform: translate(0px, 0px);"></div>
            </div>
          </div>
          <div class="os-scrollbar os-scrollbar-vertical os-scrollbar-auto-hidden">
            <div class="os-scrollbar-track">
              <div class="os-scrollbar-handle" style="height: 55.017%; transform: translate(0px, 0px);"></div>
            </div>
          </div>
          <div class="os-scrollbar-corner"></div>
        </div>
        <!-- /.sidebar -->
      </aside>
      <script>
        var page;
    $(document).ready(function(){
      page = '<?php echo isset($_GET['page']) ? $_GET['page'] : 'home' ?>';
      page = page.replace(/\//gi,'_');

      if($('.nav-link.nav-'+page).length > 0){
             $('.nav-link.nav-'+page).addClass('active')
        if($('.nav-link.nav-'+page).hasClass('tree-item') == true){
            $('.nav-link.nav-'+page).closest('.nav-treeview').siblings('a').addClass('active')
          $('.nav-link.nav-'+page).closest('.nav-treeview').parent().addClass('menu-open')
        }
        if($('.nav-link.nav-'+page).hasClass('nav-is-tree') == true){
          $('.nav-link.nav-'+page).parent().addClass('menu-open')
        }

      }
      
		$('#receive-nav').click(function(){
      $('#uni_modal').on('shown.bs.modal',function(){
        $('#find-student [name="tracking_code"]').focus();
      })
			uni_modal("Enter Tracking Number","student/find_student.php");
		})
    })

    //added script here...
    
    document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.nav-item.dropdown > a').forEach(item => {
        item.addEventListener('click', function(event) {
            event.preventDefault(); // Prevent the default link behavior
            const dropdown = this.nextElementSibling; // Get the dropdown
            const arrow = this.querySelector('.right'); // Get the arrow

            if (dropdown) {
                dropdown.classList.toggle('show'); // Toggle visibility
                arrow.classList.toggle('rotate'); // Rotate arrow
            }
        });
    });

    // Close dropdown if clicked outside
    document.addEventListener('click', function(event) {
        const dropdowns = document.querySelectorAll('.dropdownNav');
        dropdowns.forEach(dropdown => {
            if (!dropdown.previousElementSibling.contains(event.target) && dropdown.classList.contains('show')) {
                dropdown.classList.remove('show'); // Close dropdown if clicked outside
                const arrow = dropdown.previousElementSibling.querySelector('.right');
                arrow.classList.remove('rotate'); // Reset arrow rotation
            }
        });
    });

    // Handle dropdown item clicks
    document.querySelectorAll('.dropdownNav .nav-item > a').forEach(link => {
        link.addEventListener('click', function(event) {
            event.stopPropagation(); // Prevent the click from bubbling up
            const href = this.getAttribute('href'); // Get the link's href
            
            // Optional: Keep the dropdown open
            // Navigate to the URL
            window.location.href = href; 
        });
    });
});


  </script>