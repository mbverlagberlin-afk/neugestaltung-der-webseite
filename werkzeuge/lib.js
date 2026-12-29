const {chromium}=require('playwright');
exports.pages={home:'/',shop:'/shop/',plus:'/holdir-plus/',tarif:'/telekom-shop/',stream:'/stream/',medien:'/medien/',musik:'/musik/',buecher:'/buecher/',film:'/film/',apps:'/app-store/',software:'/software/',zaehler:'/zaehlerheld/',news:'/news/',magazin:'/testmagazin/',ratgeber:'/testmagazin/zaehlerheld-ratgeber/',immo:'/immobilien/',objekte:'/immobilien/objekte/',tarife:'/immobilien/tarife/',markt:'/markt/',partner:'/partner/',tester:'/app-store/tester/',services:'/services/',verlag:'/verlag/',werben:'/werben/',kontakt:'/kontakt/',ueber:'/ueber-uns/',blog:'/blog/',cart:'/warenkorb/',konto:'/mein-konto/',impressum:'/impressum/',guard:'/software/onepc-guard/',downloads:'/downloads/'};
exports.open=async()=>{const b=await chromium.launch({proxy:process.env.HTTPS_PROXY?{server:process.env.HTTPS_PROXY}:undefined});
const c=async(w,h)=>{const x=await b.newContext({viewport:{width:w,height:h}});
await x.route(u=>u.hostname!=='oneberlinmedia.de',async r=>{const u=new URL(r.request().url());
 if(/^i\d\.wp\.com$/.test(u.hostname)&&u.pathname.startsWith('/oneberlinmedia.de/')){try{const q=await x.request.get('https:/'+u.pathname);return r.fulfill({response:q})}catch(e){}}
 return r.abort()});return x};return {b,c}};
