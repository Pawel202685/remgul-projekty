<?php
/** Google Analytics tylko za zgodą odwiedzającego. Bez wpisanego identyfikatora ten plik nic nie dodaje do strony. */
defined( 'ABSPATH' ) || exit;

function remgul_zg_id() {
	$i = (string) get_option( 'remgul_ga_id', '' );
	return preg_match( '~^G-[A-Z0-9]{6,14}$~', $i ) ? $i : '';
}
function remgul_zg_dziala() {
	return remgul_zg_id() && remgul_pd_dziala();
}
add_action( 'admin_post_remgul_ga', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Brak uprawnień.' );
	}
	check_admin_referer( 'remgul_ga' );
	$i  = isset( $_POST['ga'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_POST['ga'] ) ) ) : '';
	$ok = '' === $i || preg_match( '~^G-[A-Z0-9]{6,14}$~', $i );
	if ( $ok ) {
		update_option( 'remgul_ga_id', $i );
		if ( $i && ! get_option( 'remgul_ga_od' ) ) {
			update_option( 'remgul_ga_od', wp_date( 'j F Y' ) );
		}
		remgul_gl_cache();
	}
	wp_safe_redirect( admin_url( 'admin.php?page=remgul-analiza&' . ( $ok ? 'zapisano=1' : 'zly_ga=1' ) ) );
	exit;
} );

/* Polityka prywatności opisuje statystyki dopiero wtedy, gdy działają. */
function remgul_zg_polityka( $h ) {
	if ( ! remgul_zg_dziala() ) {
		return $h;
	}
	$z = array(
		'~<p[^>]*>Najkrócej:.*?</p>~su' => '<p>Najkrócej: statystyki odwiedzin włączamy tylko za Twoją zgodą. Na stronie nie ma reklam ani formularzy. Dane, które podajesz telefonicznie lub e-mailem, służą nam do kontaktu i wykonania usługi.</p>',
		'~(<tr>(?:(?!</tr>).)*Przeglądasz(?:(?!</tr>).)*</tr>)~su' => '$1<tr><td>Zgadzasz się na statystyki</td><td>Identyfikator z pliku cookie, odwiedzane podstrony, rodzaj urządzenia i przeglądarki, przybliżona lokalizacja, kliknięcie numeru telefonu</td><td>Statystyki odwiedzin i poprawianie strony: Twoja zgoda (art. 6 ust. 1 lit. a RODO)</td></tr>',
		'~(<h2[^>]*>Pliki[\s\x{00a0}]cookies</h2>).*?(?=<h2)~su' => '$1<p>Pliki cookies to małe pliki, które strona może zapisać w przeglądarce. Do zwykłego przeglądania remgul.pl nie są potrzebne.</p>'
			. '<p>Jeśli się zgodzisz, włączymy Google Analytics, czyli statystyki odwiedzin firmy Google. Zapisze on pliki cookies o nazwach zaczynających się od „_ga”, ważne do 13 miesięcy. Bez zgody Google Analytics w ogóle się nie wczytuje, a strona działa tak samo. Nie używamy cookies reklamowych.</p>'
			. '<p>Twój wybór zapamiętujemy w przeglądarce na 12 miesięcy. Możesz go zmienić w każdej chwili: <button type="button" class="zg-zmien">otwórz ustawienia cookies</button>. Wycofanie zgody nie wpływa na to, co działo się wcześniej.</p>'
			. '<p>Dane statystyczne przetwarza dla nas Google Ireland Limited. Mogą trafić także do USA, na podstawie decyzji Komisji Europejskiej o ochronie danych między UE a USA lub standardowych klauzul umownych. Więcej: <a href="https://policies.google.com/technologies/partner-sites?hl=pl">jak Google wykorzystuje dane</a>.</p>'
			. '<p>Techniczne pliki cookies pojawiają się tylko u osób, które logują się do panelu administracyjnego.</p>',
		'~(od[\s\x{00a0}])31[\s\x{00a0}]grudnia[\s\x{00a0}]2026(?=[\s\x{00a0}]r\.)~u' => '${1}' . get_option( 'remgul_ga_od', '31 grudnia 2026' ),
	);
	$n = preg_replace( array_keys( $z ), array_values( $z ), $h );
	return null === $n ? $h : $n;
}

add_action( 'wp_footer', function () {
	if ( ! remgul_zg_dziala() || is_user_logged_in() ) { // własnych wejść administratora nie liczymy
		return;
	}
	?>
<div class="zgoda" id="zgoda" role="dialog" aria-labelledby="zg-t" aria-describedby="zg-o" hidden><div><p id="zg-t"><strong>Czy możemy liczyć odwiedziny?</strong></p><p id="zg-o">Za Twoją zgodą włączymy Google Analytics. Dzięki temu wiemy, które strony pomagają. <a href="<?php echo esc_url( remgul_pd_url( 'polityka-prywatnosci' ) ); ?>">Polityka prywatności</a></p></div><p class="zg-p"><button type="button" data-zg="nie">Nie zgadzam się</button><button type="button" data-zg="tak">Zgadzam się</button></p></div>
<script>
(function(){
var G=<?php echo wp_json_encode( remgul_zg_id() ); ?>,K='remgul_zgoda',o=document.getElementById('zgoda'),wl=false;
function czytaj(){try{var z=JSON.parse(localStorage.getItem(K));return z&&Date.now()-z.d<31536e6?z.w:''}catch(e){return ''}}
function ga(){if(wl)return;wl=true;window.dataLayer=window.dataLayer||[];window.gtag=function(){dataLayer.push(arguments)};
gtag('consent','default',{ad_storage:'denied',ad_user_data:'denied',ad_personalization:'denied',analytics_storage:'granted'});
gtag('js',new Date());gtag('config',G,{cookie_expires:34128000,allow_google_signals:false,allow_ad_personalization_signals:false});
var s=document.createElement('script');s.async=true;s.src='https://www.googletagmanager.com/gtag/js?id='+G;document.head.appendChild(s)}
function czysc(){document.cookie.split(';').forEach(function(c){var n=c.split('=')[0].trim();if(/^_ga/.test(n))['',location.hostname,'.'+location.hostname].forEach(function(d){document.cookie=n+'=;expires=Thu, 01 Jan 1970 00:00:00 GMT;path=/'+(d?';domain='+d:'')})})}
function pokaz(f){o.hidden=false;document.documentElement.classList.add('ze-zgoda');if(f)o.querySelector('button').focus()}
o.addEventListener('click',function(e){var b=e.target.closest('[data-zg]');if(!b)return;var w=b.getAttribute('data-zg');
try{localStorage.setItem(K,JSON.stringify({w:w,d:Date.now()}))}catch(x){}
o.hidden=true;document.documentElement.classList.remove('ze-zgoda');if(w==='tak')ga();else{czysc();if(wl)location.reload()}});
document.addEventListener('click',function(e){if(e.target.closest('.zg-zmien')){e.preventDefault();pokaz(true)}
var t=e.target.closest('a[href^="tel:"]');if(t&&wl)gtag('event','klikniecie_telefonu',{strona:location.pathname})});
var w=czytaj();if(w==='tak')ga();else if(!w)pokaz(false);
})();
</script>
	<?php
}, 5 );
