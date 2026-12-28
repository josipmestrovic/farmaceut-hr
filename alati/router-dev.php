<?php
/**
 * Usmjerivač za PHP ugrađeni poslužitelj.
 * Postojeće datoteke i mape poslužuje izravno, uključujući temu i plugin
 * koji su povezani iz repozitorija. Mapa bez završne kose crte preusmjerava
 * se na adresu s kosom crtom. Ostalo ide u WordPress.
 *
 * @package Farmaceut
 */

$korijen = isset( $_SERVER['DOCUMENT_ROOT'] ) ? (string) $_SERVER['DOCUMENT_ROOT'] : '';
$putanja = parse_url( isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '/', PHP_URL_PATH );
if ( ! is_string( $putanja ) || '' === $putanja ) {
	$putanja = '/';
}

$putanja = rawurldecode( $putanja );
if ( str_contains( $putanja, "\0" ) || preg_match( '#(?:^|/)\.\.(?:/|$)#', $putanja ) ) {
	require $korijen . '/index.php';
	return true;
}

$datoteka = $korijen . $putanja;
if ( '/' !== $putanja && is_dir( $datoteka ) && ! str_ends_with( $putanja, '/' ) ) {
	header( 'Location: ' . $putanja . '/', true, 301 );
	return true;
}

if ( '/' !== $putanja && ( is_file( $datoteka ) || is_dir( $datoteka ) ) ) {
	return false;
}

require $korijen . '/index.php';
