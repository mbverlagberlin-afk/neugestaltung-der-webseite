import re
f=open('final.css').read();a,b=f.split('/* Warm und ruhig */\n');b=open('gen_part.css').read();ex=re.sub(r'/\*.*?\*/\n?','',open('extra.css').read(),flags=re.S).strip()
b='\n'.join(l for l in b.split('\n') if 'add-to-cart' not in l)
# zufaellige Klassennamen zusammenfassen
a=re.sub(r'(div\.check-wrap(\.\w+)+,?)+',lambda m:'div.check-wrap'+(',' if m.group(0).endswith(',') else ''),a)
def spec(s):
  z=re.sub(r':not\(([^)]*)\)',r' \1',s);z=re.sub(r'::[\w-]+','',z)
  return (z.count('#'),len(re.findall(r'\.[\w-]+|\[|(?<!:):(?!is|where|not)[\w-]+',z)),len(re.findall(r'(?:^|[\s>+~])[a-z]\w*',z)))
o=[]
for l in b.split('\n'):
  if not l: continue
  m=re.match(r'^(@media[^{]*\{)?([^{]*)\{(.*?)\}(\})?$',l)
  if not m: o.append(l);continue
  med,s,d,_=m.groups()
  if d.startswith('box-shadow') and 'html body' not in s: continue
  sel=re.split(r',(?![^(]*\))',s);g={};rest=[]
  for x in sel:
    p='html body ' if x.startswith('html body ') else 'html:root body ' if x.startswith('html:root body ') else 'html ' if x.startswith('html ') else None
    if p is None or '::' in x or ':is(' in x or ':where(' in x: rest.append(x)
    else: g.setdefault((p,spec(x)),[]).append(x[len(p):])
  for (p,_),v in g.items(): rest.append(p+(':is('+','.join(v)+')' if len(v)>2 else v[0]) if len(v)!=2 else p+v[0]+','+p+v[1])
  o.append((med or '')+','.join(rest)+'{'+d+'}'+('}' if med else ''))
r=a+'\n'.join(o)+'\n'+ex;open('final2.css','w').write(r);print(len(a),len(r))
