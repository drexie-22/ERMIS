<?php
// Explicit CLI rehearsal: source is read-only; restore only into a new named test DB.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require __DIR__.'/../initialize.php';
require __DIR__.'/../classes/DatabaseDump.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$mode=$argv[1] ?? '';
if (!in_array($mode,array('--restore-test','--compare-source'),true)) exit("Usage: php tools/validate_transfer.php --restore-test | --compare-source <private-directory>\n");
$target = 'sis_db_portability_test';
if (DB_NAME !== 'sis_db' || DB_NAME === $target) throw new RuntimeException('Unexpected source database.');
$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME, DB_PORT);
$conn->set_charset('utf8mb4');
$existing = $conn->query("SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME='$target'");
if ($mode==='--restore-test' && $existing->num_rows) throw new RuntimeException('Test database already exists; refusing to overwrite it.');
function inventory(mysqli $conn, string $database): array {
    $db = $conn->real_escape_string($database);
    $out = array('database'=>$database, 'tables'=>array());
    foreach ($conn->query("SELECT TABLE_NAME,TABLE_TYPE,ENGINE,TABLE_COLLATION,AUTO_INCREMENT FROM information_schema.TABLES WHERE TABLE_SCHEMA='$db' ORDER BY TABLE_NAME") as $table) {
        $name = $table['TABLE_NAME']; $id = '`'.str_replace('`','``',$database).'`.`'.str_replace('`','``',$name).'`';
        $escaped = $conn->real_escape_string($name);
        $table['columns'] = $conn->query("SELECT COLUMN_NAME,ORDINAL_POSITION,COLUMN_DEFAULT,IS_NULLABLE,COLUMN_TYPE,CHARACTER_SET_NAME,COLLATION_NAME,COLUMN_KEY,EXTRA,GENERATION_EXPRESSION FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='$db' AND TABLE_NAME='$escaped' ORDER BY ORDINAL_POSITION")->fetch_all(MYSQLI_ASSOC);
        $table['indexes'] = $conn->query("SELECT INDEX_NAME,NON_UNIQUE,SEQ_IN_INDEX,COLUMN_NAME,COLLATION,SUB_PART,NULLABLE,INDEX_TYPE FROM information_schema.STATISTICS WHERE TABLE_SCHEMA='$db' AND TABLE_NAME='$escaped' ORDER BY INDEX_NAME,SEQ_IN_INDEX")->fetch_all(MYSQLI_ASSOC);
        $table['foreign_keys'] = $conn->query("SELECT CONSTRAINT_NAME,COLUMN_NAME,ORDINAL_POSITION,REFERENCED_TABLE_NAME,REFERENCED_COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA='$db' AND TABLE_NAME='$escaped' AND REFERENCED_TABLE_NAME IS NOT NULL ORDER BY CONSTRAINT_NAME,ORDINAL_POSITION")->fetch_all(MYSQLI_ASSOC);
        $table['ddl'] = array_values($conn->query("SHOW CREATE TABLE $id")->fetch_assoc())[1];
        $table['rows'] = (int)$conn->query("SELECT COUNT(*) n FROM $id")->fetch_assoc()['n'];
        $out['tables'][$name] = $table;
    }
    foreach (array('triggers'=>array('TRIGGERS','TRIGGER_SCHEMA'), 'routines'=>array('ROUTINES','ROUTINE_SCHEMA'), 'events'=>array('EVENTS','EVENT_SCHEMA')) as $key=>$source) {
        $out[$key] = $conn->query("SELECT * FROM information_schema.{$source[0]} WHERE {$source[1]}='$db'")->fetch_all(MYSQLI_ASSOC);
    }
    return $out;
}
$source = inventory($conn, DB_NAME);
if ($mode==='--compare-source') {
    $file=($argv[2] ?? '').'/source-schema.json';
    $before=json_decode(file_get_contents($file),true,512,JSON_THROW_ON_ERROR);
    $unchanged=$source===$before;
    echo json_encode(array('source'=>DB_NAME,'source_schema_and_counts_unchanged'=>$unchanged,'tables'=>count($source['tables'])))."\n";
    exit($unchanged?0:1);
}
// Explicitly stop on executable objects until their schema-qualified references
// and scheduler behavior have been reviewed. Do not restore them against source.
if ($source['triggers'] || $source['routines'] || $source['events']) throw new RuntimeException('Executable database objects require isolation review before restoration.');
foreach ($source['tables'] as $table) if ($table['TABLE_TYPE'] !== 'BASE TABLE') throw new RuntimeException('Views require schema-reference review.');
$directory = sys_get_temp_dir().'/ermis-transfer-'.date('Ymd-His').'-'.bin2hex(random_bytes(4));
if (!mkdir($directory,0700)) throw new RuntimeException('Cannot create private transfer directory.');
$backup = $directory.'/sis_db.sql';
$temporary = DatabaseDump::create();
try { if (!copy($temporary,$backup)) throw new RuntimeException('Cannot retain backup.'); }
finally { DatabaseDump::cleanup($temporary); }
$sql = file_get_contents($backup);
if ($sql === false || $sql === '' || preg_match('/^\s*(?:USE\s|CREATE\s+DATABASE)/mi',$sql)) throw new RuntimeException('Unsafe or empty dump for isolated restore.');
foreach ($source['tables'] as $name=>$table) {
    if (strpos($sql,'CREATE TABLE `'.$name.'`') === false) throw new RuntimeException('Missing table DDL in backup: '.$name);
    if ($table['rows'] > 0 && strpos($sql,'INSERT INTO `'.$name.'`') === false) throw new RuntimeException('Missing table data in backup: '.$name);
}
unset($sql);
file_put_contents($directory.'/source-schema.json',json_encode($source,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));
$schema = $conn->query("SELECT DEFAULT_CHARACTER_SET_NAME c,DEFAULT_COLLATION_NAME l FROM information_schema.SCHEMATA WHERE SCHEMA_NAME='sis_db'")->fetch_assoc();
foreach ($schema as $value) if (!preg_match('/\A[a-zA-Z0-9_]+\z/',$value)) throw new RuntimeException('Unexpected schema charset.');
$conn->query("CREATE DATABASE `$target` CHARACTER SET {$schema['c']} COLLATE {$schema['l']}");
$option = function ($v) { return '"'.str_replace(array('\\','"',"\r","\n"),array('\\\\','\\"','\\r','\\n'),(string)$v).'"'; };
$clientConfig = $directory.'/client.cnf';
file_put_contents($clientConfig,"[client]\nhost=".$option(DB_SERVER)."\nuser=".$option(DB_USERNAME)."\npassword=".$option(DB_PASSWORD)."\nport=".(int)DB_PORT."\n");
try {
    $client = dirname(DatabaseDump::executable()).'/mysql.exe';
    $process = proc_open(array($client,'--defaults-extra-file='.$clientConfig,'--default-character-set=utf8mb4',$target),array(0=>array('file',$backup,'r'),1=>array('file',$directory.'/import-output.txt','w'),2=>array('file',$directory.'/import-errors.txt','w')),$pipes,null,null,array('bypass_shell'=>true));
    if (!is_resource($process)) throw new RuntimeException('Cannot launch restore client.');
    $status = proc_close($process);
} finally { unlink($clientConfig); }
if ($status !== 0) throw new RuntimeException('Import failed; inspect private import-errors.txt. Test DB retained for diagnosis.');
$restored = inventory($conn,$target);
file_put_contents($directory.'/restored-schema.json',json_encode($restored,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));
$differences = array();
foreach ($source['tables'] as $name=>$table) {
    if (!isset($restored['tables'][$name])) { $differences[]=$name.': missing'; continue; }
    foreach ($table as $key=>$value) if ($value !== $restored['tables'][$name][$key]) $differences[]=$name.': '.$key;
}
if (array_keys($source['tables']) !== array_keys($restored['tables'])) $differences[]='table names';
$after = inventory($conn,DB_NAME);
if ($source !== $after) $differences[]='Source changed during backup/rehearsal; repeat with writes paused.';
$summary = array('source'=>DB_NAME,'target'=>$target,'server_version'=>$conn->server_info,'backup'=>$backup,'backup_bytes'=>filesize($backup),'backup_sha256'=>hash_file('sha256',$backup),'table_count'=>count($source['tables']),'nonempty_tables'=>count(array_filter($source['tables'],fn($table)=>$table['rows']>0)),'import_exit_code'=>$status,'import_error_bytes'=>filesize($directory.'/import-errors.txt'),'differences'=>$differences,'source_unchanged'=>$source===$after,'private_evidence'=>$directory);
file_put_contents($directory.'/verification.json',json_encode($summary,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));
echo json_encode($summary,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR)."\n";
exit($differences ? 1 : 0);
