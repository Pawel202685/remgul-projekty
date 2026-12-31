"""Buduje podstrony podglądu (strona/<klucz>.html) i dane dla wtyczki WordPress z plików tresci/*.md."""
import re, json, html, pathlib, sys, datetime
K=pathlib.Path(__file__).resolve().parent; ST=K.parent/'strona'; sys.path.insert(0,str(K))
from rysunki import R
WERSJA='3'
TELH,NR='tel:+48789067862','789 067 862'
OBSZAR='Stalowa Wola, Tarnobrzeg, Sandomierz i okolice.'
# ---------- wczytanie ----------
P={}
for f in ('uslugi','wozki','strony','poradniki','miasta'):
    for b in re.split(r'^=== ',(K/f'{f}.md').read_text(encoding='utf8'),flags=re.M)[1:]:
        g,t=b.split('\n---\n',1); l=g.split('\n'); d={'klucz':l[0].strip(),'plik':f,'tresc':t.strip()}
        for x in l[1:]:
            a,_,c=x.partition(':'); d[a.strip()]=c.strip()
        for x in ('powiazane','poradniki'): d[x]=[y.strip() for y in d.get(x,'').split(',') if y.strip()]
        d.setdefault('zdjecie',''); d.setdefault('alt',''); d.setdefault('fraza',re.split('[:,]| i ',d['h1'])[0].lower() if d['typ']!='poradnik' else re.split('[:?]',d['h1'])[0]); d.setdefault('nazwa',d['h1']); P[d['klucz']]=d
GR=lambda f,typ=None:[k for k,d in P.items() if d['plik']==f and (typ is None or d['typ']==typ)]
USL=GR('uslugi'); WOZ=GR('wozki','wozek'); POR=GR('poradniki'); MIA=GR('miasta')
USL_SPIS=USL+['melexy','wynajem','sprzedaz']
uzyte={k:set() for k in P}   # siatka linków: kto do kogo linkuje
# ---------- pomocnicze ----------
def sierotki(h):
    cz=re.split(r'(<script.*?</script>|<style.*?</style>|<[^>]+>)',h,flags=re.S)
    return ''.join(c if not c or c[0]=='<' else re.sub(r'(?<![\w&;])([aiouwzAIOUWZ]|ul\.) (?=\S)','\\1\u00a0',c) for c in cz)
def rys(n,ciemny=False):
    if not n: return ''
    if n=='melex': return '<img class="melex" src="{{IMG}}melex%s.svg" width="372" height="296" alt="Melex, elektryczny pojazd z serwisu REMGul"%s>'%(('','') if ciemny else ('-granat',' loading="lazy"'))
    return f'<svg class="rysu" viewBox="0 0 400 300" aria-hidden="true" focusable="false">{R[n]}</svg>'
def fot(d,duze=False):
    z,al=d['zdjecie'],html.escape(d['alt'])
    if duze: return f'<img class="fot" src="{{{{IMG}}}}{z}.jpg" srcset="{{{{IMG}}}}{z}-480.jpg 480w, {{{{IMG}}}}{z}.jpg 1200w" sizes="(max-width:760px) 92vw, 500px" width="1200" height="900" fetchpriority="high" alt="{al}">'
    return f'<img class="fot" src="{{{{IMG}}}}{z}-480.jpg" width="480" height="360" loading="lazy" alt="{al}">'
SL='<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6.6 10.8a15 15 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.57a1 1 0 0 1-.25 1z"/></svg>'
def btn(kl='btn',przed=''): return f'<a class="{kl}" href="{{{{TEL}}}}">{SL}<span>{przed}{{{{NR}}}}</span></a>'
def a(k,t=None,kl=''):
    assert k in P,k
    return f'<a{kl} href="{{{{L:{k}}}}}">{t or P[k]["nazwa"]}</a>'
def slug(t):
    t=t.lower().translate(str.maketrans('ąćęłńóśźż','acelnoszz')); return re.sub(r'[^a-z0-9]+','-',t).strip('-')
def lin(t,skad):
    t=html.escape(t,quote=False)
    t=re.sub(r'\*\*(.+?)\*\*',r'<strong>\1</strong>',t)
    def l(m):
        x=m[2]
        if x.startswith('http'): return f'<a href="{x}" rel="noopener">{m[1]}</a>'
        assert x in P,(skad,x); assert x!=skad,('link do siebie',skad); uzyte[skad].add(x)
        return a(x,m[1])
    return re.sub(r'\[([^\]]+)\]\(([^)]+)\)',l,t)
