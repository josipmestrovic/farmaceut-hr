<?php
/**
 * Usmjerivač za PHP ugrađeni poslužitelj.
 * Postojeće datoteke i mape (npr. /wp-admin/) poslužuje izravno,
 * ostalo ide u WordPress.
 *
 * @package Farmaceut
 */

$korijen = isset( $_SERVER['DOCUMENT_ROOT'] ) ? (string) $_SERVER['DOCUMENT_ROOT'] : '';
$putanja = parse_url( isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '/', PHP_URL_PATH );
if ( ! is_string( $putanja ) || '' === $putanja ) {
	$putanja = '/';
}

$korijen_stvarni = realpath( $korijen );
$kandidat        = realpath( $korijen . rawurldecode( $putanja ) );

if (
	'/' !== $putanja
	&& false !== $korijen_stvarni
	&& false !== $kandidat
	&& str_starts_with( $kandidat, $korijen_stvarni )
	&& ( is_file( $kandidat ) || is_dir( $kandidat ) )
) {
	return false;
}

require $korijen . '/index.php';
