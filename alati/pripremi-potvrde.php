<?php
/**
 * Napravi narudžbe za pregled potvrde i ispiši URL-ove.
 *
 * Pokreće se s: wp eval-file alati/pripremi-potvrde.php
 *
 * @package Farmaceut
 */

if ( ! function_exists( 'wc_create_order' ) ) {
	fwrite( STDERR, "WooCommerce nije učitan.\n" );
	exit( 1 );
}

/**
 * Jedna narudžba za pregled.
 *
 * @param string $placanje Gateway.
 * @param string $status   Status.
 * @return string
 */
function farmaceut_dev_potvrda_url( string $placanje, string $status ): string {
	$proizvod_id = 0;
	$stranica    = get_page_by_path( 'vitamin-c-1000-mg', OBJECT, 'product' );
	if ( $stranica ) {
		$proizvod_id = (int) $stranica->ID;
	}
	$proizvod = $proizvod_id ? wc_get_product( $proizvod_id ) : null;
	if ( ! $proizvod ) {
		$proizvod = new WC_Product_Simple();
		$proizvod->set_name( 'Vitamin C 1000 mg' );
		$proizvod->set_regular_price( '12.90' );
		$proizvod->set_status( 'publish' );
		$proizvod->save();
	}

	$narudzba = wc_create_order();
	$narudzba->add_product( $proizvod, 1 );
	$narudzba->set_payment_method( $placanje );
	$narudzba->set_billing_first_name( 'Ana' );
	$narudzba->set_billing_last_name( 'Anić' );
	$narudzba->set_billing_email( 'ana@example.com' );
	$narudzba->set_billing_address_1( 'Ilica 1' );
	$narudzba->set_billing_city( 'Zagreb' );
	$narudzba->set_billing_postcode( '10000' );
	$narudzba->set_billing_country( 'HR' );
	$stavka = new WC_Order_Item_Shipping();
	$stavka->set_method_title( 'GLS dostava na adresu' );
	$stavka->set_method_id( 'flat_rate' );
	$stavka->set_total( '5.50' );
	$narudzba->add_item( $stavka );
	$narudzba->calculate_totals();
	$narudzba->set_status( $status );
	$narudzba->save();

	return $narudzba->get_checkout_order_received_url();
}

echo wp_json_encode(
	array(
		'uspjeh'   => farmaceut_dev_potvrda_url( 'cod', 'processing' ),
		'uplata'   => farmaceut_dev_potvrda_url( 'bacs', 'on-hold' ),
		'neuspjeh' => farmaceut_dev_potvrda_url( 'cod', 'failed' ),
	)
);
