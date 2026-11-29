import fs from 'node:fs/promises';
import path from 'node:path';
import {here,output,roles,json,reports,hash,localUrl} from './common.mjs';
import {capturePolicy} from './policy.mjs';

// Run after the batch, never while another capture writes the manifest.
const manifest=JSON.parse(await fs.readFile(path.join(output,'screenshot_manifest.json'),'utf8'));
const applicationIssues=[
 {file:'admin/students/manage_subject_history.php',line:66,impact:'Add Subject dialog stops rendering because $this is used outside an object context. The captured dialog is incomplete.'},
 {file:'admin/year/index.php',line:40,impact:'Direct legacy Year page fails because year_level.course_id does not exist. No valid page screenshot was accepted.'},
 {file:'admin/report/enrollment_report.php',line:10,impact:'Undefined subjectGroupWidth warnings are logged by the original report code.'},
 {file:'admin/subjects/subjectpercourse.php',impact:'Null array offset warnings were observed.'},
 {file:'admin/students/studentpercourse.php',line:76,impact:'Undefined id warning was observed.'},
 {file:'admin/students/studentperyear.php',line:190,impact:'Undefined id warning was observed when changing view filters.'}
];
for(const s of manifest)if(new URL(s.url).searchParams.get('page')==='students/view_student'&&/^Add Subject$/i.test(s.description)){
 s.quality='application-error';s.description='Add Subject dialog (incomplete due to existing PHP error at admin/students/manage_subject_history.php:66).';
}
await json(path.join(output,'known_application_issues.json'),applicationIssues);
const inventory=JSON.parse(await fs.readFile(path.join(output,'navigation_inventory.json'),'utf8'));
const cfg=JSON.parse(await fs.readFile(path.join(here,'config.local.json'),'utf8'));
const runtime=[],failures=[],blocked=[],roleSummary=[],quality=[];
const routeCoverage=[];
for(const role of roles){
  const shots=manifest.filter(s=>s.role===role.name);
  let cov=null,observed=[];
  try{cov=JSON.parse(await fs.readFile(path.join(output,`coverage_${role.key}.json`),'utf8'));observed=JSON.parse(await fs.readFile(path.join(output,`runtime_${role.key}.json`),'utf8'));}catch{}
  runtime.push(...observed);
  const norm=url=>{
    const u=new URL(url);
    // activity_logs/index.php:13-23 treats empty filters, tab=all and p=1 as defaults.
    if(u.searchParams.get('page')==='activity_logs'){
      for(const [key,value] of [...u.searchParams])if(value===''||key==='tab'&&value==='all'||key==='p'&&value==='1')u.searchParams.delete(key);
    }
    return localUrl(u.href,cfg.baseURL)?.replace('/admin/index.php','/admin/');
  };
  const completed=new Set([...observed.filter(r=>r.status==='page-captured').map(r=>norm(r.url)),...shots.map(s=>norm(s.url))]);
  const discovered=[...new Set(observed.filter(r=>r.href&&!r.href.includes('#')&&capturePolicy(r.href,'GET',cfg)).map(r=>r.href))];
  routeCoverage.push({role:role.key,discoveredSafeLinks:discovered.length,unvisited:discovered.filter(u=>!completed.has(norm(u)))});
  failures.push(...(cov?.failures||[{role:role.key,reason:'No completed role coverage report'}]));
  blocked.push(...(cov?.blocked||[]));
  try{const q=JSON.parse(await fs.readFile(path.join(output,`quality_${role.key}.json`),'utf8'));quality.push({role:role.key,...q});}catch{}
  roleSummary.push({role:role.key,screenshots:shots.length,pages:new Set(shots.map(s=>s.url)).size,states:new Set(shots.map(s=>s.url+'|'+s.tab)).size,failures:cov?.failures.length??null,blocked:cov?.blocked.length??null});
}
const artifactErrors=[];
for(const s of manifest){
  try{const bytes=await fs.readFile(path.join(output,s.filename));if(hash(bytes)!==s.sha256||bytes.readUInt32BE(16)!==s.width||bytes.readUInt32BE(20)!==s.height)artifactErrors.push({file:s.filename,reason:'Hash or dimensions mismatch'});}catch{artifactErrors.push({file:s.filename,reason:'Missing image'});}
}
const sourceCandidates=inventory.files.flatMap(f=>f.controls.map(c=>({...c,file:f.file})));
const uniqueRuntime=[...new Map(runtime.map(r=>[JSON.stringify(r),r])).values()];
const coverage={status:'INCOMPLETE - coverage review',generatedAt:new Date().toISOString(),reason:'All role results are consolidated below. Source references include non-UI and legacy code; they are not a count of missing screens.',roleSummary,routeCoverage,failures,blocked,artifactErrors,sourceCandidateCount:sourceCandidates.length,runtimeElementCount:uniqueRuntime.length};
await json(path.join(output,'live_route_coverage.json'),routeCoverage);
await json(path.join(output,'runtime_inventory.json'),uniqueRuntime);
await json(path.join(output,'quality_summary.json'),quality.map(q=>({role:q.role,consoleErrors:q.consoleErrors,pageErrors:q.pageErrors,httpErrors:q.httpErrors,requestFailures:q.requestFailures,phpErrors:q.phpErrors})));
await json(path.join(output,'artifact_validation.json'),{checked:manifest.length,errors:artifactErrors});
await fs.writeFile(path.join(output,'runtime_inventory.txt'),uniqueRuntime.map(r=>`${r.role} | ${r.url} | ${r.state||''} | ${r.tag||''} | ${r.label||r.status}`).join('\n'));
const marker='\nLIVE BROWSER DISCOVERY\n';
let nav=(await fs.readFile(path.join(output,'navigation_inventory.txt'),'utf8')).split(marker)[0]+marker;
for(const role of roles){
 nav+=`\n${role.name}\n`;
 const entries=uniqueRuntime.filter(r=>r.role===role.key);
 for(const url of new Set(entries.map(r=>r.url))){
  nav+=`    ${url}\n`;
  for(const line of new Set(entries.filter(r=>r.url===url).map(r=>`        ${r.state||'page'} / ${r.tag||'route'} / ${r.label||r.status}${r.visible===false?' [hidden]':''}`)))nav+=line+'\n';
 }
}
await fs.writeFile(path.join(output,'navigation_inventory.txt'),nav);
await reports(manifest.map((s,i)=>({...s,sequence:i+1})),coverage);
await fs.writeFile(path.join(output,'missing_coverage_report.txt'),`ERMIS COVERAGE STATUS: ${coverage.status}\nGenerated: ${coverage.generatedAt}\n\n`+roleSummary.map(r=>`${r.role}: ${r.screenshots} PNGs, ${r.pages} URLs, ${r.states} states; ${r.failures??'unknown'} failures, ${r.blocked??'unknown'} blocked requests`).join('\n')+`\n\nArtifact verification: ${manifest.length} images checked; ${artifactErrors.length} errors.\n\nUnresolved capture failures:\n`+failures.map(f=>`${f.role} | ${f.url||''} | ${f.state||''} | ${f.reason}`).join('\n')+'\n\nBlocked requests:\n'+[...new Set(blocked.map(b=>`${b.role} | ${b.method} | ${b.url}`))].join('\n')+`\n\nCoverage limits:\n- Business submissions are intentionally excluded; forms and safe confirmations are captured without confirming.\n- Browser-native dialogs and download contents are not page screenshots.\n- Closed grading periods and role restrictions remain as configured in the database copy.\n- Source inventory has ${sourceCandidates.length} references including SQL, guards, legacy and non-UI code; unresolved source references are not silently counted as complete.\n- See quality_summary.json for application errors and runtime_inventory.json for all observed elements.\n`);
await fs.appendFile(path.join(output,'missing_coverage_report.txt'),'\nLive safe-route reconciliation:\n'+routeCoverage.map(r=>`${r.role}: ${r.discoveredSafeLinks} discovered links; ${r.unvisited.length} unvisited`).join('\n')+'\n\nKnown application defects (not silently treated as complete working screens):\n'+applicationIssues.map(i=>`${i.file}${i.line?':'+i.line:''}: ${i.impact}`).join('\n')+'\n');
console.log(JSON.stringify({roleSummary,failures:failures.length,blocked:blocked.length,artifactErrors:artifactErrors.length},null,2));
