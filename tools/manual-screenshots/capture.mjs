import fs from 'node:fs/promises';
import path from 'node:path';
import { execFileSync } from 'node:child_process';
import { here, root, output, roles, slug, hash, json, localUrl, allowedRequest, reports, dispositionResolved } from './common.mjs';
import { checkEnvironment } from './environment.mjs';
import { capturePolicy } from './policy.mjs';
import {sceneActions,applyScene,allPageLinks} from './scenes.mjs';

const configPath = path.resolve(here, process.env.ERMIS_SCREENSHOT_CONFIG || 'config.local.json');
let cfg;
try { cfg = JSON.parse(await fs.readFile(configPath,'utf8')); }
catch { console.error('Create config.local.json from config.example.json. Capture has not started.'); process.exit(2); }
const manifest = [], runtime = [], failures = [], blocked = [];
const inventory = JSON.parse(await fs.readFile(path.join(output,'navigation_inventory.json'),'utf8'));
const loginOnly = process.argv.includes('--login-only');
const selectedRole=process.argv.includes('--role')?process.argv[process.argv.indexOf('--role')+1]:null;
const doScenes=process.argv.includes('--scenes');
const resume=process.argv.includes('--resume');
const targeted=process.argv.includes('--targeted');
const attemptedURLs=new Set();
const seedsFile=process.argv.includes('--seeds')?process.argv[process.argv.indexOf('--seeds')+1]:null;
const requestAllowed=(url,method,body)=>loginOnly?allowedRequest(url,method,cfg):capturePolicy(url,method,cfg,body);
let browser;
let status = 'INCOMPLETE';
let reason = '';
let environment;
const quality={consoleErrors:[],pageErrors:[],httpErrors:[],requestFailures:[],phpErrors:[],assets:[]};
const phpLog=path.join(here,'.runtime/php-errors.log');
let phpLogOffset=await fs.stat(phpLog).then(s=>s.size).catch(()=>0);
async function checkPhpErrors(page){
  const size=await fs.stat(phpLog).then(s=>s.size).catch(()=>0);
  if(size<=phpLogOffset)return;
  const log=await fs.open(phpLog,'r');
  let fresh;
  try{const bytes=Buffer.alloc(size-phpLogOffset);await log.read(bytes,0,bytes.length,phpLogOffset);fresh=bytes.toString('utf8');phpLogOffset=size;}finally{await log.close();}
  for(const line of fresh.split('\n').filter(l=>/PHP (Fatal error|Warning)/.test(l))){
    // Keep diagnostic categories and source locations, not arbitrary SQL/data values.
    const location=line.match(/\\app\\(.+?) (?:on line|:)\s*(\d+)/);
    quality.phpErrors.push({url:page.url(),severity:/Fatal error/.test(line)?'fatal':'warning',source:location?location[1].replaceAll('\\','/')+':'+location[2]:null});
  }
  if(/PHP Fatal error/.test(fresh))throw new Error('PHP error in page or modal; see quality report and private PHP log');
}
let cachedAssets=[];
try{cachedAssets=JSON.parse(await fs.readFile(path.join(here,'.runtime/vendor-assets/manifest.json'),'utf8'));}catch{}
let previousManifest=[];
try{previousManifest=JSON.parse(await fs.readFile(path.join(output,'screenshot_manifest.json'),'utf8'));}catch{}
let privateUsernames=[];
try {privateUsernames=JSON.parse(await fs.readFile(path.join(here,'.runtime/privacy-values.json'),'utf8')).usernames;}catch{}
function privateLabel(label){for(const value of privateUsernames)if(value){const escaped=value.replace(/[.*+?^${}()|[\]\\]/g,'\\$&');label=label.replace(new RegExp('(^|[^A-Za-z0-9_])'+escaped+'(?=$|[^A-Za-z0-9_])','g'),'$1[account identifier]');}return label;}
async function maskAccountIdentifiers(page) {
  await page.evaluate(values=>{
    const walker=document.createTreeWalker(document.body,NodeFilter.SHOW_TEXT);
    let node;
    while((node=walker.nextNode())){
      const parent=node.parentElement;
      if(!parent || parent.closest('script,style') || !parent.getClientRects().length)continue;
      const text=node.nodeValue.trim();
      if(values.some(v=>{if(!v)return false;const escaped=v.replace(/[.*+?^${}()|[\]\\]/g,'\\$&');return text===v || (v.length>=3&&new RegExp('(^|[^A-Za-z0-9_])'+escaped+'(?=$|[^A-Za-z0-9_])').test(text));}))parent.setAttribute('data-private','');
    }
    for(const el of document.querySelectorAll('input[name=username],input[name*=password]'))if(el.value)el.setAttribute('data-private','');
  },privateUsernames);
}

