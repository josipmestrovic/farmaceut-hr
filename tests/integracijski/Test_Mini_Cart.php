<?php
/**
 * Integracijski testovi mini-košarice i praga dostave.
 *
 * @package Farmaceut
 */

/**
 * Provjerava fragment badgea i izračun ostatka do besplatne dostave.
 */
class Test_Mini_Cart extends WP_UnitTestCase {

	/**
	 * Učitaj WooCommerce kad je dostupan.
	 */
	public function set_up() {
		parent::set_up();
		if ( ! class_exists( 'WooCommerce' ) || ! class_exists( 'WC_Install' ) ) {
			$this->markTestSkipped( 'WooCommerce nije učitan.' );
		}
		if ( ! get_option( 'woocommerce_version' ) ) {
			WC_Install::install();
		}
		if ( null === WC()->cart ) {
			wc_load_cart();
		}
		WC()->cart->empty_cart();
	}

	/**
	 * Postavi besplatnu dostavu s pragom.
	 *
	 * @param string $prag Minimum amount.
	 */
	private function postavi_prag( $prag ) {
		$zona = WC_Shipping_Zones::get_zone( 0 );
		foreach ( $zona->get_shipping_methods( true ) as $metoda ) {
			if ( $metoda instanceof WC_Shipping_Free_Shipping ) {
				$zona->delete_shipping_method( $metoda->instance_id );
			}
		}
		$instanca = $zona->add_shipping_method( 'free_shipping' );
		update_option(
			'woocommerce_free_shipping_' . $instanca . '_settings',
			array(
				'title'            => 'Besplatna dostava',
				'requires'         => 'min_amount',
				'min_amount'       => $prag,
				'ignore_discounts' => 'yes',
			)
		);
	}

	/**
	 * Stvori jednostavan proizvod.
	 *
	 * @param string $cijena Price.
	 * @return WC_Product_Simple
	 */
	private function proizvod( $cijena ) {
		$proizvod = new WC_Product_Simple();
		$proizvod->set_name( 'Mini cart test' );
		$proizvod->set_regular_price( $cijena );
		$proizvod->set_status( 'publish' );
		$proizvod->save();
		return $proizvod;
	}

	/**
	 * Fragment badgea sadrži broj stavki.
	 */
	public function test_fragment_badgea_sadrzi_broj() {
		$proizvod = $this->proizvod( '10' );
		WC()->cart->add_to_cart( $proizvod->get_id(), 2 );
		$fragmenti = farmaceut_fragment_badgea( array() );
		$this->assertStringContainsString( '>2<', $fragmenti['span.zaglavlje-badge'] );
		$this->assertStringContainsString( 'aria-live="polite"', $fragmenti['span.zaglavlje-badge'] );
	}

	/**
	 * Ostatak do praga: ispod, točno na pragu i iznad.
	 */
	public function test_ostatak_do_praga_dostave() {
		$this->postavi_prag( '40' );
		$proizvod = $this->proizvod( '10' );

		WC()->cart->add_to_cart( $proizvod->get_id(), 1 );
		$ispod = farmaceut_stanje_dostave();
		$this->assertIsArray( $ispod );
		$this->assertEquals( 30.0, $ispod['ostatak'] );
		$this->assertFalse( $ispod['besplatno'] );

		WC()->cart->add_to_cart( $proizvod->get_id(), 3 );
		$na_pragu = farmaceut_stanje_dostave();
		$this->assertEquals( 0.0, $na_pragu['ostatak'] );
		$this->assertTrue( $na_pragu['besplatno'] );

		WC()->cart->add_to_cart( $proizvod->get_id(), 1 );
		$iznad = farmaceut_stanje_dostave();
		$this->assertEquals( 0.0, $iznad['ostatak'] );
		$this->assertTrue( $iznad['besplatno'] );
	}

	/**
	 * Potvrda koristi količinu upravo dodanu, ne zbroj u košarici.
	 */
	public function test_potvrda_koristi_dodanu_kolicinu() {
		$proizvod = $this->proizvod( '10' );
		WC()->cart->add_to_cart( $proizvod->get_id(), 1 );
		WC()->cart->add_to_cart( $proizvod->get_id(), 2 );
		$stavka = farmaceut_podaci_dodane_stavke();
		$this->assertStringStartsWith( '2 x ', $stavka['kolicina'] );
	}
}
