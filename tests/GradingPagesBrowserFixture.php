<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
ob_start();
require __DIR__.'/../initialize.php';
$liveDb=new mysqli(DB_SERVER,DB_USERNAME,DB_PASSWORD,DB_NAME,DB_PORT);
$protected=['classes/AcademicGwa.php','classes/StudentAcademicProfile.php','admin/evaluate/eval_student.php','admin/evaluate/eval_student_new.php','admin/report/report_data.php'];
$hashes=[];foreach($protected as $file)$hashes[$file]=hash_file('sha256',__DIR__.'/../'.$file);
$user=$liveDb->query('SELECT id,firstname,lastname,username,type,status FROM users WHERE type=1 AND status=1 LIMIT 1')->fetch_assoc();
session_save_path('C:/xampp/tmp');session_id(bin2hex(random_bytes(24)));session_start();$session=session_id();
$_SESSION=['userdata'=>$user,'_presence_heartbeat'=>time(),'_dl_announcement_sync'=>time()];$_SESSION['userdata']['login_type']=1;session_write_close();
$checks=0;$check=function($ok,$label)use(&$checks){if(!$ok)throw new RuntimeException($label);$checks++;};
$get=function($url)use($session){$c=curl_init('http://localhost/rmis/'.$url);curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIE=>'PHPSESSID='.$session,CURLOPT_TIMEOUT=>15]);$body=curl_exec($c);$code=curl_getinfo($c,CURLINFO_HTTP_CODE);curl_close($c);if($code!==200)throw new RuntimeException('HTTP '.$code.' '.$url);if(preg_match('/(?:Warning|Notice|Fatal error|Deprecated):/',strip_tags($body)))throw new RuntimeException('Render warnings '.$url);return $body;};
try{
 $restriction=$get('admin/info/manage_grade_act.php?id=1');$doc=new DOMDocument();@$doc->loadHTML($restriction);$x=new DOMXPath($doc);
 $check($x->query('//select[@name="prelim" or @name="midterm" or @name="final"]')->length===3,'Three period controls');
 $check($x->query('//*[@name="finalgrade"]')->length===0,'No manual calculated-grade restriction');
 $deadline=$get('admin/deadline/manage_deadline.php');$doc=new DOMDocument();@$doc->loadHTML($deadline);$x=new DOMXPath($doc);
 $check($x->query('//select[@name="grading_periods[]"]/option')->length===3,'Can select Prelim even when all periods closed');
 $home=$get('admin/?page=home');$check(strpos($home,'grading-restriction-finalgrade')===false,'Calculated-grade dashboard toggle removed');
 $grade=$liveDb->query('SELECT id FROM subjects_history ORDER BY id LIMIT 1')->fetch_assoc();
 $editor=$get('admin/grade/update_grade.php?id='.(int)$grade['id']);$doc=new DOMDocument();@$doc->loadHTML($editor);$x=new DOMXPath($doc);
 $check($x->query('//input[@name="final_grade_1"]')->length===0 && $x->query('//output[@id="final_grade_1"]')->length===1,'Calculated value is output, never a posted input');
 $check($x->query('//input[@name="prelim_grade" or @name="midterm_grade" or @name="initial_grade"]')->length===3,'Three period grade inputs retained');
 $directory=sys_get_temp_dir().'/ermis-grading-browser-'.bin2hex(random_bytes(5));mkdir($directory);
 $fixture='<!DOCTYPE html><html><head><base href="http://localhost/rmis/admin/"><script src="http://localhost/rmis/plugins/jquery/jquery.min.js"></script><script>var _base_url_="http://localhost/rmis/";function start_loader(){}function end_loader(){}</script></head><body>'.$editor;
 $fixture.='<span class="grading-restriction-prelim grading-badge closed">Closed</span><span class="grading-restriction-midterm grading-badge closed">Closed</span><span class="grading-restriction-final grading-badge closed">Closed</span><script src="http://localhost/rmis/build/js/dashboard-updates.js"></script>';
 $fixture.= <<<'JS'
<pre id="browser-results">RUNNING</pre><script>
$(function(){
var checks=0;function check(ok,msg){if(!ok)throw new Error(msg);checks++;}
try{
 ['prelim_grade','midterm_grade','initial_grade'].forEach(function(id){document.getElementById(id).value='';});
 calculateFinalGrade();check(document.getElementById('final_grade_1').value==='', 'Blank components leave output blank');
 $('#prelim_grade').val('1.75');calculateFinalGrade();check($('#final_grade_1').val()==='', 'Prelim only leaves blank');
 $('#midterm_grade').val('2.00');calculateFinalGrade();check($('#final_grade_1').val()==='', 'Two periods leave blank');
 $('#initial_grade').val('1.50');calculateFinalGrade();check($('#final_grade_1').val()==='1.75','Exact example calculation');
 $('#prelim_grade').val('80');$('#midterm_grade').val('85');$('#initial_grade').val('90');calculateFinalGrade();check($('#final_grade_1').val()==='85.00','Percentage formula preserved');
 check(document.querySelector('input[name="final_grade_1"]')===null,'No final grade input');
 $('<div id="deadline-status-banner" data-ay="2097-2098" data-sem="First Semester"></div>').appendTo('body');
 window.__submittedPeriods={prelim:false,midterm:false,final:false};window.__gradingRestriction={prelim:true,midterm:true,final:true};
 var now=Math.floor(Date.now()/1000);
 var dl={academic_year:'2097-2098',semester:'First Semester',grading_period:'Prelim',computed_status:'Open',deadline:'2097-01-01 12:00:00',deadline_ts:now+3600};
 var requests=0;
 $.ajax=function(options){requests++;options.success({status:'success',data:[dl],grading_restriction:{prelim:1,midterm:0,final:0},server_now_ts:now});};
 check(isDashboardPage(),'Dashboard detected from markup on actual admin route');
 updateDeadlineStatus();check(requests===1 && $('.grading-restriction-prelim').text()==='Open','Registrar live poll immediately shows Prelim Open');
 check($('.grading-restriction-prelim').hasClass('open') && !$('.grading-restriction-prelim').hasClass('closed'),'Live status retains original badge styling');
 refreshOverallDeadline();
 check(!$('#prelim_grade').prop('disabled'),'Live response opens formerly closed Prelim');
 check($('#midterm_grade').prop('disabled') && $('#initial_grade').prop('disabled'),'Future periods remain locked');
 check($('#deadline-status-banner').text().includes('Grade submission is open'),'Live banner immediately Open');
 check(window.__deadlineTs===now+3600 && window.__serverRefSec===now,'Countdown anchored to server timestamp');
 window.__submittedPeriods.prelim=true;applyPeriodStates({Prelim:dl});check($('#prelim_grade').prop('disabled'),'Submitted/approved period remains locked');
 window.__submittedPeriods.prelim=false;dl.computed_status='Closed';refreshOverallDeadline();check($('#prelim_grade').prop('disabled'),'Expired live period locks entry');
 window.__gradingRestriction={prelim:false,midterm:false,final:false};applyPeriodStates({});check($('#prelim_grade').prop('disabled') && $('#initial_grade').prop('disabled'),'Missing deadlines never open entry');
 stopCountdown();document.getElementById('browser-results').textContent='PASS '+checks+' browser checks';
}catch(error){document.getElementById('browser-results').textContent='FAIL '+error.message;}
});
</script></body></html>
JS;
 file_put_contents($directory.'/fixture.html',$fixture);
 foreach($hashes as $file=>$hash)$check(hash_file('sha256',__DIR__.'/../'.$file)===$hash,'GWA consumer untouched '.$file);
 echo "PASS $checks live page/GWA source checks\nBROWSER_FIXTURE=".$directory.'/fixture.html'."\n";
}finally{session_id($session);session_start();$_SESSION=[];session_destroy();}
