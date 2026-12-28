<?php
/**
 * Usmjerivač za PHP ugrađeni poslužitelj.
 * Statičke datoteke teme i plugina poslužuje izravno, uključujući one
 * povezane iz repozitorija. WordPress PHP datoteke ostaju na poslužitelju.
 * Mapa bez završne kose crte preusmjerava se samo za WordPress mape.
 * Ostalo ide u WordPress index.php.
 *
 * @package Farmaceut
 */

$korijen = isset( $_SERVER['DOCUMENT_ROOT'] ) ? (string) $_SERVER['DOCUMENT_ROOT'] : '';
$zahtjev = isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '/';
$putanja = parse_url( $zahtjev, PHP_URL_PATH );
if ( ! is_string( $putanja ) || '' === $putanja ) {
	$putanja = '/';
}

$putanja = rawurldecode( $putanja );
if (
	str_contains( $putanja, "\0" )
	|| str_contains( $putanja, '\\' )
	|| ! str_starts_with( $putanja, '/' )
	|| str_starts_with( $putanja, '//' )
	|| preg_match( '#(?:^|/)\.\.(?:/|$)#', $putanja )
) {
	require $korijen . '/index.php';
	return true;
}

$datoteka = $korijen . $putanja;
$upit     = parse_url( $zahtjev, PHP_URL_QUERY );
$nastavak = ( is_string( $upit ) && '' !== $upit ) ? '?' . $upit : '';

$wordpress_mapa = (bool) preg_match( '#^/(wp-admin|wp-includes|wp-content/uploads)(/|$)#', $putanja );

if ( '/' !== $putanja && is_dir( $datoteka ) && ! str_ends_with( $putanja, '/' ) ) {
	if ( $wordpress_mapa ) {
		header( 'Location: ' . $putanja . '/' . $nastavak, true, 301 );
		return true;
	}

	require $korijen . '/index.php';
	return true;
}

if ( '/' !== $putanja && is_file( $datoteka ) ) {
	$php = (bool) preg_match( '/\.php$/i', $datoteka );
	if ( ! $php ) {
		return false;
	}

	$wordpress_php = (bool) preg_match( '#^/(index\.php|wp-[^/]+\.php|wp-admin/|wp-includes/)#', $putanja );
	if ( $wordpress_php ) {
		return false;
	}

	require $korijen . '/index.php';
	return true;
}

if ( '/' !== $putanja && is_dir( $datoteka ) && $wordpress_mapa ) {
	return false;
}

require $korijen . '/index.php';
