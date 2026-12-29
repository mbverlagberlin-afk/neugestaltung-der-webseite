const L=require('./lib'),fs=require('fs');const css=fs.readFileSync('final2.css','utf8'),old=JSON.parse(fs.readFileSync('styles_old.json','utf8')),neu=fs.readFileSync('old_recolored.css','utf8');
(async()=>{const mob=process.argv[2]=='m';const names=process.argv.slice(3);const {b,c}=await L.open();const x=await c(mob?390:1200,900);
const q=names.length?names:Object.keys(L.pages);const work=async()=>{while(q.length){const n=q.shift();const p=await x.newPage();try{
const g0=await p.goto('https://oneberlinmedia.de'+L.pages[n],{waitUntil:'domcontentloaded',timeout:25000});
if(g0.status()!=200)throw Error('HTTP '+g0.status());const r=[await p.evaluate(()=>document.documentElement.innerHTML.includes('html body{background-color:#FAF4EA'))];
await p.evaluate(async()=>{for(let y=0;y<Math.min(document.body.scrollHeight,9000);y+=700){scrollTo(0,y);await new Promise(r=>setTimeout(r,90))}scrollTo(0,0)});await p.waitForTimeout(1500);
const probs=await p.evaluate(()=>{const P=s=>{const m=s.match(/[\d.]+/g).map(Number);return m.length<4?[...m,1]:m};const lum=c=>{const f=c.slice(0,3).map(v=>{v/=255;return v<=.03928?v/12.92:((v+.055)/1.055)**2.4});return .2126*f[0]+.7152*f[1]+.0722*f[2]};const o={},red={};
for(const e of document.querySelectorAll('body *')){const a=e.getBoundingClientRect();if(!a.width||!a.height)continue;const s=getComputedStyle(e);if(s.visibility=='hidden'||s.opacity==0)continue;const nm=e.tagName.toLowerCase()+'.'+(e.getAttribute('class')||'').slice(0,40);
const bc=P(s.backgroundColor);if(bc[3]==1&&((bc[0]>195&&bc[1]<60)||(bc[0]>240&&bc[2]<70)||(Math.max(...bc.slice(0,3))<40)||(bc[2]>bc[0]+50&&bc[0]<60)))red[nm+' '+s.backgroundColor]=Math.round(a.width)+'x'+Math.round(a.height);
if(![...e.childNodes].some(t=>t.nodeType==3&&t.data.trim()))continue;let q=e,bg=[250,244,234,1];while(q){const z=getComputedStyle(q);if(z.backgroundImage!='none'){bg=null;const g=z.backgroundImage.match(/rgb\([^)]*\)/);if(g)bg=P(g[0]);break}const k=P(z.backgroundColor);if(k[3]>.9){bg=k;break}q=q.parentElement}if(!bg)continue;const f=P(s.color);const l1=lum(f),l2=lum(bg);const r=(Math.max(l1,l2)+.05)/(Math.min(l1,l2)+.05);if(r<4.2)o[nm+' '+s.color.slice(3)+' on '+bg.slice(0,3)+' ='+r.toFixed(1)]=1}
return[Object.keys(o).slice(0,12),Object.entries(red).slice(0,8).map(e=>e.join(' '))]});
await p.screenshot({path:`live-${mob?'m':'d'}-${n}.png`,fullPage:true,clip:undefined});
console.log('##',n,r.join(','),'\n  contrast:',probs[0].join(' ; '),'\n  old:',probs[1].join(' ; '))}catch(e){console.log(n,e.message.slice(0,120))}await p.close()}};
await Promise.all([...Array(3)].map(work));await b.close()})()
