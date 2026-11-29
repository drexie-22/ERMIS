<?php
require_once(__DIR__ . '/../config.php');
if ($_settings->userdata('id')) {
    if ($_settings->userdata('login_type') == 5) {
        $_settings->sess_des();
    } else {
        $_settings->sess_des();
    }
}
header('location: ' . base_url . 'admin/login.php');
exit;
