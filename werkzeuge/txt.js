const L=require('./lib'),fs=require('fs');(async()=>{const {b,c}=await L.open();const x=await c(1200,900);
for(const n of process.argv.slice(2)){const p=await x.newPage();try{const g=await p.goto('https://oneberlinmedia.de'+(L.pages[n]||n),{waitUntil:'domcontentloaded',timeout:20000});await p.waitForTimeout(700);
console.log('\n#####',n,g.status(),(await p.evaluate(()=>(document.querySelector('main')||document.body).innerText)).replace(/\n\s*\n+/g,'\n').slice(0,4200))}catch(e){console.log(n,e.message.slice(0,90))}await p.close();await new Promise(r=>setTimeout(r,1200))}await b.close()})()
