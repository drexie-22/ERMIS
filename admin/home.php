
<?php require_once '../config.php'; ?>

<style>
    .dashboard-stat-card {
        transition: all 0.3s ease;
        border: none;
        box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    }
    .dashboard-stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 16px rgba(0,0,0,0.12);
    }
    .dashboard-stat-card .info-box-icon {
        border-radius: 8px;
        padding: 10px;
    }
    .dashboard-stat-card .info-box-number {
        font-size: 1.5rem;
        font-weight: 600;
    }
    .academic-banner {
        background: linear-gradient(135deg, #007bff 0%, #00c4ff 100%);
        color: white;
        border-radius: 10px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    }

    /* Academic Information heading and button */
    .academic-banner .academic-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 20px;
    }
    .academic-banner .academic-header h3 {
        color: white;
        margin: 0;
        font-weight: 600;
        font-size: 1.5rem;
    }
    .academic-banner .academic-header .edit_data {
        white-space: nowrap;
        flex-shrink: 0;
    }

    /* Semester and school year display */
    .academic-banner .banner-item {
        margin-bottom: 12px;
    }
    .academic-banner .banner-label {
        display: block;
        font-size: 1rem;
        font-weight: 600;
        opacity: 0.95;
        margin-bottom: 5px;
    }
    .academic-banner .banner-value {
        display: block;
        font-size: 1.65rem;
        font-weight: 700;
        line-height: 1.3;
        overflow-wrap: anywhere;
    }

    .grading-section {
        background: white;
        border-radius: 10px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    }
    .grading-section h3 {
        color: #333;
        margin-bottom: 15px;
        font-weight: 600;
        font-size: 1.1rem;
    }
    .grading-badge {
        display: inline-block;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 500;
        margin-left: 8px;
    }
    .grading-badge.open {
        background-color: #d4edda;
        color: #155724;
    }
    .grading-badge.closed {
        background-color: #f8d7da;
        color: #721c24;
    }
    .deadline-item {
        padding: 6px 0;
        border-bottom: 1px solid #f0f0f0;
    }
    .deadline-item:last-child {
        border-bottom: none;
    }
    .section-card {
        background: white;
        border-radius: 10px;
        padding: 20px;
        margin-bottom: 20px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    }
    .section-card h3 {
        color: #333;
        margin-bottom: 15px;
        font-weight: 600;
        font-size: 1.1rem;
    }
    .stat-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 15px;
        margin-bottom: 20px;
    }

    @media (max-width: 768px) {
        .stat-grid {
            grid-template-columns: 1fr;
        }
    }

    /* Live Date & Time Display */
    .academic-banner .row {
        align-items: stretch;
    }
    .academic-banner .col-md-8 {
        display: flex;
        flex-direction: column;
    }
    .live-datetime {
        flex: 1 1 auto;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        background: rgba(255, 255, 255, 0.15);
        border-radius: 10px;
        padding: 18px 12px;
        margin-top: 20px;
        backdrop-filter: blur(10px);
        min-height: 140px;
    }
    .live-datetime .dt-date {
        font-size: 1.15rem;
        color: #fff;
        opacity: 0.95;
        margin-bottom: 8px;
        letter-spacing: 0.3px;
        white-space: nowrap;
    }
    .live-datetime .dt-date i {
        margin-right: 7px;
    }
    .live-datetime .dt-time {
        font-size: 2.6rem;
        font-weight: 700;
        color: #fff;
        line-height: 1.1;
        letter-spacing: 1px;
        white-space: nowrap;
    }
    .live-datetime .dt-time i {
        font-size: 2rem;
        margin-right: 8px;
        vertical-align: middle;
    }

    @media (max-width: 991px) {
        .live-datetime .dt-time {
            font-size: 2.1rem;
        }
        .live-datetime .dt-date {
            font-size: 1rem;
            white-space: normal;
        }
    }

    @media (max-width: 576px) {
        .academic-banner .academic-header {
            align-items: flex-start;
        }
        .academic-banner .academic-header h3 {
            font-size: 1.25rem;
        }
        .academic-banner .banner-value {
            font-size: 1.35rem;
        }
    }
