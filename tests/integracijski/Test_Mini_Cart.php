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
		WC()->cart->remove_coupons();
		update_option( 'woocommerce_enable_coupons', 'yes' );
	}

	/**
	 * Postavi besplatnu dostavu s pragom.
	 *
	 * @param string $prag     Minimum amount.
	 * @param string $requires Free shipping requirement.
	 */
	private function postavi_prag( $prag, $requires = 'min_amount' ) {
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
				'requires'         => $requires,
				'min_amount'       => $prag,
				'ignore_discounts' => 'yes',
			)
		);
	}

	/**
	 * Primijeni kupon koji daje besplatnu dostavu.
	 */
	private function primijeni_kupon_dostave() {
		$kupon = new WC_Coupon();
		$kupon->set_code( 'mini-cart-dostava' );
		$kupon->set_discount_type( 'fixed_cart' );
		$kupon->set_amount( 0 );
		$kupon->set_free_shipping( true );
		$kupon->save();
		WC()->cart->apply_coupon( 'mini-cart-dostava' );
		WC()->cart->calculate_totals();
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
	 * Kupon uz either daje dostavu, ali ne tvrdi da je prag prijeđen.
	 */
	public function test_kupon_either_ne_tvrdi_prijeden_prag() {
		$this->postavi_prag( '40', 'either' );
		$proizvod = $this->proizvod( '10' );
		WC()->cart->add_to_cart( $proizvod->get_id(), 1 );
		$this->primijeni_kupon_dostave();

		$stanje = farmaceut_stanje_dostave();
		$this->assertIsArray( $stanje );
		$this->assertTrue( $stanje['besplatno'] );
		$this->assertGreaterThan( 0, $stanje['ostatak'] );

		$html = farmaceut_html_dodano();
		$this->assertStringContainsString( 'besplatnu dostavu', $html );
		$this->assertStringNotContainsString( 'prelazi', $html );
	}

	/**
	 * Pravilo both ispod praga spominje i kupon, ne samo preostali iznos.
	 */
	public function test_both_ispod_praga_spominje_kupon() {
		$this->postavi_prag( '40', 'both' );
		$proizvod = $this->proizvod( '10' );
		WC()->cart->add_to_cart( $proizvod->get_id(), 1 );

		$stanje = farmaceut_stanje_dostave();
		$this->assertIsArray( $stanje );
		$this->assertFalse( $stanje['besplatno'] );
		$this->assertEquals( 30.0, $stanje['ostatak'] );

		$html = farmaceut_html_dodano();
		$this->assertStringContainsString( 'kupon', $html );
		$this->assertStringContainsString( 'Još samo', $html );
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
