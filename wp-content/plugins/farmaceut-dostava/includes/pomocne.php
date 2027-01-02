<?php
/**
 * Javne funkcije dostave za temu.
 *
 * @package Farmaceut_Dostava
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Je li identifikator stope dostava u paketomat.
 *
 * @param string $id Rate id.
 * @param string $naziv Rate label.
 * @return bool
 */
function farmaceut_dostava_je_paketomat( string $id, string $naziv = '' ): bool {
	if ( str_starts_with( $id, 'farmaceut_paketomat' ) ) {
		return true;
	}
	$tekst = strtolower( $id . ' ' . $naziv );
	return str_contains( $tekst, 'paketomat' ) || str_contains( $tekst, 'parcel-locker' );
}

/**
 * Odabrani paketomat iz sesije.
 *
 * @return array<string,mixed>|null
 */
function farmaceut_dostava_odabrani_paketomat(): ?array {
	if ( ! function_exists( 'WC' ) || ! WC()->session ) {
		return null;
	}
	$id = (string) WC()->session->get( 'farmaceut_paketomat_id' );
	return Farmaceut_Dostava_Paketomati::jedan( $id );
}

/**
 * Sprema paketomat u sesiju ako postoji na popisu.
 *
 * @param string $id Locker id.
 * @return array<string,mixed>|null
 */
function farmaceut_dostava_spremi_odabir( string $id ): ?array {
	$mjesto = Farmaceut_Dostava_Paketomati::jedan( $id );
	if ( ! $mjesto || ! WC()->session ) {
		return null;
	}
	WC()->session->set( 'farmaceut_paketomat_id', (string) $mjesto['id'] );
	WC()->session->set( 'farmaceut_paketomat', Farmaceut_Dostava_Paketomati::prikaz( $mjesto ) );
	return $mjesto;
}

/**
 * Tekst paketomata s narudžbe.
 *
 * @param WC_Order $narudzba Order.
 * @return string
 */
function farmaceut_dostava_paketomat_narudzbe( WC_Order $narudzba ): string {
	return Farmaceut_Dostava_Narudzba::tekst( $narudzba );
}

/**
 * Iznos naknade za prikaz uz pouzeće.
 *
 * @return float
 */
function farmaceut_dostava_pouzece_naknada(): float {
	return Farmaceut_Dostava_Pouzece::iznos_za_prikaz();
}

/**
 * Je li pouzeće dopušteno.
 *
 * @return bool
 */
function farmaceut_dostava_pouzece_dostupno(): bool {
	return Farmaceut_Dostava_Pouzece::dostupno();
}
