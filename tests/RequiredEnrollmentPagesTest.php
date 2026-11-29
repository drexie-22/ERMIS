<?php
if(PHP_SAPI!=='cli'){http_response_code(403);exit;}
ob_start();$_SERVER['HTTP_HOST']='localhost';require __DIR__.'/../initialize.php';
$db=new mysqli(DB_SERVER,DB_USERNAME,DB_PASSWORD,DB_NAME,DB_PORT);
$checks=0;$check=function($ok,$label)use(&$checks){if(!$ok)throw new RuntimeException($label);$checks++;};
$tables=['student_list','academic_history','enrollment_requests','student_progression','student_requirements'];
$hash=function()use($db,$tables){$r=[];foreach($tables as $t)$r[$t]=hash('sha256',json_encode($db->query("SELECT * FROM `$t` ORDER BY id")->fetch_all(MYSQLI_ASSOC)));return $r;};$before=$hash();
session_id(bin2hex(random_bytes(24)));session_start();$session=session_id();session_write_close();
$request=function($path,$post=null)use($session){$c=curl_init('http://localhost/rmis/'.$path);curl_setopt_array($c,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_COOKIE=>'PHPSESSID='.$session,CURLOPT_TIMEOUT=>20]);if($post!==null)curl_setopt_array($c,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query($post)]);$html=curl_exec($c);$code=curl_getinfo($c,CURLINFO_HTTP_CODE);curl_close($c);return [$code,$html];};
$directory=sys_get_temp_dir().'/ermis-required-browser';if(!is_dir($directory))mkdir($directory);
$browserScript= <<<'JS'
<script>
window.addEventListener('load',function(){setTimeout(async function(){
 var form=document.querySelector('#student_form,#enroll_form'),results=[];
 function check(ok,label){results.push((ok?'PASS':'FAIL')+': '+label);}
 var controls=Array.from(form.elements).filter(f=>f.name&&!f.disabled&&!f.readOnly&&!['hidden','checkbox','radio','submit','button'].includes(f.type)&&f.name!=='guardian_relationship_other');
 check(controls.every(f=>f.required),'All editable fields required');
 var id=form.elements.namedItem('student_id');check(!id||(id.readOnly&&!id.required),'Student ID generated automatically');
 function fill(){controls.forEach(function(f){if(f.tagName==='SELECT'){var o=Array.from(f.options).find(o=>!o.disabled&&o.value);f.value=o?o.value:'';if(/_code$/.test(f.name))f.dispatchEvent(new Event('change'));}else f.value=f.type==='date'?'2001-02-03':f.type==='email'?'fixture@example.com':'Fixture information';});form.elements.contact.value='09171234567';form.elements.guardian_number.value='09981234567';}
 fill();var validation=EnrollmentForm.attach(form,[]);
 check(validation.validate(),'Complete form valid');
 if(!form.checkValidity())check(false,'Invalid fields: '+Array.from(form.elements).filter(f=>f.validity&&!f.validity.valid).map(f=>f.name+': '+f.validationMessage).join(', ')+'; errors: '+JSON.stringify(window.testErrors));
 controls.forEach(function(f){var value=f.value;f.value='';check(!validation.validate(),f.name+' blank blocked');f.value='   ';check(!validation.validate(),f.name+' whitespace blocked');f.value=value;});
 fill();var phone=form.elements.guardian_number;['','08171234567','099812345678','09abc123456','0998-1234567'].forEach(function(v){phone.value=v;check(!validation.validate(),'Malformed guardian number blocked');});
 fill();var name=form.elements.firstname.value;phone.value='invalid';validation.validate();check(form.elements.firstname.value===name,'Entered values retained');
 fill();check(validation.validate(),'Corrected form becomes valid');
 var na=form.elements.guardian_na;
 check(!!na,'Guardian N/A checkbox exists');
 var guardian=['guardian_name','guardian_address','guardian_relationship','guardian_number'].map(n=>form.elements.namedItem(n));
 check(guardian.every(f=>!f.disabled&&f.required),'Guardian fields initially required');
 if(form.elements.guardian_relationship_other){form.elements.guardian_relationship.value='Other';form.elements.guardian_relationship.dispatchEvent(new Event('change'));check(form.elements.guardian_relationship_other.required,'Other relationship required');}
 phone.value='invalid';validation.validate();na.checked=true;na.dispatchEvent(new Event('change'));
 check(guardian.every(f=>f.disabled&&!f.required&&!f.value),'N/A disables and clears guardian fields');
 check(validation.validate(),'N/A bypasses invalid guardian contact and Other relationship');
 check(!new FormData(form).has('guardian_number')&&new FormData(form).get('guardian_na')==='1','N/A posts checkbox with guardian fields omitted');
 na.checked=false;na.dispatchEvent(new Event('change'));
 check(guardian.every(f=>!f.disabled&&f.required),'Unchecking restores required guardian fields');
 check(!validation.validate(),'Empty guardian blocks submission after unchecking');
 fill();
 if(form.id==='enroll_form'){
   var originalAjax=$.ajax,pending;
   $.ajax=function(options){pending=options;};
   $('#enroll_form').trigger('submit');
   check(!!pending&&!Swal.isVisible(),'No success dialog before server response');
   pending.success({status:'failed',msg:'Please correct your enrollment.'});
   check(!Swal.isVisible()&&document.querySelector('.pop-msg.alert-danger'),'Failed submission shows error without success');
   $('#enroll_form').trigger('submit');
   pending.success({status:'success',msg:'Technical text should not be shown'});
   await new Promise(resolve=>setTimeout(resolve,100));
   var popup=Swal.getPopup(),box=popup&&popup.getBoundingClientRect();
   check(Swal.isVisible()&&Swal.getTitle().textContent==='Enrollment submitted successfully.','Success response opens one confirmation dialog');
   check(box&&box.top>=0&&box.bottom<=innerHeight,'Success dialog appears inside viewport');
   check(!document.querySelector('.pop-msg')&&!popup.textContent.includes('Technical text'),'No bottom success output or raw response text');
   check(popup.textContent.includes('Registrar or Enrollment Coordinator'),'Concise approval confirmation');
   $.ajax=originalAjax;
 }

 var out=document.createElement('pre');out.id='required-results';out.textContent=results.join('\n');document.body.appendChild(out);
},4500);});
</script>
JS;
$fixture=function($name,$html)use($directory,$browserScript){$html=str_replace('<head>','<head><base href="http://localhost/rmis/admin/"><script>window.testErrors=[];window.addEventListener("error",e=>testErrors.push(e.message));</script>',$html);file_put_contents($directory.'/'.$name.'.html',str_replace('</body>',$browserScript.'</body>',$html));};
try {
 foreach([1,2,3,4,5] as $role){
  $user=$db->query('SELECT id,firstname,lastname,username,type,status FROM users WHERE type='.$role.' AND status=1 LIMIT 1')->fetch_assoc();
  session_id($session);session_start();$_SESSION=['userdata'=>$user,'_presence_heartbeat'=>time(),'_dl_announcement_sync'=>time()];$_SESSION['userdata']['login_type']=$role;session_write_close();
  foreach(['requirements/students'=>'Student Requirements','progression'=>'Student Academic Progression'] as $page=>$heading){
   [$code,$html]=$request('admin/?page='.$page);
   if(in_array($role,[1,2])){
    $check($code===200&&str_contains($html,$heading)&&!str_contains($html,'Access denied.'),'Module opens role '.$role.' '.$page);
    $dom=new DOMDocument();@$dom->loadHTML($html);$x=new DOMXPath($dom);
    $check($x->query('//aside//a[contains(@href,"page=progression")]')->length===1,'One progression menu role '.$role.' aside='.$x->query('//aside//a[contains(@href,"page=progression")]')->length.' all='.$x->query('//a[contains(@href,"page=progression")]')->length);
    $check($x->query('//aside//a[contains(@href,"page=requirements/students")]')->length===1,'One checklist menu role '.$role);
   }else $check(stripos($html,'Access denied')!==false || in_array($code,[302,403],true),'Unauthorized module denied role '.$role);
  }
  if(in_array($role,[1,2])){
   [$code,$html]=$request('admin/?page=students/manage_student');$check($code===200&&!preg_match('/(?:Warning|Notice|Fatal error):/',strip_tags($html)),'Staff form opens role '.$role);$fixture('staff-'.$role,$html);
   [$code,$body]=$request('classes/Master.php?f=save_student',['firstname'=>'Incomplete','lastname'=>'Fixture','course'=>'Invalid','year'=>'1st Year']);$result=json_decode($body,true);$check(($result['status']??'')==='failed'&&!empty($result['msg']),'HTTP incomplete save blocked role '.$role);
   [$code,$html]=$request('admin/requirements/manage_student_requirement.php?student_id=0');$check($code===404,'Coordinator/Registrar reaches authorized checklist validation');
  }
 }
 session_id($session);session_start();$_SESSION=[];session_write_close();
 [$code,$html]=$request('student/apply_enrollment.php');$check($code===200&&str_contains($html,'name="guardian_number"'),'Public enrollment has guardian contact');
 [$semesterCode,$semesterBody]=$request('classes/Master.php?f=get_semesters_for_enrollment');$semesterData=json_decode($semesterBody,true);
 $check($semesterCode===200&&($semesterData['status']??'')==='success'&&!empty($semesterData['data']),'Public semester lookup works');
 // A file fixture has a different origin from the application. Provide the
 // real lookup result to isolate shared validation from asynchronous loading.
 $semesterOptions='';foreach($semesterData['data'] as $row)$semesterOptions.='<option value="'.htmlspecialchars($row['semester'],ENT_QUOTES).'">'.htmlspecialchars($row['semester']).'</option>';
 $html=str_replace('Select Course &amp; Year First</option>','Select Course &amp; Year First</option>'.$semesterOptions,$html);
 $html=str_replace('Select Course & Year First</option>','Select Course & Year First</option>'.$semesterOptions,$html);
 $fixture('portal',$html);
 $check($before===$hash(),'Read and invalid submission checks leave real academic and requirements records unchanged');
}finally{session_id($session);session_start();$_SESSION=[];session_destroy();}
echo "PASS: $checks HTTP module, navigation, access, form and database safety checks. Browser fixtures: $directory\n";
