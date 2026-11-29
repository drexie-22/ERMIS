<?php
// CLI-only provisioning. The only source-schema queries are metadata and SELECT.
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$_SERVER['HTTP_HOST']='localhost';
require __DIR__.'/../../initialize.php';
$target='sis_db_manual';
$runtime=__DIR__.'/.runtime';
if (!is_dir($runtime)) mkdir($runtime,0700,true);
function ident($s) { return '`'.str_replace('`','``',$s).'`'; }
function output_json($value) { echo json_encode($value,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES).PHP_EOL; }
try {
    if (DB_NAME !== 'sis_db') throw new RuntimeException('Unexpected source database configuration');
    $admin=new mysqli(DB_SERVER,DB_USERNAME,DB_PASSWORD);
    $source=$admin->query("SELECT SCHEMA_NAME,DEFAULT_CHARACTER_SET_NAME,DEFAULT_COLLATION_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME='sis_db'")->fetch_assoc();
    if (!$source) throw new RuntimeException('Source database absent');
    $exists=(bool)$admin->query("SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME='sis_db_manual'")->num_rows;
    $tables=$admin->query("SELECT TABLE_NAME,TABLE_TYPE,ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA='sis_db' ORDER BY TABLE_NAME")->fetch_all(MYSQLI_ASSOC);
    $objects=[];
    foreach(['TRIGGERS'=>'TRIGGER_SCHEMA','ROUTINES'=>'ROUTINE_SCHEMA','EVENTS'=>'EVENT_SCHEMA'] as $table=>$column) $objects[$table]=(int)$admin->query("SELECT COUNT(*) AS n FROM information_schema.$table WHERE $column='sis_db'")->fetch_assoc()['n'];
    $action=$argv[1]??'inspect';
    if($action==='inspect') {
        output_json(['sourceExists'=>true,'targetExists'=>$exists,'tables'=>$tables,'objects'=>$objects,'eventScheduler'=>$admin->query("SHOW VARIABLES LIKE 'event_scheduler'")->fetch_assoc()['Value']]);exit;
    }
    if($action==='verify-source') {
        $baseline=json_decode(file_get_contents(__DIR__.'/../../user_manual_screenshots/database_copy_audit.json'),true);
        $changed=[];
        foreach($baseline['tables'] as $t){$name=ident($t['table']);$now=$admin->query("CHECKSUM TABLE `sis_db`.$name EXTENDED")->fetch_assoc()['Checksum'];if($now!==$t['sourceChecksum'])$changed[]=$t['table'];}
        $report=['database'=>'sis_db','checkedAt'=>date(DATE_ATOM),'tableChecksumsUnchanged'=>!$changed,'tablesChecked'=>count($baseline['tables']),'changedTables'=>$changed,'operation'=>'Read-only CHECKSUM TABLE'];
        file_put_contents(__DIR__.'/../../user_manual_screenshots/production_integrity.json',json_encode($report,JSON_PRETTY_PRINT));
        output_json($report);exit($changed?2:0);
    }
    if($action!=='clone') throw new RuntimeException('Unknown operation');
    // Never reuse or overwrite a preexisting schema, even on a retry.
    if($exists) throw new RuntimeException('Target already exists; refusing to overwrite');
    if(array_sum($objects)!==0) throw new RuntimeException('Stored objects require a separate DEFINER/cross-schema review');
    foreach($tables as $t) if($t['TABLE_TYPE']!=='BASE TABLE' || $t['ENGINE']!=='InnoDB') throw new RuntimeException('Non-InnoDB table/view requires snapshot review');
    // Option file avoids credentials in command lines. Deleted in finally.
    $sourceCnf=$runtime.'/source.cnf';
    $quote=function($s){return '"'.str_replace(['\\','"',"\n","\r"],['\\\\','\\"','\\n','\\r'],$s).'"';};
    file_put_contents($sourceCnf,"[client]\nhost=".$quote(DB_SERVER)."\nuser=".$quote(DB_USERNAME)."\npassword=".$quote(DB_PASSWORD)."\n");
    $dump=$runtime.'/source-snapshot.sql';
    $cmd=['C:/xampp/mysql/bin/mysqldump.exe','--defaults-extra-file='.$sourceCnf,'--single-transaction','--quick','--skip-lock-tables','--skip-add-locks','--skip-add-drop-table','--hex-blob','--default-character-set=utf8mb4','--result-file='.$dump,'sis_db'];
    $proc=proc_open($cmd,[0=>['pipe','r'],1=>['file',$runtime.'/dump.log','w'],2=>['file',$runtime.'/dump-error.log','w']],$pipes);
    if(!is_resource($proc)||proc_close($proc)!==0) throw new RuntimeException('Snapshot export failed; inspect private log');
    $sql=file_get_contents($dump);
    if(preg_match('/(?:CREATE\s+DATABASE|USE\s+[`\"]?sis_db\b|`sis_db`\s*\.)/i',$sql)) throw new RuntimeException('Dump contains source-schema routing; refused');
    $admin->query('CREATE DATABASE '.ident($target).' CHARACTER SET '.ident($source['DEFAULT_CHARACTER_SET_NAME']).' COLLATE '.ident($source['DEFAULT_COLLATION_NAME']));
    // Dedicated import/application principal: no privileges on the source schema.
    $user='ermis_manual_'.bin2hex(random_bytes(4));
    $password=bin2hex(random_bytes(32));
    $admin->query("CREATE USER '".$user."'@'localhost' IDENTIFIED BY '".$password."'");
    $admin->query("GRANT ALL PRIVILEGES ON `sis_db_manual`.* TO '".$user."'@'localhost'");
    $manualCnf=$runtime.'/manual.cnf';
    file_put_contents($manualCnf,"[client]\nhost=localhost\nuser=$user\npassword=$password\n");
    $proc=proc_open(['C:/xampp/mysql/bin/mysql.exe','--defaults-extra-file='.$manualCnf,'--default-character-set=utf8mb4','sis_db_manual'],[0=>['file',$dump,'r'],1=>['file',$runtime.'/import.log','w'],2=>['file',$runtime.'/import-error.log','w']],$pipes);
    if(!is_resource($proc)||proc_close($proc)!==0) throw new RuntimeException('Import failed; target retained for inspection, never automatically reset');
    $manual=new mysqli('localhost',$user,$password,'sis_db_manual');
    $verification=[];
    foreach($tables as $t) {
        $name=ident($t['TABLE_NAME']);
        $from=$admin->query("CHECKSUM TABLE `sis_db`.$name EXTENDED")->fetch_assoc()['Checksum'];
        $to=$manual->query("CHECKSUM TABLE `sis_db_manual`.$name EXTENDED")->fetch_assoc()['Checksum'];
        $count=(int)$manual->query("SELECT COUNT(*) n FROM $name")->fetch_assoc()['n'];
        $verification[]=['table'=>$t['TABLE_NAME'],'rows'=>$count,'sourceChecksum'=>$from,'copyChecksum'=>$to,'matches'=>$from!==null && $from===$to];
    }
    $state=['database'=>'sis_db_manual','host'=>'localhost','username'=>$user,'password'=>$password,'token'=>bin2hex(random_bytes(32)),'instance'=>bin2hex(random_bytes(16)),'baseURL'=>'http://localhost:8765/rmis/','createdAt'=>date(DATE_ATOM)];
    file_put_contents($runtime.'/environment.json',json_encode($state,JSON_PRETTY_PRINT));
    $audit=['source'=>'sis_db','target'=>'sis_db_manual','sourceModifiedByTool'=>false,'method'=>'mysqldump --single-transaction --skip-lock-tables; import with target-only principal','createdAt'=>date(DATE_ATOM),'tables'=>$verification,'objects'=>$objects];
    file_put_contents(__DIR__.'/../../user_manual_screenshots/database_copy_audit.json',json_encode($audit,JSON_PRETTY_PRINT));
    output_json(['target'=>'sis_db_manual','tablesCopied'=>count($tables),'matchingChecksums'=>count(array_filter($verification,fn($v)=>$v['matches'])),'sourceModifiedByTool'=>false]);
} catch(Throwable $e) { output_json(['error'=>$e instanceof mysqli_sql_exception?'Database operation failed; credentials omitted':$e->getMessage()]);exit(2); }
finally { foreach(['source.cnf','manual.cnf'] as $f) if(is_file($runtime.'/'.$f)) unlink($runtime.'/'.$f); }
