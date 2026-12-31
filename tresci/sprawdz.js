// Sprawdza podgląd: martwe odnośniki, błędy, wystawanie poza ekran. node sprawdz.js [katalog na zrzuty]
const {chromium}=require('playwright'),fs=require('fs'),path=require('path');
const D=path.resolve(__dirname,'../strona'),out=process.argv[2];
(async()=>{const f=fs.readdirSync(D).filter(x=>x.endsWith('.html'));const ids={};let bl=0;
const b=await chromium.launch();const c=await b.newContext();const p=await c.newPage();let er=[];p.on('pageerror',e=>er.push(e.message));p.on('requestfailed',r=>er.push(r.url()));
const lk=[];
for(const w of [340,390,820,1024,1100,1366,1920]){await p.setViewportSize({width:w,height:850});for(const x of f){er=[];await p.goto('file://'+D+'/'+x);const r=await p.evaluate(()=>({s:document.documentElement.scrollWidth,h1:document.querySelectorAll('h1').length,ids:[...document.querySelectorAll('[id]')].map(e=>e.id),a:[...document.querySelectorAll('a[href]')].map(a=>a.getAttribute('href')),nav:(()=>{const n=document.querySelector('.gora .w');return n.scrollWidth>n.clientWidth+1||n.offsetHeight>100})(),tok:document.body.innerHTML.includes('{{')}));
if(r.s>w||r.h1!==1||er.length||r.nav||r.tok){bl++;console.log(w,x,r.s,r.h1,er,r.nav?'nav':'',r.tok)}if(w===1366){ids[x]=r.ids;if(new Set(r.ids).size!==r.ids.length){bl++;console.log('powtórzone id',x,r.ids.filter((v,i)=>r.ids.indexOf(v)!==i))}r.a.forEach(h=>lk.push([x,h]))}}}
for(const [x,h] of lk){if(/^(https?:|tel:|mailto:)/.test(h))continue;const [q,i]=h.split('#');const t=q||x;if(!ids[t]||(i&&!ids[t].includes(i))){bl++;console.log('martwy',x,h)}}
console.log(f.length,'stron',lk.length,'odnośników, błędów:',bl);
if(out)for(const [x,w] of [['wozki-widlowe',1366],['wozek-paletowy-z-masztem',1366],['poradniki',1366],['miasto-sandomierz',1366],['kontakt',1366],['index',1366],['wozki-widlowe',390],['wozek-elektryczny',390],['index',390]]){await p.setViewportSize({width:w,height:850});await p.goto('file://'+D+'/'+x+'.html');await p.waitForTimeout(150);await p.screenshot({path:`${out}/${x}-${w}.png`,fullPage:true})}
await b.close()})()
