<?php
if (PHP_SAPI!=='cli-server') { http_response_code(403); exit; }
$env=json_decode(file_get_contents(__DIR__.'/.runtime/environment.json'),true);
if (!in_array($_SERVER['REMOTE_ADDR']??'', ['127.0.0.1','::1'],true) || !hash_equals($env['token'],$_SERVER['HTTP_X_ERMIS_MANUAL_KEY']??'')) {http_response_code(403);exit('Documentation access denied');}
require_once __DIR__.'/bootstrap.php';
$urlPath=rawurldecode(parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH));
if($urlPath==='/rmis/__manual_health') {
    header('Content-Type: application/json');
    try {
        $db=new mysqli(DB_SERVER,DB_USERNAME,DB_PASSWORD,DB_NAME);
        $actual=$db->query('SELECT DATABASE() db')->fetch_assoc()['db'];
        $restricted=true;
        foreach($db->query('SHOW GRANTS FOR CURRENT_USER()') as $row) {
            $grant=array_values($row)[0];
            if(!preg_match('/^GRANT USAGE ON \*\.\*/',$grant) && !preg_match('/^GRANT .+ ON `sis_db_manual`\.\* TO /',$grant)) $restricted=false;
            if(stripos($grant,'WITH GRANT OPTION')!==false)$restricted=false;
        }
        $sourceDenied=false;
        try {$db->query('SELECT 1 FROM sis_db.users LIMIT 1');} catch(mysqli_sql_exception $e) {$sourceDenied=in_array($e->getCode(),[1044,1142],true);}
        $ok=$actual==='sis_db_manual' && $restricted && $sourceDenied;
        if(!$ok)http_response_code(409);
        echo json_encode(['documentationMode'=>true,'database'=>$actual,'targetOnlyPrivileges'=>$restricted,'productionAccessDenied'=>$sourceDenied,'instance'=>$env['instance'],'baseURL'=>base_url,'ok'=>$ok]);
    } catch(Throwable $e) {http_response_code(503);echo '{"ok":false}';}
    exit;
}
if(!str_starts_with($urlPath,'/rmis/')) {http_response_code(404);exit;}
$relative=substr($urlPath,6);
if($relative==='')$relative='index.php';
if(preg_match('~(?:^|/)(?:\.|tools|database|user_manual_screenshots)~',$relative) || str_contains($relative,"\0")) {http_response_code(403);exit;}
// Reject front-controller traversal even though the server is localhost/token gated.
if(isset($_GET['page']) && !preg_match('~^[a-zA-Z0-9_/-]+$~',$_GET['page'])) {http_response_code(403);exit;}
$root=realpath(__DIR__.'/.runtime/app');
$file=realpath($root.'/'.$relative);
if($file && is_dir($file)) $file=realpath($file.'/index.php');
if(!$file || !str_starts_with(strtolower($file),strtolower($root.DIRECTORY_SEPARATOR))) {http_response_code(404);exit;}
$extension=strtolower(pathinfo($file,PATHINFO_EXTENSION));
if($extension==='php') {
    if(!preg_match('~^(?:admin/|student/|user/|ajax/|classes/|index\.php$)~',$relative)) {http_response_code(403);exit;}
    // No PHP downloads: execute only within the isolated filesystem tree.
    $_SERVER['SCRIPT_FILENAME']=$file;
    $_SERVER['SCRIPT_NAME']='/rmis/'.str_replace('\\','/',substr($file,strlen($root)+1));
    $_SERVER['PHP_SELF']=$_SERVER['SCRIPT_NAME'];
    $_SERVER['DOCUMENT_ROOT']=$root;
    chdir(dirname($file));
    require $file;
} else {
    $mime=['css'=>'text/css','js'=>'application/javascript','json'=>'application/json','png'=>'image/png','jpg'=>'image/jpeg','jpeg'=>'image/jpeg','gif'=>'image/gif','svg'=>'image/svg+xml','ico'=>'image/x-icon','woff'=>'font/woff','woff2'=>'font/woff2','ttf'=>'font/ttf','map'=>'application/json'];
    if(!isset($mime[$extension])) {http_response_code(403);exit;}
    header('Content-Type: '.$mime[$extension]);readfile($file);
}
