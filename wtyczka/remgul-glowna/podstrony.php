<?php
/** Rozbudowane podstrony: usługi, rodzaje wózków widłowych, poradniki i miasta. Treść jest w podstrony.json. */
defined( 'ABSPATH' ) || exit;

function remgul_pd_dane() {
	static $d = null;
	if ( null === $d ) {
		$d = json_decode( (string) file_get_contents( REMGUL_GL_DIR . 'podstrony.json' ), true );
		$d = is_array( $d ) && ! empty( $d['strony'] ) ? $d : array( 'strony' => array(), 'menu' => '', 'stopka' => '' );
	}
	return $d;
}
function remgul_pd_tryb() {
	return 'wlaczony' === get_option( 'remgul_podstrony_tryb' ) ? 'wlaczony' : 'podglad';
}
/** Czy odwiedzający dostaje nowe podstrony, menu i stopkę. */
function remgul_pd_dziala() {
	return function_exists( 'remgul_nasza' ) && remgul_nasza() && remgul_pd_dane()['strony'] && ( 'wlaczony' === remgul_pd_tryb() || remgul_gl_probny() );
}
/** Klucz bieżącej podstrony, jeśli ma nową treść. */
function remgul_pd_klucz() {
	static $k = null;
	if ( null !== $k ) {
		return $k;
	}
	$k = '';
	if ( remgul_pd_dziala() && ! is_front_page() && ! is_paged() ) {
		$x = is_home() ? 'poradniki' : ( is_singular( array( 'page', 'post' ) ) ? (string) get_post_meta( get_queried_object_id(), '_rg_klucz', true ) : '' );
		$k = isset( remgul_pd_dane()['strony'][ $x ] ) ? $x : '';
	}
	return $k;
}
function remgul_pd_strona() {
	$k = remgul_pd_klucz();
	return $k ? remgul_pd_dane()['strony'][ $k ] : array();
}
function remgul_pd_url( $k ) {
	if ( 'start' === $k ) {
		$u = home_url( '/' );
	} elseif ( remgul_gl_probny() ) { // w podglądzie prowadzą także do szkiców
		$id = remgul_id( $k );
		$u  = ! $id ? home_url( '/' ) : ( 'publish' === get_post_status( $id ) ? get_permalink( $id ) : add_query_arg( 'post' === get_post_type( $id ) ? 'p' : 'page_id', $id, home_url( '/' ) ) );
	} else {
		$u = remgul_url( $k );
	}
	return remgul_gl_probny() ? add_query_arg( 'nowa-glowna', '1', $u ) : $u;
}
function remgul_pd_podstaw( $h ) {
	if ( function_exists( 'remgul_zg_dziala' ) && remgul_zg_dziala() ) {
		if ( 'polityka-prywatnosci' === remgul_pd_klucz() ) {
			$h = remgul_zg_polityka( $h );
		}
		$h = str_replace( '<!--zg-->', '<p><button type="button" class="zg-zmien">Ustawienia cookies</button></p>', $h );
	}
	$h = strtr( $h, array(
		'{{IMG}}' => esc_url( REMGUL_GL_URL . 'img/' ),
		'{{TEL}}' => esc_attr( remgul_tel_href() ),
		'{{NR}}'  => esc_html( remgul_dane( 'tel' ) ),
		'{{ROK}}' => esc_html( wp_date( 'Y' ) ),
	) );
	return preg_replace_callback( '~\{\{L:([a-z-]+)\}\}~', function ( $m ) {
		return esc_url( remgul_pd_url( $m[1] ) );
	}, $h );
}

add_filter( 'template_include', function ( $t ) {
	if ( remgul_pd_klucz() ) {
		$GLOBALS['remgul_szablon'] = REMGUL_GL_DIR . 'szablon-podstrony.php';
		return REMGUL_DIR . 'szablony/start.php';
	}
	return $t;
}, 10001 );
add_action( 'wp_enqueue_scripts', function () {
	if ( ! remgul_pd_dziala() ) {
		return;
	}
	if ( remgul_pd_klucz() ) {
		wp_enqueue_style( 'remgul-glowna', REMGUL_GL_URL . 'glowna.css', array( 'remgul' ), (string) filemtime( REMGUL_GL_DIR . 'glowna.css' ) );
	}
	wp_enqueue_style( 'remgul-podstrony', REMGUL_GL_URL . 'podstrony.css', array( 'remgul' ), (string) filemtime( REMGUL_GL_DIR . 'podstrony.css' ) );
}, 23 );

