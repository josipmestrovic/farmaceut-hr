<?php
/**
 * Zajednička ljuska preklopa i toast obavijesti.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * HTML zajedničkog toasta.
 *
 * @return string
 */
function farmaceut_html_toasta(): string {
	ob_start();
	get_template_part( 'template-parts/toast' );
	return (string) ob_get_clean();
}

/**
 * HTML popupa Zašto račun.
 *
 * @return string
 */
function farmaceut_html_zasto_racun(): string {
	ob_start();
	get_template_part( 'template-parts/popup-zasto-racun' );
	return (string) ob_get_clean();
}

/**
 * Učitava stil i skriptu preklopa.
 */
function farmaceut_ucitaj_preklop() {
	$uri = get_template_directory_uri();

	wp_enqueue_style(
		'farmaceut-preklop',
		$uri . '/assets/css/preklop.css',
		array( 'farmaceut-komponente' ),
		farmaceut_verzija_datoteke( '/assets/css/preklop.css' )
	);

	wp_enqueue_script(
		'farmaceut-preklop',
		$uri . '/assets/js/preklop.js',
		array(),
		farmaceut_verzija_datoteke( '/assets/js/preklop.js' ),
		true
	);
}
add_action( 'wp_enqueue_scripts', 'farmaceut_ucitaj_preklop', 15 );
