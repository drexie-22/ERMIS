import fs from 'node:fs/promises';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { createHash } from 'node:crypto';

export const here = path.dirname(fileURLToPath(import.meta.url));
export const root = path.resolve(here, '../..');
export const output = path.join(root, 'user_manual_screenshots');
export const roles = [
  { id: 0, key: 'public', folder: '01_public', name: 'Public' },
  { id: 1, key: 'registrar', folder: '02_registrar', name: 'Registrar' },
  { id: 2, key: 'enrollment_coordinator', folder: '03_enrollment_coordinator', name: 'Enrollment Coordinator' },
  { id: 3, key: 'evaluator', folder: '04_evaluator', name: 'Evaluator / Records Personnel' },
  { id: 4, key: 'faculty', folder: '05_faculty', name: 'Faculty' },
  { id: 5, key: 'student', folder: '06_student', name: 'Student' }
];
export const slug = x => String(x).toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_|_$/g, '').slice(0, 90) || 'page';
export const hash = x => createHash('sha256').update(x).digest('hex');
export const escapeHtml = x => String(x ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
export async function json(file, value) {
  await fs.mkdir(path.dirname(file), { recursive: true });
  await fs.writeFile(file, JSON.stringify(value, null, 2) + '\n');
}
export function localUrl(value, base) {
  const u = new URL(value, base), b = new URL(base);
  if (u.origin !== b.origin || !u.pathname.startsWith(b.pathname) || u.username || u.password) return null;
  u.hash = '';
  u.searchParams.sort();
  return u.href;
}
export function allowedRequest(url, method, cfg) {
  if (!localUrl(url, cfg.baseURL)) return false;
  const u = new URL(url), rel = u.pathname.slice(new URL(cfg.baseURL).pathname.length);
  // Only known static directories; .php disguised as an image must not pass.
  if (method === 'GET' && /^(?:assets|dist|plugins|build)\/[\w./ -]+\.(?:css|js|png|jpg|jpeg|gif|svg|ico|woff2?|ttf|map)$/i.test(rel) && !/\.php/i.test(rel)) return true;
  return (cfg.reviewedRequests ?? []).some(rule => rule.method === method && new RegExp(rule.urlPattern).test(url));
}
export function dispositionResolved(disposition, manifest) {
  if (!disposition || !disposition.reason) return false;
  if (disposition.status === 'excluded') return !!disposition.source;
  return disposition.status === 'captured' && Array.isArray(disposition.screenshots) && disposition.screenshots.length>0 && disposition.screenshots.every(f=>manifest.some(s=>s.filename===f));
}
export async function reports(manifest, coverage) {
  await json(path.join(output, 'screenshot_manifest.json'), manifest);
  await json(path.join(output, 'coverage.json'), coverage);
  const fields = {filename:'Filename', role:'Role', module:'Module', tab:'Tab/sub-tab', title:'Page Title', url:'URL', description:'Description', sequence:'Screenshot sequence number'};
  await fs.writeFile(path.join(output, 'screenshot_manifest.txt'), manifest.length ? manifest.map(s => Object.entries(fields).map(([k, title]) => `${title}: ${s[k] ?? ''}`).join('\n')).join('\n\n') : 'No screenshots captured in this run. See coverage.json for prerequisites and failures.\n');
  const grouped = Map.groupBy ? Map.groupBy(manifest, s=>s.role) : manifest.reduce((m,s)=>m.set(s.role,[...(m.get(s.role)||[]),s]),new Map());
  const sections = [...grouped].map(([role, shots]) => {
    const modules = [...new Set(shots.map(s=>s.module))];
    return `<section><h2>${escapeHtml(role)}</h2>${modules.map(module=>`<h3>${escapeHtml(module)}</h3>${shots.filter(s=>s.module===module).map(s=>`<article><h4>${escapeHtml(s.tab || s.title)}</h4><a href="${escapeHtml(s.filename)}"><img loading="lazy" src="${escapeHtml(s.filename)}" alt="${escapeHtml(s.title)}"></a><p>${escapeHtml(s.title)} — ${escapeHtml(s.role)} / ${escapeHtml(s.module)}</p><p>${escapeHtml(s.description)}</p><code>${escapeHtml(s.url)}</code></article>`).join('')}`).join('')}</section>`;
  }).join('');
  await fs.writeFile(path.join(output, 'index.html'), `<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>ERMIS User Manual Screenshots</title><style>body{font:16px system-ui;max-width:1200px;margin:40px auto;padding:0 24px;background:#f4f6f8;color:#182536}article{background:white;padding:20px;margin:20px 0;border:1px solid #cbd5df}img{max-width:100%;height:auto}code{overflow-wrap:anywhere}h2{border-bottom:2px solid #123b61;padding-bottom:12px}</style><h1>ERMIS User Manual Screenshots</h1><p>Coverage: ${escapeHtml(coverage.status)}. ${manifest.length} screenshots.</p><p>${escapeHtml(coverage.reason || '')}</p>${sections || '<p>Capture has not started. See navigation_inventory.txt and SETUP.md.</p>'}</html>`);
}
