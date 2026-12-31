"""Buduje wtyczkę remgul-glowna: stronę główną z podglądu strona/index.html i podstrony z tresci/dane.json (najpierw python3 tresci/buduj.py)."""
import re, shutil, zipfile, pathlib, json
K = pathlib.Path(__file__).resolve().parent
ST, W, T = K.parent/'strona', K/'remgul-glowna', K.parent/'tresci'
D = json.loads((T/'dane.json').read_text(encoding='utf8'))
SLUG = {'wozki-widlowe':'wozki-widlowe','wozek-elektryczny':'elektryczne','wozek-spalinowy':'spalinowe','wozek-terenowy':'terenowe','wozek-uzywany':'uzywane','wozek-reach-truck':'reach-truck','wozek-paletowy-elektryczny':'paletowe-elektryczne','wozek-paletowy-z-masztem':'paletowe-elektryczne-z-masztem','wozek-paletowy-reczny':'paletowe-reczne','wozek-boczny':'boczne-czterokierunkowe','podnosnik-teleskopowy':'podnosniki-teleskopowe','podest-ruchomy':'platformy-robocze',
 'malowanie':'malowanie-wozkow-widlowych','sprzedaz':'sprzedaz-wozkow-widlowych',
 'miasto-stalowa-wola':'serwis-wozkow-widlowych-stalowa-wola','miasto-tarnobrzeg':'serwis-wozkow-widlowych-tarnobrzeg','miasto-sandomierz':'serwis-wozkow-widlowych-sandomierz','miasto-krasnik':'serwis-wozkow-widlowych-krasnik','miasto-lublin':'serwis-wozkow-widlowych-lublin','miasto-rzeszow':'serwis-wozkow-widlowych-rzeszow',
 'polityka-prywatnosci':'polityka-prywatnosci','miasto-ostrowiec':'serwis-wozkow-widlowych-ostrowiec-swietokrzyski','miasto-kielce':'serwis-wozkow-widlowych-kielce',
 'poradnik-kody-bledow':'kody-bledow-wozka-widlowego','poradnik-opadajace-widly':'widly-same-opadaja-przyczyny','poradnik-wyciek':'wyciek-oleju-pod-wozkiem-widlowym','poradnik-lancuchy':'zuzycie-widel-i-lancuchow-wozka','poradnik-opony':'jakie-opony-do-wozka-widlowego','poradnik-udzwig':'diagram-udzwigu-wozka-widlowego','poradnik-zima':'wozek-widlowy-zima','poradnik-uzywany':'jak-kupic-uzywany-wozek-widlowy','poradnik-wybor':'wozek-widlowy-elektryczny-gaz-czy-diesel','poradnik-wynajem':'wynajem-leasing-czy-zakup-wozka'}
for k, s in SLUG.items():
    d = D['strony'][k]
    d['slug'] = s
    d['rodzic'] = 'wozki-widlowe' if d['typ'] == 'wozek' else ('uslugi' if k == 'malowanie' else '')
(W/'podstrony.json').write_text(json.dumps(D, ensure_ascii=False), encoding='utf8')
h = (ST/'index.html').read_text(encoding='utf8')
m = h[h.index('<main id="tresc">')+len('<main id="tresc">'):h.index('</main>')]
i = m.find('<section class="zadzwon"')  # telefon i stopkę daje wtyczka z wyglądem
if i >= 0: m = m[:i]
def odn(x):
    assert x[1] in D['strony'], x[1]
    return 'href="{{L:%s}}"' % x[1]
m = re.sub(r'href="([a-z-]+)\.html"', odn, m)
m = m.replace('tel:+48789067862', '{{TEL}}')
m = re.sub(r'789[\s\xa0]067[\s\xa0]862', '{{NR}}', m)
im = sorted(set(re.findall(r'src="img/([^"]+)"', m)))
m = m.replace('src="img/', 'src="{{IMG}}')
assert not re.search(r'href="(?!#|\{\{|https://www\.openstreetmap)', m)
m += '<script>if(matchMedia("(max-width:760px)").matches)document.querySelectorAll(".wiersze details,.pyt-p details").forEach(function(d){d.open=false})</script>'
(W/'tresc.html').write_text(m, encoding='utf8')
GL, LOGO = (ST/'glowna.css').read_text(encoding='utf8').split('/* Logo */')
(W/'logo.css').write_text('/* Logo na wszystkich stronach */' + LOGO, encoding='utf8')
s = (ST/'styl.css').read_text(encoding='utf8')
(W/'glowna.css').write_text(s[s.index('/* Lista usług na stronie głównej */'):] + '\n' + GL, encoding='utf8')
shutil.copy(ST/'podstrony.css', W/'podstrony.css')
shutil.rmtree(W/'img', ignore_errors=True); (W/'img').mkdir()
zd = {x for d in D['strony'].values() if d['zdjecie'] for x in (d['zdjecie']+'.jpg', d['zdjecie']+'-480.jpg')}
ik = {'ikona-48.png','ikona-96.png','ikona-180.png','ikona-192.png','ikona-512.png','favicon.ico','remgul-serwis-wozkow-widlowych-i-melexow.jpg','remgul-wozek-widlowy-i-melex.jpg'}
for f in sorted({*im, *zd, *ik, 'logo-pelne.svg', 'melex.svg', 'melex-granat.svg'}): shutil.copy(ST/'img'/f, W/'img'/f)
with zipfile.ZipFile(K/'remgul-glowna.zip', 'w', zipfile.ZIP_DEFLATED) as z:
    for f in sorted(W.rglob('*')):
        if f.is_file(): z.write(f, f.relative_to(K))
print('ok', len(m), im, (K/'remgul-glowna.zip').stat().st_size)
