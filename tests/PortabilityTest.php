<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$scenario = $argv[1] ?? '';
if ($scenario !== '') {
    foreach (['BASE_URL', 'DB_HOST', 'DB_USER', 'DB_PASSWORD', 'DB_NAME', 'DB_PORT'] as $name) putenv('RMIS_' . $name);
    $_SERVER = [];
    if ($scenario === 'https') $_SERVER = ['HTTP_HOST' => 'registrar.local:8443', 'HTTPS' => 'on', 'DOCUMENT_ROOT' => dirname(__DIR__, 2)];
    if ($scenario === 'root') $_SERVER = ['HTTP_HOST' => 'registrar.local', 'DOCUMENT_ROOT' => dirname(__DIR__)];
    if ($scenario === 'override') { putenv('RMIS_BASE_URL=https://example.test/college'); putenv('RMIS_DB_PORT=3307'); putenv('RMIS_DB_USER=portable'); putenv('RMIS_DB_PASSWORD=p%a!s"s'); }
    chdir(sys_get_temp_dir());
    require __DIR__ . '/../initialize.php';
    require __DIR__ . '/../classes/DBConnection.php';
    if ($scenario === 'cli') $ok = base_url === 'http://localhost/' . basename(dirname(__DIR__)) . '/' && DB_PORT === 3306 && DB_USERNAME === 'root' && DB_PASSWORD === '';
    elseif ($scenario === 'https') $ok = base_url === 'https://registrar.local:8443/' . basename(dirname(__DIR__)) . '/';
    elseif ($scenario === 'root') $ok = base_url === 'http://registrar.local/';
    elseif ($scenario === 'override') $ok = base_url === 'https://example.test/college/' && DB_PORT === 3307 && DB_USERNAME === 'portable' && DB_PASSWORD === 'p%a!s"s';
    else exit(2);
    if (!$ok || !class_exists('DBConnection') || date_default_timezone_get() !== 'Asia/Manila') exit(1);
    echo 'PASS ' . $scenario . " configuration and includes from unrelated cwd\n";
    exit;
}
foreach (['cli', 'https', 'root', 'override'] as $case) {
    $process = proc_open([PHP_BINARY, __FILE__, $case], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    fclose($pipes[0]); $out = stream_get_contents($pipes[1]); $err = stream_get_contents($pipes[2]); fclose($pipes[1]); fclose($pipes[2]);
    if (proc_close($process) !== 0 || $err !== '') { fwrite(STDERR, $out . $err . 'FAIL ' . $case); exit(1); }
    echo $out;
}
require_once __DIR__ . '/../classes/DatabaseDump.php';
if (!is_file(DatabaseDump::executable())) throw new RuntimeException('Dump executable discovery failed.');
echo "PASS XAMPP dump discovery\n";
