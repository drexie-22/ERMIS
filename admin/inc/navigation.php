
<style>

.vertical-nav{
  height: 100%;
  overflow-y: auto;
}

.right {
    transition: transform 0.3s ease; /* Smooth transition */
}

.rotate {
    transform: rotate(90deg); /* Rotate arrow */
}
.dropdownNav {
    display: none; /* Initially hidden */
    background-color: #333;
    list-style: none;
    padding: 0;
    margin: 0;
    z-index: 1000; /* Ensure it appears above other elements */
    /* Removeed
    position: relative;
    */
}

.dropdownNav.show {
    display: block; /* Show when the class is added */
}
.course-nav{
  padding-left:10px;
}


</style>

<!-- Main Sidebar Container -->
      <aside class="main-sidebar sidebar-dark-primary elevation-4 sidebar-no-expand bg-dark">
        <!-- Brand Logo -->
        <?php if($_settings->userdata('type') != 5):?>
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
        <?php endif; ?>
          <div class="os-content-glue" style="margin: 0px -8px; width: 249px; height: 646px;"></div>
          <div class="os-padding">
            <div class="os-viewport os-viewport-native-scrollbars-invisible" style="overflow-y: scroll;">
              <div class="os-content" style="padding: 0px 8px; height: 100%; width: 100%;">
                <!-- Sidebar user panel (optional) -->
                <div class="clearfix"></div>
                <!-- Sidebar Menu -->
                <nav class="mt-4 vertical-nav">
                  <ul class="nav nav-pills nav-sidebar flex-column text-sm nav-compact nav-flat nav-child-indent nav-collapse-hide-child" data-widget="treeview" role="menu" data-accordion="false">
                    
                    <?php if($_settings->userdata('type') != 5):?>
                    <li class="nav-item">
                      <a href="./" class="nav-link nav-home">
                        <i class="nav-icon fas fa-tachometer-alt"></i>
                        <p>
                          Dashboard
                        </p>
                      </a>
                    </li>
                    <?php endif; ?>
                    <?php if(in_array((int)$_settings->userdata('type'), array(2,3,4), true)): ?>
                    <li class="nav-item">
                      <a href="<?php echo base_url ?>admin/?page=announcements/view" class="nav-link nav-announcements_view">
                        <i class="nav-icon fas fa-bullhorn"></i><p>Announcements</p>
                      </a>
                    </li>
                    <?php endif; ?>
                    <?php if($_settings->userdata('type') != 4):?>
                    <li class="nav-header">Students</li>
                    <?php endif;?>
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
<?php if(in_array((int)$_settings->userdata('type'), array(1, 2), true)): ?>
                     
                     <?php endif; ?>

                     <?php if($_settings->userdata('type') == 1 || $_settings->userdata('type') == 2): ?>
                     <li class="nav-item">
                       <a href="<?php echo base_url ?>admin/?page=enrollment" class="nav-link nav-enrollment">
                         <i class="nav-icon fas fa-clipboard-list"></i>
                         <p>Enrollment Requests</p>
                       </a>
                     </li>
                     <?php endif; ?>

                     <?php if($_settings->userdata('type') == 2): ?>
                     <li class="nav-item">
                       <a href="<?php echo base_url ?>admin/?page=enrollment/statistics" class="nav-link nav-enrollment_statistics">
                         <i class="nav-icon fas fa-chart-bar"></i>
                         <p>Enrollment Statistics</p>
                       </a>
                     </li>
                     <li class="nav-item">
                       <a href="<?php echo base_url ?>admin/?page=enrollment/report_statistics" class="nav-link nav-enrollment_report_statistics">
                         <i class="nav-icon fas fa-file-excel"></i><p>Enrollment Data</p>
                       </a>
                     </li>
                     <li class="nav-item">
                       <a href="<?php echo base_url ?>admin/?page=enrollment/tally" class="nav-link nav-enrollment_tally">
                         <i class="nav-icon fas fa-table"></i><p>Tally</p>
                       </a>
                     </li>
                     <?php endif; ?>

                     <?php if((int)$_settings->userdata('type') === 3): ?>
                     <li class="nav-item">
                       <a href="<?php echo base_url ?>admin/?page=evaluate/enrollment" class="nav-link nav-evaluate_enrollment nav-evaluate_enrollment_review">
                         <i class="nav-icon fas fa-clipboard-check"></i>
                         <p>Transferee Evaluations</p>
                       </a>
                     </li>
                     <?php endif; ?>

