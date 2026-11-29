<?php
// Read-only full-page captures in the OS temp directory for headless browser verification.
if (PHP_SAPI!=='cli') { http_response_code(403); exit; }
ob_start();$_SERVER['HTTP_HOST']='localhost';require __DIR__.'/../initialize.php';
$db=new mysqli(DB_SERVER,DB_USERNAME,DB_PASSWORD,DB_NAME,DB_PORT);
$course=$db->query("SELECT id FROM course_list WHERE name LIKE '%Computer Science%' ORDER BY id LIMIT 1")->fetch_assoc();
session_id(bin2hex(random_bytes(24)));session_start();$session=session_id();session_write_close();
$directory=sys_get_temp_dir().'/ermis-batch-layout-browser'; if(!is_dir($directory))mkdir($directory);
$request=function($params)use($session){$c=curl_init('http://localhost/rmis/admin/?'.http_build_query($params));curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIE=>'PHPSESSID='.$session,CURLOPT_TIMEOUT=>20]);$body=curl_exec($c);curl_close($c);return $body;};
try {
    foreach ([1,2] as $role) {
        $user=$db->query('SELECT id,firstname,lastname,username,type,status FROM users WHERE type='.$role.' AND status=1 LIMIT 1')->fetch_assoc();
        session_id($session);session_start();$_SESSION=['userdata'=>$user,'_presence_heartbeat'=>time(),'_dl_announcement_sync'=>time()];$_SESSION['userdata']['login_type']=$role;session_write_close();
        foreach (['list'=>'students/studentperyear','profile'=>'report/student_profile','batch'=>'report/student_selection','details'=>'students/view_student'] as $kind=>$page) {
            $params=['page'=>$page,'id'=>270,'courseId'=>$course['id'],'yearId'=>'2024-2025','levelName'=>'2024-2025','year'=>'2024-2025','semester'=>'First Semester','year_level'=>'1st Year'];
            if (in_array($kind,['profile','batch'],true)) $params['reportId']=3;
            $html=$request($params);
            $html=str_replace('<head>','<head><base href="http://localhost/rmis/admin/">',$html);
            $script=<<<'JS'
<script>
window.addEventListener('load',function(){setTimeout(function(){
    var results=[], kind=document.body.dataset.checkKind;
    function check(ok,label){results.push((ok?'PASS':'FAIL')+': '+label);}
    if(kind==='list'||kind==='batch'){
        var table=$('.table').DataTable();
        check(!!table,'Original DataTables initialization');
        check($('.dataTables_filter input').length===1,'Original search field');
        table.page.len(2).draw(); if(table.rows().count()>2){table.page('next').draw(false);check(table.page.info().page===1,'Pagination advances');}
        if(kind==='list'){table.search('2024-00001').draw();check(table.rows({search:'applied'}).count()===1,'Search finds permanent ID');table.search('').page.len(10).page('first').draw();}
        check($('thead th').length===(kind==='list'?7:2),'Original column count');
        if(kind==='batch') table.page.len(10).page('first').draw(false);
    }
    if(kind==='profile'){
        check($('#myTable thead th').length===12,'Original twelve profile columns');
        check($('#dropdownForm select').length===2,'Original two filters');
        check($('button[form="exportForm"]').length===1,'Original export button');
        check(($._data($('#print')[0],'events')||{}).click.length===1,'Print handler bound once');
    }
    if(kind==='details'){
        check($('#subject-history thead th').length===7,'Original subject display');
        check($('#profile-period').length===0,'No added batch controls');
        check(($._data($('.add_subject')[0],'events')||{}).click.length===1,'Add Subjects modal handler retained');
    }
    var output=document.createElement('pre'); output.id='browser-verification';output.textContent=results.join('\n');output.style.display='none';document.body.appendChild(output);
},700);});
</script>
JS;
            $html=preg_replace('/<body\b/','<body data-check-kind="'.$kind.'"',$html,1);
            $html=str_replace('</body>',$script.'</body>',$html);
            file_put_contents($directory.'/role'.$role.'-'.$kind.'.html',$html);
        }
    }
} finally {session_id($session);session_start();$_SESSION=[];session_destroy();}
echo $directory.PHP_EOL;
