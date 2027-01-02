<?php
/**
 * Javne funkcije liste želja za temu.
 *
 * @package Farmaceut_Wishlist
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Broj proizvoda na listi želja.
 *
 * @return int
 */
function farmaceut_wishlist_broj(): int {
	return Farmaceut_Wishlist_Spremiste::broj();
}

/**
 * Je li proizvod na listi želja.
 *
 * @param int $proizvod_id Product id.
 * @return bool
 */
function farmaceut_wishlist_ima( int $proizvod_id ): bool {
	return Farmaceut_Wishlist_Spremiste::ima( Farmaceut_Wishlist_Spremiste::normaliziraj_id( $proizvod_id ) );
}

/**
 * Ispis obavijesti o zalihi na nadzornoj ploči.
 */
function farmaceut_zaliha_dashboard(): void {
	Farmaceut_Zaliha::dashboard();
}