<!-- student list navigation for Registrars-->
                    <?php if($_settings->userdata('type') == 1): ?>
                    <li class="nav-item dropdown">
                      <a href="#" class="nav-link nav-students nav-students_studentpercourse nav-students_studentperyear">
                        <i class="nav-icon fas fa-user-friends"></i>
                          <p>
                              Student List
                              <i class="right fas fa-angle-right"></i> <!-- Arrow indicator -->
                          </p>
                      </a>
                      <ul class="dropdownNav course-nav">
                        <li class="nav-item">
                          <a href="<?php echo base_url ?>admin/?page=students" class="nav-link">
                            <p>All Students</p>
                          </a>
                        </li>

                        <!--
                        <?php           
                          $courseqry = $conn->query("SELECT `name` FROM course_list WHERE `name` = 'Basic Education'");
                          $courseidqry = $conn->query("SELECT `id` FROM course_list WHERE `name` = 'Basic Education'");
                          // Fetch the result
                          $courseName = $courseqry->fetch_assoc();
                          $stdcourseId = $courseidqry->fetch_assoc();

                          // Check if a course was found
                          if ($courseName) {
                            $courseNameString = $courseName['name']; // The 'name' field as a string
                          } else {
                            $courseNameString = ""; // If no result found, set to an empty string
                          }
                          
                          if ($stdcourseId) {
                            $coureIdString = $stdcourseId['id']; // The 'name' field as a string
                          } else {
                            $coureIdString = ""; // If no result found, set to an empty string
                          }
                        ?>
                        <li class="nav-item">
                          <a href="<?php echo base_url ?>admin/?page=students/studentpercourse&courseId=<?php echo $coureIdString; ?>" class="nav-link">
                            <p><?php echo $courseNameString;?>
                          </a>
                          <!--
                          <ul class="dropdownNav course-nav">
                              <?php 
                                $yrqry = $conn->query("SELECT `grade` FROM grade_level");
                                while($yrrow = $yrqry->fetch_assoc()):
                              ?>
                                <li class="nav-item">
                                  <a href="<?php echo base_url ?>admin/?page=students/studentperyear&student_course=<?php echo $coureIdString; ?>&student_year=<?php echo $yrrow['grade']; ?>" class="nav-link">
                                    <p><?php echo $yrrow['grade']; ?></p>
                                    <i class="right fas fa-long-arrow-alt-right"></i>
                                  </a>
                                </li>
                              <?php endwhile; ?>
                          </ul>
                                
                        </li>
                                -->

                        <!--
                        <?php 
                          $i = 1;
                          $qry = $conn->query("SELECT `year`, year as key_name from year_level ");
                          while($row = $qry->fetch_assoc()):
                        ?>
                        <li class="nav-item">
                          <a href="<?php echo base_url ?>admin/?page=students/studentperyear&student_year=<?php echo $row['key_name'] ?>" class="nav-link">
                            <p><?php echo $row['year'] ?>
                            </p>
                          </a>
                        </li>
                        <?php endwhile; ?>
                          -->

                        <!-- Students per course and year goes here! -->
                        <?php 
                          // Query to get all courses
                          $qry_courses = $conn->query("SELECT `name`, id as key_id FROM course_list WHERE NOT `name` = 'Basic Education'");

                          // Query to get all year levels (no need to run it multiple times)
                          $qry_years = $conn->query("SELECT `year`, year as key_name FROM year_level");

                          // Fetch the year level data and store it in an array
                          $year_levels = [];
                          while ($ylrow = $qry_years->fetch_assoc()) {
                              $year_levels[] = $ylrow; // Store each year level in an array
                          }

                          // Loop through each course
                          while ($clrow = $qry_courses->fetch_assoc()):
                        ?>
                          <li class="nav-item dropdown">
                            <!-- Course Link -->
                            <a href="<?php echo base_url ?>admin/?page=students/studentpercourse&courseId=<?php echo $clrow['key_id']; ?>" class="nav-link">
                              <p><?php echo $clrow['name']; ?>
                              </p>
                            </a>
