<?php
/**
 * Pomoćne funkcije kartice proizvoda.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Niska zaliha na kartici: količina veća od 0 i manja od 5.
 *
 * @param WC_Product $proizvod Product.
 * @return bool
 */
function farmaceut_kartica_niska_zaliha( WC_Product $proizvod ): bool {
	if ( $proizvod->is_type( 'variable' ) ) {
		foreach ( $proizvod->get_children() as $id ) {
			$varijacija = wc_get_product( $id );
			if ( $varijacija instanceof WC_Product && farmaceut_kartica_niska_zaliha( $varijacija ) ) {
				return true;
			}
		}
		return false;
	}

	if ( ! $proizvod->managing_stock() ) {
		return false;
	}

	$kolicina = $proizvod->get_stock_quantity();
	return null !== $kolicina && $kolicina > 0 && $kolicina < 5;
}

/**
 * Oznake kartice. Gornje oznake zatvaraju razmak kad su skrivene.
 *
 * @param WC_Product $proizvod Product.
 * @return array{postotak:int|null,najprodavanije:bool,novo:bool,niska_zaliha:bool}
 */
function farmaceut_kartica_oznake( WC_Product $proizvod ): array {
	$cijene = farmaceut_kartica_cijene( $proizvod );

	return array(
		'postotak'       => $cijene['postotak'],
		'najprodavanije' => $proizvod->is_featured() || has_term( 'najprodavanije', 'product_tag', $proizvod->get_id() ),
		'novo'           => has_term( 'novo', 'product_tag', $proizvod->get_id() ),
		'niska_zaliha'   => farmaceut_kartica_niska_zaliha( $proizvod ),
	);
}

/**
 * Varijacije za dijalog odabira.
 *
 * @param WC_Product $proizvod Variable product.
 * @return array<int,array<string,mixed>>
 */
function farmaceut_kartica_varijacije( WC_Product $proizvod ): array {
	if ( ! $proizvod instanceof WC_Product_Variable ) {
		return array();
	}

	$popis = array();
	foreach ( $proizvod->get_available_variations() as $varijacija ) {
		$dijelovi = array();
		foreach ( $varijacija['attributes'] as $vrijednost ) {
			if ( '' !== (string) $vrijednost ) {
				$dijelovi[] = (string) $vrijednost;
			}
		}
		$popis[] = array(
			'id'       => (int) $varijacija['variation_id'],
			'naziv'    => $dijelovi ? implode( ', ', $dijelovi ) : $proizvod->get_name(),
			'atributi' => $varijacija['attributes'],
			'cijena'   => wp_strip_all_tags( wc_price( (float) wc_get_product( $varijacija['variation_id'] )->get_price() ) ),
			'dostupna' => ! empty( $varijacija['is_in_stock'] ) && ! empty( $varijacija['is_purchasable'] ),
		);
	}

	return $popis;
}

/**
 * Broj stupaca petlje. Mobilni popis je jedan stupac vodoravnih kartica.
 *
 * @return int
 */
function farmaceut_kartica_stupci(): int {
	return 4;
}
add_filter( 'loop_shop_columns', 'farmaceut_kartica_stupci' );
