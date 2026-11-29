<?php
// Loaded only by the separate documentation server / application snapshot.
if (PHP_SAPI !== 'cli-server') { http_response_code(403); exit('Documentation server required'); }
$manualEnvironment=json_decode(file_get_contents(__DIR__.'/.runtime/environment.json'),true);
if (($manualEnvironment['database']??'')!=='sis_db_manual' || !hash_equals($manualEnvironment['token'],$_SERVER['HTTP_X_ERMIS_MANUAL_KEY']??'')) { http_response_code(403);exit('Documentation access denied'); }
define('ERMIS_DOCUMENTATION_MODE',true);
define('DB_SERVER',$manualEnvironment['host']);
define('DB_USERNAME',$manualEnvironment['username']);
define('DB_PASSWORD',$manualEnvironment['password']);
define('DB_NAME','sis_db_manual');
define('base_url',$manualEnvironment['baseURL']);
define('base_app',str_replace('\\','/',__DIR__).'/.runtime/app/');
ini_set('session.save_path',__DIR__.'/.runtime/sessions');
ini_set('session.name','ERMIS_MANUAL_SESSION');
ini_set('session.cookie_httponly','1');
ini_set('session.cookie_samesite','Strict');
ini_set('session.use_strict_mode','1');
ini_set('log_errors','1');
ini_set('error_log',__DIR__.'/.runtime/php-errors.log');
// Individual JSON errors remain visible to the automation; never hide PHP failures.
header('X-ERMIS-Documentation: sis_db_manual');
header('Cache-Control: no-store');
unset($manualEnvironment);
