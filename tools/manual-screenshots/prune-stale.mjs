import fs from 'node:fs/promises';
import path from 'node:path';
import {output,json} from './common.mjs';
// Old capture versions may leave surplus slices when a page gets shorter.
// Remove only manifest-owned old images whose role and page have a newer capture.
const file=path.join(output,'screenshot_manifest.json');
const manifest=JSON.parse(await fs.readFile(file,'utf8'));
const obsolete=manifest.filter(s=>s.privacyVersion!==2&&manifest.some(n=>n.privacyVersion===2&&n.role===s.role&&n.url===s.url));
for(const s of obsolete){
 const target=path.resolve(output,s.filename);
 if(!target.startsWith(path.resolve(output)+path.sep)||!target.endsWith('.png'))throw new Error('Invalid output path');
 await fs.unlink(target);
}
await json(file,manifest.filter(s=>!obsolete.includes(s)));
await json(path.join(output,'stale_capture_cleanup.json'),{removed:obsolete.map(s=>s.filename),reason:'Superseded capture version; newer captures exist for the same role and page.'});
console.log(`Removed ${obsolete.length} superseded images.`);
