<?php

require_once __DIR__.'/../initialize.php';
if (session_status() === PHP_SESSION_NONE) session_start();


$timeout_duration = 30; 


if (isset($_SESSION['last_activity'])) {
    $elapsed_time = is_numeric($_SESSION['last_activity']) ? time() - (int)$_SESSION['last_activity'] : $timeout_duration + 1;

    if ($elapsed_time > $timeout_duration) {
        session_unset();  
        session_destroy(); 
        header('Location: '.base_url.'admin/login.php');
        exit();
    }
}

$_SESSION['last_activity'] = time();
?>
