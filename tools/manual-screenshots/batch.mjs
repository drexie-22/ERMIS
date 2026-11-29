import {spawn} from 'node:child_process';
import {here} from './common.mjs';
const roles=process.argv.slice(2);
for(const role of roles){
 console.log(`Starting ${role}`);
 if(role!=='public'){
   const authenticated=await new Promise((resolve,reject)=>{const child=spawn(process.execPath,['auth.mjs',role],{cwd:here,stdio:'inherit'});child.on('error',reject);child.on('exit',code=>resolve(code===0));});
   if(!authenticated){console.log(`${role}: authentication failed, stopping batch.`);process.exitCode=2;break;}
 }
 await new Promise((resolve,reject)=>{const child=spawn(process.execPath,['capture.mjs','--role',role,'--scenes','--resume'],{cwd:here,stdio:'inherit'});child.on('error',reject);child.on('exit',code=>{console.log(`${role} pass finished (${code}); coverage remains subject to review.`);resolve();});});
}
