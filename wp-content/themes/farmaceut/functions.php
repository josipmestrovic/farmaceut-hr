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
 * Učitava tokene, osnovne stilove, komponente i ljusku sučelja.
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
	wp_enqueue_script(
		'farmaceut-ui-shell',
		$uri . '/assets/js/ui-shell.js',
		array(),
		farmaceut_verzija_datoteke( '/assets/js/ui-shell.js' ),
		true
	);
}
add_action( 'wp_enqueue_scripts', 'farmaceut_ucitaj_stilove' );

$farmaceut_woocommerce = get_template_directory() . '/inc/woocommerce.php';
if ( file_exists( $farmaceut_woocommerce ) ) {
	require_once $farmaceut_woocommerce;
}
