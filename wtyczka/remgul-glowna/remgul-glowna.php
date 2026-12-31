<?php
/**
 * Plugin Name: REMGul – nowa strona główna i podstrony
 * Description: Nowa strona główna, rozbudowane podstrony i pełne logo z grudnia 2026. Wyłączenie tej wtyczki od razu przywraca poprzednie strony i poprzednie logo. Działa razem z wtyczką „REMGul – wygląd strony”.
 * Version: 2.2.0
 * Requires PHP: 7.2
 * Text Domain: remgul
 */
defined( 'ABSPATH' ) || exit;

define( 'REMGUL_GL_DIR', plugin_dir_path( __FILE__ ) );
define( 'REMGUL_GL_URL', plugin_dir_url( __FILE__ ) );
require REMGUL_GL_DIR . 'podstrony.php';
require REMGUL_GL_DIR . 'google.php';
require REMGUL_GL_DIR . 'zgoda.php';
require REMGUL_GL_DIR . 'analiza.php';

/** Tryb: podglad (widzi administrator pod adresem /?nowa-glowna=1) albo wlaczony (widzą wszyscy). */
function remgul_gl_tryb() {
	return 'wlaczony' === get_option( 'remgul_glowna_tryb' ) ? 'wlaczony' : 'podglad';
}
function remgul_gl_probny() {
	return isset( $_GET['nowa-glowna'] ) && current_user_can( 'edit_others_pages' ); // phpcs:ignore
}
/** Czy bieżące żądanie to strona główna w nowym wydaniu. Bez wtyczki z wyglądem nic nie robi. */
function remgul_gl_nasza() {
	return function_exists( 'remgul_nasza' ) && function_exists( 'remgul_gora' ) && ! is_paged() && is_front_page() && ! is_home() && remgul_nasza()
		&& ( 'wlaczony' === remgul_gl_tryb() || remgul_gl_probny() ) && is_readable( REMGUL_GL_DIR . 'tresc.html' );
}

/** Treść z podstawionym telefonem, adresami podstron i zdjęć. */
function remgul_gl_tresc() {
	// tresc-1.html: wersja bez odnośników do nowych podstron, dopóki nie są włączone
	return remgul_pd_podstaw( (string) file_get_contents( REMGUL_GL_DIR . ( remgul_pd_dziala() ? 'tresc.html' : 'tresc-1.html' ) ) );
}

add_filter( 'template_include', function ( $t ) {
	if ( remgul_gl_nasza() ) {
		$GLOBALS['remgul_szablon'] = REMGUL_GL_DIR . 'szablon.php';
		return REMGUL_DIR . 'szablony/start.php';
	}
	return $t;
}, 10000 );

add_action( 'template_redirect', function () {
	if ( remgul_gl_probny() ) {
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true );
		}
		do_action( 'litespeed_control_set_nocache', 'podglad nowej strony glownej' );
		nocache_headers();
	}
}, 1 );

add_action( 'wp_enqueue_scripts', function () {
	if ( remgul_gl_nasza() ) {
		wp_enqueue_style( 'remgul-glowna', REMGUL_GL_URL . 'glowna.css', array( 'remgul' ), (string) filemtime( REMGUL_GL_DIR . 'glowna.css' ) );
		wp_enqueue_script( 'remgul' );
	}
}, 21 );
add_action( 'wp_head', function () {
	if ( remgul_gl_nasza() ) {
		echo '<link rel="preload" as="image" href="' . esc_url( REMGUL_GL_URL . 'img/wozek-widlowy-w-magazynie.jpg' ) . '" fetchpriority="high">' . "\n";
	}
}, 2 );

