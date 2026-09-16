import sys,re,glob

pat_t=re.compile(r'<template>(.*?)</template>',re.S)
for f in sorted(glob.glob('resources/js/Pages/**/*.vue',recursive=True)):
    s=open(f,encoding='utf-8').read()
    m=pat_t.search(s)
    if not m: continue
    t=m.group(1)
    lines=t.splitlines()
    # encontrar anchors 'Link ...route(admin.dashboard)' o con '←'
    ra=[i for i,l in enumerate(lines) if '←' in l]
    rh=[i for i,l in enumerate(lines) if re.search(r'<h1\b|<h2\b',l)]
    if not ra or not rh: continue
    # MAL si el primer link ← esta DESPUES del primer h1 del bloque SEGUNDO del head
    a=ra[0]; h=rh[0]
    # titulo dentro del MISMO bloque flex justify-between => lo consideramos bien si esta antes
    if a>h:
        print('MAL',f, 'link@'+str(a+1),'h@'+str(h+1))
