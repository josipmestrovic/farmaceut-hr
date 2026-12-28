<?php
/**
 * Pomoćne funkcije za ikone i slike teme.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Ispisuje ikonu iz mape assets/ikone.
 *
 * @param string $datoteka Naziv datoteke, npr. search-sm.svg.
 * @param int    $sirina   Širina u pikselima, ista kao u Figmi.
 * @param int    $visina   Visina u pikselima, ista kao u Figmi.
 */
function farmaceut_ikona( $datoteka, $sirina, $visina ) {
	$datoteka = basename( $datoteka );
	$putanja  = get_template_directory() . '/assets/ikone/' . $datoteka;

	if ( ! file_exists( $putanja ) ) {
		return;
	}

	printf(
		'<img class="ikona" src="%1$s" width="%2$d" height="%3$d" alt="" decoding="async">',
		esc_url( get_template_directory_uri() . '/assets/ikone/' . $datoteka ),
		(int) $sirina,
		(int) $visina
	);
}

/**
 * Ispisuje sliku iz mape assets/slike.
 *
 * @param string $datoteka Naziv datoteke.
 * @param int    $sirina   Širina.
 * @param int    $visina   Visina.
 * @param string $alt      Alternativni tekst.
 * @param string $klasa    CSS klasa.
 */
function farmaceut_slika( $datoteka, $sirina, $visina, $alt = '', $klasa = '' ) {
	$datoteka = basename( $datoteka );
	$putanja  = get_template_directory() . '/assets/slike/' . $datoteka;

	if ( ! file_exists( $putanja ) ) {
		return;
	}

	printf(
		'<img class="%1$s" src="%2$s" width="%3$d" height="%4$d" alt="%5$s" decoding="async">',
		esc_attr( $klasa ),
		esc_url( get_template_directory_uri() . '/assets/slike/' . $datoteka ),
		(int) $sirina,
		(int) $visina,
		esc_attr( $alt )
	);
}
