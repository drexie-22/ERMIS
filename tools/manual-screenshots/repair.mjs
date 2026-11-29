import fs from 'node:fs/promises';
import {spawn} from 'node:child_process';
import {here} from './common.mjs';
async function run(args){return await new Promise((resolve,reject)=>{const child=spawn(process.execPath,args,{cwd:here,stdio:'inherit'});child.on('error',reject);child.on('exit',resolve);});}
await fs.writeFile(new URL('./repair-enrollment_coordinator.json',import.meta.url),JSON.stringify(['http://localhost:8765/rmis/admin/?page=progression','http://localhost:8765/rmis/admin/?courseId=14&page=students%2Fstudentperyear&yearId=2025-2026','http://localhost:8765/rmis/admin/?courseId=14&levelName=2025+-+2026&page=report%2Fstudent_profile&reportId=3']));
for(const role of ['registrar','faculty','enrollment_coordinator']){
 if(await run(['auth.mjs',role])!==0)throw new Error('Authentication failed: '+role);
 await run(['capture.mjs','--role',role,'--scenes','--resume','--targeted','--seeds',`repair-${role}.json`]);
}
