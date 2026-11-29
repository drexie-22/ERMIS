import fs from 'node:fs/promises';
import path from 'node:path';
import { here, root, output, json, hash } from './common.mjs';

const runtime=path.join(here,'.runtime'), app=path.join(runtime,'app');
const env=JSON.parse(await fs.readFile(path.join(runtime,'environment.json'),'utf8'));
if(env.database!=='sis_db_manual') throw new Error('Unexpected database');
try {await fs.access(app);throw new Error('Application snapshot exists; refusing to overwrite it');} catch(e){if(e.code!=='ENOENT')throw e;}
await fs.mkdir(app,{recursive:true});
const directories=['admin','student','user','ajax','classes','inc','assets','dist','build','plugins','libs','vendor','uploads'];
for(const dir of directories) await fs.cp(path.join(root,dir),path.join(app,dir),{recursive:true,filter:src=>!src.endsWith('emergency_add_subject.php')});
for(const file of ['config.php','initialize.php','init.php','index.php','home.php','404.html']) await fs.copyFile(path.join(root,file),path.join(app,file));
const changes=[];
async function replace(file, pairs){
  const target=path.join(app,file);let source=await fs.readFile(target,'utf8'), original=source;
  for(const [from,to] of pairs){if(!source.includes(from))throw new Error(`Expected connection missing: ${file}`);source=source.replace(from,to);}
  await fs.writeFile(target,source);changes.push({file,before:hash(original),after:hash(source),purpose:'Route hard-coded connection through documentation-only constants'});
}
await replace('admin/report/db.php',[["$host = 'localhost';","$host = DB_SERVER;"],["$db   = 'sis_db';","$db   = DB_NAME;"],["$user = 'root';","$user = DB_USERNAME;"],["$pass = '';","$pass = DB_PASSWORD;"]]);
await replace('admin/report/report_export.php',[["new mysqli('127.0.0.1', 'root', '', 'sis_db')",'new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME)']]);
await replace('admin/report/excel_profile.php', [['new mysqli("localhost", "root", "", "sis_db")','new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME)']]);
// Every app initialization path enters the same documentation bootstrap.
await replace('initialize.php', [['<?php', "<?php\nrequire_once dirname(__DIR__,2).'/bootstrap.php';"]]);
await replace('classes/Login.php', [
 ["error_log('Login failed for username: '.substr((string)$username, 0, 64));", "error_log('Documentation login failed; account identifier omitted.');"],
 ["error_log('Student login failed for username: '.substr((string)$username, 0, 64));", "error_log('Documentation student login failed; account identifier omitted.');"]
]);
await fs.mkdir(path.join(runtime,'sessions'),{recursive:true});
await json(path.join(output,'environment_audit.json'),{baseURL:env.baseURL,database:env.database,instance:env.instance,applicationSnapshot:'.runtime/app',productionConfigurationChanged:false,changes,omitted:['admin/emergency_add_subject.php','root diagnostics and backup scripts'],createdAt:new Date().toISOString()});
const cfg=JSON.parse(await fs.readFile(path.join(here,'config.example.json'),'utf8'));
cfg.baseURL=env.baseURL;
cfg.expectedDatabase='sis_db_manual';
cfg.authenticationReviewed=true;
cfg.demoDataConfirmed=false;
cfg.reviewedRequests=[
 {method:'GET',urlPattern:'^http://localhost:8765/rmis/admin/login\\.php$',reason:'Public login; config maintenance limited to isolated database'},
 {method:'GET',urlPattern:'^http://localhost:8765/rmis/uploads/(?:bg_final\\.png|[^/?]+\\.(?:png|jpg|jpeg|ico))(?:\\?[^#]*)?$',reason:'Local image files only; login branding dependencies'}
];
cfg.steps=[{name:'student_login_tab',roles:['public'],urlPattern:'^http://localhost:8765/rmis/admin/login\\.php$',description:'Student sign-in tab with enrollment link.',actions:[{kind:'click',selector:'.login-tab[data-tab=student]'}]}];
await json(path.join(here,'config.local.json'),cfg);
console.log('Isolated application snapshot and login-only configuration created.');
