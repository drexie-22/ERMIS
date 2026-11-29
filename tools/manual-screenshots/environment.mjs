import fs from 'node:fs/promises';
import path from 'node:path';
import { execFileSync } from 'node:child_process';
import { here, root, output } from './common.mjs';

export function validateProof(proof, cfg, environment) {
  const url=new URL(cfg.baseURL);
  if(url.protocol!=='http:' || !['localhost','127.0.0.1','[::1]'].includes(url.hostname) || url.username || url.password) throw new Error('Documentation URL must be localhost');
  if(cfg.baseURL!==environment.baseURL || cfg.expectedDatabase!=='sis_db_manual' || environment.database!=='sis_db_manual') throw new Error('Documentation target mismatch');
  if(!proof?.ok || proof.documentationMode!==true || proof.database!=='sis_db_manual' || !proof.productionAccessDenied || !proof.targetOnlyPrivileges || proof.instance!==environment.instance || proof.baseURL!==cfg.baseURL) throw new Error('Documentation database safety check failed');
  return true;
}
export async function checkEnvironment(cfg,{authenticated=false}={}) {
  const environment=JSON.parse(await fs.readFile(path.join(here,'.runtime/environment.json'),'utf8'));
  // Check URL before transmitting the secret verification header anywhere.
  const url=new URL(cfg.baseURL);
  if(url.protocol!=='http:' || !['localhost','127.0.0.1','[::1]'].includes(url.hostname) || url.username || url.password || cfg.baseURL!==environment.baseURL || environment.database!=='sis_db_manual' || cfg.expectedDatabase!=='sis_db_manual') throw new Error('Unsafe documentation URL or database configuration');
  const credentials=path.join(here,'credentials.local.json');
  await fs.access(credentials);
  execFileSync('git',['check-ignore','--quiet',credentials],{cwd:root,stdio:'ignore'});
  if(!(await fs.stat(output)).isDirectory()) throw new Error('Screenshot output directory missing');
  const headers={'X-ERMIS-Manual-Key':environment.token};
  const response=await fetch(new URL('__manual_health',cfg.baseURL),{headers,redirect:'error',signal:AbortSignal.timeout(10000)});
  if(!response.ok) throw new Error('Documentation verification endpoint rejected request');
  const proof=await response.json();
  validateProof(proof,cfg,environment);
  if(authenticated) {
    if(!cfg.demoDataConfirmed) throw new Error('Demo data/privacy review must precede authenticated capture');
    const privacy=JSON.parse(await fs.readFile(path.join(here,'.runtime/anonymized.json'),'utf8'));
    if(privacy.database!=='sis_db_manual' || privacy.productionModified!==false) throw new Error('Privacy preparation is unverified');
    const accounts=JSON.parse(await fs.readFile(credentials,'utf8'));
    for(const key of ['registrar','enrollment_coordinator','evaluator','faculty','student']) if(!accounts[key]?.username || !accounts[key]?.password) throw new Error(`Temporary credentials missing for ${key}`);
  }
  return {headers,proof};
}
