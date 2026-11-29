<?php
require_once(__DIR__ . '/../config.php');

if (!$_settings->userdata('id') || $_settings->userdata('login_type') != 5) {
    echo '<script>location.href = "' . base_url . 'admin/login.php"</script>';
    exit;
}

// Load shared portal data so page modules can use $student, $section_name, $current_ay, etc.
require_once __DIR__ . '/_portal_data.php';

$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';

$pages = [
    'dashboard' => 'dashboard.php',
    'profile' => 'profile.php',
    'subjects' => 'subjects.php',
    'grades' => 'grades.php',
    'announcements' => 'announcements.php',
    'requirements' => 'requirements.php',
    'settings' => 'settings.php',
];

// Student-facing announcements and the student's own requirement checklist
// are available without exposing records belonging to other students.

$file = isset($pages[$page]) ? $pages[$page] : 'dashboard.php';
$file_path = __DIR__ . '/' . $file;

if (!file_exists($file_path)) {
    $file_path = __DIR__ . '/dashboard.php';
}

// Render the page inside the layout
ob_start();
include $file_path;
$sp_content = ob_get_clean();

include __DIR__ . '/layout.php';
