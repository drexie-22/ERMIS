<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
define('DB_PORT', 1);
require_once __DIR__ . '/../classes/DatabaseDump.php';
$before = glob(sys_get_temp_dir() . '/ermis-dump-*');
try { DatabaseDump::create(); throw new RuntimeException('Unexpected successful dump on closed port'); }
catch (RuntimeException $e) {
 if (strpos($e->getMessage(), 'Database dump failed') !== 0) throw $e;
 if (glob(sys_get_temp_dir() . '/ermis-dump-*') !== $before) throw new RuntimeException('Failed dump leaked temporary files');
 echo "PASS failed dump rejected and private temporary files cleaned\n";
}
