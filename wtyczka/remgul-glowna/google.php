<?php
/** Miniaturka w Google (wózek i Melex w księżycu), obrazki wyróżniające, mapa zdjęć i ochrona prywatności. */
defined( 'ABSPATH' ) || exit;

/** Obrazek wyróżniający bieżącej strony: zdjęcie rodzaju wózka albo grafika firmowa. */
function remgul_go_obraz() {
	$s = remgul_pd_strona();
	if ( ! empty( $s['zdjecie'] ) ) {
		return array( REMGUL_GL_URL . 'img/' . $s['zdjecie'] . '.jpg', 1200, 900, $s['alt'] );
	}
	return array( REMGUL_GL_URL . 'img/remgul-serwis-wozkow-widlowych-i-melexow.jpg', 1200, 630, 'REMGul: serwis wózków widłowych i Melexów, tel. ' . remgul_dane( 'tel' ) );
}
/** Podmienia ikonki, obrazek wyróżniający i logo w danych dla wyszukiwarek. */
function remgul_go_glowa( $h ) {
	$k = strpos( $h, '</head>' );
	if ( false === $k ) {
		return $h;
	}
	$g = substr( $h, 0, $k );
	$i = REMGUL_GL_URL . 'img/';
	$o = remgul_go_obraz();
	$n = preg_replace( array(
		'~\s*<link rel="(?:shortcut |alternate )?icon"[^>]*>~',
		'~\s*<link rel="apple-touch-icon[^>]*>~',
		'~\s*<meta (?:property|name)="(?:og:image(?::[a-z]+)?|twitter:image)"[^>]*>~',
	), '', $g );
	if ( null === $n ) {
		return $h;
	}
	// logo i zdjęcie firmy w danych LocalBusiness
	$n = preg_replace( '~https?:(?:\\\\?/){2}[^"]*?remgul-strona\\\\?/assets\\\\?/img\\\\?/ikona-192\.png~', $i . 'ikona-512.png', $n );
	$n = preg_replace( '~https?:(?:\\\\?/){2}[^"]*?remgul-strona\\\\?/assets\\\\?/img\\\\?/udostepnianie\.jpg~', $i . 'remgul-wozek-widlowy-i-melex.jpg', $n );
	$n .= '<link rel="icon" href="' . esc_url( $i . 'ikona-48.png' ) . '" sizes="48x48" type="image/png">' . "\n"
		. '<link rel="icon" href="' . esc_url( $i . 'ikona-96.png' ) . '" sizes="96x96" type="image/png">' . "\n"
		. '<link rel="icon" href="' . esc_url( $i . 'ikona-192.png' ) . '" sizes="192x192" type="image/png">' . "\n"
		. '<link rel="apple-touch-icon" href="' . esc_url( $i . 'ikona-180.png' ) . '">' . "\n"
		. '<meta property="og:image" content="' . esc_url( $o[0] ) . '">' . "\n"
		. '<meta property="og:image:width" content="' . $o[1] . '">' . "\n"
		. '<meta property="og:image:height" content="' . $o[2] . '">' . "\n"
		. '<meta property="og:image:alt" content="' . esc_attr( $o[3] ) . '">' . "\n"
		. '<meta name="twitter:image" content="' . esc_url( $o[0] ) . '">' . "\n";
	return $n . substr( $h, $k );
}
add_action( 'template_redirect', function () {
	if ( remgul_pd_dziala() ) {
		ob_start( 'remgul_go_glowa' );
	}
}, 102 );

/* Główne zdjęcie strony. Na stronie głównej jest to wózek i Melex w księżycu. */
add_action( 'wp_head', function () {
	$s = remgul_pd_strona();
	if ( ! remgul_pd_dziala() || ( ! is_front_page() && empty( $s['zdjecie'] ) ) ) {
		return;
	}
	$u = is_front_page() ? home_url( '/' ) : remgul_pd_url( remgul_pd_klucz() );
	$o = is_front_page() ? array( REMGUL_GL_URL . 'img/remgul-wozek-widlowy-i-melex.jpg', 1200, 1200, 'Wózek widłowy i Melex, znak serwisu REMGul' ) : remgul_go_obraz();
	echo '<script type="application/ld+json">' . wp_json_encode( array(
		'@context'           => 'https://schema.org',
		'@type'              => 'WebPage',
		'@id'                => $u . '#webpage',
		'url'                => $u,
		'primaryImageOfPage' => array( '@type' => 'ImageObject', 'url' => $o[0], 'width' => $o[1], 'height' => $o[2], 'caption' => $o[3] ),
	), JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
}, 31 );

/* Zgoda na duże miniatury w wynikach. */
add_filter( 'wpseo_robots', function ( $r ) {
	return is_string( $r ) && false === strpos( $r, 'noindex' ) && false === strpos( $r, 'max-image-preview' ) ? ( $r ? $r . ', ' : '' ) . 'max-image-preview:large' : $r;
}, 20 );

/* Zdjęcia w mapie strony. */
add_filter( 'wpseo_sitemap_urlimages', function ( $o, $id ) {
	$k = (string) get_post_meta( $id, '_rg_klucz', true );
	$s = isset( remgul_pd_dane()['strony'][ $k ] ) ? remgul_pd_dane()['strony'][ $k ] : array();
	if ( 'wlaczony' === remgul_pd_tryb() && ! empty( $s['zdjecie'] ) ) {
		$o   = (array) $o;
		$o[] = array( 'src' => REMGUL_GL_URL . 'img/' . $s['zdjecie'] . '.jpg', 'title' => $s['h1'], 'alt' => $s['alt'] );
	}
	return $o;
}, 10, 2 );

/* Strona nie pokazuje komentarzy, więc ich też nie zbiera. Zgodnie z polityką prywatności. */
add_filter( 'comments_open', function ( $x ) {
	return 'wlaczony' === remgul_pd_tryb() ? false : $x;
}, 20 );
add_filter( 'pings_open', function ( $x ) {
	return 'wlaczony' === remgul_pd_tryb() ? false : $x;
}, 20 );

/* Kod potwierdzający stronę w Google Search Console (Ustawienia → Analiza SEO). */
add_action( 'wp_head', function () {
	$k = (string) get_option( 'remgul_google_kod', '' );
	if ( $k ) {
		echo '<meta name="google-site-verification" content="' . esc_attr( $k ) . '">' . "\n";
		// kod właściciela ze starej strony zostaje, żeby nie stracił dostępu; wtyczka z wyglądem pomija go, gdy widzi inny kod
		echo '<meta name="google-site-verification" content="8IZDIsOXVEup_3N3ic9IqXGruOaI4SkZJ1ylwhoY6U4">' . "\n";
	}
}, 1 );

/* Plik favicon.ico w głównym katalogu strony. Google i przeglądarki szukają go pod stałym adresem. Cudzego pliku nie rusza. */
function remgul_go_favicon() {
	$z  = REMGUL_GL_DIR . 'img/favicon.ico';
	$do = ABSPATH . 'favicon.ico';
	if ( ! file_exists( $do ) && is_readable( $z ) && is_writable( ABSPATH ) ) {
		copy( $z, $do );
	}
}
add_action( 'admin_init', 'remgul_go_favicon' );
register_deactivation_hook( REMGUL_GL_DIR . 'remgul-glowna.php', function () {
	$do = ABSPATH . 'favicon.ico';
	if ( file_exists( $do ) && md5_file( $do ) === md5_file( REMGUL_GL_DIR . 'img/favicon.ico' ) ) {
		unlink( $do );
	}
} );
