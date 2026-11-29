import fs from 'node:fs/promises';
import path from 'node:path';
import { execFileSync } from 'node:child_process';
import { here, roles, hash, json } from './common.mjs';
import { checkEnvironment } from './environment.mjs';

// This helper is deliberately separate from capture: never photograph credentials.
let request;
try {
  const cfg=JSON.parse(await fs.readFile(path.join(here,'config.local.json'),'utf8'));
  const environment=await checkEnvironment(cfg,{authenticated:true});
  if(!cfg.authenticationReviewed) throw new Error();
  const smoke=JSON.parse(await fs.readFile(path.join(here,'../../user_manual_screenshots/login_test_report.json'),'utf8'));
  if(smoke.status!=='LOGIN SMOKE TEST PASSED' || smoke.visualReview?.status!=='passed' || smoke.databaseSafety.instance!==environment.proof.instance) throw new Error('Login test required');
  const credentials=JSON.parse(await fs.readFile(path.join(here,'credentials.local.json'),'utf8'));
  const {request:api}=await import('playwright');
  const selected=process.argv[2];
  if(selected && !roles.some(r=>r.id && r.key===selected)) throw new Error();
  await fs.mkdir(path.join(here,'.auth'),{recursive:true});
  for(const role of roles.filter(r=>r.id && (!selected || r.key===selected))) {
    const account=credentials[role.key];
    if(!account?.username || !account?.password) throw new Error();
    request=await api.newContext({baseURL:cfg.baseURL,extraHTTPHeaders:environment.headers});
    const endpoint=`classes/Login.php?f=${role.id===5?'student_login':'login'}`;
    // Exact inspected authentication endpoint only, no redirects or retries.
    const response=await request.post(endpoint,{form:account,maxRedirects:0,timeout:30000});
    const result=await response.json();
    if(!response.ok() || result.status!=='success' || (role.id!==5 && Number(result.user_type)!==role.id)) throw new Error();
    const target=path.resolve(here,cfg.roles[role.key].storageState);
    if(!target.startsWith(path.join(here,'.auth')+path.sep)) throw new Error();
    await request.storageState({path:target});
    await json(target+'.meta.json',{role:role.key,type:role.id,baseURL:cfg.baseURL,sha256:hash(await fs.readFile(target)),createdAt:new Date().toISOString()});
    await request.dispose(); request=null;
    console.log(`${role.name}: authenticated session saved (no screenshot).`);
  }
} catch {
  // Never echo Playwright request errors, server responses, or credential values.
  console.error('Authentication not completed. Check isolated-environment proof, successful login screenshot test, privacy review, account role/status, and local credentials.');
  process.exitCode=2;
} finally { if(request) await request.dispose(); }