/* Nowe menu i stopka na wszystkich stronach. */
function remgul_pd_ramka( $h ) {
	$d    = remgul_pd_dane();
	$s    = remgul_pd_strona();
	$dz   = $s ? remgul_pd_klucz() : '';
	$dz   = $s && 'poradnik' === $s['typ'] ? 'poradniki' : ( $s && 'wozek' === $s['typ'] ? 'wozki-widlowe' : ( $s && 'uslugi' === $s['plik'] ? 'uslugi' : $dz ) );
	$menu = $dz ? str_replace( 'href="{{L:' . $dz . '}}"', 'href="{{L:' . $dz . '}}" aria-current="page"', $d['menu'] ) : $d['menu'];
	foreach ( array(
		'~(<nav aria-label="Główne">).*?(</nav>)~su' => remgul_pd_podstaw( $menu ),
		'~()<footer class="dol">.*?</footer>()~su'   => remgul_pd_podstaw( $d['stopka'] ),
	) as $w => $na ) {
		$n = preg_replace_callback( $w, function ( $m ) use ( $na ) {
			return $m[1] . $na . $m[2];
		}, $h, 1 );
		$h = null === $n ? $h : $n;
	}
	return $h;
}
add_action( 'template_redirect', function () {
	if ( remgul_pd_dziala() ) {
		ob_start( 'remgul_pd_ramka' );
	}
}, 101 );

/* Tytuły i opisy w wynikach Google. To, co zapisano w Yoast, zostaje w bazie bez zmian. */
foreach ( array( 'wpseo_title' => 'title', 'wpseo_opengraph_title' => 'title', 'pre_get_document_title' => 'title', 'wpseo_metadesc' => 'opis', 'wpseo_opengraph_desc' => 'opis' ) as $remgul_f => $remgul_p ) {
	add_filter( $remgul_f, function ( $x ) use ( $remgul_p ) {
		$s = did_action( 'wp' ) ? remgul_pd_strona() : array();
		if ( ! $s && 'title' === $remgul_p && did_action( 'wp' ) && remgul_pd_dziala() && is_front_page() ) {
			return 'Serwis wózków widłowych REMGUL Leszek Gul, naprawa i części'; // miasta mają własne podstrony, więc tytuł strony głównej ich nie powtarza
		}
		return $s ? $s[ $remgul_p ] : $x;
	}, 20 );
}

/* Dane dla wyszukiwarek: pytania, a na stronach, których nie opisuje wtyczka z wyglądem, także usługa i ścieżka. */
add_action( 'wp_head', function () {
	$s = remgul_pd_strona();
	if ( ! $s ) {
		return;
	}
	$g = array();
	$u = remgul_pd_url( remgul_pd_klucz() );
	if ( in_array( $s['typ'], array( 'wozek', 'miasto' ), true ) || 'sprzedaz' === remgul_pd_klucz() ) {
		$g[] = array(
			'@type'       => 'Service',
			'name'        => $s['h1'],
			'description' => $s['opis'],
			'url'         => $u,
			'provider'    => array( '@id' => home_url( '/#firma' ) ),
			'areaServed'  => 'miasto' === $s['typ'] ? array( $s['nazwa'] ) : array( 'Stalowa Wola', 'Tarnobrzeg', 'Sandomierz' ),
		);
	}
	if ( 'wozek' === $s['typ'] ) {
		$g[] = array(
			'@type'           => 'BreadcrumbList',
			'itemListElement' => array(
				array( '@type' => 'ListItem', 'position' => 1, 'name' => 'Wózki widłowe', 'item' => remgul_pd_url( 'wozki-widlowe' ) ),
				array( '@type' => 'ListItem', 'position' => 2, 'name' => $s['nazwa'], 'item' => $u ),
			),
		);
	}
	if ( $s['faq'] ) {
		$g[] = array( '@type' => 'FAQPage', 'mainEntity' => array_map( function ( $q ) {
			return array( '@type' => 'Question', 'name' => $q[0], 'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $q[1] ) );
		}, $s['faq'] ) );
	}
	if ( $g ) {
		echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $g ), JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
	}
}, 30 );