def md(t,k):
    """Zwraca (html, spis nagłówków, pytania)."""
    o,sp,faq=[],[],[]; L=t.split('\n'); i=0
    while i<len(L):
        s=L[i].rstrip()
        if not s: i+=1; continue
        if s.startswith('{{'): o.append(s); i+=1; continue
        if s.startswith('## '):
            n=s[3:]; sp.append((slug(n),n)); o.append(f'<h2 id="{slug(n)}">{lin(n,k)}</h2>'); i+=1; continue
        if s.startswith('- ') or re.match(r'\d+\. ',s):
            tag='ul' if s[0]=='-' else 'ol'; w=[]
            while i<len(L) and re.match(r'- ' if tag=='ul' else r'\d+\. ',L[i]):
                w.append('<li>'+lin(re.sub(r'^(- |\d+\. )','',L[i].rstrip()),k)+'</li>'); i+=1
            o.append(f'<{tag}>'+''.join(w)+f'</{tag}>'); continue
        if s.startswith('|'):
            w=[]
            while i<len(L) and L[i].startswith('|'):
                w.append([lin(c.strip(),k) for c in L[i].strip()[1:-1].split('|')]); i+=1
            assert len({len(x) for x in w})==1,(k,w[0])
            o.append(f'<div class="tab" tabindex="0" role="region" aria-label="Tabela: {re.sub("<[^>]+>","",sp[-1][1] if sp else P[k]["nazwa"])}"><table{" class=szer" if len(w[0])>3 else ""}><thead><tr>'+''.join(f'<th scope="col">{c}</th>' if c else '<td></td>' for c in w[0])+'</tr></thead><tbody>'+''.join('<tr>'+f'<th scope="row">{r[0]}</th>'+''.join(f'<td>{c}</td>' for c in r[1:])+'</tr>' for r in w[1:])+'</tbody></table></div>'); continue
        if s.startswith('!! '): o.append(f'<div class="uwaga"><p><strong>Uwaga.</strong> {lin(s[3:],k)}</p></div>'); i+=1; continue
        if s.startswith('? '):
            w=[]
            while i<len(L):
                if not L[i].strip(): i+=1; continue
                if not L[i].startswith('? '): break
                q=L[i][2:].strip(); i+=1; od=[]
                while i<len(L) and L[i].strip() and not L[i].startswith('? '): od.append(L[i].strip()); i+=1
                assert od,(k,q); od=lin(' '.join(od),k); faq.append((q,re.sub('<[^>]+>','',od)))
                w.append(f'<details><summary><h3>{html.escape(q,quote=False)}</h3></summary><div><p>{od}</p></div></details>')
            o.append('<div class="pyt-p">'+''.join(w)+'</div>'); continue
        o.append(f'<p>{lin(s,k)}</p>'); i+=1
    return '\n'.join(o),sp,faq
def spis(kl,rysunki=True):
    return '<div class="spis">'+''.join(f'<a href="{{{{L:{k}}}}}">'+((fot(P[k]) if P[k]['zdjecie'] else rys(P[k]['rysunek'])) if rysunki else '')+f'<span><strong>{P[k]["nazwa"] if rysunki else P[k]["h1"]}</strong><span>{P[k]["zajawka"]}</span></span></a>' for k in kl)+'</div>'
def okruchy(d):
    o=[('start','Strona główna')]
    if d['typ']=='poradnik': o.append(('poradniki','Poradniki'))
    elif d['plik']=='uslugi': o.append(('uslugi','Usługi'))
    elif d['typ']=='wozek': o.append(('wozki-widlowe','Wózki widłowe'))
    return o
