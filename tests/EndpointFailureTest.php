<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
error_reporting(E_ALL);
ini_set('display_errors', '1');
if (($argv[1] ?? '') === 'child') {
    $_SERVER['SCRIPT_FILENAME'] = realpath(__DIR__.'/../classes/Master.php');
    require __DIR__.'/../classes/DBConnection.php';
    // Exercise the actual endpoint exception boundary without connecting or writing.
    throw new RuntimeException('Synthetic database failure for response regression test');
}
$process = proc_open(array(PHP_BINARY, __FILE__, 'child'), array(0=>array('pipe','r'), 1=>array('pipe','w'), 2=>array('pipe','w')), $pipes);
fclose($pipes[0]);
$output = stream_get_contents($pipes[1]); fclose($pipes[1]);
$diagnostic = stream_get_contents($pipes[2]); fclose($pipes[2]);
proc_close($process);
$response = json_decode($output, true, 512, JSON_THROW_ON_ERROR);
if (($response['status'] ?? '') !== 'failed' || strpos($output, 'Synthetic') !== false || strpos($diagnostic, 'Synthetic database failure') === false) throw new RuntimeException('Endpoint must return clean JSON and retain the diagnostic in its log.');
echo "PASS endpoint exception returns JSON and logs the cause\n";