</style>

<?php if((int)$_settings->userdata('type') === 1): ?>
<div class="mb-3">
    <h2 class="mb-1">Registrar Dashboard</h2>
    <p class="text-muted mb-0">Central overview of enrollment, grades, deadlines, and system activity.</p>
</div>
<?php endif; ?>

<!-- Academic Info Banner -->
<div class="academic-banner">
    <div class="row">
        <div class="col-md-8">

            <!-- Heading and Update Button -->
            <div class="academic-header">
                <h3>
                    <i class="fas fa-graduation-cap"></i> Academic Information
                </h3>

                <?php if($_settings->userdata('type') == 1 || $_settings->userdata('type') == 2): ?>
                <a href="javascript:void(0)"
                   class="btn btn-sm btn-light edit_data"
                   data-id="<?php echo $conn->query("SELECT id FROM acad_info ORDER BY id DESC LIMIT 1")->fetch_assoc()['id'] ?? ''; ?>">
                    <i class="fas fa-edit"></i> Update Academic Details
                </a>
                <?php endif; ?>
            </div>

            <!-- Current Semester and School Year -->
            <div class="row">
                <div class="col-md-6">
                    <div class="banner-item">
                        <span class="banner-label">Current Semester</span>
                        <span class="banner-value">
                            <?php
                            echo htmlspecialchars(
                                $conn->query("SELECT semester FROM acad_info ORDER BY id DESC LIMIT 1")->fetch_assoc()['semester'] ?? 'N/A'
                            );
                            ?>
                        </span>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="banner-item">
                        <span class="banner-label">School Year</span>
                        <span class="banner-value">
                            <?php
                            echo htmlspecialchars(
                                $conn->query("SELECT school_year FROM acad_info ORDER BY id DESC LIMIT 1")->fetch_assoc()['school_year'] ?? 'N/A'
                            );
                            ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Live Date & Time Display -->
            <div class="live-datetime">
                <div class="dt-date">
                    <i class="fas fa-calendar-alt"></i>
                    <span id="live-date"></span>
                </div>
                <div class="dt-time">
                    <i class="fas fa-clock"></i>
                    <span id="live-clock"></span>
                </div>
            </div>

            <script>
            (function(){
                function pad(n) {
                    return n < 10 ? '0' + n : n;
                }

                function updateDatetime() {
                    var now = new Date();
                    var days = [
                        'Sunday', 'Monday', 'Tuesday', 'Wednesday',
                        'Thursday', 'Friday', 'Saturday'
                    ];
                    var months = [
                        'January', 'February', 'March', 'April',
                        'May', 'June', 'July', 'August',
                        'September', 'October', 'November', 'December'
                    ];

                    var dateStr = days[now.getDay()] + ', ' +
                        months[now.getMonth()] + ' ' +
                        now.getDate() + ', ' + now.getFullYear();

                    var h = now.getHours();
                    var ampm = h >= 12 ? 'PM' : 'AM';
                    h = h % 12;
                    h = h ? h : 12;

                    var timeStr = h + ':' +
                        pad(now.getMinutes()) + ':' +
                        pad(now.getSeconds()) + ' ' + ampm;

                    var dEl = document.getElementById('live-date');
                    var tEl = document.getElementById('live-clock');

                    if(dEl) {
                        dEl.textContent = dateStr;
                    }
                    if(tEl) {
                        tEl.textContent = timeStr;
                    }
                }

                updateDatetime();
                setInterval(updateDatetime, 1000);
            })();
            </script>

        </div>

        <div class="col-md-4">
            <?php
            // Evaluate grading status — triggers automatic deadline transitions
            require_once(__DIR__ . '/../classes/Master.php');
            $dashboardMaster = new Master();
            $dashboard_state = $dashboardMaster->evaluateGradingStatus();
            $_gr = $conn->query("SELECT * FROM grading_restriction ORDER BY id LIMIT 1")->fetch_assoc();
            ?>

            <div class="grading-section" style="background: rgba(255,255,255,0.15); backdrop-filter: blur(10px);">
                <h3 style="color: white; font-size: 1rem;">
                    <i class="fas fa-tasks"></i> Grading Status
                </h3>

                <?php if($_gr): ?>
                    <div class="banner-item">
                        <b>Prelim:</b>
                        <span class="grading-restriction-prelim grading-badge <?= $_gr['prelim'] ? 'open' : 'closed' ?>">
                            <?= $_gr['prelim'] ? 'Open' : 'Closed' ?>
                        </span>
                    </div>

                    <div class="banner-item">
                        <b>Midterm:</b>
                        <span class="grading-restriction-midterm grading-badge <?= $_gr['midterm'] ? 'open' : 'closed' ?>">
                            <?= $_gr['midterm'] ? 'Open' : 'Closed' ?>
                        </span>
                    </div>

                    <div class="banner-item">
                        <b>Final:</b>
                        <span class="grading-restriction-final grading-badge <?= $_gr['final'] ? 'open' : 'closed' ?>">
                            <?= $_gr['final'] ? 'Open' : 'Closed' ?>
                        </span>
                    </div>

                    <?php if($dashboard_state['grading_period']): ?>
                    <div class="banner-item">
                        <b>Current Period:</b>
                        <span class="grading-badge open">
                            <?= $dashboard_state['grading_period'] ?>
                        </span>
                    </div>

                    <div class="banner-item">
                        <b>Submission Status:</b>
                        <span class="grading-badge <?= $dashboard_state['submission_allowed'] ? 'open' : 'closed' ?>">
                            <?= $dashboard_state['submission_allowed'] ? 'OPEN' : 'CLOSED' ?>
                        </span>
                    </div>

                    <?php if($dashboard_state['deadline_info']): ?>
                    <div class="banner-item">
                        <b>Deadline:</b>
                        <small><?= date('M j, Y - g:i A', strtotime($dashboard_state['deadline_info']['deadline'])) ?></small>
                    </div>
                    <?php else: ?>
                    <div class="banner-item">
                        <b>Deadline:</b>
                        <small>Not Set</small>
                    </div>
                    <?php endif; ?>
                    <?php endif; ?>

                    <?php if($_settings->userdata('type') == 1): ?>
                    <div class="mt-2">
                        <a href="javascript:void(0)"
                           class="btn btn-sm btn-light edit_activity"
                           data-id="<?php echo $_gr['id']; ?>">
                            <i class="fas fa-edit"></i> Update
                        </a>

                        <?php if($dashboard_state['grading_period']): ?>
                        <a href="?page=deadline" class="btn btn-sm btn-primary">
                            <i class="fas fa-clock"></i> Set Deadline
                        </a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Statistics Cards -->
