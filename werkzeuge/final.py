import re,json
h=open('site/now.html').read();o=json.load(open('styles_old.json'))
i=h.find('.wp-block-latest-posts.is-grid{display:grid!important');t=h[i:h.find('</style>',i)]
print('unveraendert:',t==o)
e=t.find('fill:#111!important}',t.find('/* Menue: Platz'))+len('fill:#111!important}')
raw=t[:e];open('/home/user/entwurf/sicherung-altes-design.css','w').write(raw);print('alt',len(raw),repr(t[e:e+80]))
n=open('old_recolored.css').read();k=n.find('/* Menue: Platz');e2=n.find('important}',n.rfind('responsive-container-close svg'))+10
n=re.sub(r'/\*.*?\*/','',n[:e2],flags=re.S)
def rules(c):
  # flache Regeln + @media
  out=[];p=0
  while p<len(c):
    b=c.find('{',p)
    if b<0:break
    d=1;q=b+1
    while d: d+={'{':1,'}':-1}.get(c[q],0);q+=1
    out.append((c[p:b].strip(),c[b+1:q-1].strip()));p=q
  return out
R=[]
for s,b in rules(n):
  if s[0]!='@':
    if re.fullmatch(r'outline-color:[^;]*',b): continue
    m=re.fullmatch(r'border-(top|bottom|left|right)-color:(.*)',b)
    if m:
      R.append([s,b,m.group(1),m.group(2)]);continue
  R.append([s,b,None,None])
# vier gleiche Seiten zusammenfassen
from collections import defaultdict
c=defaultdict(dict)
for idx,(s,b,side,v) in enumerate(R):
  if side:
    for x in s.split(','): c[(x,v)][side]=idx
full={k for k,v in c.items() if len(v)==4}
out=[];g=defaultdict(list)
for idx,(s,b,side,v) in enumerate(R):
  if side:
    rest=[x for x in s.split(',') if (x,v) not in full]
    if side=='top': 
      f=[x for x in s.split(',') if (x,v) in full]
      if f: out.append(','.join(f)+'{border-color:'+v+'}')
    if rest: out.append(','.join(rest)+'{'+b+'}')
  else: out.append(s+'{'+b+'}')
css='\n'.join(out);css=re.sub(r', (?=[#r\d])',',',css)
gen=open('gen_part.css').read();ex=re.sub(r'/\*.*?\*/\n?','',open('extra.css').read(),flags=re.S)
f=css+'\n/* Warm und ruhig */\n'+gen+ex
f=f.replace(', ',',')
open('final.css','w').write(f);print(len(css),len(gen),len(ex),len(f))
