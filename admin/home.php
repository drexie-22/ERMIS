<h1>Welcome to <?php echo $_settings->info('name') ?></h1>
<hr class="border-purple">
<style>
    .info-box{
        min-height: 110px;
        overflow: auto;
    }

    #website-cover{
        width:100%;
        /*
        height:30em;
        */
        height:auto;
        object-fit:cover;
        object-position:center center;
    }

    iframe {
            border: none;
            background: white;
            /*width: 400px; /* Adjust width as needed */
            width: 100%;
            height: auto; /* Adjust height as needed */
        }
</style>
<div class="row">
<!--
    <div class="col-12 col-sm-12 col-md-6 col-lg-3">
        <div class="info-box bg-gradient-light shadow">
            <span class="info-box-icon bg-gradient-dark elevation-1"><i class="fas fa-building"></i></span>
            <div class="info-box-content">
            <span class="info-box-text">Total Departments</span>
            <span class="info-box-number text-right">
                <?php 
                    echo $conn->query("SELECT * FROM `department_list` where delete_flag= 0 and `status` = 1 ")->num_rows;
                ?>
            </span>
            </div>
            <!- /.info-box-content --
        </div>
        <!- /.info-box --
    </div>
    -->
    <div class="col-12 col-sm-12 col-md-6 col-lg-3">
        <div class="info-box bg-gradient-light shadow">
            <span class="info-box-icon bg-gradient-primary elevation-1"><i class="fas fa-sitemap"></i></span>
            <div class="info-box-content">
            <span class="info-box-text">Total Courses</span>
            <span class="info-box-number text-right">
                <?php 
                    echo $conn->query("SELECT * FROM `course_list` where delete_flag= 0 and `status` = 1 ")->num_rows;
                ?>
            </span>
            </div>
            <!-- /.info-box-content -->
        </div>
        <!-- /.info-box -->
    </div>
<!--
    <div class="col-12 col-sm-12 col-md-6 col-lg-3">
        <div class="info-box bg-gradient-light shadow">
            <span class="info-box-icon bg-gradient-teal elevation-1"><i class="fas fa-book"></i></span>

            <div class="info-box-content">
            <span class="info-box-text">Total Subjects</span>
            <span class="info-box-number text-right">
                <?php 
                    echo $conn->query("SELECT * FROM `subject_list`")->num_rows;
                ?>
            </span>
            </div>
            <!- /.info-box-content --
        </div>
        <!- /.info-box --
    </div>
    -->
    <div class="col-12 col-sm-12 col-md-6 col-lg-3">
        <div class="info-box bg-gradient-light shadow">
            <span class="info-box-icon bg-gradient-teal elevation-1"><i class="fas fa-user-cog"></i></span>

            <div class="info-box-content">
            <span class="info-box-text">Users</span>
            <span class="info-box-number text-right">
                <?php 
                    echo $conn->query("SELECT * FROM `users`")->num_rows;
                ?>
            </span>
            </div>
        <!-- /.info-box -->
    </div>
    
    </div>
    <div class="col-12 col-sm-12 col-md-6 col-lg-3">
        <div class="info-box bg-gradient-light shadow">
            <span class="info-box-icon bg-gradient-pink elevation-1"><i class="fas fa-user-friends"></i></span>

            <div class="info-box-content">
            <span class="info-box-text">Total Students</span>
            <span class="info-box-number text-right">
                <?php 
                    echo $conn->query("SELECT * FROM `student_list`")->num_rows;
                ?>
            </span>
            </div>
            <!-- /.info-box-content -->
        </div>
            <!-- /.info-box-content -->
    </div>
    
<div class="row">
<?php 
        $i = 1;
        $qry = $conn->query("SELECT * FROM course_list ");
        while($row = $qry->fetch_assoc()):
    ?>
                    
    <div class="col-12 col-sm-12 col-md-9 col-lg-6"><!--   -->
        <div class="info-box bg-gradient-light shadow">
            <span class="info-box-icon bg-gradient-green elevation-1"><i class="fas fa-user-friends"></i></span>

            <div class="info-box-content">
            <span class="info-box-text">
            <!--
            Total Students in <?php echo $row['name'] ?></span>
            <?php $courseName = $row['name'] ?>
            
        -->
        <?php 
                $courseName = $row['name'];
                $wrappedText = wordwrap($courseName, 30, "<br>\n", true);
                echo "Total Students in " . $wrappedText;
            ?>
            <span class="info-box-number text-right">
                <?php 
                    echo $conn->query("SELECT * FROM `student_list` where course = '{$courseName}'")->num_rows;
                ?>
            </span>
            </div>
            <!-- /.info-box-content -->
        </div>
        <!-- /.info-box -->
    </div>
    <?php endwhile; ?>
</div>

<hr>
<div class="row">
    <!--
    <div class="col-md-12">
        <iframe></iframe>
    </div>
    <div class="col-md-12">
        <img src="<?= validate_image($_settings->info('cover')) ?>" alt="Website Cover" class="img-fluid border w-100" id="website-cover">
    </div>
    -->
</div>