<div class="stat-grid">
    <?php if($_settings->userdata('type') == 1): ?>
    <div class="info-box dashboard-stat-card shadow">
        <span class="info-box-icon elevation-1" style="background:linear-gradient(315deg,rgb(0, 132, 255),rgb(0, 195, 255)); color:white;">
            <i class="fas fa-sitemap"></i>
        </span>
        <div class="info-box-content">
            <span class="info-box-text">Total Courses</span>
            <span class="info-box-number text-right">
                <?php echo $conn->query("SELECT COUNT(*) as cnt FROM `course_list` where delete_flag = 0 and `status` = 1")->fetch_assoc()['cnt']; ?>
            </span>
        </div>
    </div>

    <div class="info-box dashboard-stat-card shadow">
        <span class="info-box-icon elevation-1" style="background:linear-gradient(315deg,rgb(146, 0, 0),rgb(255, 0, 0)); color:white;">
            <i class="fas fa-users"></i>
        </span>
        <div class="info-box-content">
            <span class="info-box-text">Total Students</span>
            <span class="info-box-number text-right total-students-count">
                <?php echo $conn->query("SELECT COUNT(*) as cnt FROM `student_list`")->fetch_assoc()['cnt']; ?>
            </span>
        </div>
    </div>
    <?php endif; ?>

    <?php if($_settings->userdata('type') == 1): ?>
    <div class="info-box dashboard-stat-card shadow">
        <span class="info-box-icon elevation-1" style="background:linear-gradient(315deg,rgb(255, 193, 7),rgb(255, 160, 0)); color:white;">
            <i class="fas fa-clock"></i>
        </span>
        <div class="info-box-content">
            <span class="info-box-text">Pending Grade Approvals</span>
            <span class="info-box-number text-right pending-grades-count">
                <?php echo $conn->query("SELECT COUNT(*) as cnt FROM `subjects_history` WHERE verification_status = 'verified'")->fetch_assoc()['cnt'] ?? 0; ?>
            </span>
        </div>
    </div>

    <div class="info-box dashboard-stat-card shadow">
        <span class="info-box-icon elevation-1" style="background:linear-gradient(315deg,rgb(0, 200, 83),rgb(0, 230, 118)); color:white;">
            <i class="fas fa-file-alt"></i>
        </span>
        <div class="info-box-content">
            <span class="info-box-text">Pending Enrollment</span>
            <span class="info-box-number text-right pending-enrollment-count">
                <?php echo $conn->query("SELECT COUNT(*) as cnt FROM `enrollment_requests` WHERE status IN ('Submitted','Under Review')")->fetch_assoc()['cnt'] ?? 0; ?>
            </span>
        </div>
    </div>

    <div class="info-box dashboard-stat-card shadow">
        <span class="info-box-icon elevation-1" style="background:linear-gradient(315deg,rgb(0, 188, 212),rgb(0, 230, 255)); color:white;">
            <i class="fas fa-chalkboard-teacher"></i>
        </span>
        <div class="info-box-content">
            <span class="info-box-text">Total Faculty</span>
            <span class="info-box-number text-right total-faculty-count">
                <?php echo $conn->query("SELECT COUNT(*) as cnt FROM `users` WHERE type = 4 AND status = 1")->fetch_assoc()['cnt'] ?? 0; ?>
            </span>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php if((int)$_settings->userdata('type') === 2):
    require_once __DIR__.'/../classes/CoordinatorAcademicPopulation.php';
    $dashboardPeriod = $conn->query('SELECT school_year, semester FROM acad_info ORDER BY id DESC LIMIT 1')->fetch_assoc() ?: [];
    $dashboardPopulation = CoordinatorAcademicPopulation::summary(
        $conn,
        (string)($dashboardPeriod['school_year'] ?? ''),
        ['semester' => $dashboardPeriod['semester'] ?? '']
    );
    $dashboardTotal = $dashboardPopulation['total'];
    $dashboardMale = $dashboardPopulation['male'];
    $dashboardFemale = $dashboardPopulation['female'];
    $dashboardRegular = $dashboardPopulation['regular'];
    $dashboardTransferee = $dashboardPopulation['transferee'];
    $dashboardPending = $dashboardPopulation['pending'];
    $dashboardSexPercent = function($count) use ($dashboardTotal) {
        return $dashboardTotal ? round(($count / $dashboardTotal) * 100) : 0;
    };