<!--
                            <ul class="dropdownNav course-nav">
                              <?php 
                                // Loop through the year levels for each course
                                foreach ($year_levels as $ylrow):
                              ?>
                                <li class="nav-item">
                                  <a href="<?php echo base_url ?>admin/?page=students/studentperyear&student_course=<?php echo $clrow['key_id'] ?>&student_year=<?php echo $ylrow['key_name'] ?>" class="nav-link">
                                    <p><?php echo $ylrow['year']; ?></p>
                                    <i class="right fas fa-long-arrow-alt-right"></i>
                                  </a>
                                </li>
                              <?php endforeach; ?>
                            </ul>
                                -->
                          </li>
                        <?php endwhile; ?>
                      </ul>
                    </li>
                    <?php endif;?>
<!-- student list navigation for enrollment coordinator -->
                  <?php if($_settings->userdata('type') == 2): ?>
                      
                    <li class="nav-item dropdown">
                      <a href="#" class="nav-link nav-students nav-students_studentpercourse nav-students_studentperyear nav-students_studentPerEntry">
                        <i class="nav-icon fas fa-user-friends"></i>
                          <p>
                              Student List
                              <i class="right fas fa-angle-right"></i> <!-- Arrow indicator -->
                          </p>
                      </a>
                      <ul class="dropdownNav course-nav">
                        <li class="nav-item">
                          <a href="<?php echo base_url ?>admin/?page=students" class="nav-link">
                            <i class="nav-icon fas fa-users"></i>
                            <p>All Students</p>
                          </a>
                        </li>

                        <!-- Students per course and year goes here! -->
                        <?php 
                          // Query to get all courses
                          $qry_courses = $conn->query("SELECT `name`, id as key_id FROM course_list WHERE NOT `name` = 'Basic Education'");

                          // Query to get all year levels (no need to run it multiple times)
                          $qry_years = $conn->query("SELECT `year`, year as key_name FROM year_level");

                          // Fetch the year level data and store it in an array
                          $year_levels = [];
                          while ($ylrow = $qry_years->fetch_assoc()) {
                              $year_levels[] = $ylrow; // Store each year level in an array
                          }

                          // Loop through each course
                          while ($clrow = $qry_courses->fetch_assoc()):
                        ?>
                          <li class="nav-item dropdown course-nav">
                            <!-- Course Link -->
                            <a href="<?php echo base_url ?>admin/?page=students/studentpercourse&courseId=<?php echo $clrow['key_id']; ?>" class="nav-link">
                              <p><?php echo $clrow['name']; ?>
                              
                              </p>
                            </a>
                          </li>
                        <?php endwhile; ?>

