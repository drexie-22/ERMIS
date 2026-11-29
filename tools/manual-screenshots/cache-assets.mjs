import fs from 'node:fs/promises';
import path from 'node:path';
import {here,hash,json} from './common.mjs';
export const externalAssets=[
 'https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js',
 'https://cdnjs.cloudflare.com/ajax/libs/jszip/3.7.1/jszip.min.js',
 'https://cdnjs.cloudflare.com/ajax/libs/docxtemplater/3.19.1/docxtemplater.min.js',
 'https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js',
 'https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap'
];
const dir=path.join(here,'.runtime/vendor-assets');await fs.mkdir(dir,{recursive:true});
const audit=[];
const queue=[...externalAssets],seen=new Set();
while(queue.length){const url=queue.shift();if(seen.has(url))continue;seen.add(url);const response=await fetch(url);if(!response.ok)throw new Error('Static dependency download failed');const bytes=Buffer.from(await response.arrayBuffer());const filename=hash(url)+'.asset',mime=response.headers.get('content-type');await fs.writeFile(path.join(dir,filename),bytes);audit.push({url,filename,mime,sha256:hash(bytes)});if(mime?.includes('text/css'))for(const match of bytes.toString().matchAll(/url\(['"]?(https:\/\/fonts\.gstatic\.com\/[^)'"\s]+)['"]?\)/g))queue.push(match[1]);}
await json(path.join(dir,'manifest.json'),audit);console.log(`${audit.length} public script/font assets cached locally; no application credentials transmitted.`);