def linia(n,l): return f'<nav class="okr" aria-label="Ścieżka"><ol>'+''.join(f'<li><a href="{{{{L:{k}}}}}">{t}</a></li>' for k,t in l)+f'<li aria-current="page">{n}</li></ol></nav>'
KM={'miasto-sandomierz':'ok. 11 km od serwisu','miasto-tarnobrzeg':'ok. 15 km od serwisu','miasto-stalowa-wola':'ok. 15 km od serwisu'}
G=(ST/'index.html').read_text(encoding='utf8')
MAPA=re.search(r'<svg class="mapa".*?</svg>',G,re.S)[0]
ZRODLO='<p class="zrodlo">Przebieg rzek: © <a href="https://www.openstreetmap.org/copyright" rel="noopener">OpenStreetMap</a></p>'
def powiaz(d):
    k=d['klucz']; pw=list(d['powiazane']); pr=list(d['poradniki'])
    if d['typ']=='poradnik': pr,pw=pw,[d['usluga']]
    for x in pw+pr: assert x in P and x!=k,(k,x); uzyte[k].add(x)
    def kol(t,l,w): return f'<div><h2>{t}</h2><ul class="odn">'+''.join(f'<li>{a(x,P[x]["h1"] if P[x]["typ"]!="wozek" else None)}<span>{P[x]["zajawka"]}</span></li>' for x in l)+f'</ul>{w}</div>'
    if d['typ']=='poradnik':
        inne=[x for x in USL_SPIS if x not in pw and (k in P[x]['poradniki'])][:2]; w2=[x for x in WOZ if k in P[x]['poradniki']][:3-len(inne)]
        pw=pw+inne+w2
        for x in pw: uzyte[k].add(x)
        l=kol('Czytaj dalej',pr,f'<p>{a("poradniki","Wszystkie poradniki",kl=" class=mocny")}</p>'); r=kol('Serwis i wózki',pw,f'<p>{a("uslugi","Wszystkie usługi",kl=" class=mocny")}</p>')
    else:
        dz={'wozek':('wozki-widlowe','Wszystkie rodzaje wózków')}.get(d['typ'],('uslugi','Wszystkie usługi'))
        l=kol('Powiązane usługi',pw,f'<p>{a(*dz,kl=" class=mocny")}</p>'); r=kol('Poradniki na ten temat',pr,f'<p>{a("poradniki","Wszystkie poradniki",kl=" class=mocny")}</p>')
    return f'<section class="szary"><div class="w powi">{l}{r}</div></section>'
def srodek(d):
    k=d['klucz']; t,sp,faq=md(d['tresc'],k)
    ty=f'<div class="tyt"><div class="w{" z-rys z-fot" if d["zdjecie"] else " z-rys" if d["rysunek"] else ""}"><div>{linia(d["nazwa"] if d["typ"]!="poradnik" else d["h1"],okruchy(d))}<h1{" class=ph" if len(d["h1"])>38 else ""}>{d["h1"]}</h1><p>{d["zajawka"]}</p>'
    if d['typ'] in('usluga','wozek','miasto','dzial'): ty+=btn('btn tyt-t','')
    ty+=f'</div>{fot(d,True) if d["zdjecie"] else rys(d["rysunek"],True)}</div></div>'
    if d['typ']=='spis':
        dz=[]; 
        for x in POR:
            if P[x]['dzial'] not in dz: dz.append(P[x]['dzial'])
            uzyte[k].add(x)
        return ty+'<section><div class="w">'+''.join(f'<div class="dzial"><h2 id="{slug(z)}">{z}</h2>{spis([x for x in POR if P[x]["dzial"]==z],False)}</div>' for z in dz)+'</div></section>',[]
    if d['typ']=='kontakt':
        dane=f'<dl class="dane"><dt>Telefon</dt><dd><a href="{{{{TEL}}}}">{{{{NR}}}}</a></dd><dt>E-mail do biura</dt><dd><a href="mailto:leszekgul@gmail.com">leszekgul@gmail.com</a></dd><dt>E-mail do serwisu</dt><dd><a href="mailto:serwisremgul@gmail.com">serwisremgul@gmail.com</a></dd><dt>Adres</dt><dd>ul. Wólka 2, 37-415 Zaleszany</dd><dt>Facebook</dt><dd><a href="https://www.facebook.com/Gulserwis">Gulserwis</a></dd></dl><p>Jak chronimy Twoje dane: '+a('polityka-prywatnosci','polityka prywatności')+'.</p>'
        for x in MIA+['poradnik-wozek-stanal','polityka-prywatnosci']: uzyte[k].add(x)
        return ty+f'<section><div class="w kont"><div>{dane}</div><div>{MAPA}<p><a class="mocny" href="https://www.google.com/maps/search/?api=1&amp;query=Zaleszany+W%C3%B3lka+2">Otwórz w Mapach Google</a></p>{ZRODLO}</div></div></section><section class="szary"><div class="w powi"><div><h2>Co przygotować do rozmowy</h2><ul class="odn"><li><strong>Markę i model</strong><span>Znajdziesz je na tabliczce znamionowej.</span></li><li><strong>Objawy</strong><span>Co się dzieje i od kiedy. Jeśli jest kod błędu, podaj go.</span></li><li><strong>Miejsce</strong><span>Miejscowość i to, czy da się podjechać pod wózek.</span></li></ul><p>{a("poradnik-wozek-stanal","Co sprawdzić, zanim zadzwonisz",kl=" class=mocny")}</p></div><div><h2>Gdzie dojeżdżamy</h2><ul class="odn">'+''.join(f'<li>{a(x,P[x]["h1"])}<span>{KM.get(x,"dojazd po uzgodnieniu")}</span></li>' for x in MIA)+'</ul></div></div></section>',[]
    if d['typ']=='dzial':
        zn,l=('{{USLUGI}}',USL_SPIS) if k=='uslugi' else ('{{WOZKI}}',WOZ)
        for x in l: uzyte[k].add(x)
        t=t.replace(zn,''); 
        gl=f'<section><div class="w">{spis(l)}</div></section>'
    else: gl=''
    toc='<aside><nav aria-label="Na tej stronie"><strong>Na tej stronie</strong><ul>'+''.join(f'<li><a href="#{s}">{n}</a></li>' for s,n in sp)+f'</ul></nav><p>Wolisz porozmawiać? Zadzwoń i opisz objawy.</p>{btn()}</aside>'
    if k in KM: t=t.replace('\n<h2 id="czeste-pytania"',f'\n<figure class="mapka">{MAPA}<figcaption>{d["nazwa"]}: {KM[k]} w Zaleszanach. {ZRODLO[18:-4]}</figcaption></figure>\n<h2 id="czeste-pytania"')
    c=ty+gl+f'<section{" class=szary" if gl else ""}><div class="w ukl"><article class="art">{t}</article>{toc}</div></section>'
    if not gl and d['typ']!='prawne': c+=powiaz(d)
    return c,faq