?>

<div class="d-flex justify-content-between align-items-center mb-2">
    <div>
        <h2 class="mb-0">Enrollment Coordinator Dashboard</h2>
        <small class="text-muted">
            Enrollment Statistics &mdash;
            <?= htmlspecialchars($dashboardPeriod['school_year'] ?? 'Not configured') ?>,
            <?= htmlspecialchars($dashboardPeriod['semester'] ?? 'Not configured') ?>
        </small>
    </div>
    <a href="?page=enrollment/statistics" class="btn btn-primary btn-sm">
        <i class="fas fa-chart-bar mr-1"></i> View Full Statistics
    </a>
</div>

<div class="stat-grid">
    <?php
    $dashboardCards = array(
        array('Total Enrolled', $dashboardTotal, 'fas fa-user-graduate', 'primary'),
        array('Male', $dashboardMale, 'fas fa-mars', 'info'),
        array('Female', $dashboardFemale, 'fas fa-venus', 'danger'),
        array('Pending Requests', $dashboardPending, 'fas fa-clock', 'warning'),
        array('Regular', $dashboardRegular, '', 'success'),
        array('Transferee', $dashboardTransferee, 'fas fa-exchange-alt', 'secondary')
    );
    foreach($dashboardCards as $card):
    ?>
    <div class="info-box dashboard-stat-card shadow">
        <span class="info-box-icon bg-<?= $card[3] ?> elevation-1">
            <i class="<?= $card[2] ?>"></i>
        </span>
        <div class="info-box-content">
            <span class="info-box-text"><?= $card[0] ?></span>
            <span class="info-box-number text-right"><?= $card[1] ?></span>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="row mb-3">
    <div class="col-lg-6">
        <div class="section-card mb-0">
            <div class="d-flex justify-content-between align-items-center">
                <h3 class="mb-0">
                    <i class="fas fa-venus-mars text-primary"></i> Enrollment by Sex
                </h3>
                <a href="?page=enrollment/statistics" class="small">Details</a>
            </div>

            <div class="mt-3">
                <div class="d-flex justify-content-between">
                    <span>Male</span>
                    <strong>
                        <?= $dashboardMale ?>
                        <small class="text-muted">(<?= $dashboardSexPercent($dashboardMale) ?>%)</small>
                    </strong>
                </div>
                <div class="progress mb-3" style="height:12px">
                    <div class="progress-bar bg-info" style="width:<?= $dashboardSexPercent($dashboardMale) ?>%"></div>
                </div>

                <div class="d-flex justify-content-between">
                    <span>Female</span>
                    <strong>
                        <?= $dashboardFemale ?>
                        <small class="text-muted">(<?= $dashboardSexPercent($dashboardFemale) ?>%)</small>
                    </strong>
                </div>
                <div class="progress" style="height:12px">
                    <div class="progress-bar bg-danger" style="width:<?= $dashboardSexPercent($dashboardFemale) ?>%"></div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Deadlines, Activities, and Notifications -->
