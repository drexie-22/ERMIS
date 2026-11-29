import fs from 'node:fs/promises';
import path from 'node:path';
import zlib from 'node:zlib';
import {root} from './common.mjs';
const dest=path.join(root,'user_manual_package');
const records=JSON.parse((await fs.readFile(path.join(dest,'resize_verification.json'),'utf8')).replace(/^\uFEFF/,''));
const table=Array.from({length:256},(_,n)=>{for(let k=0;k<8;k++)n=n&1?0xedb88320^(n>>>1):n>>>1;return n>>>0;});
function crc(b){let c=0xffffffff;for(const v of b)c=table[(c^v)&255]^(c>>>8);return (c^0xffffffff)>>>0;}
function chunk(type,data){const b=Buffer.alloc(data.length+12);b.writeUInt32BE(data.length);b.write(type,4);data.copy(b,8);b.writeUInt32BE(crc(b.subarray(4,-4)),b.length-4);return b;}
let saved=0,count=0;
for(const r of records){
 const file=path.join(dest,r.path),b=await fs.readFile(file),parts=[],ids=[];
 for(let o=8;o<b.length;){const n=b.readUInt32BE(o),type=b.toString('ascii',o+4,o+8);parts.push({type,bytes:b.subarray(o,o+n+12)});if(type==='IDAT')ids.push(b.subarray(o+8,o+8+n));o+=n+12;}
 const raw=zlib.inflateSync(Buffer.concat(ids)),stride=raw.length/r.height;
 // GDI+ emits unfiltered RGBA scanlines. Applying Up filtering is lossless and
 // efficiently compresses repeated UI backgrounds without reducing the palette.
 if(b[24]!==8||b[25]!==6||stride!==r.width*4+1)throw new Error('Unexpected PNG encoding');
 const filtered=Buffer.alloc(raw.length);
 for(let y=0;y<r.height;y++){
   const start=y*stride;if(raw[start]!==0)throw new Error('Unexpected source filter');filtered[start]=2;
   for(let x=1;x<stride;x++)filtered[start+x]=(raw[start+x]-(y?raw[start-stride+x]:0))&255;
 }
 // Verify reconstructed pixels against the pre-optimization image.
 const check=Buffer.alloc(raw.length);
 for(let y=0;y<r.height;y++)for(let x=1;x<stride;x++){const i=y*stride+x;check[i]=(filtered[i]+(y?check[i-stride]:0))&255;}
 if(!check.equals(raw))throw new Error('Pixel preservation verification failed');
 const packed=zlib.deflateSync(filtered,{level:9});let emitted=false;
 const result=Buffer.concat([b.subarray(0,8),...parts.flatMap(p=>p.type==='IDAT'?(emitted?[]:(emitted=true,[chunk('IDAT',packed)])):[p.bytes])]);
 if(result.length<b.length){await fs.writeFile(file,result);saved+=b.length-result.length;r.bytes=result.length;}else r.bytes=b.length;
 count++;if(count%100===0)console.log(`Optimized ${count} PNGs; saved ${(saved/1e6).toFixed(1)} MB.`);
}
await fs.writeFile(path.join(dest,'resize_verification.json'),JSON.stringify(records,null,2)+'\n');
await fs.writeFile(path.join(dest,'lossless_optimization.json'),JSON.stringify({images:count,bytesSaved:saved,pixelReconstruction:'All images verified byte-for-byte against resized RGBA pixels; no palette or quality reduction.'},null,2));
console.log(`Lossless optimization complete: saved ${(saved/1e6).toFixed(1)} MB.`);
