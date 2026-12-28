<?php
/**
 * Overlay pretrage u zaglavlju.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Popularne pretrage u overlayu, prema Figmi.
 *
 * @return string[]
 */
function farmaceut_pretraga_popularne(): array {
	return array(
		'magnezij',
		'cink',
		'vitamini',
		'probava',
		'multivitamin',
		'dijabetes',
		'imunitet',
	);
}

/**
 * Učitava stil i skriptu overlaya na svakoj stranici sa zaglavljem.
 */
function farmaceut_ucitaj_pretragu(): void {
	$uri = get_template_directory_uri();

	wp_enqueue_style(
		'farmaceut-pretraga',
		$uri . '/assets/css/pretraga.css',
		array( 'farmaceut-header-footer' ),
		farmaceut_verzija_datoteke( '/assets/css/pretraga.css' )
	);

	wp_enqueue_script(
		'farmaceut-pretraga',
		$uri . '/assets/js/pretraga.js',
		array(),
		farmaceut_verzija_datoteke( '/assets/js/pretraga.js' ),
		true
	);

	wp_localize_script(
		'farmaceut-pretraga',
		'farmaceutPretraga',
		array(
			'prijedlozi' => rest_url( 'farmaceut/v1/pretraga' ),
			'rezultati'  => home_url( '/' ),
			'popularne'  => farmaceut_pretraga_popularne(),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'farmaceut_ucitaj_pretragu', 20 );
