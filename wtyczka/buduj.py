"""Buduje wtyczkę remgul-glowna z podglądu strona/index.html i strona/glowna.css."""
import re, shutil, zipfile, pathlib
K = pathlib.Path(__file__).resolve().parent
ST, W = K.parent/'strona', K/'remgul-glowna'
h = (ST/'index.html').read_text(encoding='utf8')
m = h[h.index('<main id="tresc">')+len('<main id="tresc">'):h.index('</main>')]
# sekcję z telefonem i stopkę daje wtyczka z wyglądem
i = m.find('<section class="zadzwon"')
if i >= 0: m = m[:i]
def raz(a, b, ile=1):
    global m
    n = m.count(a); assert n == ile, (a, n); m = m.replace(a, b)
# odnośniki do podstron: usługi w wierszach
for n, k in {'Naprawa elektroniki':'serwis-elektronika','Instalacja elektryczna':'serwis-elektryka','Serwis mechaniczny':'serwis-mechaniczny','Hydraulika i pneumatyka':'serwis-hydrauliki','Regeneracja akumulatorów':'regeneracja-akumulatorow','Instalacje gazowe':'instalacje-gazowe','Koła i opony':'wymiana-kol','Przeglądy UDT':'przeglady-udt'}.items():
    p = re.compile(r'(<div><h3>)(%s)(</h3>)' % re.sub(' ', r'[\\s\\xa0]', n))
    m, c = p.subn(r'\1<a href="{{L:%s}}">\2</a>\3' % k, m); assert c == 1, (n, c)
# schemat: pod objawami także odnośnik do usługi
NAZ = {'serwis-hydrauliki':'Serwis hydrauliki wózków widłowych','serwis-mechaniczny':'Serwis mechaniczny wózków widłowych','serwis-elektronika':'Naprawa elektroniki wózków widłowych','serwis-elektryka':'Naprawa instalacji elektrycznej wózków','regeneracja-akumulatorow':'Regeneracja akumulatorów do wózków','instalacje-gazowe':'Instalacje gazowe w wózkach widłowych','wymiana-kol':'Wymiana kół i opon w wózkach','przeglady-udt':'Przeglądy UDT wózków widłowych'}
for k, t in NAZ.items():
    p = re.compile(r'(<div class="opis" data-cz="%s"(?: hidden)?>.*?Zadzwoń[\s\xa0]w[\s\xa0]tej[\s\xa0]sprawie</a>)' % k, re.S)
    m, c = p.subn(r'\1<a class="mocny wiecej" href="{{L:%s}}">%s</a>' % (k, t), m); assert c == 1, (k, c)
def po(sekcja, klucz, tekst):
    """Odnośnik obok przycisku z telefonem w danej sekcji."""
    global m
    a = m.index('id="%s"' % sekcja); b = m.index('</section>', a)
    p = re.compile(r'(<a class="btn[^"]*" href="tel:[^"]*">.*?</a>)', re.S)
    s, c = p.subn(r'\1<a class="mocny wiecej" href="{{L:%s}}">%s</a>' % (klucz, tekst), m[a:b], count=1); assert c == 1, sekcja
    m = m[:a] + s + m[b:]
po('baterie', 'regeneracja-akumulatorow', 'Więcej o regeneracji akumulatorów')
po('melexy', 'melexy', 'Więcej o serwisie Melexów')
po('wynajem', 'wynajem', 'Więcej o wynajmie i leasingu')
po('poradniki', 'poradniki', 'Wszystkie poradniki')
a = m.index('id="sterowniki"'); b = m.index('</section>', a)
j = m.rindex('</div></div></div></div></div>', a, b)
m = m[:j] + '</div></div><p class="wiecej-p"><a class="mocny" href="{{L:serwis-elektronika}}">Więcej o naprawie elektroniki</a></p></div></div></div>' + m[j+len('</div></div></div></div></div>'):]
a = m.index('id="teren"'); j = m.index('<p class="hasla">', a)
m = m[:j] + '<p><a class="mocny" href="{{L:kontakt}}">Kontakt i adres</a></p>' + m[j:]
# telefon, zdjęcia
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
(W/'glowna.css').write_text(s[s.index('/* Lista usług na stronie głównej */'):] + '\n' + GL + '''
/* Odnośniki do podstron */
.wiersze h3 a{color:inherit;text-decoration:none}
.wiersze h3 a:hover,.wiersze h3 a:focus-visible{text-decoration:underline;text-decoration-color:var(--zolty);text-decoration-thickness:.12em;text-underline-offset:.15em}
.opis .wiecej{display:block;width:fit-content;margin-top:.6rem}
.btn+.wiecej{display:inline-block;margin:1rem 0 0 1.4rem}
.ciemny .wiecej,.niebieski .wiecej{color:inherit}
.wiecej-p{margin:1.4rem 0 0}
@media(max-width:760px){.btn+.wiecej{display:block;width:fit-content;margin-left:0}}
''', encoding='utf8')
shutil.rmtree(W/'img', ignore_errors=True); (W/'img').mkdir()
for f in im + ['logo-pelne.svg']: shutil.copy(ST/'img'/f, W/'img'/f)
with zipfile.ZipFile(K/'remgul-glowna.zip', 'w', zipfile.ZIP_DEFLATED) as z:
    for f in sorted(W.rglob('*')):
        if f.is_file(): z.write(f, f.relative_to(K))
print('ok', len(m), im, (K/'remgul-glowna.zip').stat().st_size)