<div class="row">
    <?php if($_settings->userdata('type') == 1): ?>
    <div class="col-md-4">
        <div class="section-card">
            <h3><i class="fas fa-clock text-warning"></i> Active Deadlines</h3>
            <div class="active-deadlines-list">
                <?php
                $deadlines = @$conn->query("SELECT * FROM `grade_submission_deadlines` WHERE status = 'Open' ORDER BY deadline ASC LIMIT 5");
                if($deadlines && $deadlines->num_rows > 0):
                    while($dl = $deadlines->fetch_assoc()):
                ?>
                <div class="deadline-item">
                    <small>
                        <span class="badge badge-<?= $dl['grading_period'] == 'Prelim' ? 'primary' : ($dl['grading_period'] == 'Midterm' ? 'warning' : 'success') ?>">
                            <?= $dl['grading_period'] ?>
                        </span>
                        <?= date('M j, Y g:i A', strtotime($dl['deadline'])) ?>
                    </small>
                </div>
                <?php
                    endwhile;
                else:
                ?>
                <p class="text-muted"><small>No active deadlines</small></p>
                <?php endif; ?>
            </div>

            <div class="mt-2">
                <a href="<?php echo base_url ?>admin/?page=deadline" class="btn btn-sm btn-default border">
                    <i class="fa fa-clock"></i> Manage Deadlines
                </a>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php if((int)$_settings->userdata('type') === 1):

$dashboardActivitySummary = static function(array $activity): string {
    if(
        ($activity['module'] ?? '') !== 'Student Promotion' ||
        ($activity['action'] ?? '') !== 'Progression subjects auto-enrolled'
    ) {
        return $activity['remarks'] ?: $activity['module'];
    }

    $outcome = json_decode((string)($activity['remarks'] ?? ''), true);

    foreach(['added', 'blocked', 'existing'] as $field) {
        if(!is_array($outcome[$field] ?? null)) {
            return 'Subject auto-enrollment completed.';
        }
    }

    $summary = count($outcome['added']) . ' subjects added, ' .
        count($outcome['blocked']) . ' skipped due to unmet prerequisites';

    if($outcome['existing']) {
        $summary .= ', ' . count($outcome['existing']) . ' already enrolled';
    }

    return $summary . '.';
};

