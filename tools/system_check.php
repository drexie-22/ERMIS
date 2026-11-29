<?php
/** Read-only developer utility. Never load config.php (it performs deadline writes). */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only.'); }
require_once __DIR__ . '/../initialize.php';
$checks = [];
$add = function ($status, $name, $detail = '') use (&$checks) { $checks[] = compact('status', 'name', 'detail'); };
$add(PHP_VERSION_ID >= 80000 ? 'PASS' : 'FAIL', 'PHP', PHP_VERSION . ' / ' . PHP_SAPI);
$add('INFO', 'Loaded php.ini', php_ini_loaded_file() ?: 'none');
$required = ['mysqli', 'mysqlnd', 'pdo_mysql', 'session', 'curl', 'openssl'];
$lock = json_decode(file_get_contents(__DIR__ . '/../composer.lock'), true);
foreach ($lock['packages'] ?? [] as $package) foreach ($package['require'] ?? [] as $dependency => $constraint) {
    if (strpos($dependency, 'ext-') === 0) $required[] = substr($dependency, 4);
}
foreach (array_unique($required) as $extension) $add(extension_loaded($extension) ? 'PASS' : 'FAIL', 'Extension ' . $extension);
$add(date_default_timezone_get() === 'Asia/Manila' ? 'PASS' : 'FAIL', 'PHP timezone', date_default_timezone_get());
$add('INFO', 'URL', base_url);
foreach (['uploads', 'uploads/requirements', 'tmp'] as $folder) {
    $path = __DIR__ . '/../' . $folder;
    $add(is_dir($path) && is_writable($path) ? 'PASS' : 'FAIL', 'Writable ' . $folder);
}
$sessionPath = ini_get('session.save_path');
$sessionDirectory = $sessionPath === '' ? sys_get_temp_dir() : substr($sessionPath, strrpos(';' . $sessionPath, ';'));
$add(is_dir($sessionDirectory) && is_writable($sessionDirectory) ? 'PASS' : 'FAIL', 'Session storage');
$add(is_writable(sys_get_temp_dir()) ? 'PASS' : 'FAIL', 'Temporary storage');
$add('INFO', 'Upload limits', 'upload_max_filesize=' . ini_get('upload_max_filesize') . ', post_max_size=' . ini_get('post_max_size'));
foreach (['vendor/autoload.php', 'classes/Master.php', 'dist/js/script.js', 'plugins/jquery/jquery.min.js', 'dist/img/no-image-available.png', 'admin/report/Format-of-Student-Profile.xlsx'] as $file) {
    $add(is_file(__DIR__ . '/../' . $file) ? 'PASS' : 'FAIL', 'File ' . $file);
}
require_once __DIR__ . '/../classes/DatabaseDump.php';
try { $add('PASS', 'Dump executable', DatabaseDump::executable()); }
catch (Throwable $e) { $add('FAIL', 'Dump executable', $e->getMessage()); }
$add(function_exists('proc_open') ? 'PASS' : 'FAIL', 'Backup process support');
$add('INFO', 'Apache', 'NOT AUTOMATICALLY VERIFIED: CLI cannot establish Apache modules, AllowOverride, or its php.ini.');
if (extension_loaded('mysqli')) {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    try {
        $db = mysqli_init(); $db->options(MYSQLI_OPT_CONNECT_TIMEOUT, 5);
        $db->real_connect(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME, DB_PORT);
        $db->set_charset('utf8mb4'); $db->query("SET time_zone = '+08:00'");
        $add('PASS', 'Database connection and selected database');
        $add('INFO', 'Database server', $db->server_info);
        $add('INFO', 'Database session', json_encode($db->query('SELECT @@sql_mode AS sql_mode, @@session.time_zone AS timezone')->fetch_assoc()));
        $manifest = json_decode(file_get_contents(__DIR__ . '/../database/schema_manifest.json'), true);
        $tables = [];
        foreach ($db->query('SHOW FULL TABLES') as $row) $tables[array_values($row)[0]] = array_values($row)[1];
        foreach ($manifest as $table => $definition) {
            if (empty($definition['callers'])) continue;
            if (!isset($tables[$table])) { $add('FAIL', 'Table ' . $table, 'Missing; inspect documented migration sources before applying DDL.'); continue; }
            $columns = [];
            foreach ($db->query('SHOW COLUMNS FROM `' . $table . '`') as $column) $columns[] = $column['Field'];
            $missing = array_diff($definition['columns'], $columns);
            $add($missing ? 'WARN' : 'PASS', 'Schema ' . $table, $missing ? 'Bundled definition columns absent (historical variants; review): ' . implode(', ', $missing) : 'Bundled CREATE columns present; dynamic SQL and ALTER requirements need separate review.');
        }
        foreach (['users' => ['last_activity', 'last_login', 'type', 'status'], 'user_actions' => ['role_label', 'user_category', 'related_record_type', 'related_record_id', 'status'], 'grade_submission_deadlines' => ['closed_notified', 'start_date', 'deadline', 'status']] as $table => $requiredColumns) {
            if (!isset($tables[$table])) continue;
            $columns = array_column($db->query('SHOW COLUMNS FROM `' . $table . '`')->fetch_all(MYSQLI_ASSOC), 'Field');
            $missing = array_diff($requiredColumns, $columns);
            $add($missing ? 'FAIL' : 'PASS', 'Bootstrap columns ' . $table, implode(', ', $missing));
        }
        $add('INFO', 'Triggers', (string)$db->query('SHOW TRIGGERS')->num_rows);
        $db->close();
    } catch (Throwable $e) {
        $add('FAIL', 'Database', 'Connection or metadata inspection failed (code ' . $e->getCode() . '). Check service, selected database, port, and host-specific grants. Credentials are not printed.');
    }
}
foreach ($checks as $check) echo '[' . $check['status'] . '] ' . $check['name'] . ($check['detail'] !== '' ? ': ' . $check['detail'] : '') . PHP_EOL;
exit(count(array_filter($checks, function ($c) { return $c['status'] === 'FAIL'; })) ? 1 : 0);
