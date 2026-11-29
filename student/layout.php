<?php
// Shared variables ($student, $section_name, $current_ay, $current_sem,
// $latest_enrollment, $enrollment_status) are populated by
// _portal_data.php, which is included by the router before this layout.
if (!isset($student) || !is_array($student)) {
    // Defensive: if layout is hit directly (shouldn't happen), bail out.
    echo '<script>location.href = "' . base_url . 'admin/login.php"</script>';
    exit;
}

$current_page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
$page_title_map = [
    'dashboard' => 'Dashboard',
    'profile' => 'My Profile',
    'subjects' => 'My Subjects',
    'grades' => 'My Grades',
    'announcements' => 'Announcements',
    'requirements' => 'My Requirements',
    'settings' => 'Settings',
];
$page_title = isset($page_title_map[$current_page]) ? $page_title_map[$current_page] : 'Student Portal';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?> - Student Portal</title>
    <link rel="stylesheet" href="<?= base_url ?>plugins/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="<?= base_url ?>dist/css/adminlte.min.css">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --primary-color: #667eea;
            --secondary-color: #764ba2;
            --text-muted: #6c757d;
            --card-shadow: 0 2px 8px rgba(0,0,0,0.08);
            --card-shadow-hover: 0 4px 12px rgba(0,0,0,0.12);
        }
        * { box-sizing: border-box; }
        body {
            background: #f0f2f5;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            margin: 0;
            min-height: 100vh;
        }

        /* Sidebar */
        .sp-sidebar {
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            width: 260px;
            background: #1e1e2d;
            color: #a4a4b8;
            overflow-y: auto;
            z-index: 100;
            transition: transform 0.3s ease;
        }
        .sp-sidebar::-webkit-scrollbar { width: 4px; }
        .sp-sidebar::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.1); border-radius: 2px; }
        .sp-brand {
            padding: 1.5rem 1.25rem;
            background: var(--primary-gradient);
            color: white;
            text-align: left;
        }
        .sp-brand h4 { margin: 0; font-size: 1.1rem; font-weight: 600; }
        .sp-brand p { margin: 2px 0 0; font-size: 0.75rem; opacity: 0.9; }
        .sp-nav {
            list-style: none;
            padding: 0.75rem 0;
            margin: 0;
        }
        .sp-nav-header {
            padding: 0.75rem 1.25rem 0.5rem;
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            color: #5d5d75;
            letter-spacing: 0.5px;
        }
        .sp-nav-item a {
            display: flex;
            align-items: center;
            padding: 0.7rem 1.25rem;
            color: #a4a4b8;
            text-decoration: none;
            font-size: 0.9rem;
            border-left: 3px solid transparent;
            transition: all 0.2s;
        }
        .sp-nav-item a:hover { background: rgba(255,255,255,0.05); color: #fff; }
        .sp-nav-item a.active {
            background: rgba(102, 126, 234, 0.15);
            color: #fff;
            border-left-color: #667eea;
        }
        .sp-nav-item i { width: 20px; margin-right: 10px; text-align: center; }
        .sp-nav-item .badge { margin-left: auto; }
        .sp-sidebar-footer {
            padding: 1rem 1.25rem;
            border-top: 1px solid rgba(255,255,255,0.05);
            font-size: 0.75rem;
            color: #5d5d75;
        }

        /* Main content area */
        .sp-main {
            margin-left: 260px;
            min-height: 100vh;
            transition: margin-left 0.3s ease;
        }
        .sp-topbar {
            background: white;
            padding: 0.75rem 1.5rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 50;
        }
        .sp-topbar h1 { margin: 0; font-size: 1.25rem; font-weight: 600; color: #495057; }
        .sp-topbar .sp-user {
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--text-muted);
            font-size: 0.9rem;
        }
        .sp-topbar .sp-user img,
        .sp-topbar .sp-user .sp-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: var(--primary-gradient);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 0.8rem;
        }
        .sp-content {
            padding: 1.5rem;
        }
        .sp-toggle-btn {
            display: none;
            background: none;
            border: none;
            color: #495057;
            font-size: 1.25rem;
            cursor: pointer;
        }

        /* Cards */
        .sp-card {
            background: white;
            border-radius: 8px;
            box-shadow: var(--card-shadow);
            margin-bottom: 1.25rem;
            overflow: hidden;
        }
        .sp-card-header {
            background: #f8f9fa;
            border-bottom: 1px solid #dee2e6;
            font-weight: 600;
            padding: 0.85rem 1.25rem;
            color: #495057;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .sp-card-header i { margin-right: 8px; color: var(--primary-color); }
        .sp-card-body { padding: 1.25rem; }

        /* Dashboard cards */
        .sp-dash-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1.25rem;
        }
        .sp-stat-card {
            background: white;
            border-radius: 8px;
            padding: 1.25rem;
            box-shadow: var(--card-shadow);
            transition: transform 0.2s;
        }
        .sp-stat-card:hover { transform: translateY(-2px); box-shadow: var(--card-shadow-hover); }
        .sp-stat-card .sp-stat-icon { font-size: 1.5rem; }
        .sp-stat-card .sp-stat-number { font-size: 1.5rem; font-weight: 700; color: var(--primary-color); }
        .sp-stat-card .sp-stat-label { font-size: 0.8rem; color: var(--text-muted); }
        .sp-stat-card.success .sp-stat-number { color: #28a745; }
        .sp-stat-card.warning .sp-stat-number { color: #ffc107; }
        .sp-stat-card.danger .sp-stat-number { color: #dc3545; }
        .sp-stat-card.info .sp-stat-number { color: #17a2b8; }

        .sp-welcome-header {
            background: var(--primary-gradient);
            color: white;
            padding: 1.5rem 1.75rem;
            border-radius: 8px;
            margin-bottom: 1.25rem;
        }
        .sp-welcome-header h3 { margin: 0; font-weight: 600; }
        .sp-welcome-header p { margin: 5px 0 0; opacity: 0.9; font-size: 0.9rem; }

        .sp-table { width: 100%; border-collapse: collapse; }
        .sp-table th { font-weight: 600; color: #495057; padding: 0.65rem 0.75rem; text-align: left; border-bottom: 2px solid #dee2e6; font-size: 0.85rem; }
        .sp-table td { padding: 0.65rem 0.75rem; border-bottom: 1px solid #f0f0f0; font-size: 0.9rem; }
        .sp-table tbody tr:hover { background: #f8f9fa; }

        .sp-info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.75rem; }
        .sp-info-item { padding: 0.5rem 0; }
        .sp-info-item label { display: block; font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase; font-weight: 600; letter-spacing: 0.5px; }
        .sp-info-item .sp-info-value { font-size: 0.95rem; color: #212529; font-weight: 500; margin-top: 2px; }

        .sp-btn {
            display: inline-block;
            padding: 0.45rem 1rem;
            border-radius: 4px;
            border: 1px solid transparent;
            font-size: 0.875rem;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.2s;
        }
        .sp-btn-primary { background: var(--primary-gradient); color: white; border: none; }
        .sp-btn-primary:hover { opacity: 0.9; color: white; }
        .sp-btn-default { background: white; color: #495057; border-color: #dee2e6; }
        .sp-btn-default:hover { background: #f8f9fa; color: #212529; }
        .sp-btn-success { background: #28a745; color: white; }
        .sp-btn-danger { background: #dc3545; color: white; }
        .sp-btn-info { background: #17a2b8; color: white; }
        .sp-btn-sm { padding: 0.25rem 0.65rem; font-size: 0.8rem; }

        .sp-badge {
            display: inline-block;
            padding: 0.25em 0.6em;
            font-size: 0.75em;
            font-weight: 600;
            border-radius: 0.25rem;
        }
        .sp-badge-success { background: #d4edda; color: #155724; }
        .sp-badge-warning { background: #fff3cd; color: #856404; }
        .sp-badge-info { background: #d1ecf1; color: #0c5460; }
        .sp-badge-danger { background: #f8d7da; color: #721c24; }
        .sp-badge-secondary { background: #e2e3e5; color: #383d41; }
        .sp-badge-primary { background: #cfe2ff; color: #084298; }

        .sp-quick-link-card {
            display: block;
            background: white;
            border-radius: 8px;
            padding: 1.25rem;
            box-shadow: var(--card-shadow);
            text-decoration: none;
            color: inherit;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .sp-quick-link-card:hover { transform: translateY(-2px); box-shadow: var(--card-shadow-hover); color: inherit; }
        .sp-quick-link-card .sp-ql-icon { font-size: 1.5rem; color: var(--primary-color); margin-bottom: 0.5rem; }
        .sp-quick-link-card .sp-ql-title { font-weight: 600; color: #495057; }
        .sp-quick-link-card .sp-ql-desc { font-size: 0.8rem; color: var(--text-muted); margin-top: 2px; }

        .sp-list-group { list-style: none; padding: 0; margin: 0; }
        .sp-list-group-item { padding: 0.75rem 0; border-bottom: 1px solid #f0f0f0; }
        .sp-list-group-item:last-child { border-bottom: none; }

        .sp-mobile-overlay {
            display: none;
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 99;
        }

        @media (max-width: 768px) {
            .sp-sidebar { transform: translateX(-100%); }
            .sp-sidebar.open { transform: translateX(0); }
            .sp-main { margin-left: 0; }
            .sp-toggle-btn { display: block; }
            .sp-mobile-overlay.open { display: block; }
        }
    </style>
</head>
<body>
    <div class="sp-mobile-overlay" id="spMobileOverlay"></div>
    <aside class="sp-sidebar" id="spSidebar">
        <div class="sp-brand">
            <h4><i class="fas fa-graduation-cap mr-2"></i>Student Portal</h4>
            <p><?= htmlspecialchars($student['firstname'] . ' ' . $student['lastname']) ?></p>
        </div>
        <ul class="sp-nav">
            <li class="sp-nav-item">
                <a href="?page=dashboard" class="<?= $current_page == 'dashboard' ? 'active' : '' ?>">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
            </li>
            <li class="sp-nav-item">
                <a href="?page=profile" class="<?= $current_page == 'profile' ? 'active' : '' ?>">
                    <i class="fas fa-user"></i> My Profile
                </a>
            </li>
            <li class="sp-nav-header">Academic</li>
            <li class="sp-nav-item">
                <a href="?page=subjects" class="<?= $current_page == 'subjects' ? 'active' : '' ?>">
                    <i class="fas fa-book"></i> My Subjects
                </a>
            </li>
            <li class="sp-nav-item">
                <a href="?page=grades" class="<?= $current_page == 'grades' ? 'active' : '' ?>">
                    <i class="fas fa-chart-bar"></i> My Grades
                </a>
            </li>
            <li class="sp-nav-header">Information</li>
            <li class="sp-nav-item">
                <a href="?page=announcements" class="<?= $current_page == 'announcements' ? 'active' : '' ?>">
                    <i class="fas fa-bullhorn"></i> Announcements
                </a>
            </li>
            <li class="sp-nav-item">
                <a href="?page=requirements" class="<?= $current_page == 'requirements' ? 'active' : '' ?>">
                    <i class="fas fa-folder-open"></i> My Requirements
                </a>
            </li>
            <li class="sp-nav-header">Account</li>
            <li class="sp-nav-item">
                <a href="?page=settings" class="<?= $current_page == 'settings' ? 'active' : '' ?>">
                    <i class="fas fa-cog"></i> Settings
                </a>
            </li>
            <li class="sp-nav-item">
                <a href="<?= base_url ?>classes/Login.php?f=student_logout">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </li>
        </ul>
        <div class="sp-sidebar-footer">
            Student ID: <?= htmlspecialchars($student['student_id'] ?? 'N/A') ?>
        </div>
    </aside>

    <main class="sp-main">
        <div class="sp-topbar">
            <div class="d-flex align-items-center">
                <button class="sp-toggle-btn" id="spToggleBtn" aria-label="Toggle menu">
                    <i class="fas fa-bars"></i>
                </button>
                <h1 class="ml-2"><?= htmlspecialchars($page_title) ?></h1>
            </div>
            <div class="sp-user">
                <span class="d-none d-sm-inline"><?= htmlspecialchars($student['firstname'] . ' ' . $student['lastname']) ?></span>
                <div class="sp-avatar"><?= strtoupper(substr($student['firstname'], 0, 1) . substr($student['lastname'], 0, 1)) ?></div>
            </div>
        </div>
        <div class="sp-content">
            <?php echo $sp_content ?? ''; ?>
        </div>
    </main>

    <script src="<?= base_url ?>plugins/jquery/jquery.min.js"></script>
    <script src="<?= base_url ?>plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="<?= base_url ?>plugins/sweetalert2/sweetalert2.min.js"></script>
    <script>
    var _base_url_ = '<?php echo base_url ?>';
    // Mobile sidebar toggle
    (function(){
        var btn = document.getElementById('spToggleBtn');
        var sb = document.getElementById('spSidebar');
        var ov = document.getElementById('spMobileOverlay');
        if(btn && sb && ov){
            btn.addEventListener('click', function(){ sb.classList.toggle('open'); ov.classList.toggle('open'); });
            ov.addEventListener('click', function(){ sb.classList.remove('open'); ov.classList.remove('open'); });
        }
    })();
    </script>
</body>
</html>
