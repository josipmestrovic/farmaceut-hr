<?php
/**
 * Funkcije teme Farmaceut.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registrira osnovne mogućnosti teme.
 */
function farmaceut_postavi_temu() {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support(
		'html5',
		array(
			'search-form',
			'comment-form',
			'comment-list',
			'gallery',
			'caption',
			'style',
			'script',
		)
	);
	add_theme_support( 'custom-logo' );

	register_nav_menus(
		array(
			'glavni_izbornik' => __( 'Glavni izbornik', 'farmaceut' ),
		)
	);
}
add_action( 'after_setup_theme', 'farmaceut_postavi_temu' );

/**
 * Učitava CSS teme.
 */
function farmaceut_verzija_datoteke( $relativna ) {
	$putanja = get_template_directory() . $relativna;
	return file_exists( $putanja ) ? (string) filemtime( $putanja ) : '1.0.0';
}

/**
 * Učitava tokene, osnovne stilove i komponente.
 */
function farmaceut_ucitaj_stilove() {
	$uri = get_template_directory_uri();

	wp_enqueue_style(
		'farmaceut-tokeni',
		$uri . '/assets/css/tokeni.css',
		array(),
		farmaceut_verzija_datoteke( '/assets/css/tokeni.css' )
	);
	wp_enqueue_style(
		'farmaceut-glavni',
		$uri . '/assets/css/glavni.css',
		array( 'farmaceut-tokeni' ),
		farmaceut_verzija_datoteke( '/assets/css/glavni.css' )
	);
	wp_enqueue_style(
		'farmaceut-komponente',
		$uri . '/assets/css/komponente.css',
		array( 'farmaceut-glavni' ),
		farmaceut_verzija_datoteke( '/assets/css/komponente.css' )
	);
}
add_action( 'wp_enqueue_scripts', 'farmaceut_ucitaj_stilove' );

require_once get_template_directory() . '/inc/ikone.php';
require_once get_template_directory() . '/inc/zaglavlje.php';
require_once get_template_directory() . '/inc/cijene-prikaz.php';
require_once get_template_directory() . '/inc/kartica-proizvoda.php';
require_once get_template_directory() . '/inc/homepage-podaci.php';
require_once get_template_directory() . '/inc/katalog.php';
require_once get_template_directory() . '/inc/filteri.php';
require_once get_template_directory() . '/inc/pretraga.php';
require_once get_template_directory() . '/inc/dostava-rok.php';
require_once get_template_directory() . '/inc/pdp.php';
require_once get_template_directory() . '/inc/preklop.php';
require_once get_template_directory() . '/inc/kosarica.php';
require_once get_template_directory() . '/inc/kosarica-stranica.php';
require_once get_template_directory() . '/inc/blagajna.php';
require_once get_template_directory() . '/inc/potvrda.php';
require_once get_template_directory() . '/inc/racun.php';
require_once get_template_directory() . '/inc/seo.php';
require_once get_template_directory() . '/inc/mega-izbornik.php';

/**
 * Učitava stil i skriptu zaglavlja i podnožja.
 */
function farmaceut_ucitaj_zaglavlje() {
	$uri = get_template_directory_uri();

	wp_enqueue_style(
		'farmaceut-header-footer',
		$uri . '/assets/css/header-footer.css',
		array( 'farmaceut-komponente' ),
		farmaceut_verzija_datoteke( '/assets/css/header-footer.css' )
	);

	wp_enqueue_script(
		'farmaceut-header',
		$uri . '/assets/js/header.js',
		array(),
		farmaceut_verzija_datoteke( '/assets/js/header.js' ),
		true
	);

	if ( function_exists( 'WC' ) ) {
		wp_enqueue_script( 'wc-cart-fragments' );
	}
}
add_action( 'wp_enqueue_scripts', 'farmaceut_ucitaj_zaglavlje' );

/**
 * Kartica proizvoda treba na naslovnici, popisu i pretrazi.
 */
function farmaceut_treba_karticu(): bool {
	if ( is_front_page() ) {
		return true;
	}

	if ( ! function_exists( 'is_shop' ) ) {
		return false;
	}

	return is_shop() || is_product_taxonomy() || is_search();
}

/**
 * Učitava stil i skriptu kartice proizvoda.
 */
function farmaceut_ucitaj_karticu() {
	if ( ! function_exists( 'WC' ) || ! farmaceut_treba_karticu() ) {
		return;
	}

	$uri = get_template_directory_uri();

	wp_enqueue_style(
		'farmaceut-kartica',
		$uri . '/assets/css/kartica.css',
		array( 'farmaceut-header-footer' ),
		farmaceut_verzija_datoteke( '/assets/css/kartica.css' )
	);

	wp_enqueue_script(
		'farmaceut-kartica',
		$uri . '/assets/js/kartica.js',
		array( 'jquery' ),
		farmaceut_verzija_datoteke( '/assets/js/kartica.js' ),
		true
	);

	wp_localize_script(
		'farmaceut-kartica',
		'farmaceutKartica',
		array(
			'ajax' => home_url( '/?wc-ajax=add_to_cart' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'farmaceut_ucitaj_karticu' );

/**
 * Učitava stil i skriptu naslovnice samo na početnoj.
 */
function farmaceut_ucitaj_naslovnicu() {
	if ( ! is_front_page() ) {
		return;
	}

	$uri = get_template_directory_uri();

	$ovisnosti = array( 'farmaceut-komponente', 'farmaceut-header-footer' );
	if ( wp_style_is( 'farmaceut-kartica', 'enqueued' ) || wp_style_is( 'farmaceut-kartica', 'registered' ) ) {
		$ovisnosti[] = 'farmaceut-kartica';
	}

	wp_enqueue_style(
		'farmaceut-naslovnica',
		$uri . '/assets/css/naslovnica.css',
		$ovisnosti,
		farmaceut_verzija_datoteke( '/assets/css/naslovnica.css' )
	);

	wp_enqueue_script(
		'farmaceut-naslovnica',
		$uri . '/assets/js/home-carousel.js',
		array(),
		farmaceut_verzija_datoteke( '/assets/js/home-carousel.js' ),
		true
	);

	wp_localize_script(
		'farmaceut-naslovnica',
		'farmaceutNaslovnica',
		array(
			'pauza'   => __( 'Pauziraj karusel', 'farmaceut' ),
			'pokreni' => __( 'Pokreni karusel', 'farmaceut' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'farmaceut_ucitaj_naslovnicu' );

/**
 * Stil 404 i tekstualnih stranica.
 */
function farmaceut_ucitaj_stranicu(): void {
	if ( ! is_404() && ! is_page() ) {
		return;
	}

	if ( is_page() && function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) ) {
		return;
	}

	$uri = get_template_directory_uri();
	wp_enqueue_style(
		'farmaceut-stranica',
		$uri . '/assets/css/stranica.css',
		array( 'farmaceut-komponente', 'farmaceut-header-footer' ),
		farmaceut_verzija_datoteke( '/assets/css/stranica.css' )
	);
}
add_action( 'wp_enqueue_scripts', 'farmaceut_ucitaj_stranicu', 20 );

$farmaceut_woocommerce = get_template_directory() . '/inc/woocommerce.php';
if ( file_exists( $farmaceut_woocommerce ) ) {
	require_once $farmaceut_woocommerce;
}
