<?php
require_once(__DIR__.'/../../config.php');
$id=(int)($_GET['id']??0);$role=(int)$_settings->userdata('type');$user_id=(int)$_settings->userdata('id');
$q=$conn->query("SELECT sr.*,s.student_type,u.id student_user_id FROM student_requirements sr JOIN student_list s ON s.id=sr.student_id LEFT JOIN users u ON u.student_list_id=s.id AND u.type=5 WHERE sr.id='{$id}' AND sr.archived=0 LIMIT 1");$row=$q?$q->fetch_assoc():null;
$allowed=in_array($role,array(1,2),true)||($role===3&&$row&&$row['student_type']==='transferee')||($role===5&&$row&&(int)$row['student_user_id']===$user_id);
if(!$row||!$allowed){http_response_code(403);exit('Access denied.');}
$root=realpath(base_app.'uploads'.DIRECTORY_SEPARATOR.'requirements');$file=realpath(base_app.$row['file_path']);
if(!$root||!$file||strpos($file,$root.DIRECTORY_SEPARATOR)!==0||!is_file($file)){http_response_code(404);exit('File not found.');}
$name=preg_replace('/[\r\n"]+/','_',basename($row['original_filename']?:$file));
header('X-Content-Type-Options: nosniff');header('Content-Type: application/octet-stream');header('Content-Disposition: attachment; filename="'.$name.'"');header('Content-Length: '.filesize($file));readfile($file);exit;
