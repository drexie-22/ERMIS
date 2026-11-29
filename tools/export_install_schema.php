<?php
/** Read-only schema export from the working source installation, never a data backup. */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only.'); }
require_once __DIR__ . '/../initialize.php';
if (count($argv) !== 2) { fwrite(STDERR, "Usage: php tools/export_install_schema.php <new-output.sql>\n"); exit(1); }
$target = $argv[1];
if (file_exists($target)) { fwrite(STDERR, "Refusing to overwrite an existing file.\n"); exit(1); }
try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $db = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME, DB_PORT);
    $db->set_charset('utf8mb4');
    $objects = $db->query('SHOW FULL TABLES')->fetch_all(MYSQLI_NUM);
    $tableNames = array_column($objects, 0);
    $manifest = json_decode(file_get_contents(__DIR__ . '/../database/schema_manifest.json'), true);
    foreach ($manifest as $table => $definition) {
        if (!empty($definition['callers']) && !in_array($table, $tableNames, true)) {
            throw new RuntimeException('Required table missing: ' . $table . '. Resolve schema discrepancies before exporting an installation template.');
        }
    }
    // Do not silently omit objects or carry machine-specific DEFINER clauses.
    foreach ($objects as $object) if ($object[1] !== 'BASE TABLE') throw new RuntimeException('Views require a reviewed schema export.');
    if ($db->query('SHOW TRIGGERS')->num_rows
        || $db->query('SELECT 1 FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA=DATABASE()')->num_rows
        || $db->query('SELECT 1 FROM information_schema.EVENTS WHERE EVENT_SCHEMA=DATABASE()')->num_rows) {
        throw new RuntimeException('Triggers, routines or events require a reviewed schema export.');
    }
    $sql = "-- ERMIS SCHEMA ONLY: no students, users, passwords, grades or uploads.\n"
        . "-- Import into a NEW EMPTY database, never over an existing installation.\n"
        . "-- No default login is created. Transfer authorized accounts separately.\n"
        . "-- Review current academic period and program/curriculum setup after import.\n"
        . "SET NAMES utf8mb4;\nSET time_zone = '+08:00';\nSET FOREIGN_KEY_CHECKS=0;\n\n";
    foreach ($objects as $object) {
        $table = str_replace('`', '``', $object[0]);
        $ddl = $db->query('SHOW CREATE TABLE `' . $table . '`')->fetch_row()[1];
        $ddl = preg_replace('/\sAUTO_INCREMENT=\d+/', '', $ddl);
        $sql .= $ddl . ";\n\n";
    }
    $sql .= "SET FOREIGN_KEY_CHECKS=1;\n\n";
    // Explicit allowlist: configuration/reference values only. No academic/user rows.
    $seedTables = ['school_info', 'acad_info', 'semester', 'year_level', 'grade_level'];
    $tableNames = array_column($objects, 0);
    foreach ($seedTables as $table) {
        if (!in_array($table, $tableNames, true)) continue;
        foreach ($db->query('SELECT * FROM `' . $table . '`') as $row) {
            $columns = array_map(function ($v) { return '`' . str_replace('`', '``', $v) . '`'; }, array_keys($row));
            $values = array_map(function ($v) use ($db) { return $v === null ? 'NULL' : "'" . $db->real_escape_string($v) . "'"; }, array_values($row));
            $sql .= 'INSERT INTO `' . $table . '` (' . implode(',', $columns) . ') VALUES (' . implode(',', $values) . ");\n";
        }
    }
    if (in_array('system_info', $tableNames, true)) {
        $rows = $db->query("SELECT meta_field,meta_value FROM system_info WHERE meta_field IN ('name','short_name','title','logo','cover','user_avatar','school_name','school_office','school_address','school_email','school_tel','school_mobile','school_tagline')");
        foreach ($rows as $row) $sql .= "INSERT INTO system_info (meta_field,meta_value) VALUES ('" . $db->real_escape_string($row['meta_field']) . "','" . $db->real_escape_string($row['meta_value']) . "');\n";
    }
    $handle = fopen($target, 'x');
    if (!$handle) throw new RuntimeException('Cannot create output file.');
    $written = fwrite($handle, $sql); fclose($handle);
    if ($written !== strlen($sql)) throw new RuntimeException('Incomplete schema output; do not import this file.');
    echo 'Schema installation template created: ' . count($objects) . " tables. No account or student records exported.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Schema export failed: ' . $e->getMessage() . PHP_EOL); exit(1);
}