/* ---------- Brakujące strony w WordPressie ---------- */
function remgul_pd_zrobione() {
	return array_filter( array_map( 'intval', (array) get_option( 'remgul_podstrony_id', array() ) ) );
}
/** Tworzy szkice stron, których jeszcze nie ma. Istniejących nie rusza. Zwraca liczbę nowych. */
function remgul_pd_przygotuj() {
	$ids = remgul_pd_zrobione();
	$ile = 0;
	remgul_mapa_id( true );
	$nr = 0;
	foreach ( remgul_pd_dane()['strony'] as $k => $s ) {
		$nr++;
		if ( empty( $s['slug'] ) || remgul_id( $k ) ) {
			continue;
		}
		$id = wp_insert_post( wp_slash( array(
			'post_type'    => 'poradnik' === $s['typ'] ? 'post' : 'page',
			'post_status'  => 'draft',
			'post_title'   => $s['h1'],
			'post_name'    => $s['slug'],
			'post_excerpt' => $s['zajawka'],
			'post_content' => '<p>' . $s['opis'] . '</p>',
			'post_parent'  => $s['rodzic'] ? remgul_id( $s['rodzic'] ) : 0,
			'menu_order'   => 100 + $nr,
			'meta_input'   => array( '_rg_klucz' => $k, '_rg_nazwa' => $s['nazwa'], '_rg_rysunek' => $s['rysunek'] ),
		) ), true );
		if ( ! is_wp_error( $id ) && $id ) {
			$ids[] = $id;
			$ile++;
			update_option( 'remgul_podstrony_id', $ids, false );
			remgul_mapa_id( true );
		}
	}
	return $ile;
}
/** Publikuje albo chowa do szkiców tylko strony utworzone przez tę wtyczkę. */
function remgul_pd_status( $status ) {
	foreach ( remgul_pd_zrobione() as $id ) {
		$jest = get_post_status( $id );
		if ( $jest && $jest !== $status && in_array( $jest, array( 'publish', 'draft' ), true ) ) {
			wp_update_post( array( 'ID' => $id, 'post_status' => $status ) );
		}
	}
	remgul_mapa_id( true );
}
add_action( 'admin_post_remgul_podstrony', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Brak uprawnień.' );
	}
	check_admin_referer( 'remgul_podstrony' );
	$co = isset( $_POST['co'] ) ? sanitize_key( $_POST['co'] ) : '';
	if ( 'przygotuj' === $co || 'wlaczony' === $co ) {
		remgul_pd_przygotuj();
	}
	if ( 'przygotuj' === $co && 'wlaczony' === remgul_pd_tryb() ) { // podstrony już działają: nowe od razu publikuje
		$co = 'wlaczony';
	}
	if ( 'wlaczony' === $co ) {
		remgul_pd_status( 'publish' );
		update_option( 'remgul_podstrony_tryb', 'wlaczony' );
	} elseif ( 'podglad' === $co ) {
		update_option( 'remgul_podstrony_tryb', 'podglad' );
		remgul_pd_status( 'draft' );
	}
	remgul_gl_cache();
	wp_safe_redirect( admin_url( 'options-general.php?page=remgul-glowna&zapisano=1' ) );
	exit;
} );
function remgul_pd_panel() {
	$wl    = 'wlaczony' === remgul_pd_tryb();
	$braki = array();
	foreach ( remgul_pd_dane()['strony'] as $k => $s ) {
		if ( ! remgul_id( $k ) ) {
			$braki[] = $s['nazwa'];
		}
	}
	$guzik = function ( $co, $t, $kl ) {
		return '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline-block;margin-right:8px"><input type="hidden" name="action" value="remgul_podstrony"><input type="hidden" name="co" value="' . esc_attr( $co ) . '">' . wp_nonce_field( 'remgul_podstrony', '_wpnonce', true, false ) . '<button class="button ' . $kl . '">' . esc_html( $t ) . '</button></form>';
	};
	echo '<hr><h2>Rozbudowane podstrony, menu i stopka</h2><p><strong>Teraz odwiedzający widzą: ' . ( $wl ? 'nowe podstrony' : 'poprzednie podstrony' ) . '.</strong></p>';
	echo '<p>Treść nowych podstron jest we wtyczce. Poprzednia treść została w Stronach i we Wpisach. Po cofnięciu nowe strony wracają do szkiców.</p>';
	echo $braki ? '<p id="rg-braki">Do utworzenia: ' . count( $braki ) . '.</p>' . $guzik( 'przygotuj', $wl ? 'Dodaj brakujące strony' : 'Przygotuj szkice do podglądu', '' ) : '<p><a class="button" href="' . esc_url( home_url( '/?nowa-glowna=1' ) ) . '">Zobacz podgląd</a></p>'; // phpcs:ignore
	echo $wl ? $guzik( 'podglad', 'Przywróć poprzednie podstrony', '' ) : $guzik( 'wlaczony', 'Włącz nowe podstrony dla wszystkich', 'button-primary' ); // phpcs:ignore
}