$recent_activities = $conn->query("
    SELECT ua.*, CONCAT(u.firstname,' ',u.lastname) user_name
    FROM user_actions ua
    LEFT JOIN users u ON u.id=ua.user_id
    ORDER BY ua.date_created DESC, ua.id DESC
    LIMIT 7
");

$dashboard_active = $conn->query("
    SELECT firstname, lastname, type, last_activity
    FROM users
    WHERE status=1
      AND last_activity IS NOT NULL
      AND last_activity >= (NOW()-INTERVAL 15 MINUTE)
    ORDER BY last_activity DESC
    LIMIT 5
");

$dashboard_roles = array(
    1 => 'Registrar',
    2 => 'Enrollment Coordinator',
    3 => 'Evaluator',
    4 => 'Faculty',
    5 => 'Student'
);
?>

<div class="row">
    <div class="col-lg-8">
        <div class="section-card h-100">
            <div class="d-flex justify-content-between align-items-center">
                <h3><i class="fas fa-history text-primary"></i> Recent Activities</h3>
                <a href="?page=activity_logs" class="btn btn-sm btn-default border">View All Activities</a>
            </div>

            <div class="list-group list-group-flush">
                <?php if($recent_activities && $recent_activities->num_rows): ?>
                    <?php while($a = $recent_activities->fetch_assoc()): ?>
                    <div class="list-group-item px-0 py-2">
                        <div class="d-flex justify-content-between">
                            <strong><?= htmlspecialchars($a['action']) ?></strong>
                            <small class="text-muted text-nowrap ml-3">
                                <?= date('M d, h:i A', strtotime($a['date_created'])) ?>
                            </small>
                        </div>
                        <div class="small">
                            <?= htmlspecialchars($dashboardActivitySummary($a)) ?>
                        </div>
                        <div class="small text-muted">
                            <?= htmlspecialchars($a['user_name'] ?: 'System') ?>
                            ·
                            <?= htmlspecialchars($a['role_label'] ?: 'System') ?>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="text-muted mb-0">No recent activities.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="section-card h-100">
            <div class="d-flex justify-content-between align-items-center">
                <h3><i class="fas fa-user-clock text-success"></i> Active Users</h3>
                <a href="?page=activity_logs" class="small">Details</a>
            </div>

            <?php if($dashboard_active && $dashboard_active->num_rows): ?>
                <?php while($u = $dashboard_active->fetch_assoc()):
                    $mins = max(0, floor((time() - strtotime($u['last_activity'])) / 60));
                ?>
                <div class="deadline-item">
                    <span class="badge badge-success badge-pill mr-2">Active</span>
                    <strong><?= htmlspecialchars(trim($u['firstname'] . ' ' . $u['lastname'])) ?></strong>
                    <div class="small text-muted ml-5">
                        <?= htmlspecialchars($dashboard_roles[(int)$u['type']] ?? 'User') ?>
                        ·
                        <?= ($mins < 1 ? 'Just now' : $mins . ' minute(s) ago') ?>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p class="text-muted mb-0">No users are currently active.</p>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
$(document).ready(function(){
    $('.edit_data').click(function(){
        uni_modal(
            "Update Academic Details",
            "<?php echo base_url ?>admin/info/manage_acad_info.php?id=" + $(this).attr('data-id')
        );
    });

    $('.edit_activity').click(function(){
        uni_modal(
            "Activate/Deactivate Grade Input",
            "<?php echo base_url ?>admin/info/manage_grade_act.php?id=" + $(this).attr('data-id')
        );
    });
});

// Load dashboard updates script
if (typeof _base_url_ !== 'undefined') {
    var script = document.createElement('script');
    script.src = _base_url_ + 'build/js/dashboard-updates.js';
    script.async = true;
    document.head.appendChild(script);
}
</script>
