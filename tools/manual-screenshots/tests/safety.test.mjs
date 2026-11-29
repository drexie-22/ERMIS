import test from 'node:test';
import assert from 'node:assert/strict';
import { allowedRequest, localUrl, escapeHtml, dispositionResolved } from '../common.mjs';
import { validateProof } from '../environment.mjs';
import { capturePolicy } from '../policy.mjs';

test('capture policy permits reviewed reads and rejects business writes and creating grade GET',()=>{
  for(const [route,method] of [['admin/?page=students','GET'],['classes/Ajax.php?f=get_enrollment_requests','POST'],['classes/Master.php?f=get_section_students','POST'],['admin/grade/update_grade.php?id=42','GET']])
    assert.equal(capturePolicy(cfg.baseURL+route,method,cfg),true,route);
  for(const [route,method] of [['classes/Master.php?f=delete_student','POST'],['classes/Ajax.php?f=approve_enrollment','POST'],['admin/?page=students','POST'],['admin/grade/update_grade.php?student_id=1&subject_code=2','GET'],['admin/grade/update_grade.php?id=42&student_id=1','GET'],['admin/?page=../../backup','GET'],['admin/?action=delete','GET'],['admin/report/report_export.php','GET'],['uploads/unsafe.php/a.js','GET']])
    assert.equal(capturePolicy(cfg.baseURL+route,method,cfg),false,route);
  assert.equal(capturePolicy('http://localhost:8765/rmis/admin/','GET',cfg),false);
  assert.equal(capturePolicy(cfg.baseURL+'classes/Master.php?f=progress_preview','POST',cfg),true);
  assert.equal(capturePolicy(cfg.baseURL+'classes/Master.php?f=apply_progression','POST',cfg),false);
  const filter=cfg.baseURL+'admin/?page=students/studentperyear';
  assert.equal(capturePolicy(filter,'POST',cfg,'dropdownValue=Summer&ddYearValue=2nd+Year'),true);
  assert.equal(capturePolicy(filter,'POST',cfg,'dropdownValue=Summer&save=1'),false);
  assert.equal(capturePolicy(filter,'POST',cfg,''),false);
});

const cfg={baseURL:'http://localhost/rmis/',reviewedRequests:[{method:'GET',urlPattern:'^http://localhost/rmis/admin/login\\.php$'}]};
test('default-deny protects writes and arbitrary PHP GETs',()=>{
  assert.equal(allowedRequest('http://localhost/rmis/admin/login.php','GET',cfg),true);
  for(const [url,method] of [
    ['http://localhost/rmis/admin/login.php','POST'],
    ['http://localhost/rmis/classes/Master.php?f=delete_student&id=1','GET'],
    ['http://localhost/rmis/backup_db.php','GET'],
    ['http://localhost/rmis/classes/Login.php?f=logout','GET'],
    ['http://example.com/rmis/admin/login.php','GET'],
    ['http://localhost/rmis/plugins/file.php/asset.js','GET'],
    ['http://localhost/rmis2/dist/test.js','GET'],
    ['http://localhost/rmis/dist/../../backup_db.php','GET']
  ]) assert.equal(allowedRequest(url,method,cfg),false,`${method} ${url}`);
});
test('only expected local static assets pass by default',()=>{
  assert.equal(allowedRequest('http://localhost/rmis/dist/js/script.js','GET',cfg),true);
  assert.equal(allowedRequest('http://localhost/rmis/dist/js/script.js','POST',cfg),false);
  assert.equal(allowedRequest('http://localhost/rmis/uploads/student.jpg','GET',cfg),false);
});
test('URL canonicalization retains record/filter distinctions',()=>{
  assert.equal(localUrl('?id=3&page=students#tab',cfg.baseURL),'http://localhost/rmis/?id=3&page=students');
  assert.notEqual(localUrl('?id=3',cfg.baseURL),localUrl('?id=4',cfg.baseURL));
  assert.equal(localUrl('http://user:pass@localhost/rmis/',cfg.baseURL),null);
});
test('coverage requires actual screenshots or a reason with source evidence',()=>{
  const shots=[{filename:'test.png'}];
  assert.equal(dispositionResolved({status:'captured',reason:'done',screenshots:['missing.png']},shots),false);
  assert.equal(dispositionResolved({status:'captured',reason:'visible form',screenshots:['test.png']},shots),true);
  assert.equal(dispositionResolved({status:'excluded',reason:'unsafe'},shots),false);
  assert.equal(dispositionResolved({status:'excluded',reason:'writes database',source:'classes/Master.php:100'},shots),true);
});
test('gallery escapes text and attributes',()=>{
  assert.equal(escapeHtml('<img onerror="x">'), '&lt;img onerror=&quot;x&quot;&gt;');
});
test('database proof rejects production, wrong instance, and remote URLs',()=>{
  const environment={database:'sis_db_manual',baseURL:'http://localhost:8765/rmis/',instance:'test-instance'};
  const config={baseURL:environment.baseURL,expectedDatabase:'sis_db_manual'};
  const proof={ok:true,documentationMode:true,database:'sis_db_manual',productionAccessDenied:true,targetOnlyPrivileges:true,instance:'test-instance',baseURL:config.baseURL};
  assert.equal(validateProof(proof,config,environment),true);
  for(const patch of [{database:'sis_db'},{database:'other'},{documentationMode:false},{productionAccessDenied:false},{targetOnlyPrivileges:false},{instance:'another'},{ok:false}]) assert.throws(()=>validateProof({...proof,...patch},config,environment));
  assert.throws(()=>validateProof(proof,{...config,baseURL:'https://example.com/rmis/'},environment));
  assert.throws(()=>validateProof(proof,{...config,baseURL:'http://localhost/rmis/'},environment));
});
