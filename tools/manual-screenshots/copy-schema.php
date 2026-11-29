<?php
if(PHP_SAPI!=='cli')exit(2);
$env=json_decode(file_get_contents(__DIR__.'/.runtime/environment.json'),true);
if($env['database']!=='sis_db_manual')exit(2);
$db=new mysqli($env['host'],$env['username'],$env['password'],$env['database']);
$rows=$db->query("SELECT TABLE_NAME,COLUMN_NAME,DATA_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='sis_db_manual' ORDER BY TABLE_NAME,ORDINAL_POSITION")->fetch_all(MYSQLI_ASSOC);
$tables=[];foreach($rows as $r)$tables[$r['TABLE_NAME']][]=$r['COLUMN_NAME'].':'.$r['DATA_TYPE'];
echo json_encode($tables,JSON_PRETTY_PRINT);