MENU=[('wozki-widlowe','Wózki widłowe'),('uslugi','Usługi'),('melexy','Melexy'),('wynajem','Wynajem'),('sprzedaz','Sprzedaż'),('poradniki','Poradniki'),('kontakt','Kontakt')]
def dzial(d): return {'poradnik':'poradniki','wozek':'wozki-widlowe'}.get(d['typ']) or ('uslugi' if d['plik']=='uslugi' else d['klucz'])
def menu(tu=''): return ''.join(f'<a href="{{{{L:{k}}}}}"{" aria-current=page" if k==tu else ""}>{t}</a>' for k,t in MENU)
def stopka():
    li=lambda l:'<ul>'+''.join(f'<li>{x}</li>' for x in l)+'</ul>'
    return ('<footer class="dol"><div class="w"><div class="dol-f"><img src="{{IMG}}logo-pelne.svg" width="331" height="120" alt="REMGul, serwis i naprawa wózków widłowych, Melexów" loading="lazy"><p>Serwis Wózków Widłowych „REMGUL” Leszek Gul</p>'
    +li(['ul. Wólka 2, 37-415 Zaleszany','<a href="{{TEL}}">{{NR}}</a>','Biuro: <a href="mailto:leszekgul@gmail.com">leszekgul@gmail.com</a>','Serwis: <a href="mailto:serwisremgul@gmail.com">serwisremgul@gmail.com</a>','<a href="https://www.facebook.com/Gulserwis">Facebook</a>'])
    +'</div><div><strong>Wózki widłowe</strong>'+li([a('wozki-widlowe','Wszystkie rodzaje')]+[a(k) for k in WOZ])
    +'</div><div><strong>Serwis</strong>'+li([a('uslugi','Zakres serwisu')]+[a(k) for k in USL])
    +'</div><div><strong>Serwis wózków widłowych</strong>'+li([a(k) for k in MIA])+'<strong class="dol-n">Na stronie</strong>'+li([a(k,t) for k,t in MENU[2:]])
    +'</div></div><div class="wyk"><p>© {{ROK}} REMGUL Leszek Gul. Wszelkie prawa zastrzeżone.</p><p>'+a('polityka-prywatnosci','Polityka prywatności i pliki cookies')+'</p><!--zg--><p>Projekt i realizacja strony www: <a href="https://agencjareklamyihandlu.pl/">Agencja Reklamy i Handlu</a></p></div></footer>')
