import os
I='#231F1C'; R='#C8321F'; P='#FFFDF8'
def b(x,y,w,h,c=None): return f'<rect x="{x}" y="{y}" width="{w}" height="{h}"'+(f' fill="{c}"' if c else '')+'/>'
# i = Grundfarbe, a = die eine Säule
F={
'firma':lambda i,a:f'<g fill="{i}">{b(0,28,40,13)}{b(60,28,40,13)}{b(0,49,13,51)}{b(22,49,13,51)}{b(65,49,13,51)}{b(87,49,13,51)}</g>{b(43.5,0,13,100,a)}',
'shop':lambda i,a:f'<path d="M4 26H96L88 100H12z" fill="{i}"/><path d="M30 42a20 20 0 0 0 40 0" fill="none" stroke="{P if i==I else I}" stroke-width="9"/><path d="M30 26a20 20 0 0 1 40 0" fill="none" stroke="{a}" stroke-width="11"/>',
'medien':lambda i,a:f'<g fill="{i}">{b(0,6,15,94)}{b(21,24,15,76)}{b(42,0,15,100)}</g><rect x="0" y="0" width="15" height="88" fill="{a}" transform="translate(63 15) rotate(-14)"/>',
'apps':lambda i,a:f'<g fill="{i}">{b(4,4,41,41)}{b(4,55,41,41)}{b(55,55,41,41)}</g><circle cx="75.500" cy="24.500" r="20.500" fill="{a}"/>',
'software':lambda i,a:f'<path d="M0 8H100V92H0zM12 32V80H88V32z" fill-rule="evenodd" fill="{i}"/><path d="M24 42l14 14-14 14" fill="none" stroke="{i}" stroke-width="10"/>{b(52,62,26,10,a)}',
'immobilien':lambda i,a:f'<path d="M50 0L100 41V57L50 16 0 57V41z" fill="{i}"/><g fill="{i}">{b(10,60,13,40)}{b(77,60,13,40)}{b(10,87,28,13)}{b(62,87,28,13)}</g>{b(43.5,42,13,58,a)}',
'kleinanzeigen':lambda i,a:f'<g fill="{i}">{b(0,0,100,46)}{b(0,52,16,34)}{b(21,52,16,34)}{b(42,52,16,34)}{b(84,52,16,34)}</g><rect x="63" y="62" width="16" height="38" fill="{a}"/><g fill="{P if i==I else "none"}">{b(14,13,44,7)}{b(14,27,72,7)}</g>',
'tarife':lambda i,a:f'<g fill="{i}">{b(0,72,16,28)}{b(28,48,16,52)}{b(56,24,16,76)}</g>{b(84,0,16,100,a)}',
'partner':lambda i,a:f'<path d="M35 15V85A35 35 0 0 1 35 15zM65 15V85A35 35 0 0 0 65 15z" fill="{i}"/>{b(43.5,0,13,100,a)}',
}
eye='<path d="M0 50C16 24 32 13 50 13S84 24 100 50C84 76 68 87 50 87S16 76 0 50z" fill="#fff"/>'
sh='<path d="M50 2L91 15V48C91 73 75 90 50 99 25 90 9 73 9 48V15z" fill="#fff"/>'
PR={
'klangblick':('Klangblick','#5A2BB0',eye+''.join(b(x,50-h/2,7,h,'#5A2BB0') for x,h in [(25,18),(36,38),(46.5,54),(57,38),(68,18)])),
'bonblick':('Bonblick','#1D49C2',eye+'<path d="M36 24H64V74l-4.670-5-4.670 5L50 69l-4.670 5-4.670-5L36 74z" fill="#1D49C2"/>'+b(42,34,16,5,'#FFD23F')+b(42,44,16,5,'#fff')+b(42,54,10,5,'#fff')),
'schuldenblick':('Schuldenblick','#0F5B52',eye+'<path d="M65 36A19 19 0 1 0 65 64M28 45H54M28 55H54" fill="none" stroke="#0F5B52" stroke-width="7.500"/>'),
'zaehlerheld':('Zählerheld','#0B7F55',sh+'<path d="M57 17L28 56H47L42 84 72 43H53z" fill="#0B7F55"/>'),
'rundumheld':('Rundumheld','#14294A',sh+'<path d="M29 50L45 66 73 34" fill="none" stroke="#14294A" stroke-width="12"/>'),
'rundumheld-mobil':('Rundumheld Mobil','#1E7F8C',sh+'<path d="M34 20H66V78H34z" fill="#1E7F8C"/><path d="M50 62V34M39 44L50 33 61 44" fill="none" stroke="#fff" stroke-width="7"/>'),
'zechkumpel':('Zechkumpel','#F0AE1B',''.join(b(x,8,11,84,'#3A1A12') for x in(10,33,56,79))+'<path d="M-2 72L102 28" stroke="#C8321F" stroke-width="12"/>'),
}
N={'shop':('Shop','Bücher und Shirts','Tasche mit rotem Henkel'),'medien':('Medien','Bücher, Musik, Film','Buchrücken im Regal'),'apps':('Apps','Für Android','Vier Felder, eins fällt auf'),'software':('Software','Für Windows','Fenster mit Eingabe'),'immobilien':('Immobilien','Kaufen und mieten','Haus, die Säule ist die Tür'),'kleinanzeigen':('Kleinanzeigen','Privat kostenlos','Berliner Aushang, ein Zettel ist ab'),'tarife':('Tarife','Handy, Internet, TV','Voller Empfang'),'partner':('Partner','Händler und Publisher','Zwei Seiten, eine Verbindung')}
def m(k,s,i=I,a=R): return f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" width="{s}" height="{s}">{F[k](i,a)}</svg>'
def t(k,s):
  n,c,g=PR[k]; q=.62 if k!='zechkumpel' else .54; o=50*(1-q)
  return f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" width="{s}" height="{s}"><rect width="100" height="100" rx="22" fill="{c}"/><g transform="translate({o:.1f} {o:.1f}) scale({q})">{g}</g></svg>'