<!--                         
                        <?php
                          $i = 1;
                          $qry = $conn->query("SELECT DISTINCT REPLACE(REPLACE(REPLACE(school_year, ' ', ''), '\n', ''), '\r', '') AS dor_year, REPLACE(REPLACE(REPLACE(school_year, ' ', ''), '\n', ''), '\r', '') AS academic_year
                                              -- replace the distinct with the code below
                                              -- MIN(YEAR(dor)) AS dor_year, MIN(YEAR(dor)) + 1 AS 'yearAdded'
                                              FROM academic_history
                                              GROUP BY student_id
                                              ORDER BY dor_year DESC");
                          while($row = $qry->fetch_assoc()):
                            // Get the current dor_year from the URL
                            $currentYear = isset($_GET['dor_year']) ? $_GET['dor_year'] : ''; 
                            // Check if the dor_year in the database matches the current dor_year in the URL
                            $activeClass = ($currentYear == $row['dor_year']) ? 'active' : ''; // Active class for current dor_year

                            $string = $row['academic_year'];
                            $noSpacesString = str_replace(' ', '', $string);
                        ?>

                        <li class="nav-item">
                          <a href="<?php echo base_url ?>admin/?page=students/studentPerEntry&year=<?php echo $row['academic_year']; ?>" class="nav-link <?php echo $activeClass; ?>">
                            <i class="nav-icon fas fa-calendar-check"></i>
                            <p>AY, <?php echo $row['academic_year'];?></p>
                          </a>
                        </li>
                        <?php endwhile; ?> -->

                        <!-- <?php // This holds the code for the unique entry date per student; upon enrollment
                          $i = 1;
                          $qry = $conn->query("SELECT DISTINCT REPLACE(REPLACE(REPLACE(school_year, ' ', ''), '\n', ''), '\r', '') AS dor_year, REPLACE(REPLACE(REPLACE(school_year, ' ', ''), '\n', ''), '\r', '') AS academic_year
                                              -- replace the distinct with the code below
                                              -- MIN(YEAR(dor)) AS dor_year, MIN(YEAR(dor)) + 1 AS 'yearAdded'
                                              FROM academic_history
                                              GROUP BY student_id
                                              ORDER BY dor_year DESC");
                          while($row = $qry->fetch_assoc()):
                            // Get the current dor_year from the URL
                            $currentYear = isset($_GET['dor_year']) ? $_GET['dor_year'] : ''; 
                            // Check if the dor_year in the database matches the current dor_year in the URL
                            $activeClass = ($currentYear == $row['dor_year']) ? 'active' : ''; // Active class for current dor_year

                            $string = $row['academic_year'];
                            $noSpacesString = str_replace(' ', '', $string);
                        ?>

                        <li class="nav-item">
                          <a href="<?php echo base_url ?>admin/?page=students/studentPerEntry&year=<?php echo $row['academic_year']; ?>" class="nav-link <?php echo $activeClass; ?>">
                            <i class="nav-icon fas fa-calendar-check"></i>
                            <p>AY, <?php echo $row['academic_year'];?></p>
                          </a>
                        </li>
                        <?php endwhile; ?> -->

                      </ul>
                    </li>
                  <?php endif;?>
                  

                  <!-- student list navigation for academic evaluator -->
                    <?php if($_settings->userdata('type') == 3): ?>
                      <li class="nav-item dropdown">
                        <a href="#" class="nav-link nav-students nav-students_studentpercourse nav-students_studentperyear nav-students_studentPerEntry">
                          <i class="nav-icon fas fa-user-friends"></i>
                            <p>
                                Student List
                                <i class="right fas fa-angle-right"></i> <!-- Arrow indicator -->
                            </p>
                        </a>
                        <ul class="dropdownNav course-nav">
                          <li class="nav-item">
                            <a href="<?php echo base_url ?>admin/?page=students" class="nav-link">
                              <i class="nav-icon fas fa-users"></i>
                              <p>All Students</p>
                            </a>
                          </li>
                          <!-- Students per course and year goes here! -->
                          <?php 
                            // Query to get all courses
                            $qry_courses = $conn->query("SELECT `name`, id as key_id FROM course_list WHERE NOT `name` = 'Basic Education'");

                            // Query to get all year levels (no need to run it multiple times)
                            $qry_years = $conn->query("SELECT `year`, year as key_name FROM year_level");

                            // Fetch the year level data and store it in an array
                            $year_levels = [];
                            while ($ylrow = $qry_years->fetch_assoc()) {
                                $year_levels[] = $ylrow; // Store each year level in an array
                            }

                            // Loop through each course
                            while ($clrow = $qry_courses->fetch_assoc()):
                          ?>
                            <li class="nav-item dropdown course-nav">
                              <!-- Course Link -->
                              <a href="<?php echo base_url ?>admin/?page=students/studentpercourse&courseId=<?php echo $clrow['key_id']; ?>" class="nav-link">
                                <p><?php echo $clrow['name']; ?>
                                
                                </p>
                              </a>
                            </li>
                          <?php endwhile; ?>
<!--                           
                          <?php 
                            $i = 1;
                            $qry = $conn->query("SELECT DISTINCT REPLACE(REPLACE(REPLACE(school_year, ' ', ''), '\n', ''), '\r', '') AS dor_year, REPLACE(REPLACE(REPLACE(school_year, ' ', ''), '\n', ''), '\r', '') AS academic_year
                                                -- replace the distinct with the code below
                                                -- MIN(YEAR(dor)) AS dor_year, MIN(YEAR(dor)) + 1 AS 'yearAdded'
                                                FROM academic_history
                                                GROUP BY student_id
                                                ORDER BY dor_year DESC");
                            while($row = $qry->fetch_assoc()):
                              // Get the current dor_year from the URL
                              $currentYear = isset($_GET['dor_year']) ? $_GET['dor_year'] : ''; 
                              // Check if the dor_year in the database matches the current dor_year in the URL
                              $activeClass = ($currentYear == $row['dor_year']) ? 'active' : ''; // Active class for current dor_year

                              $string = $row['academic_year'];
                              $noSpacesString = str_replace(' ', '', $string);
                          ?>
                              <li class="nav-item">
                                <a href="<?php echo base_url ?>admin/?page=students/studentPerEntry&year=<?php echo $row['academic_year'] ?>" class="nav-link <?php echo $activeClass; ?>">
                                  <i class="nav-icon fas fa-calendar-check"></i>
                                  <p>AY, <?php echo $row['academic_year']; ?></p>
                                </a>
                              </li>
                            <?php endwhile; ?>
                             -->
                        </ul>
                      </li>
                    <?php endif; ?>
                    
                    <?php if($_settings->userdata('type') != 5): ?>
                    <li class="nav-header">Task List</li>
                    <?php endif;?>

                    <?php if($_settings->userdata('type') == 4): ?>
                    <li class="nav-item">
                      <a href="<?php echo base_url ?>admin/?page=faculty" class="nav-link nav-faculty">
                      <i class="nav-icon fas fa-book-open"></i>
                        <p>
                         Subjects & Section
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
                    <?php endif; ?>
                      <?php if($_settings->userdata('type') == 1):
                        $pending_verification = $conn->query("SELECT COALESCE(SUM((prelim_verification_status = 'submitted') + (midterm_verification_status = 'submitted') + (finals_verification_status = 'submitted')), 0) as cnt FROM `subjects_history`")->fetch_assoc()['cnt'] ?? 0;
                      ?>
                      <li class="nav-item dropdown">
                        <a href="<?php echo base_url ?>admin/?page=grade/admin_grade" class="nav-link nav-grade nav-grade_year_selection  nav-grade_student_selection">
                          <i class="nav-icon fas fa-pen"></i>
                          <p>
                            Grades
                            <?php if($pending_verification > 0): ?><span class="badge badge-info right"><?php echo $pending_verification ?></span><?php endif; ?>
                            <i class="right fas fa-angle-right"></i> <!-- Arrow indicator -->
                          </p>
                        </a>
                        <ul class="dropdownNav">
                          <li class="nav-item">
                            <a href="<?php echo base_url ?>admin/?page=grade/for_verification" class="nav-link <?php echo (isset($_GET['page']) && $_GET['page'] == 'grade/for_verification') ? 'active' : '' ?>">
                              <p>For Verification
                                <?php if($pending_verification > 0): ?><span class="badge badge-info right"><?php echo $pending_verification ?></span><?php endif; ?>
                              </p>
                            </a>
                          </li>
                          <?php 
                            $i = 1;
                            $qry = $conn->query("SELECT `name`, id as key_id from course_list
                                                WHERE delete_flag = 0");
                            while($row = $qry->fetch_assoc()):
                          ?>
                          <li class="nav-item dropdown">
                            <a href="<?php echo base_url ?>admin/?page=grade/year_selection&courseId=<?php echo $row['key_id'] ?>" class="nav-link">
                              <p><?php echo $row['name'] ?></p>
                            </a>
                          </li>
                          <?php endwhile; ?>
                        </ul>
                      </li>
                    <?php endif; ?>
                    
                    <?php if($_settings->userdata('type') == 1 || $_settings->userdata('type') == 2): ?>
                    <li class="nav-item dropdown">
                      <a href="#" class="nav-link <?php echo (isset($_GET['reportId']) && $_GET['reportId'] == 3) ? 'active' : ''; ?>">
                        <i class="nav-icon fas fa-user"></i>
                        <p>
                          Student Profile
                          <i class="right fas fa-angle-right"></i> <!-- Arrow indicator -->
                        </p>
                      </a>
                      <ul class="dropdownNav">
                        <?php 
                          $i = 1;
                          $qry = $conn->query("SELECT `name`, id as key_id from course_list
                                              WHERE delete_flag = 0");
                          while($row = $qry->fetch_assoc()):
                        ?>
                        <li class="nav-item dropdown">
                          <a href="<?php echo base_url ?>admin/?page=report/student_selection&reportId=3&courseId=<?php echo $row['key_id'] ?>" class="nav-link">
                            <p><?php echo $row['name'] ?></p>
                          </a>
                        </li>
                        <?php endwhile; ?>
                      </ul>
                    </li>
                    <?php endif; ?>
                    
                      <?php if($_settings->userdata('type') == 1): ?>
                    <li class="nav-item dropdown">
                      <a href="#" class="nav-link <?php echo (isset($_GET['reportId']) && $_GET['reportId'] == 1) ? 'active' : ''; ?>">
                      <i class="nav-icon fas fa-chart-line"></i>
                        <p>
                         Promotional Report
                         <i class="right fas fa-angle-right"></i> <!-- Arrow indicator -->
                        </p>
                      </a>
                      <ul class="dropdownNav">
                        <?php 
                          $i = 1;
                          $qry = $conn->query("SELECT `name`, id as key_id from course_list where `status` = 1 and `name` != 'Basic Education'");
                          while($row = $qry->fetch_assoc()):
                        ?>
                        <li class="nav-item">
                          <a href="<?php echo base_url ?>admin/?page=report/student_selection&reportId=1&courseId=<?php echo $row['key_id'] ?>" class="nav-link">
                            <p><?php echo $row['name'] ?></p>
                          </a>
                        </li>
                        <?php endwhile; ?>
                      </ul>
                    </li>
                    <?php endif; ?>
                    <?php if($_settings->userdata('type') == 1 || $_settings->userdata('type') == 2): ?>
                    
                    <li class="nav-item dropdown">
                    <a href="#" class="nav-link <?php echo (isset($_GET['reportId']) && $_GET['reportId'] == 2) ? 'active' : ''; ?>">
                      <i class="nav-icon fas fa-file-signature"></i>
                        <p>
                        Enrollment Report
                        <i class="right fas fa-angle-right"></i> <!-- Arrow indicator -->
                        </p>
                      </a>
                      <ul class="dropdownNav">
                        <?php 
                          $i = 1;
                          $qry = $conn->query("SELECT `name`, id as key_id from course_list where `status` = 1 and `name` != 'Basic Education'");
                          while($row = $qry->fetch_assoc()):
                        ?>
                        <li class="nav-item">
                          <a href="<?php echo base_url ?>admin/?page=report/student_selection&reportId=2&courseId=<?php echo $row['key_id'] ?>" class="nav-link">
                            <p><?php echo $row['name'] ?></p>
                          </a>
                        </li>
                        <?php endwhile; ?>
                      </ul>
                    </li>
                    <?php endif; ?>
                    
                    
                    <?php if($_settings->userdata('type') == 1 || $_settings->userdata('type') == 2): ?>
                    <li class="nav-item">
                      <a href="<?php echo base_url ?>admin/?page=progression" class="nav-link nav-progression">
                        <i class="nav-icon fas fa-user-graduate"></i>
                        <p>
                         Student Promotion
                        </p>
                      </a>
                    </li>
                    <?php if($_settings->userdata('type') == 2): ?>
                    <li class="nav-item">
                      <a href="<?php echo base_url ?>admin/?page=requirements/students" class="nav-link nav-requirements nav-requirements_students">
                        <i class="nav-icon fas fa-folder-open"></i>
                        <p>
                          Requirements
                        </p>
                      </a>
                    </li>
                    <?php endif; ?>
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
                    
                    <!--
                    <li class="nav-item">
                      <a href="<?php echo base_url ?>admin/?page=tvet_courses" class="nav-link nav-tvet_courses">
                        <i class="nav-icon fas fa-cog"></i>
                        <p>
                         TVET Courses
                        </p>
                      </a>
                    </li>
                    -->

                    
                    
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
                    <?php if($_settings->userdata('type') == 1): ?>
                    <li class="nav-item dropdown">
                      <a href="#" class="nav-link nav-subjects nav-subjects_subjectpercourse">
                        <i class="nav-icon fas fa-book"></i>
                          <p>
                              Subject List
                              <i class="right fas fa-angle-right"></i> <!-- Arrow indicator -->
                          </p>
                      </a>
                      <ul class="dropdownNav">
                        <li class="nav-item">
                          <a href="<?php echo base_url ?>admin/?page=subjects" class="nav-link">
                            <p>All Subjects</p>
                          </a>
                        </li>

                        <?php 
                          $i = 1;
                          $qry = $conn->query("SELECT `name`, id as key_id from course_list
                                              WHERE delete_flag = 0");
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
                       <a href="<?php echo base_url ?>admin/?page=announcements" class="nav-link nav-announcements">
                         <i class="nav-icon fas fa-bullhorn"></i>
                         <p>
                           Announcements
                         </p>
                       </a>
                     </li>
                     <li class="nav-item dropdown">
                       <a href="#" class="nav-link nav-requirements nav-requirements_students">
                         <i class="nav-icon fas fa-folder-open"></i>
                         <p>
                           Requirements
                           <i class="right fas fa-angle-right"></i>
                         </p>
                       </a>
                       <ul class="dropdownNav">
                         <li class="nav-item"><a href="<?php echo base_url ?>admin/?page=requirements" class="nav-link"><p>Requirements</p></a></li>
                         <li class="nav-item"><a href="<?php echo base_url ?>admin/?page=requirements/students" class="nav-link"><p>Student Requirements</p></a></li>
                       </ul>
                     </li>
                     <li class="nav-item">
                       <a href="<?php echo base_url ?>admin/?page=activity_logs" class="nav-link nav-activity_logs">
                         <i class="nav-icon fas fa-history"></i>
                         <p>
                           Activity Logs
                         </p>
                       </a>
                     </li>
                     <li class="nav-item">
                       <a href="<?php echo base_url ?>admin/?page=user/list" class="nav-link nav-user_list">
                         <i class="nav-icon fas fa-users-cog"></i>
                         <p>
                           User List
                         </p>
                       </a>
                     </li>
	<li class="nav-item">
                       <a href="<?php echo base_url ?>admin/?page=user/position" class="nav-link nav-user_position">
                         <i class="nav-icon fas fa-user-tag"></i>
                         <p>
                           Position List
                         </p>
                       </a>
                     </li>
                    <li class="nav-item">
                      <a href="<?php echo base_url ?>backup_db.php" class="nav-link nav-backup_db">
                        <i class="nav-icon fas fa-database"></i>
                        <p>
                          Back Up Database
                        </p>
                      </a>
                    </li>
                    <li class="nav-item">
                      <a href="<?php echo base_url ?>admin/?page=deadline" class="nav-link nav-deadline">
                        <i class="nav-icon fas fa-clock"></i>
                        <p>
                          Grade Submission Deadline
                        </p>
                      </a>
                    </li>
                    
                    <!-- <li class="nav-item">
                      <a href="<?php echo base_url ?>admin/?page=system_info" class="nav-link nav-system_info">
                        <i class="nav-icon fas fa-cogs"></i>
                        <p>
                          Settings
                        </p>
                      </a>
                    </li> -->
                         
                    <?php endif; ?>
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
