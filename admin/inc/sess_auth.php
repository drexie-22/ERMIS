<?php 
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if(isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') 
    $link = "https"; 
else
    $link = "http"; 
$link .= "://"; 
$link .= $_SERVER['HTTP_HOST']; 
$link .= $_SERVER['REQUEST_URI'];

if(!isset($_SESSION['userdata']) && strpos($link, 'login.php') === false && strpos($link, 'register.php') === false){
	redirect('admin/login.php');
}
if(isset($_SESSION['userdata']) && strpos($link, 'login.php') !== false){
	redirect('admin/index.php');
}
 $module = array('','admin','admin','admin','admin','student');
 // login_type: 1=Registrar, 2=Enrollment, 3=Evaluator, 4=Faculty, 5=Student
 if(isset($_SESSION['userdata']) && (strpos($link, 'index.php') !== false || strpos($link, 'admin/') !== false) && !in_array($_SESSION['userdata']['login_type'], array(1,2,3,4))){
 	echo "<script>alert('Access Denied!');location.replace('".base_url.$module[$_SESSION['userdata']['login_type']]."');</script>";
     exit;
 }
