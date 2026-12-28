<?php
/**
 * Usmjerivač za PHP ugrađeni poslužitelj.
 * Postojeće datoteke poslužuje izravno, ostalo ide u WordPress.
 *
 * @package Farmaceut
 */

$korijen = isset( $_SERVER['DOCUMENT_ROOT'] ) ? (string) $_SERVER['DOCUMENT_ROOT'] : '';
$putanja = parse_url( isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '/', PHP_URL_PATH );
if ( ! is_string( $putanja ) || '' === $putanja ) {
	$putanja = '/';
}

$datoteka = $korijen . $putanja;
if ( '/' !== $putanja && is_file( $datoteka ) ) {
	return false;
}

require $korijen . '/index.php';
