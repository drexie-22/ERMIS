import fs from 'node:fs/promises';
import path from 'node:path';
import { execFileSync } from 'node:child_process';
import { root, here, output, roles, hash, json, reports } from './common.mjs';

const ignore = new Set(['.git','.agents','.codex','.kilo','.vscode','vendor','node_modules','plugins','libs','assets','dist','build','tests','uploads','database','tmp','tools','user_manual_screenshots']);
async function walk(dir) {
  const found = [];
  for (const e of await fs.readdir(dir, {withFileTypes:true})) {
    if (ignore.has(e.name)) continue;
    const p = path.join(dir,e.name);
    if(e.isDirectory()) found.push(...await walk(p));
    else if (/\.(php|js|html)$/i.test(e.name)) found.push(p);
  }
  return found.sort();
}
const files = [];
const firstPartyJs = ['dist/js/script.js','dist/js/enrollment-address.js','dist/js/enrollment-form.js','dist/js/register-report.js','dist/js/pre_loader.js','build/js/auto-refresh.js','build/js/dashboard-updates.js'];
for (const file of [...await walk(root), ...firstPartyJs.map(f=>path.join(root,f))]) {
  const source = await fs.readFile(file,'utf8');
  // Preserve offsets for source references. Candidates are not access claims.
  const text = source.replace(/<!--[\s\S]*?-->/g, x => x.replace(/[^\n]/g,' '));
  const relative = path.relative(root,file).replaceAll('\\','/');
  const controls = [];
  const patterns = {
    link: /\bhref\s*=\s*(["'])([\s\S]*?)\1/g,
    form: /<form\b[^>]*>/gi,
    button: /<button\b[^>]*>[\s\S]*?<\/button>/gi,
    tab: /\b(?:data-(?:bs-)?toggle\s*=\s*["'](?:tab|pill)|role\s*=\s*["']tab["'])[^>]*>/gi,
    modal: /\b(?:uni_modal|_conf)\s*\([^\n]*|<div\b[^>]*class\s*=\s*["'][^"']*\bmodal\b[^>]*>/g,
    dropdown: /\bdata-(?:bs-)?toggle\s*=\s*["']dropdown["'][^>]*>/gi,
    table: /<table\b[^>]*>/gi,
    action: /\b(?:url\s*:|fetch\s*\(|\$\.(?:get|post)\s*\()[^\n]*/g,
    roleGuard: /[^\n]*(?:userdata\(['"](?:type|login_type)['"]\)|Access [Dd]enied)[^\n]*/g,
    writeRisk: /[^\n]*\b(?:INSERT\s+INTO|UPDATE\s+[`a-z_]|DELETE\s+FROM|ALTER\s+TABLE|CREATE\s+TABLE|file_put_contents|unlink\s*\(|mail\s*\()[^\n]*/gi
  };
  const lineStarts = [0];
  for (let i=0;i<text.length;i++) if(text[i]==='\n') lineStarts.push(i+1);
  function lineAt(offset) { let lo=0,hi=lineStarts.length; while(lo+1<hi){const mid=(lo+hi)>>1;if(lineStarts[mid]<=offset)lo=mid;else hi=mid;} return lo+1; }
  for (const [kind, pattern] of Object.entries(patterns)) {
    for (const match of text.matchAll(pattern)) {
      const line = lineAt(match.index);
      // Never include literal password values or credential-related lines.
      const raw = kind==='link' ? match[2] : match[0];
      const evidence = /password|DB_PASSWORD|api_key|secret/i.test(raw) ? '[credential-related source; inspect locally]' : raw.replace(/\s+/g,' ').slice(0,500);
      controls.push({id:hash(`${relative}:${line}:${kind}:${match.index}`).slice(0,16),kind,line,evidence,status:'pending-runtime-verification'});
    }
  }
  if (controls.length || /^(admin|student|user|ajax)\/.*\.php$/.test(relative)) files.push({file:relative,sha256:hash(source),controls});
}
const php = process.env.ERMIS_PHP || 'C:/xampp/php/php.exe';
const menu = JSON.parse(execFileSync(php,[path.join(here,'navigation.php')],{encoding:'utf8',maxBuffer:5e6}));
const studentSource = await fs.readFile(path.join(root,'student/index.php'),'utf8');
const studentPages = [...studentSource.matchAll(/['"]([a-z_]+)['"]\s*=>\s*['"]([a-z_]+\.php)['"]/g)].map(m=>({label:m[1],parents:[],url:`http://localhost/rmis/student/?page=${m[1]}`}));
const navigation = roles.map(role => ({...role, status:'source-discovered; awaiting authenticated verification',items:role.id===0 ? [
  {label:'Main login (Personnel and Student tabs)',parents:[],url:'http://localhost/rmis/admin/login.php'},
  {label:'Enrollment / New Student',parents:[],url:'http://localhost/rmis/student/apply_enrollment.php'},
  {label:'Legacy student login entry (verify redirect)',parents:[],url:'http://localhost/rmis/student/login.php'}
] : role.id===5 ? studentPages : [...menu[role.id],
  {label:'Notifications',parents:['Top navigation'],url:'http://localhost/rmis/admin/?page=notifications'},
  {label:'My Account',parents:['Top navigation'],url:'http://localhost/rmis/admin/?page=user'},
  {label:'Logout (do not execute)',parents:['Top navigation'],url:'http://localhost/rmis/classes/Login.php?f=logout'}
]}));
const inventory = {generatedAt:new Date().toISOString(),status:'source inventory only; no runtime access verified',navigation,files};
await json(path.join(output,'navigation_inventory.json'),inventory);
let report = 'ERMIS NAVIGATION INVENTORY — SOURCE DISCOVERY\n\nNot a claim of complete live coverage. Dynamic course/year values require runtime discovery.\nSource candidates can include legacy, unreachable, or restricted pages.\nNo ERMIS HTTP requests or database writes were made to generate this inventory.\n\n';
for (const role of navigation) {
  report += `${role.name}\n`;
  for (const item of role.items) report += `    ${[...item.parents,item.label].join(' > ')}\n        ${item.url}\n`;
  report += '\n';
}
report += 'ROUTING RESTRICTIONS (admin/index.php and student/index.php)\nEnrollment Coordinator: faculty and subjects routes denied.\nEvaluator: section, classroom, faculty denied; student details and legacy evaluation redirect to eval_student_new.\nFaculty: grade/manage_grade and faculty/manage_students require assignment ownership.\nclassroom and section/enter_students route to Students.\nStudent: explicit seven-page router, authenticated student session required.\nMenu presence does not prove effective route access.\n\nSOURCE CANDIDATES: ALL APPLICATION FILES / UI ELEMENTS\n';
for (const file of files) {
  report += `\n${file.file}\n`;
  for (const c of file.controls) report += `    [${c.id}] ${c.kind} at line ${c.line}: ${c.evidence}\n`;
}
await fs.mkdir(output,{recursive:true});
await fs.writeFile(path.join(output,'navigation_inventory.txt'),report);
for(const role of roles) await fs.mkdir(path.join(output,role.folder),{recursive:true});
try { await fs.access(path.join(output,'screenshot_manifest.json')); }
catch { await reports([], {status:'BLOCKED — setup phase',reason:'Awaiting temporary demo accounts and database-level read-only protection. Normal page loads currently write to MySQL.',pendingSourceCandidates:files.reduce((n,f)=>n+f.controls.length,0)}); }
console.log(`Inventoried ${files.length} source files, ${navigation.reduce((n,r)=>n+r.items.length,0)} role navigation entries, ${files.reduce((n,f)=>n+f.controls.length,0)} source candidates.`);
