<?php
$dev_data = array('id'=>'-1','firstname'=>'Developer','lastname'=>'','username'=>'dev_oretnom','password'=>'5da283a2d990e8d8512cf967df5bc0d0','last_login'=>'','date_updated'=>'','date_added'=>'');
// Optional machine-local overrides. Keep this file out of shared backups of source.
if (is_file(__DIR__ . '/config.local.php')) require_once __DIR__ . '/config.local.php';
if(!defined('base_url')) {
    $configuredUrl = getenv('RMIS_BASE_URL');
    $documentRoot = empty($_SERVER['DOCUMENT_ROOT']) ? '' : str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT']));
    $applicationRoot = str_replace('\\', '/', __DIR__);
    $applicationPath = '/' . basename(__DIR__) . '/';
    if ($documentRoot !== '' && stripos($applicationRoot . '/', rtrim($documentRoot, '/') . '/') === 0) {
        $applicationPath = '/' . trim(substr($applicationRoot, strlen(rtrim($documentRoot, '/'))), '/') . '/';
        $applicationPath = preg_replace('~/+~', '/', $applicationPath);
    }
    $scheme = !empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    if (!preg_match('/\A[a-zA-Z0-9.\-\[\]:]+\z/', $host)) $host = 'localhost';
    define('base_url', $configuredUrl !== false && $configuredUrl !== '' ? rtrim($configuredUrl, '/') . '/' : $scheme . '://' . $host . $applicationPath);
}
if(!defined('base_app')) define('base_app', str_replace('\\','/',__DIR__).'/' );
if(!defined('dev_data')) define('dev_data',$dev_data);
if(!defined('DB_SERVER')) define('DB_SERVER', getenv('RMIS_DB_HOST') !== false ? getenv('RMIS_DB_HOST') : 'localhost');
if(!defined('DB_USERNAME')) define('DB_USERNAME', getenv('RMIS_DB_USER') !== false ? getenv('RMIS_DB_USER') : 'root');
if(!defined('DB_PASSWORD')) define('DB_PASSWORD', getenv('RMIS_DB_PASSWORD') !== false ? getenv('RMIS_DB_PASSWORD') : '');
if(!defined('DB_NAME')) define('DB_NAME', getenv('RMIS_DB_NAME') !== false ? getenv('RMIS_DB_NAME') : 'sis_db');
if(!defined('DB_PORT')) define('DB_PORT', (int)(getenv('RMIS_DB_PORT') ?: 3306));
date_default_timezone_set('Asia/Manila');
?>