function relative(url) { return new URL(url).pathname.slice(new URL(cfg.baseURL).pathname.length) + new URL(url).search; }
function pageKey(url) { return localUrl(url,cfg.baseURL); }
async function settle(page) {
  await page.waitForLoadState('load', {timeout:cfg.timeoutMs});
  await page.waitForLoadState('networkidle', {timeout:cfg.timeoutMs});
  await page.evaluate(async () => { await document.fonts.ready; await Promise.all([...document.images].map(img => img.complete ? Promise.resolve() : new Promise(r=>{img.addEventListener('load',r,{once:true});img.addEventListener('error',r,{once:true});}))); });
  await page.waitForFunction(() => ![...document.querySelectorAll('#preloader,.preloader,.loading-overlay,.dataTables_processing,[aria-busy="true"]')].some(el => el.getClientRects().length && getComputedStyle(el).visibility!=='hidden'),null,{timeout:cfg.timeoutMs});
  if(await page.evaluate(()=>[...document.images].some(img=>img.getClientRects().length && img.getAttribute('src') && !img.naturalWidth))) throw new Error('Visible image failed to load');
  await page.evaluate(() => new Promise(r => requestAnimationFrame(()=>requestAnimationFrame(r))));
  await checkPhpErrors(page);
  if (await page.locator('body').innerText().then(t=>/Fatal error:|Uncaught mysqli|Warning:.*(?:mysqli|include\()/.test(t))) throw new Error('PHP error screen; not valid manual output');
}
async function inspect(page, role, state) {
  const elements = await page.locator('a,button,input,select,textarea,form,table,[role=tab],[role=dialog],.modal').evaluateAll(nodes => nodes.map((el,index) => ({
    index, tag:el.tagName.toLowerCase(), id:el.id, type:el.getAttribute('type'),
    label:(el.getAttribute('aria-label') || el.getAttribute('title') || (el.matches('a,button,[role=tab]') ? el.textContent : el.getAttribute('name')) || '').trim().replace(/\s+/g,' ').slice(0,120),
    href:el.tagName==='A'?el.href:null, visible:!!el.getClientRects().length,
    toggle:el.getAttribute('data-toggle') || el.getAttribute('data-bs-toggle'),
    role:el.getAttribute('role')
  })));
  for (const el of elements) {el.label=privateLabel(el.label);runtime.push({key:hash(`${role.key}:${page.url()}:${state}:${el.index}`).slice(0,16),role:role.key,url:page.url(),state,...el,status:'discovered'});}
  return elements;
}
async function capture(page, role, state, description) {
  await settle(page);
  await maskAccountIdentifiers(page);
  const url = page.url(), u = new URL(url);
  const route = u.searchParams.get('page') || relative(url).replace(/\/index\.php$/,'').replace(/\/$/,'') || 'home';
  const parts = route.split('/').filter(Boolean);
  const navigation = inventory.navigation.find(r=>r.key===role.key)?.items || [];
  const menu = navigation.find(item => {
    const candidate=new URL(item.url,new URL('admin/',cfg.baseURL));
    return candidate.pathname===u.pathname && candidate.searchParams.get('page')===u.searchParams.get('page') && candidate.searchParams.get('reportId')===u.searchParams.get('reportId');
  });
  const module = menu?.parents[0] || menu?.label || parts[0] || 'dashboard';
  const dir = path.join(role.folder,slug(module),...((menu?.parents || []).slice(1).map(slug)));
  await fs.mkdir(path.join(output,dir),{recursive:true});
  const headingLocator=page.locator('.content-header h1,.card-title,.sp-topbar h1');
  const heading=await headingLocator.count()?await headingLocator.first().textContent():null;
  const title = heading?.trim() || await page.title();
  const stem = `${role.key}_${slug(route)}_${slug(state)}_${hash(url).slice(0,8)}`;
  await page.evaluate(()=>{
    for(const el of document.querySelectorAll('input[type=password],input[name*=password]')) el.toggleAttribute('data-manual-has-secret',!!el.value);
    if(document.activeElement instanceof HTMLElement)document.activeElement.blur();
  });
  const masks = cfg.maskSelectors.map(selector=>page.locator(/password/i.test(selector)?`${selector}[data-manual-has-secret]`:selector));
  const height = await page.evaluate(()=>Math.max(document.body.scrollHeight,document.documentElement.scrollHeight));
  // Keep text at native size: full page plus overlapping print-friendly sections.
  const shots = [{suffix:'full', fullPage:true, scroll:0}];
  if(height>cfg.viewport.height*1.5) for(let y=0,i=1;y<height;y+=cfg.viewport.height-120,i++) shots.push({suffix:String(i).padStart(2,'0'),fullPage:false,scroll:y});
  const seen = new Set();
  for(const shot of shots) {
    await page.evaluate(y=>window.scrollTo(0,y),shot.scroll);
    await settle(page);
    const bytes = await page.screenshot({type:'png',fullPage:shot.fullPage,animations:'disabled',caret:'hide',mask:masks,maskColor:'#dbe2ea'});
    const digest = hash(bytes);
    if(seen.has(digest)) continue;
    seen.add(digest);
    const filename = path.join(dir,`${stem}_${shot.suffix}.png`).replaceAll('\\','/');
    await fs.writeFile(path.join(output,filename),bytes);
    manifest.push({filename,role:role.name,module,tab:state,title,url,description,sequence:manifest.length+1,sha256:digest,width:bytes.readUInt32BE(16),height:bytes.readUInt32BE(20),bytes:bytes.length,privacyVersion:2});
  }
  await page.evaluate(()=>window.scrollTo(0,0));
}
async function runRole(role) {
  const settings = cfg.roles[role.key];
  if(!settings) throw new Error(`Missing ${role.name} configuration`);
  const storageState = role.id ? path.resolve(here,settings.storageState) : undefined;
  if(storageState) {
    const metadata=JSON.parse(await fs.readFile(storageState+'.meta.json','utf8'));
    if(metadata.role!==role.key || metadata.type!==role.id || metadata.baseURL!==cfg.baseURL || metadata.sha256!==hash(await fs.readFile(storageState))) throw new Error('Session role metadata missing or mismatched; run auth helper');
  }
  const context = await browser.newContext({viewport:cfg.viewport,deviceScaleFactor:cfg.deviceScaleFactor,storageState,serviceWorkers:'block',acceptDownloads:false,extraHTTPHeaders:environment.headers});
  const visited = new Set();
  const queue = (seedsFile?JSON.parse(await fs.readFile(path.resolve(here,seedsFile),'utf8')):loginOnly ? ['admin/login.php'] : settings.seeds).map(url=>({url:new URL(url,cfg.baseURL).href,parent:'seed'}));
  if(resume&&!targeted)for(const s of previousManifest.filter(s=>s.role===role.name&&s.tab==='default'))queue.push({url:s.url,parent:'prior discovery'});
  const enqueue=(href,parent)=>{if(!targeted&&!loginOnly&&!href.includes('#')&&localUrl(href,cfg.baseURL)&&!visited.has(pageKey(href))&&!queue.some(q=>pageKey(q.url)===pageKey(href)))queue.push({url:href,parent});};
  const globalScenes=new Set();
  const sharedScenes=new Set();
  const routeKind=value=>{const u=new URL(value);return u.pathname+':'+(u.searchParams.get('page')||'');};
  await context.route('**/*',async route=>{
    const req=route.request();
    const cached=cachedAssets.find(a=>a.url===req.url());
    if(cached && req.method()==='GET')return route.fulfill({status:200,contentType:cached.mime||'application/javascript',path:path.join(here,'.runtime/vendor-assets',cached.filename)});
    if(requestAllowed(req.url(),req.method(),req.postData()||'')) return route.continue();
    blocked.push({role:role.key,url:req.url(),method:req.method(),status:'blocked-unreviewed-request'});
    await route.abort('blockedbyclient');
  });
  try {
    while(queue.length) {
      if(visited.size>=cfg.maxPagesPerRole) { failures.push({role:role.key,reason:'Page limit reached',remaining:queue.length}); break; }
      const task = queue.shift(), url = pageKey(task.url);
      if(!url || visited.has(url)) continue;
      visited.add(url);
      attemptedURLs.add(url);
      if(!requestAllowed(url,'GET')) { runtime.push({role:role.key,url,status:'excluded-unsafe-navigation'});continue; }
      console.log(`${role.name}: ${relative(url)}`);
      const page = await context.newPage();
      page.on('console',msg=>{if(msg.type()==='error')quality.consoleErrors.push({url,text:msg.text()});});
      page.on('pageerror',error=>quality.pageErrors.push({url,text:error.message}));
      page.on('response',response=>{if(response.status()>=400)quality.httpErrors.push({url:response.url(),status:response.status()});else if(['stylesheet','script','image','font'].includes(response.request().resourceType()))quality.assets.push({url:response.url(),status:response.status()});});
      page.on('requestfailed',request=>quality.requestFailures.push({url:request.url(),error:request.failure()?.errorText}));
      const blockStart=blocked.length;
      page.setDefaultTimeout(cfg.timeoutMs);
      page.on('dialog',async dialog=>{failures.push({role:role.key,url,reason:`Native ${dialog.type()} dismissed; native dialogs require separate capture handling.`});await dialog.dismiss();});
      page.on('popup',async popup=>{const target=popup.url(); runtime.push({role:role.key,url:target,status:'pending-popup-review'});await popup.close();});
      try {
        const response = await page.goto(url,{waitUntil:'load',...(task.parent?.startsWith(cfg.baseURL)?{referer:task.parent}:{})});
        if(!response || response.status()>=400) throw new Error(`HTTP ${response?.status() ?? 'no response'}`);
        await settle(page);
        const standaloneReport=new URL(page.url()).pathname.endsWith('/student/evaluation_print.php');
        if(role.id && (/login\.php/.test(page.url()) || (!standaloneReport && !(await page.locator(settings.authenticatedSelector).count())))) throw new Error('Authenticated session missing or expired');
        if(blocked.length!==blockStart) throw new Error('Page dependencies blocked; review before capturing partially rendered UI');
        const elements = await inspect(page,role,'default');
        if(!resume || !previousManifest.some(s=>s.role===role.name&&s.url===page.url()&&s.tab==='default'&&s.privacyVersion===2))await capture(page,role,'default','Default page, with full-page and readable sections where necessary.');
        await json(path.join(output,'capture_checkpoint.json'),{role:role.key,url,captured:manifest.length,pending:queue.length});
        for(const href of await allPageLinks(page))enqueue(href,url);
        for(const el of elements) {
          if(el.href)enqueue(el.href,url);
        }
        // Actions are explicitly reviewed against PHP/JS handlers, not guessed
        // from labels. A step can include tab -> nested tab -> modal interaction.
        for(const step of cfg.steps.filter(s=>(s.roles ?? []).includes(role.key) && new RegExp(s.urlPattern).test(url))) {
          await page.goto(url,{waitUntil:'load'});
          for(const action of step.actions) {
            const locator=page.locator(action.selector);
            if(action.kind==='click') await locator.click();
            else if(action.kind==='select') await locator.selectOption(action.value);
            else if(action.kind==='fill') await locator.fill(action.value);
            else if(action.kind==='scroll') await locator.scrollIntoViewIfNeeded();
            else if(action.kind==='validate') await locator.evaluate(el=>el.reportValidity());
            else throw new Error(`Unsupported action ${action.kind}`);
            await settle(page);
          }
          if(blocked.length!==blockStart) throw new Error('State dependencies blocked');
          const nested=await inspect(page,role,step.name);
          await capture(page,role,step.name,step.description);
          for(const el of nested) if(el.href)enqueue(el.href,url);
          for(const c of runtime) if(c.role===role.key && c.url===url && step.covers?.includes(c.id)) c.status='captured-reviewed-action';
        }
        if(doScenes){
          const pending=(await sceneActions(page)).map(action=>({actions:[action]}));
          const tried=new Set();let stateCount=0;
          while(pending.length){
            const scene=pending.shift(),action=scene.actions.at(-1);
            const key=scene.actions.map(a=>a.key).join(' > ');
            if(tried.has(key)||action.global&&globalScenes.has(action.key))continue;
            // A repeated row's identical dialog/form is one UI screen type. Keep
            // every linked record page, but avoid photographing the same dialog
            // for every student/account solely because its record ID differs.
            const shared=['form-modal','confirmation','modal','print','select-menu'].includes(action.kind);
            const sharedKey=routeKind(url)+':'+action.key;
            if(shared&&sharedScenes.has(sharedKey))continue;
            // Each control is documented once per page; nested tabs discovered
            // only after their parent is open retain their own selector/key.
            if(tried.has('control:'+action.key))continue;
            tried.add(key);tried.add('control:'+action.key);
            if(++stateCount>150){failures.push({role:role.key,url,reason:'Interactive state cap reached; remaining states need review'});break;}
            const sceneBlockStart=blocked.length;
            console.log(`  State: ${privateLabel(action.label)}`);
            try{
              await page.emulateMedia({media:'screen'});
              await page.goto(url,{waitUntil:'load'});await settle(page);
              for(const a of scene.actions){await applyScene(page,a);await settle(page);}
              if(blocked.length!==sceneBlockStart)throw new Error('Interactive dependency blocked; action requires review');
              const state=scene.actions.map(a=>privateLabel(a.label)).join(' / ');
              const sceneName=slug(state)+'_'+hash(key).slice(0,7);
              await inspect(page,role,sceneName);
              if(!resume||!previousManifest.some(s=>s.role===role.name&&s.url===page.url()&&s.tab===sceneName&&s.privacyVersion===2))await capture(page,role,sceneName,state);
              if(action.global)globalScenes.add(action.key);
              if(shared)sharedScenes.add(sharedKey);
              for(const href of await allPageLinks(page))enqueue(href,url);
              for(const next of await sceneActions(page))if(!tried.has('control:'+next.key)&&!scene.actions.some(a=>a.key===next.key))pending.push({actions:[...scene.actions,next]});
              runtime.push({role:role.key,url,state:sceneName,label:privateLabel(action.label),status:'interactive-state-captured'});
            }catch(e){failures.push({role:role.key,url,state:privateLabel(action.label),reason:e.message.split('\n')[0]});}
          }
        }
        runtime.push({role:role.key,url,status:'page-captured'});
        const combined=new Map(previousManifest.map(s=>[s.filename,s]));for(const s of manifest)combined.set(s.filename,s);
        await json(path.join(output,'screenshot_manifest.json'),[...combined.values()]);
      } catch(e) { failures.push({role:role.key,url,reason:e.message});console.log(`  Issue: ${e.message.split('\n')[0]}`);if(e.message.includes('PHP error'))quality.phpErrors.push({url,error:e.message}); }
      finally {await page.close();}
    }
  } finally { await context.close(); }
}
try {
  environment=await checkEnvironment(cfg,{authenticated:!loginOnly});
  if(!loginOnly) {
    const smoke=JSON.parse(await fs.readFile(path.join(output,'login_test_report.json'),'utf8'));
    if(smoke.status!=='LOGIN SMOKE TEST PASSED' || smoke.visualReview?.status!=='passed' || smoke.databaseSafety.instance!==environment.proof.instance) throw new Error('A successful visually reviewed login screenshot test is required first');
  }
  for(const file of inventory.files) {
    if(hash(await fs.readFile(path.join(root,file.file),'utf8'))!==file.sha256) throw new Error(`Source changed: ${file.file}. Regenerate inventory and review changed handlers.`);
  }
  for (const rule of cfg.reviewedRequests) {
    if (!rule.reason || !rule.urlPattern.startsWith('^') || !rule.urlPattern.endsWith('$')) throw new Error('Every request rule needs an anchored pattern and source review reason.');
    new RegExp(rule.urlPattern);
  }
  // Do not load/launch Playwright before the safety gate.
  process.env.PLAYWRIGHT_BROWSERS_PATH ||= path.join(here,'.browsers');
  const {chromium}=await import('playwright');
  browser=await chromium.launch({headless:true,...cfg.browser});
  for(const role of loginOnly ? [roles[0]] : roles.filter(r=>!selectedRole||r.key===selectedRole)) {
    try { await runRole(role); } catch(e) {failures.push({role:role.key,reason:e.message});}
  }
  status=loginOnly && manifest.length && !failures.length && !blocked.length && !quality.pageErrors.length && !quality.consoleErrors.length && !quality.httpErrors.length ? 'LOGIN SMOKE TEST PASSED' : 'INCOMPLETE — review coverage gaps';
} catch(e) { status='BLOCKED';reason=e.message;console.error(reason); }
finally {
  if(browser) await browser.close();
  if(targeted&&selectedRole){
    try{
      const old=JSON.parse(await fs.readFile(path.join(output,`coverage_${selectedRole}.json`),'utf8'));
      failures.unshift(...old.failures.filter(f=>!attemptedURLs.has(f.url)));
      blocked.unshift(...old.blocked.filter(f=>!attemptedURLs.has(f.url)));
      const observed=JSON.parse(await fs.readFile(path.join(output,`runtime_${selectedRole}.json`),'utf8'));
      runtime.unshift(...observed.filter(r=>!attemptedURLs.has(r.url)));
      const oldQuality=JSON.parse(await fs.readFile(path.join(output,`quality_${selectedRole}.json`),'utf8'));
      for(const key of Object.keys(quality))quality[key].unshift(...(oldQuality[key]||[]).filter(r=>!attemptedURLs.has(r.url)));
    }catch{}
  }
  const pendingSources=inventory.files.flatMap(f=>f.controls.map(c=>({...c,file:f.file}))).filter(c=>!dispositionResolved(cfg.sourceDispositions?.[c.id],manifest));
  const pendingRuntime=runtime.filter(c=>c.status!=='page-captured' && c.status!=='captured-reviewed-action' && !dispositionResolved(cfg.runtimeDispositions?.[c.key],manifest));
  if(!loginOnly && status!=='BLOCKED' && manifest.length && !failures.length && !blocked.length && !pendingSources.length && !pendingRuntime.length && roles.every(r=>manifest.some(s=>s.role===r.name))) status='COMPLETE — reviewed coverage';
  if(runtime.length) {
    await json(path.join(output,'runtime_inventory.json'),runtime);
    await fs.writeFile(path.join(output,'runtime_inventory.txt'),runtime.map(c=>`${c.role} | ${c.url} | ${c.state||''} | ${c.tag||''} | ${c.label||''} | ${c.status}`).join('\n'));
    const marker='\nLIVE BROWSER DISCOVERY\n';
    let navigationText=await fs.readFile(path.join(output,'navigation_inventory.txt'),'utf8');
    navigationText=navigationText.split(marker)[0]+marker+'Observed in the isolated documentation environment; roles not visited remain unverified.\n';
    for(const role of roles){const found=runtime.filter(c=>c.role===role.key);if(!found.length)continue;navigationText+=`\n${role.name}\n`;for(const url of [...new Set(found.map(c=>c.url))]){navigationText+=`    ${url}\n`;for(const entry of found.filter(c=>c.url===url))navigationText+=`        ${entry.state||'page'} / ${entry.tag||'route'} / ${entry.label||entry.status}${entry.visible===false?' [hidden in this state]':''}\n`;}}
    await fs.writeFile(path.join(output,'navigation_inventory.txt'),navigationText);
  }
  const coverage={status,reason,loginOnly,failures,blocked,pendingSourceCount:pendingSources.length,pendingSources,pendingRuntime};
  if(selectedRole){await json(path.join(output,`coverage_${selectedRole}.json`),coverage);await json(path.join(output,`runtime_${selectedRole}.json`),runtime);await json(path.join(output,`quality_${selectedRole}.json`),quality);}
  await fs.writeFile(path.join(output,'missing_coverage_report.txt'),`ERMIS COVERAGE STATUS: ${status}\n${reason}\n\n${loginOnly?'Login smoke test only. Authenticated role pages and other public pages have not been captured.\n':''}Source references pending review: ${pendingSources.length} (includes non-UI and legacy candidates; not a screen count).\nRuntime elements pending full state/action coverage: ${pendingRuntime.length}\nFailures: ${failures.length}\nBlocked requests: ${blocked.length}\n\n`+failures.map(f=>`${f.role}: ${f.url||''} ${f.reason}`).join('\n')+'\n'+pendingRuntime.map(c=>`${c.role} | ${c.url} | ${c.state||''} | ${c.label||c.status}`).join('\n'));
  if(loginOnly) await json(path.join(output,'login_test_report.json'),{status,reason,databaseSafety:environment?.proof,screenshots:manifest,...quality});
  let previous=[];
  try { previous=JSON.parse(await fs.readFile(path.join(output,'screenshot_manifest.json'),'utf8')); } catch {}
  if(!manifest.length && previous.length) await json(path.join(output,'last_failed_attempt.json'),coverage);
  else {
    const combined=new Map(previous.map(s=>[s.filename,s]));for(const s of manifest)combined.set(s.filename,s);
    await reports([...combined.values()].map((s,i)=>({...s,sequence:i+1})),coverage);
  }
  process.exitCode = status==='LOGIN SMOKE TEST PASSED' || status==='COMPLETE — reviewed coverage' ? 0 : 2;
}