ZADZ='<section class="zadzwon"><div class="w"><div><h2>Zadzwoń i powiedz, co się dzieje</h2><p>'+OBSZAR+' Dalej dojeżdżamy po uzgodnieniu.</p></div><a class="nr" href="{{TEL}}">{{NR}}</a></div></section>'
def statycznie(h):
    h=h.replace('{{IMG}}','img/').replace('{{TEL}}',TELH).replace('{{NR}}',NR).replace('{{ROK}}',str(datetime.date.today().year))
    return re.sub(r'\{\{L:([a-z-]+)\}\}',lambda m:'index.html' if m[1]=='start' else m[1]+'.html',h)
def ld(d,faq):
    u='https://remgul.pl/'; f={'@type':'LocalBusiness','@id':u+'#firma','name':'REMGUL Leszek Gul – Serwis Wózków Widłowych','url':u,'telephone':'+48789067862'}
    g=[{'@type':'BreadcrumbList','itemListElement':[{'@type':'ListItem','position':i+1,'name':n} for i,(x,n) in enumerate(okruchy(d)+[('',d['nazwa'])])]}]
    if d['typ']=='poradnik': g.append({'@type':'Article','headline':d['h1'],'description':d['opis'],'inLanguage':'pl-PL','author':f,'publisher':f})
    elif d['typ'] in('usluga','wozek','miasto'): g.append({'@type':'Service','name':d['h1'],'description':d['opis'],'provider':f,'areaServed':[d['nazwa']] if d['typ']=='miasto' else ['Stalowa Wola','Tarnobrzeg','Sandomierz']})
    if faq: g.append({'@type':'FAQPage','mainEntity':[{'@type':'Question','name':q,'acceptedAnswer':{'@type':'Answer','text':x}} for q,x in faq]})
    return json.dumps({'@context':'https://schema.org','@graph':g},ensure_ascii=False)
def strona(d,c,faq):
    return sierotki(statycznie(f'''<!doctype html><html lang="pl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title>{html.escape(d["title"])}</title><meta name="description" content="{html.escape(d["opis"])}"><link rel="icon" href="img/ikona-96.png" sizes="96x96"><link rel="stylesheet" href="czcionki.css"><link rel="stylesheet" href="styl.css?v=3"><link rel="stylesheet" href="glowna.css?v=7"><link rel="stylesheet" href="podstrony.css?v={WERSJA}"><script type="application/ld+json">{ld(d,faq)}</script></head><body>
<a class="skok" href="#tresc">Przejdź do treści</a>
<header class="gora"><div class="w"><a class="znak" href="{{{{L:start}}}}"><img src="{{{{IMG}}}}logo-pelne.svg" width="221" height="80" alt="REMGul, serwis i naprawa wózków widłowych, Melexów: strona główna"></a><input type="checkbox" id="menu" aria-label="Pokaż menu"><label class="ham" for="menu">Menu</label><nav aria-label="Główne">{menu(dzial(d))}</nav>{btn()}</div></header>
<main id="tresc">{c}{ZADZ}</main>{stopka()}{btn("btn tel-dol","Zadzwoń: ")}</body></html>'''))
if __name__=='__main__':
    dane={}
    for k,d in P.items():
        assert len(d['title'])<=65,(k,len(d['title'])); assert 80<=len(d['opis'])<=160,(k,len(d['opis']))
        c,faq=srodek(d); (ST/f'{k}.html').write_text(strona(d,c,faq),encoding='utf8')
        dane[k]={x:d[x] for x in('typ','nazwa','h1','zajawka','title','opis','rysunek','plik','zdjecie','alt','fraza')}|{'tresc':sierotki(c),'faq':faq}
    assert len({d['title'] for d in P.values()})==len(P)==len({d['opis'] for d in P.values()})
    (K/'dane.json').write_text(json.dumps({'strony':dane,'menu':menu(),'stopka':sierotki(stopka())},ensure_ascii=False),encoding='utf8')
    do={k:sum(k in v for x,v in uzyte.items()) for k in P}
    # menu, stopka i wersje plików także na stronie głównej
    g=(ST/'index.html').read_text(encoding='utf8')
    g=re.sub(r'(<nav aria-label="Główne">).*?(</nav>)',lambda m:m[1]+statycznie(menu())+m[2],g,flags=re.S)
    g=re.sub(r'<footer class="dol".*?</footer>',lambda m:sierotki(statycznie(stopka())),g,flags=re.S)
    g=re.sub(r'podstrony\.css\?v=\d+',f'podstrony.css?v={WERSJA}',g)
    (ST/'index.html').write_text(g,encoding='utf8')
    print(len(P),'stron; najmniej linków przychodzących:',sorted(do.items(),key=lambda x:x[1])[:8])
