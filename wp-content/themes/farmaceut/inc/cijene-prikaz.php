<?php
/**
 * Prikaz cijena kartice. Čita podatke plugina farmaceut-cjenik i ne računa pravila ponovno.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Proizvod čija se cijena prikazuje na kartici.
 * Varijabilni proizvod koristi varijaciju s najnižom trenutnom cijenom.
 *
 * @param WC_Product $proizvod Product.
 * @return WC_Product
 */
function farmaceut_kartica_proizvod_cijene( WC_Product $proizvod ): WC_Product {
	if ( ! $proizvod->is_type( 'variable' ) ) {
		return $proizvod;
	}

	$najbolja = null;
	$najmanja = null;
	foreach ( $proizvod->get_children() as $id ) {
		$varijacija = wc_get_product( $id );
		if ( ! $varijacija instanceof WC_Product || ! $varijacija->is_purchasable() ) {
			continue;
		}
		$cijena = (float) $varijacija->get_price();
		if ( null === $najmanja || $cijena < $najmanja ) {
			$najmanja = $cijena;
			$najbolja = $varijacija;
		}
	}

	return $najbolja instanceof WC_Product ? $najbolja : $proizvod;
}

/**
 * Postotak popusta od Omnibus reference ili redovne cijene. Nikad od bazne cijene.
 *
 * @param WC_Product $proizvod Product whose price is shown.
 * @return int|null
 */
function farmaceut_kartica_postotak( WC_Product $proizvod ): ?int {
	if ( ! $proizvod->is_on_sale() ) {
		return null;
	}

	$akcijska = (float) $proizvod->get_price();
	$osnova   = (float) $proizvod->get_regular_price();

	if ( class_exists( 'Farmaceut_Cjenik_Omnibus' ) && class_exists( 'Farmaceut_Cjenik_Postavke' ) && Farmaceut_Cjenik_Postavke::omnibus_aktivan() ) {
		$referenca = Farmaceut_Cjenik_Omnibus::referenca( $proizvod );
		if ( null !== $referenca ) {
			return Farmaceut_Cjenik_Omnibus::postotak( $akcijska, (float) $referenca );
		}
	}

	if ( $osnova <= 0 || $akcijska >= $osnova ) {
		return null;
	}

	return (int) round( ( ( $osnova - $akcijska ) / $osnova ) * 100 );
}

/**
 * Podaci cijena za karticu.
 *
 * @param WC_Product $proizvod Loop product.
 * @return array{akcija:bool,cijena:string,postotak:int|null,omnibus:string,bazna_datum:string,bazna_iznos:string}
 */
function farmaceut_kartica_cijene( WC_Product $proizvod ): array {
	$izvor   = farmaceut_kartica_proizvod_cijene( $proizvod );
	$akcija  = $izvor->is_on_sale();
	$omnibus = '';

	if ( $akcija && class_exists( 'Farmaceut_Cjenik_Omnibus' ) && class_exists( 'Farmaceut_Cjenik_Postavke' ) && Farmaceut_Cjenik_Postavke::omnibus_aktivan() ) {
		$referenca = Farmaceut_Cjenik_Omnibus::referenca( $izvor );
		if ( null !== $referenca ) {
			$omnibus = wc_price( (float) $referenca );
		}
	}

	$bazna_datum = '';
	$bazna_iznos = '';
	if ( class_exists( 'Farmaceut_Cjenik_Bazna_Cijena_Servis' ) ) {
		$bazna = Farmaceut_Cjenik_Bazna_Cijena_Servis::dohvati( $izvor );
		if ( is_array( $bazna ) ) {
			$bazna_datum = Farmaceut_Cjenik_Bazna_Cijena_Servis::formatiraj_datum_prikaz( $bazna['datum'] );
			$bazna_iznos = wc_price( (float) $bazna['cijena'] );
		}
	}

	return array(
		'akcija'      => $akcija,
		'cijena'      => wc_price( (float) $izvor->get_price() ),
		'postotak'    => farmaceut_kartica_postotak( $izvor ),
		'omnibus'     => $omnibus,
		'bazna_datum' => $bazna_datum,
		'bazna_iznos' => $bazna_iznos,
	);
}