/* ---------- Pełne logo w nagłówku i stopce na wszystkich stronach nowego wyglądu ---------- */
function remgul_gl_logo_nowe() {
	return function_exists( 'remgul_nasza' ) && remgul_nasza() && ( 'wlaczony' === remgul_gl_tryb() || remgul_gl_probny() );
}
function remgul_gl_logo( $h ) {
	$src = '<img src="' . esc_url( REMGUL_GL_URL . 'img/logo-pelne.svg' ) . '"';
	$n   = preg_replace( array(
		'~<img src="[^"]*/remgul-strona/assets/img/logo\.svg" width="160" height="40" alt="[^"]*">~',
		'~<img src="[^"]*/remgul-strona/assets/img/logo\.svg" width="208" height="52" alt="[^"]*" loading="lazy">~',
	), array(
		$src . ' width="221" height="80" alt="REMGul, serwis i naprawa wózków widłowych, Melexów: strona główna">',
		$src . ' width="331" height="120" alt="REMGul, serwis i naprawa wózków widłowych, Melexów" loading="lazy">',
	), $h );
	return null === $n ? $h : $n;
}
add_action( 'template_redirect', function () {
	if ( remgul_gl_logo_nowe() ) {
		ob_start( 'remgul_gl_logo' );
	}
}, 100 );
add_action( 'wp_enqueue_scripts', function () {
	if ( remgul_gl_logo_nowe() ) {
		wp_enqueue_style( 'remgul-logo', REMGUL_GL_URL . 'logo.css', array( 'remgul' ), (string) filemtime( REMGUL_GL_DIR . 'logo.css' ) );
	}
}, 22 );

/* Opis w wynikach Google, tylko dla nowej strony głównej. Opis zapisany w Yoast zostaje bez zmian. */
function remgul_gl_opis( $d ) {
	return remgul_gl_nasza() ? 'Serwis i naprawa wózków widłowych wszystkich marek oraz Melexów. Sterowniki, hydraulika, baterie, części, wynajem. Stalowa Wola, Tarnobrzeg, Sandomierz.' : $d;
}
add_filter( 'wpseo_metadesc', 'remgul_gl_opis' );
add_filter( 'wpseo_opengraph_desc', 'remgul_gl_opis' );

/* ---------- Panel: Ustawienia → Nowa strona główna ---------- */
function remgul_gl_cache() {
	do_action( 'litespeed_purge_all' );
	wp_cache_flush();
}
register_activation_hook( __FILE__, function () {
	update_option( 'remgul_podstrony_tryb', 'podglad' );
	update_option( 'remgul_glowna_tryb', 'podglad' ); // włączenie wtyczki niczego jeszcze nie zmienia dla odwiedzających
} );
register_deactivation_hook( __FILE__, function () {
	update_option( 'remgul_podstrony_tryb', 'podglad' );
	if ( function_exists( 'remgul_mapa_id' ) ) {
		remgul_pd_status( 'draft' );
	}
	remgul_gl_cache();
} );

add_action( 'admin_menu', function () {
	add_options_page( 'Nowa strona główna', 'Nowa strona główna', 'manage_options', 'remgul-glowna', 'remgul_gl_panel' );
} );
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $l ) {
	array_unshift( $l, '<a href="' . esc_url( admin_url( 'options-general.php?page=remgul-glowna' ) ) . '">Włącz lub cofnij</a>' );
	return $l;
} );
add_action( 'admin_post_remgul_glowna', function () {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'Brak uprawnień.' );
	}
	check_admin_referer( 'remgul_glowna' );
	update_option( 'remgul_glowna_tryb', isset( $_POST['tryb'] ) && 'wlaczony' === $_POST['tryb'] ? 'wlaczony' : 'podglad' );
	remgul_gl_cache();
	wp_safe_redirect( admin_url( 'options-general.php?page=remgul-glowna&zapisano=1' ) );
	exit;
} );
function remgul_gl_panel() {
	$wl = 'wlaczony' === remgul_gl_tryb();
	echo '<div class="wrap"><h1>Nowa strona główna</h1>';
	if ( isset( $_GET['zapisano'] ) ) { // phpcs:ignore
		echo '<div class="notice notice-success"><p>Zapisane.</p></div>';
	}
	echo '<p><strong>Teraz odwiedzający widzą: ' . ( $wl ? 'nową stronę główną' : 'poprzednią stronę główną' ) . '.</strong></p>';
	echo '<p><a class="button" href="' . esc_url( home_url( '/?nowa-glowna=1' ) ) . '">Zobacz nową stronę główną</a></p>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="remgul_glowna"><input type="hidden" name="tryb" value="' . ( $wl ? 'podglad' : 'wlaczony' ) . '">';
	wp_nonce_field( 'remgul_glowna' );
	submit_button( $wl ? 'Przywróć poprzednią stronę główną' : 'Włącz nową stronę główną dla wszystkich' );
	echo '</form>';
	remgul_pd_panel();
	echo '</div>';
}
