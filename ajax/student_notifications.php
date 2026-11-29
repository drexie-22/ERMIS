<?php
require_once('../config.php');

// Check if user is logged in as student
if(!isset($_SESSION['userdata']) || $_SESSION['userdata']['type'] != 5){
    echo json_encode(array('status' => 'error', 'msg' => 'Unauthorized'));
    exit;
}

$student_id = intval($_SESSION['userdata']['student_list_id'] ?? 0);

if($student_id > 0){
    // Get unread notification count
    $unread = $conn->query("SELECT COUNT(*) as cnt FROM student_notifications WHERE student_id = '{$student_id}' AND is_read = 0");
    $unread_count = $unread ? $unread->fetch_assoc()['cnt'] : 0;
    
    echo json_encode(array(
        'status' => 'success',
        'unread_count' => $unread_count
    ));
} else {
    echo json_encode(array(
        'status' => 'error',
        'msg' => 'Invalid student ID'
    ));
}
?>