<?php
if(PHP_SAPI!=='cli')exit(2);
$env=json_decode(file_get_contents(__DIR__.'/.runtime/environment.json'),true);
if($env['database']!=='sis_db_manual')exit(2);
$db=new mysqli($env['host'],$env['username'],$env['password'],$env['database']);
if($db->query('SELECT DATABASE() db')->fetch_assoc()['db']!=='sis_db_manual')exit(2);
$app=__DIR__.'/.runtime/app';
if(!is_dir($app.'/uploads/requirements'))mkdir($app.'/uploads/requirements',0700,true);
copy($app.'/uploads/manual-demo-document.svg',$app.'/uploads/requirements/manual-demo-document.svg');
$db->query("UPDATE student_requirements SET file_path='uploads/requirements/manual-demo-document.svg' WHERE file_path='uploads/manual-demo-document.svg'");
echo "Synthetic attachment moved inside the download handler's approved directory.\n";
