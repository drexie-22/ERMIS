<?php
/**
 * Development-only schema/inspection helper.
 * Usage: php tools/dump_schema.php [table1 table2 ...]
 */
require_once __DIR__ . '/../classes/DBConnection.php';

$db = new DBConnection();
$conn = $db->conn;

$tables = array_slice($argv, 1);
if (!$tables) {
    $tables = [];
    $res = $conn->query('SHOW TABLES');
    foreach ($res->fetch_all(MYSQLI_NUM) as $row) $tables[] = $row[0];
}

foreach ($tables as $table) {
    $esc = $conn->real_escape_string($table);
    $res = $conn->query("SHOW CREATE TABLE `{$esc}`");
    if (!$res) { echo "=== {$table}: NOT FOUND ===\n"; continue; }
    $row = $res->fetch_array();
    echo "=== {$table} ===\n" . ($row[1] ?? '') . "\n";
}
