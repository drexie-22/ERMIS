// Apply the logging privacy adjustment to an existing documentation snapshot.
import fs from 'node:fs/promises';
import path from 'node:path';
import {here,output,hash,json} from './common.mjs';
const file='classes/Login.php';
const target=path.join(here,'.runtime/app',file);
const before=await fs.readFile(target,'utf8');
const after=before.replace("error_log('Login failed for username: '.substr((string)$username, 0, 64));","error_log('Documentation login failed; account identifier omitted.');").replace("error_log('Student login failed for username: '.substr((string)$username, 0, 64));","error_log('Documentation student login failed; account identifier omitted.');");
if(before!==after){
  await fs.writeFile(target,after);
  const audit=JSON.parse(await fs.readFile(path.join(output,'environment_audit.json'),'utf8'));
  audit.changes.push({file,before:hash(before),after:hash(after),purpose:'Omit account identifiers from failed-authentication logs in documentation copy only'});
  await json(path.join(output,'environment_audit.json'),audit);
}
