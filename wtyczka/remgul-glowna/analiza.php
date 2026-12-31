<?php
/** Panel „Analiza SEO”: przegląda wszystkie podstrony w przeglądarce administratora i pokazuje, co poprawić. */
defined( 'ABSPATH' ) || exit;

add_action( 'admin_menu', function () {
	add_menu_page( 'Analiza SEO', 'Analiza SEO', 'manage_options', 'remgul-analiza', 'remgul_an_panel', 'dashicons-chart-bar', 81 );
} );
add_action( 'admin_post_remgul_google', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Brak uprawnień.' );
	}
	check_admin_referer( 'remgul_google' );
	$k = isset( $_POST['kod'] ) ? sanitize_text_field( wp_unslash( $_POST['kod'] ) ) : '';
	if ( isset( $_POST['kod'] ) && preg_match( '~content=["\']([^"\']+)~', wp_unslash( $_POST['kod'] ), $m ) ) { // phpcs:ignore
		$k = $m[1];
	}
	update_option( 'remgul_google_kod', preg_replace( '~[^A-Za-z0-9_\-]~', '', $k ) );
	remgul_gl_cache();
	wp_safe_redirect( admin_url( 'admin.php?page=remgul-analiza&zapisano=1' ) );
	exit;
} );
/** Adres i fraza każdej strony. */
function remgul_an_lista() {
	$l = array( array( 'n' => 'Strona główna', 'u' => home_url( '/' ), 'f' => 'serwis wózków widłowych' ) );
	foreach ( remgul_pd_dane()['strony'] as $k => $s ) {
		$id = remgul_id( $k );
		if ( $id && 'publish' === get_post_status( $id ) ) {
			$l[] = array( 'n' => $s['nazwa'], 'u' => get_permalink( $id ), 'f' => isset( $s['fraza'] ) ? $s['fraza'] : $s['h1'] );
		}
	}
	return $l;
}
function remgul_an_panel() {
	$kod = (string) get_option( 'remgul_google_kod', '' );
	?>
<div class="wrap" id="rga"><h1>Analiza SEO</h1>
<?php if ( isset( $_GET['zapisano'] ) ) : // phpcs:ignore ?><div class="notice notice-success"><p>Zapisane.</p></div><?php endif; ?>
<p>Panel otwiera każdą podstronę tak, jak widzi ją gość i Google, i sprawdza jej budowę. Niczego na stronie nie zmienia.</p>
<p><button class="button button-primary" id="rga-start">Sprawdź wszystkie strony</button> <span id="rga-stan" aria-live="polite"></span></p>
<div id="rga-sum"></div>
<table class="widefat striped" id="rga-tab" hidden><thead><tr><th>Ocena</th><th>Strona</th><th>Fraza i pozycja</th><th>Tytuł</th><th>Opis</th><th>Słowa</th><th>Linki do niej</th><th>Do poprawy</th></tr></thead><tbody></tbody></table>
<h2>Pozycje w Google</h2>
<p>Prawdziwe pozycje, liczbę wyświetleń i kliknięć pokazuje tylko Google Search Console. Jest bezpłatna. Dodaj w niej adres <strong><?php echo esc_html( home_url( '/' ) ); ?></strong>, wybierz potwierdzenie „Tag HTML” i wklej tu otrzymany kod. Potem wróć do Google i kliknij „Zweryfikuj”.</p>
<p><a class="button" href="https://search.google.com/search-console/welcome" target="_blank" rel="noopener">Otwórz Google Search Console</a></p>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="remgul_google"><?php wp_nonce_field( 'remgul_google' ); ?>
<p><label for="rga-kod">Kod z Google</label><br><input type="text" id="rga-kod" name="kod" class="regular-text" value="<?php echo esc_attr( $kod ); ?>"> <button class="button">Zapisz kod</button></p></form>
<h2>Google Analytics</h2>
<?php if ( isset( $_GET['zly_ga'] ) ) : // phpcs:ignore ?><div class="notice notice-error inline"><p>To nie wygląda na identyfikator Analytics. Powinien zaczynać się od „G-”.</p></div><?php endif; ?>
<p>Wklej identyfikator pomiaru, na przykład G-ABC1234567. Strona zapyta wtedy odwiedzających o zgodę i dopiero po niej włączy statystyki. Polityka prywatności zmieni się sama. Puste pole wyłącza Analytics.</p>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="remgul_ga"><?php wp_nonce_field( 'remgul_ga' ); ?>
<p><label for="rga-ga">Identyfikator pomiaru</label><br><input type="text" id="rga-ga" name="ga" class="regular-text" value="<?php echo esc_attr( (string) get_option( 'remgul_ga_id', '' ) ); ?>"> <button class="button">Zapisz identyfikator</button></p></form>
<p>Mapa strony do wklejenia w Search Console: <code><?php echo esc_html( home_url( '/sitemap_index.xml' ) ); ?></code></p>
<style>#rga td,#rga th{vertical-align:top}#rga .oc{display:inline-block;min-width:2.4em;padding:3px 6px;text-align:center;font-weight:700;color:#fff;background:#1a7f37}#rga .oc.s{background:#9a6700}#rga .oc.z{background:#b32d2e}#rga td ul{margin:0;list-style:disc inside}#rga-sum{margin:12px 0}#rga td small{color:#50575e}</style>
<script>
(function(){
var L=<?php echo wp_json_encode( remgul_an_lista(), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG ); ?>;
var b=document.getElementById('rga-start'),st=document.getElementById('rga-stan'),tab=document.getElementById('rga-tab'),tb=tab.tBodies[0],sum=document.getElementById('rga-sum');
function czysty(u){var x=new URL(u,location.origin);return x.origin+x.pathname}
function proste(t){return t.toLowerCase().replace(/ł/g,'l').normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/[^a-z0-9 ]+/g,' ')}
/* polska odmiana: porównuje początki słów */
function ma(t,f){var c=proste(t).split(/\s+/);return proste(f).split(/\s+/).filter(function(s){return s.length>2}).every(function(s){var r=s.slice(0,s.length>6?5:s.length>4?4:3);return c.some(function(x){return x.indexOf(r)===0})})}
function el(n,t){var e=document.createElement(n);if(t!=null)e.textContent=t;return e}
async function jedna(p){
  var w={p:p,b:[],l:[]};
  try{
    var r=await fetch(p.u,{credentials:'omit'});w.kod=r.status;
    var d=new DOMParser().parseFromString(await r.text(),'text/html');
    var q=function(s,a){var e=d.querySelector(s);return e?(a?e.getAttribute(a)||'':e.textContent):''};
    w.t=q('title').trim();w.o=q('meta[name="description"]','content').trim();
    var h=[].map.call(d.querySelectorAll('h1'),function(e){return e.textContent.trim()}),m=d.querySelector('main')||d.body;
    m.querySelectorAll('script,style').forEach(function(e){e.remove()});
    w.s=m.textContent.split(/\s+/).filter(Boolean).length;
    var bez=[].filter.call(d.querySelectorAll('img'),function(e){return !(e.getAttribute('alt')||'').trim()}).length;
    if(r.status!==200)w.b.push([40,'Strona zwraca kod '+r.status]);
    if(!w.t)w.b.push([25,'Brak tytułu']);else if(w.t.length>65)w.b.push([6,'Tytuł jest za długi']);else if(w.t.length<30)w.b.push([6,'Tytuł jest krótki']);
    if(!w.o)w.b.push([15,'Brak opisu']);else if(w.o.length>160)w.b.push([4,'Opis jest za długi']);else if(w.o.length<80)w.b.push([4,'Opis jest krótki']);
    if(h.length!==1)w.b.push([12,'Nagłówków H1: '+h.length+', powinien być jeden']);
    if(w.t&&!ma(w.t,p.f))w.b.push([8,'Frazy nie ma w tytule']);
    if(h.length&&!ma(h.join(' '),p.f))w.b.push([6,'Frazy nie ma w nagłówku H1']);
    if(w.s<300&&!/polityka|kontakt|poradniki/.test(p.u))w.b.push([8,'Mało tekstu']);
    if(bez)w.b.push([5,'Obrazki bez opisu alt: '+bez]);
    if(/noindex/i.test(q('meta[name="robots"]','content')))w.b.push([40,'Strona ma zakaz pokazywania w Google']);
    var k=q('link[rel="canonical"]','href');if(!k)w.b.push([6,'Brak adresu kanonicznego']);else if(k!==p.u)w.b.push([20,'Adres kanoniczny wskazuje inną stronę']);
    if(!d.querySelector('script[type="application/ld+json"]'))w.b.push([4,'Brak danych strukturalnych']);
    if(!q('meta[property="og:image"]','content'))w.b.push([3,'Brak obrazka wyróżniającego']);
    var z={};[].forEach.call(d.querySelectorAll('a[href]'),function(e){var u=e.getAttribute('href');if(/^http:/.test(u)&&u.indexOf(location.host)>0)w.http=1;try{var x=new URL(u,p.u);if(x.host===location.host&&/^http/.test(x.protocol)&&!/\/wp-/.test(x.pathname))z[x.origin+x.pathname]=1}catch(_){}} );
    if(w.http)w.b.push([10,'Są linki do adresu http zamiast https']);
    w.l=Object.keys(z);
  }catch(e){w.b.push([50,'Nie udało się otworzyć strony'])}
  return w;
}
b.addEventListener('click',async function(){
  b.disabled=true;tb.textContent='';tab.hidden=true;sum.textContent='';
  var W=[],i=0,n=0;
  async function rob(){while(i<L.length){var k=i++;W[k]=await jedna(L[k]);st.textContent='Sprawdzone: '+(++n)+' z '+L.length}}
  await Promise.all([rob(),rob(),rob(),rob()]);
  var do_={},ty={},op={};
  W.forEach(function(w){w.l.forEach(function(u){if(u!==czysty(w.p.u))do_[u]=(do_[u]||0)+1});if(w.t)ty[w.t]=(ty[w.t]||0)+1;if(w.o)op[w.o]=(op[w.o]||0)+1});
  var zn={};L.forEach(function(p){zn[czysty(p.u)]=1});
  var inne=Object.keys(do_).filter(function(u){return !zn[u]}),zle=[];
  await Promise.all(inne.slice(0,60).map(async function(u){try{var r=await fetch(u,{credentials:'omit'});if(!r.ok)zle.push(u)}catch(e){zle.push(u)}}));
  var razem=0;
  W.forEach(function(w){
    if(ty[w.t]>1)w.b.push([12,'Taki sam tytuł ma inna strona']);if(op[w.o]>1)w.b.push([8,'Taki sam opis ma inna strona']);
    w.d=do_[czysty(w.p.u)]||0;if(!w.d)w.b.push([10,'Żadna strona do niej nie linkuje']);
    w.l.forEach(function(u){if(zle.indexOf(u)>=0)w.b.push([10,'Niedziałający link: '+u])});
    w.oc=Math.max(0,100-w.b.reduce(function(a,x){return a+x[0]},0));razem+=w.oc});
  W.sort(function(a,c){return a.oc-c.oc});
  W.forEach(function(w){
    var r=tb.insertRow(),c=r.insertCell(),o=el('span',w.oc);o.className='oc'+(w.oc<60?' z':w.oc<85?' s':'');c.appendChild(o);
    c=r.insertCell();var a=el('a',w.p.n);a.href=w.p.u;a.target='_blank';a.rel='noopener';c.appendChild(a);
    c=r.insertCell();c.appendChild(document.createTextNode(w.p.f));c.appendChild(el('br'));a=el('a','Zobacz w Google');a.href='https://www.google.pl/search?hl=pl&gl=pl&num=20&q='+encodeURIComponent(w.p.f);a.target='_blank';a.rel='noopener noreferrer';c.appendChild(a);
    c=r.insertCell();c.textContent=w.t||'';c.appendChild(el('br'));c.appendChild(el('small',(w.t||'').length+' znaków'));
    c=r.insertCell();c.textContent=w.o||'';c.appendChild(el('br'));c.appendChild(el('small',(w.o||'').length+' znaków'));
    r.insertCell().textContent=w.s||0;r.insertCell().textContent=w.d;
    c=r.insertCell();if(!w.b.length)c.textContent='Nic';else{var u=el('ul');w.b.forEach(function(x){u.appendChild(el('li',x[1]))});c.appendChild(u)}
  });
  tab.hidden=false;
  sum.appendChild(el('p','Średnia ocena: '+Math.round(razem/W.length)+' na 100. Stron: '+W.length+'. Stron bez uwag: '+W.filter(function(w){return !w.b.length}).length+'. Niedziałających linków: '+zle.length+'.'));
  sum.appendChild(el('p','Ocena dotyczy budowy strony. To nie jest pozycja w Google.'));
  st.textContent='Gotowe.';b.disabled=false;
});
})();
</script></div>
	<?php
}
