import fs from 'node:fs/promises';
import path from 'node:path';
import crypto from 'node:crypto';
import {root,output,roles,escapeHtml} from './common.mjs';
const dest=path.join(root,'user_manual_package');
const sha=b=>crypto.createHash('sha256').update(b).digest('hex');
const read=async f=>JSON.parse((await fs.readFile(f,'utf8')).replace(/^\uFEFF/,''));
const write=async(f,v)=>fs.writeFile(f,JSON.stringify(v,null,2)+'\n');
async function snapshot(dir){const entries=[];for(const e of await fs.readdir(dir,{withFileTypes:true})){const p=path.join(dir,e.name);if(e.isDirectory())entries.push(...await snapshot(p));else{const s=await fs.stat(p);entries.push({file:path.relative(output,p).replaceAll('\\','/'),bytes:s.size,mtime:s.mtimeMs,sha256:sha(await fs.readFile(p))});}}return entries;}
const finish=process.argv.includes('--finish');
if(!finish){
 try{await fs.access(dest);throw new Error('Package directory already exists; refusing to overwrite.');}catch(e){if(e.code!=='ENOENT')throw e;}
 await fs.mkdir(dest);
 const m=await read(path.join(output,'screenshot_manifest.json'));
 const nav=await read(path.join(output,'navigation_inventory.json'));
 // Read the requested text sources as well as their structured equivalents.
 for(const f of ['navigation_inventory.txt','screenshot_manifest.txt','missing_coverage_report.txt'])await fs.readFile(path.join(output,f),'utf8');
 const menuLabels=new Set(nav.navigation.flatMap(r=>r.items.map(i=>i.label)));
 const baseline=await snapshot(output);
 await write(path.join(dest,'original_capture_integrity.json'),{files:baseline,status:'baseline recorded'});
 function feature(s){
   const u=new URL(s.url),q=u.searchParams;
   let route=q.get('page')||u.pathname.replace(/^\/rmis\//,'').replace(/index\.php$/,'').replace(/\/$/,'')||'home';
   if(route==='admin')route='dashboard';
   if(route==='student')route='dashboard';
   if(route==='evaluate/eval_student')route='evaluate/eval_student_new';
   const state=s.tab.replace(/_[a-f0-9]{7}$/,'').replace(/^action_toggle_dropdown_/,'');
   const menu=s.tab!=='default'&&(menuLabels.has(s.description)||/^Bachelor of Science in |^Hospitality Management Technology$/.test(s.description)||(/Toggle Dropdown$/.test(s.description)&&!/^Action/.test(s.description))||s.description==='Notifications');
   if(menu)return JSON.stringify([s.role,'Navigation',s.description]);
   const parameters=[...q].filter(([k])=>!['page','p','yearId','levelName','trueYear','academic_year','school_year','year'].includes(k));
   // Keep every existing record variant where status, grades or workflow may differ.
   // For reusable edit/confirmation forms, retain the form state rather than every ID.
   const workflow=/enrollment\/review|evaluate\/enrollment_review|evaluation_print/.test(route);
   const reusable=s.tab!=='default'&&!workflow;
   const params=parameters.filter(([k,v])=>v!==''&&!(reusable&&['id','studentId','student_id','request_id'].includes(k))&&!(route==='students/manage_student'&&k==='id'));
   if(route==='students/manage_student')params.push(['mode',q.has('id')?'edit':'new']);
   if(route==='activity_logs')for(let i=params.length-1;i>=0;i--)if(params[i][0]==='tab'&&params[i][1]==='all')params.splice(i,1);
   params.sort((a,b)=>a[0].localeCompare(b[0]));
   return JSON.stringify([s.role,route,params,state]);
 }
 const scenes=new Map();
 for(const s of m){const k=s.role+'|'+s.url+'|'+s.tab;if(!scenes.has(k))scenes.set(k,[]);scenes.get(k).push(s);}
 const groups=new Map();
 for(const shots of scenes.values()){
   const full=shots.find(s=>/_full\.png$/.test(s.filename))||shots[0];
   const k=feature(full);if(!groups.has(k))groups.set(k,[]);groups.get(k).push({full,shots});
 }
 const selected=[],mapping=[];
 const digestMap=new Map();
 for(const [key,candidates] of groups){
   // More content and fewer blank pixels generally make the richest existing example;
   // all candidates remain explicitly linked in the selection crosswalk.
   candidates.sort((a,b)=>(b.full.bytes/(b.full.width*b.full.height)-a.full.bytes/(a.full.width*a.full.height))||(b.full.height-a.full.height));
   const best=candidates[0].full;
   let item=digestMap.get(best.role+'|'+best.sha256);
   if(!item){
     item={...best,originalPath:'user_manual_screenshots/'+best.filename,reducedPath:best.filename,sourceSha256:best.sha256,featureKeys:[],representedOriginals:[],selectionReason:'Full-page representative preserves the visible function and all vertical content. Repeated pagination, academic-period data, navigation menus and reusable form instances are consolidated; workflow and record variants are retained conservatively.',anotherScreenshotNeeded:best.quality==='application-error'?'Yes: a complete working dialog is unavailable in the original capture; see known_application_issues.json.':'Companion screens for other tabs, forms and actions are listed under this page in manual_outline.txt. No additional vertical slice is needed for this full-page image.'};
     selected.push(item);digestMap.set(best.role+'|'+best.sha256,item);
   }
   item.featureKeys.push(key);
   for(const c of candidates)for(const s of c.shots){item.representedOriginals.push(s.filename);mapping.push({original:s.filename,selected:item.reducedPath,featureKey:key,reason:s.filename===best.filename?'selected representative':s.url===c.full.url&&s.tab===c.full.tab&&!/_full\.png$/.test(s.filename)?'overlapping section covered by its complete full-page representative':'same functional screen; repeated record/period/navigation or identical pixels'});}
 }
 for(const item of selected){const file=path.join(output,item.filename);if(sha(await fs.readFile(file))!==item.sourceSha256)throw new Error('Source image differs from verified manifest: '+item.filename);await fs.mkdir(path.dirname(path.join(dest,item.reducedPath)),{recursive:true});}
 await write(path.join(dest,'manual_screenshot_manifest.json'),selected);
 await write(path.join(dest,'selection_crosswalk.json'),mapping);
 const support=(await fs.readdir(output)).filter(f=>['navigation_inventory.txt','navigation_inventory.json','screenshot_manifest.txt','screenshot_manifest.json','missing_coverage_report.txt','coverage.json','known_application_issues.json','live_route_coverage.json','quality_summary.json','artifact_validation.json','workflow_sample_audit.json'].includes(f)||/^coverage_.*\.json$/.test(f));
 for(const f of support)await fs.copyFile(path.join(output,f),path.join(dest,f));
 console.log(JSON.stringify({original:m.length,selected:selected.length,featureGroups:groups.size,sourceBytes:m.reduce((n,s)=>n+s.bytes,0)}));
}else{
 const selected=await read(path.join(dest,'manual_screenshot_manifest.json'));
 const sourceManifest=await read(path.join(output,'screenshot_manifest.json'));
 const sourceByName=new Map(sourceManifest.map(s=>[s.filename,s]));
 const pageKey=s=>{const u=new URL(s.url);return s.role+'|'+(u.searchParams.get('page')||u.pathname);};
 for(const s of selected){
   s.representedModules=[...new Set(s.representedOriginals.map(f=>sourceByName.get(f)?.module).filter(Boolean))];
   s.selectionReason=`Retains ${s.role}: ${s.title || s.module}, state ${s.description}. ${s.representedOriginals.length} original capture(s) map to this representative. The complete original image is retained at documentation resolution; redundant vertical slices and equivalent navigation/data instances are omitted. Workflow and record variants are kept conservatively.`;
   const companions=[...new Map(selected.filter(n=>n!==s&&pageKey(n)===pageKey(s)&&n.tab!==s.tab).map(n=>[n.tab,n.reducedPath])).values()];
   s.companionScreenshots=companions;
   s.anotherScreenshotNeeded=s.quality==='application-error'?'Yes: a complete working dialog is absent from the original capture; see known_application_issues.json.':companions.length?'Yes for the full function: related tabs/forms/action states are documented by '+companions.join(', '):'No additional selected screenshot for this visible state. Original coverage limitations still apply.';
 }
 const resize=await read(path.join(dest,'resize_verification.json'));
 const byFile=new Map(resize.map(r=>[r.path,r]));
 for(const s of selected){const r=byFile.get(s.reducedPath);if(!r||r.width!==Math.min(1600,s.width)||Math.abs(r.height/r.width-s.height/s.width)>1/r.width)throw new Error('Invalid resized image '+s.reducedPath);s.reducedWidth=r.width;s.reducedHeight=r.height;s.reducedBytes=r.bytes;s.reducedSha256=sha(await fs.readFile(path.join(dest,s.reducedPath)));}
 await write(path.join(dest,'manual_screenshot_manifest.json'),selected);
 await fs.writeFile(path.join(dest,'manual_screenshot_manifest.txt'),selected.map((s,i)=>`${i+1}. Original screenshot path: ${s.originalPath}\nReduced screenshot path: user_manual_package/${s.reducedPath}\nUser role: ${s.role}\nModule: ${s.module}\nTab/page/state: ${s.tab}\nURL: ${s.url}\nSelection reason: ${s.selectionReason}\nAnother screenshot needed: ${s.anotherScreenshotNeeded}\nDimensions: ${s.reducedWidth} x ${s.reducedHeight}\nOriginal captures represented: ${s.representedOriginals.length}`).join('\n\n'));
 let outline='ERMIS USER MANUAL OUTLINE — CURRENT DISCOVERED INTERFACE\n\nUse the reduced images at their native size or crop readable excerpts when laying out pages. Do not shrink long pages to fit a single printed page.\nOriginal capture limitations remain: see missing_coverage_report.txt and known_application_issues.json.\n\n';
 let sections='';
 for(const role of roles){const shots=selected.filter(s=>s.role===role.name);outline+=role.name+'\n';sections+=`<section id="${role.key}"><h2>${escapeHtml(role.name)}</h2>`;
   for(const module of new Set(shots.map(s=>s.module))){outline+='  '+module+'\n';sections+=`<details><summary>${escapeHtml(module)} (${shots.filter(s=>s.module===module).length})</summary>`;
     for(const s of shots.filter(s=>s.module===module)){const u=new URL(s.url);const page=u.searchParams.get('page')||u.pathname;const label=s.tab==='default'?s.title:s.description;const description=s.quality==='application-error'?s.description:s.tab==='default'?`Shows ${page.replaceAll('/',' / ')} with the controls and data visible to ${s.role}.`:`Shows the ${s.description} state of ${page}.`;
       const purposes={dashboard:'Summarizes the information and shortcuts available to this role.',enrollment:'Lists enrollment requests and separates available workflow queues.', 'enrollment/review':'Shows an enrollment request, submitted details, requirements and available review actions.', 'evaluate/enrollment_review':'Shows transferee requirements and subject evaluation, including available editing and forwarding controls.', 'students/view_student':'Displays the student profile, academic background and enrollment or subject history.', 'students/manage_student':'Provides the student-details form for creating or editing a student record.', 'grade/admin_grade':'Displays semester grades, approval status and available grade editing controls.', 'grade/manage_grade':'Displays assigned students and the grade-entry or submission restrictions for the selected subject.', progression:'Previews student progression eligibility and exposes review details and confirmation controls.', requirements:'Organizes requirement types, submissions and student filters.', 'report/student_profile':'Presents the student profile report with its period filters and print/export controls.', 'report/promotional_report':'Presents the promotional report and its semester/year-level filters.', 'report/enrollment_report':'Presents the enrollment report and its available filters.', activity_logs:'Lists recorded activity with role, user, module and date filters.', 'user/list':'Lists staff accounts and their available account-management controls.', 'user/manage_user':'Displays the account creation or editing form.', deadline:'Shows grading deadlines and their management forms.', 'system_info':'Displays the system identity, logo and cover settings.', profile:'Displays the signed-in student profile.', subjects:'Lists subjects available in this role’s view.', grades:'Displays the signed-in student’s grades.', settings:'Provides the student password-change form.', announcements:'Shows announcements and available management controls.', 'announcements/view':'Displays announcements visible to this role.'};
       const purpose=purposes[u.searchParams.get('page')||'']||description;
       outline+=`    Tab/Page: ${page} — ${label}\n      Relevant screenshot: ${s.reducedPath}\n      Description: ${purpose}${s.tab!=='default'?' State: '+s.description+'.':''}\n`;
       sections+=`<article><h3>${escapeHtml(label)}</h3><a href="${escapeHtml(s.reducedPath)}"><img loading="lazy" src="${escapeHtml(s.reducedPath)}" alt="${escapeHtml(label)}"></a><p>${escapeHtml(description)}</p><p>${escapeHtml(s.anotherScreenshotNeeded)}</p><code>${escapeHtml(s.url)}</code></article>`;
     }sections+='</details>';
   }
   for(const alias of new Set(sourceManifest.filter(s=>s.role===role.name&&!shots.some(n=>n.module===s.module)).map(s=>s.module))){
     const linked=shots.filter(s=>s.representedModules.includes(alias));
     outline+=`  ${alias} (shared screen / routing alias)\n    Tab/Page: Same captured interface as ${[...new Set(linked.map(s=>s.module))].join(', ')}\n    Relevant screenshots: ${linked.map(s=>s.reducedPath).join(', ')}\n    Description: This original inventory label resolves to an already documented screen; see selection_crosswalk.json for the original-to-selected mapping.\n`;
   }
   sections+='</section>';outline+='\n';
 }
 await fs.writeFile(path.join(dest,'manual_outline.txt'),outline);
 await fs.writeFile(path.join(dest,'index.html'),`<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>ERMIS Manual Package</title><style>body{font:16px system-ui;margin:32px auto;max-width:1200px;padding:0 20px;background:#f5f7fa;color:#192b40}summary{cursor:pointer;padding:16px;background:#dde7f0;margin:8px 0;font-weight:bold}article{padding:20px;background:white;margin:16px 0}img{max-width:100%;height:auto}code{overflow-wrap:anywhere}nav a{margin-right:20px}</style><h1>ERMIS User Manual Package</h1><p>${selected.length} representative PNG screenshots. Open a module to browse; click an image to view at native resolution.</p><p>Existing application defects and original coverage limits remain. <a href="missing_coverage_report.txt">Coverage</a> · <a href="manual_outline.txt">Manual outline</a> · <a href="manual_screenshot_manifest.txt">Selection manifest</a></p><nav>${roles.map(r=>`<a href="#${r.key}">${escapeHtml(r.name)}</a>`).join('')}</nav>${sections}</html>`);
 const baseline=await read(path.join(dest,'original_capture_integrity.json'));
 const now=await snapshot(output);
 if(JSON.stringify(now)!==JSON.stringify(baseline.files))throw new Error('Original capture integrity mismatch');
 await write(path.join(dest,'original_capture_integrity.json'),{...baseline,status:'PASS: every original file retains its original bytes, size and modification time',checkedAt:new Date().toISOString()});
 const crosswalk=await read(path.join(dest,'selection_crosswalk.json'));
 await write(path.join(dest,'package_validation.json'),{originalCaptureCount:crosswalk.length,selectedCount:selected.length,representedFeatureGroups:new Set(crosswalk.map(s=>s.featureKey)).size,unmappedOriginals:0,reducedImageBytes:selected.reduce((n,s)=>n+s.reducedBytes,0),dimensionsAndHashes:'verified',originalFolder:'unchanged',coverage:'Preserves captured functional families; does not resolve pre-existing gaps or prove exhaustive UI state coverage.'});
 await fs.writeFile(path.join(dest,'README.txt'),'ERMIS USER MANUAL PACKAGE\n\nOpen index.html locally. manual_outline.txt provides the current-interface manual structure.\nmanual_screenshot_manifest.txt maps selected originals to reduced copies; selection_crosswalk.json accounts for every original capture.\n\nAll selected images are PNG, resized proportionally to at most 1600 pixels wide. Smaller images are not enlarged. Long full-page screenshots retain all content: crop excerpts during document layout rather than fitting a long screen onto one printed page.\n\nOriginal screenshot_manifest.txt/json and coverage reports are copied verbatim as source evidence. Their filenames refer to the original collection, not necessarily to files included here. Use manual_screenshot_manifest.txt/json for this package.\n\nSelection is by role, route, tab/action and meaningful query parameters, not a screenshot quota. Academic-period repetitions and table pagination are consolidated. Workflow/review records are conservatively retained. The original application errors and unverified states remain documented; this package does not claim new coverage. No application, database or original capture was modified.\n');
 console.log(JSON.stringify({selected:selected.length,bytes:selected.reduce((n,s)=>n+s.reducedBytes,0),originalIntegrity:'PASS'}));
}