D='../entwurf/logos'; os.makedirs(D,exist_ok=True)
for k in F: open(f'{D}/{k}.svg','w').write(m(k,512))
for k in PR: open(f'{D}/app-{k}.svg','w').write(t(k,512))
css=f'''@font-face{{font-family:SG;src:url(package/files/schibsted-grotesk-latin-wght-normal.woff2);font-weight:400 900}}@font-face{{font-family:SS;src:url(schrift/source-serif-4-latin-opsz-normal.woff2);font-weight:200 900}}@font-face{{font-family:AR;src:url(schrift/archivo-latin-wdth-normal.woff2);font-weight:100 900;font-stretch:62% 125%}}
*{{box-sizing:border-box;margin:0}}body{{width:1440px;background:{P};color:{I};font:17px/1.45 SG}}svg{{display:block;flex:none}}.w{{font-weight:800;letter-spacing:-.035em;line-height:1}}.l{{display:flex;align-items:center}}p{{color:#5F5148}}'''
W=lambda s:f'<span class=w style="font-size:{s}px">OneBerlin<span style="font-weight:500">Media</span></span>'
pg=lambda f,h:open(f,'w').write(f'<!doctype html><meta charset=utf-8><style>{css}</style><body>{h}')
pg('l1.html',f'''<div class=l style="padding:90px 100px;gap:44px">{m("firma",150)}{W(112)}</div>
<div style="display:grid;grid-template-columns:repeat(2,1fr);border-top:1px solid #DDD2C2">'''+''.join(f'<div class=l style="gap:32px;padding:44px 100px;border-bottom:1px solid #DDD2C2;{"border-right:1px solid #DDD2C2" if j%2==0 else ""}">{m(k,92)}<div><div class=w style="font-size:52px">{n}</div><p style="margin-top:10px">{z}</p></div></div>' for j,(k,(n,s,z)) in enumerate(N.items()))+f'''</div>
<div class=l style="background:{I};padding:52px 100px;gap:22px;color:{P};justify-content:space-between"><div class=l style="gap:22px">{m("firma",64,P,"#F0583F")}{W(44)}</div><div class=l style="gap:34px">'''+''.join(m(k,44,P,'#F0583F').replace(f'<g fill="none">',f'<g fill="{I}">') for k in N)+'</div></div>')
pg('l2.html','<div style="padding:80px 100px 40px;display:grid;grid-template-columns:repeat(2,1fr);gap:46px 60px">'+''.join(f'<div class=l style="gap:28px">{t(k,132)}<div class=w style="font-size:46px">{PR[k][0]}</div></div>' for k in ['klangblick','bonblick','schuldenblick','zaehlerheld','rundumheld','rundumheld-mobil','zechkumpel'])+'</div><div class=l style="padding:30px 100px 80px;gap:26px"><p style="width:190px">So groß wie auf dem Handy</p>'+''.join(t(k,54) for k in PR)+'</div>')
def kopf(n,k,c,f): return f'<div style="padding:50px 100px;border-bottom:1px solid #DDD2C2"><div class=l style="gap:30px"><div style="background:{c};color:#fff;font:900 88px/1 AR;font-stretch:80%;padding:14px 18px 12px;letter-spacing:-.02em">{k}</div><div style="{f}">{n}</div></div></div>'
ser='font:900 104px/1 SS;letter-spacing:-.035em'; con='font:900 112px/1 AR;font-stretch:72%;letter-spacing:-.02em'
pg('z1.html',kopf('Berliner Depesche','BD',R,ser)+kopf('Berliner Stadtzeitung','BSZ','#12385E',con)+kopf('Berliner Chronik','BC',I,ser))
A=[('img/Drawn-editorial-illustration-cargo-crates-and-a-freight.jpg','Rekord bei Rüstungsexporten: Mehr als 20 Milliarden Euro genehmigt'),('img/Cozy-winter-scene-a-cup-of-tea-an.jpg','Zwischen den Jahren: Fünf ruhige Ideen für die Tage nach Weihnachten')]
pg('z2.html',f'''<div class=l style="padding:14px 70px;justify-content:space-between;font-size:15px;border-bottom:1px solid {I}"><span>Dienstag, 29. Dezember 2026</span><span class=l style="gap:10px">{m("firma",20)}Eine Zeitung von OneBerlinMedia</span></div>
<div style="text-align:center;padding:30px 0 24px;{ser};font-size:148px">Berliner Depesche</div>
<div class=l style="background:{R};color:#fff;padding:13px 70px;gap:38px;font-weight:700;font-size:18px"><span>Berlin</span><span>Nachrichten</span><span>Ratgeber</span><span>Leben</span><span>Wetter</span><span>Horoskop</span><span style="margin-left:auto">Suchen</span></div>
<div style="display:grid;grid-template-columns:2fr 1fr;gap:44px;padding:40px 70px 70px"><div><img src="{A[0][0]}" style="width:100%;height:470px;object-fit:cover"><div style="color:{R};font-weight:800;margin:22px 0 8px">Nachrichten</div><h1 style="font:800 58px/1.04 SS;letter-spacing:-.025em;text-wrap:balance">{A[0][1]}</h1></div>
<div><img src="{A[1][0]}" style="width:100%;height:250px;object-fit:cover"><div style="color:{R};font-weight:800;margin:18px 0 6px">Leben</div><h2 style="font:750 31px/1.12 SS;letter-spacing:-.015em;text-wrap:balance">{A[1][1]}</h2></div></div>''')
