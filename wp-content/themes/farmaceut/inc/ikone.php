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
 * Ispisuje SVG iz teme kao ugrađeni markup.
 *
 * Ugrađeni SVG smanjuje broj zahtjeva prema PHP poslužitelju.
 * ID-evi se prefiksiraju jer se ista ikona ponavlja na stranici.
 *
 * @param string $putanja Puna putanja do SVG datoteke.
 * @param int    $sirina  Širina.
 * @param int    $visina  Visina.
 * @param string $klasa   CSS klasa.
 * @param string $alt     Pristupačni naziv. Prazan naziv skriva ikonu od čitača.
 */
function farmaceut_ispisi_svg( $putanja, $sirina, $visina, $klasa, $alt ) {
	$svg = file_get_contents( $putanja ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- lokalna datoteka teme.
	if ( ! is_string( $svg ) || ! str_contains( $svg, '<svg' ) ) {
		return;
	}

	static $redni = 0;
	++$redni;
	$prefiks = 'farmaceut-svg-' . $redni . '-';

	$svg = preg_replace( '/<\?xml[^>]*\?>/', '', $svg );
	$svg = preg_replace( '/<script\b[^>]*>.*?<\/script>/is', '', $svg );
	$svg = preg_replace_callback(
		'/\sid="([^"]+)"/',
		static function ( $pogodak ) use ( $prefiks ) {
			return ' id="' . esc_attr( $prefiks . $pogodak[1] ) . '"';
		},
		$svg
	);
	$svg = preg_replace_callback(
		'/url\(#([^)]+)\)/',
		static function ( $pogodak ) use ( $prefiks ) {
			return 'url(#' . esc_attr( $prefiks . $pogodak[1] ) . ')';
		},
		$svg
	);
	$svg = preg_replace_callback(
		'/\s(?:xlink:)?href="#([^"]+)"/',
		static function ( $pogodak ) use ( $prefiks ) {
			return ' href="#' . esc_attr( $prefiks . $pogodak[1] ) . '"';
		},
		$svg
	);

	$atributi = sprintf(
		' class="%1$s" width="%2$d" height="%3$d" focusable="false"',
		esc_attr( trim( $klasa ) ),
		(int) $sirina,
		(int) $visina
	);
	if ( '' === $alt ) {
		$atributi .= ' aria-hidden="true"';
	} else {
		$atributi .= ' role="img" aria-label="' . esc_attr( $alt ) . '"';
	}

	$svg = preg_replace_callback(
		'/<svg\b([^>]*)>/',
		static function ( $pogodak ) use ( $atributi ) {
			$ostatak = preg_replace( '/\s(?:width|height)="[^"]*"/', '', $pogodak[1] );
			return '<svg' . $atributi . $ostatak . '>';
		},
		$svg,
		1
	);

	echo $svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG je iz datoteke teme, atributi su escapani.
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

	farmaceut_ispisi_svg( $putanja, $sirina, $visina, 'ikona', '' );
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

	if ( str_ends_with( $datoteka, '.svg' ) ) {
		farmaceut_ispisi_svg( $putanja, $sirina, $visina, $klasa, $alt );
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
