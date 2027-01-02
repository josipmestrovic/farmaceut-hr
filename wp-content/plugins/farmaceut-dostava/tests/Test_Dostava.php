<?php
/**
 * Testovi paketomata i pouzeća.
 *
 * @package Farmaceut_Dostava
 */

/**
 * Pravila odabira paketomata, naknade i zabrane pouzeća.
 */
class Test_Dostava extends WP_UnitTestCase {

	/**
	 * Učitaj WooCommerce i plugin.
	 */
	public function set_up() {
		parent::set_up();
		if ( ! class_exists( 'WooCommerce' ) || ! class_exists( 'Farmaceut_Dostava_Paketomati' ) ) {
			$this->markTestSkipped( 'WooCommerce ili dostava nisu učitani.' );
		}
		if ( ! get_option( 'woocommerce_version' ) ) {
			WC_Install::install();
		}
		if ( null === WC()->cart ) {
			wc_load_cart();
		}
		WC()->cart->empty_cart();
		WC()->session->set( 'chosen_shipping_methods', array() );
		WC()->session->set( 'chosen_payment_method', '' );
		WC()->session->set( 'farmaceut_paketomat_id', '' );
		WC()->session->set( 'farmaceut_paketomat', '' );
		update_option( 'farmaceut_gls_izvor', 'mock' );
		update_option( 'farmaceut_pouzece_naknada', '1.50' );
		update_option( 'farmaceut_pouzece_najvise', '' );
		update_option( 'farmaceut_pouzece_porez', 'yes' );
		wp_set_current_user( 0 );
	}

	/**
	 * Mock popis sadrži paketomat iz Figme i ParcelShop.
	 */
	public function test_mock_popis_ima_paketomat_i_shop() {
		$paketomat = Farmaceut_Dostava_Paketomati::jedan( 'HR10000-PLOCKER168' );
		$shop      = Farmaceut_Dostava_Paketomati::jedan( 'HR51000-SHOP001' );

		$this->assertIsArray( $paketomat );
		$this->assertSame( 'parcel-locker', $paketomat['vrsta'] );
		$this->assertIsArray( $shop );
		$this->assertSame( 'parcel-shop', $shop['vrsta'] );
		$this->assertStringContainsString( 'HR10000-PLOCKER168', Farmaceut_Dostava_Paketomati::prikaz( $paketomat ) );
	}

	/**
	 * Pretraga nalazi mjesto po gradu.
	 */
	public function test_pretraga_nalazi_split() {
		$rezultat = Farmaceut_Dostava_Paketomati::trazi( 'Split' );
		$this->assertNotEmpty( $rezultat );
		$this->assertSame( 'Split', $rezultat[0]['grad'] );
	}

	/**
	 * Nepoznat identifikator se ne sprema.
	 */
	public function test_nepoznati_paketomat_se_ne_sprema() {
		$this->assertNull( farmaceut_dostava_spremi_odabir( 'nema-ga' ) );
		$this->assertSame( '', (string) WC()->session->get( 'farmaceut_paketomat_id' ) );
	}

	/**
	 * Dodaj dostavu na adresu i vrati id stope.
	 *
	 * @return string
	 */
	private function dostava_na_adresu(): string {
		$zona = WC_Shipping_Zones::get_zone( 0 );
		foreach ( $zona->get_shipping_methods( true ) as $metoda ) {
			if ( 'flat_rate' === $metoda->id ) {
				return 'flat_rate:' . $metoda->get_instance_id();
			}
		}
		$instanca = $zona->add_shipping_method( 'flat_rate' );
		update_option(
			'woocommerce_flat_rate_' . $instanca . '_settings',
			array(
				'title'      => 'GLS dostava na adresu',
				'tax_status' => 'none',
				'cost'       => '5.50',
			)
		);
		return 'flat_rate:' . $instanca;
	}

	/**
	 * Naknada se dodaje samo uz pouzeće i dolazi iz postavki.
	 */
	public function test_naknada_pouzeca_dolazi_iz_postavki() {
		$proizvod = new WC_Product_Simple();
		$proizvod->set_name( 'Dostava test' );
		$proizvod->set_regular_price( '20' );
		$proizvod->set_status( 'publish' );
		$proizvod->save();
		WC()->cart->add_to_cart( $proizvod->get_id(), 1 );

		update_option( 'farmaceut_pouzece_naknada', '2.00' );
		WC()->customer->set_billing_country( 'HR' );
		WC()->customer->set_shipping_country( 'HR' );
		$stopa = $this->dostava_na_adresu();
		WC()->cart->calculate_shipping();
		WC()->session->set( 'chosen_payment_method', 'cod' );
		WC()->session->set( 'chosen_shipping_methods', array( $stopa ) );
		WC()->cart->calculate_totals();

		$naknade = WC()->cart->get_fees();
		$this->assertNotEmpty( $naknade );
		$prva = reset( $naknade );
		$this->assertSame( '2.00', wc_format_decimal( $prva->total, 2 ) );

		WC()->session->set( 'chosen_payment_method', 'bacs' );
		WC()->cart->calculate_totals();
		$this->assertEmpty( WC()->cart->get_fees() );
	}

	/**
	 * Paketomat i pouzeće se odbijaju, a narudžba bez paketomata se ne prihvaća.
	 */
	public function test_paketomat_odbija_pouzece_i_prazan_odabir() {
		WC()->session->set( 'chosen_shipping_methods', array( 'farmaceut_paketomat:9' ) );

		$_POST['payment_method'] = 'cod';
		$prije                   = wc_get_notices( 'error' );
		Farmaceut_Dostava_Pouzece::provjeri_narudzbu();
		$poslije = wc_get_notices( 'error' );
		$this->assertGreaterThan( count( $prije ), count( $poslije ) );
		wc_clear_notices();

		$_POST['shipping_method']        = array( 'farmaceut_paketomat:9' );
		$_POST['farmaceut_paketomat_id'] = '';
		farmaceut_blagajna_provjeri_paketomat();
		$greske = wc_get_notices( 'error' );
		$this->assertNotEmpty( $greske );
		wc_clear_notices();

		$_POST['farmaceut_paketomat_id'] = 'HR10000-PLOCKER168';
		farmaceut_blagajna_provjeri_paketomat();
		$this->assertEmpty( wc_get_notices( 'error' ) );
		$this->assertSame( 'HR10000-PLOCKER168', (string) WC()->session->get( 'farmaceut_paketomat_id' ) );

		unset( $_POST['payment_method'], $_POST['shipping_method'], $_POST['farmaceut_paketomat_id'] );
	}

	/**
	 * Promjena dostave briše spremljeni paketomat.
	 */
	public function test_promjena_dostave_brise_paketomat() {
		farmaceut_dostava_spremi_odabir( 'HR10000-PLOCKER168' );
		Farmaceut_Dostava_Narudzba::ocisti_ako_nije_paketomat( 'shipping_method[0]=flat_rate:1' );
		$this->assertSame( '', (string) WC()->session->get( 'farmaceut_paketomat_id' ) );
	}

	/**
	 * Narudžba čuva identifikator i prikaz paketomata.
	 */
	public function test_narudzba_cuva_paketomat() {
		$narudzba = wc_create_order();
		$this->assertInstanceOf( WC_Order::class, $narudzba );
		$mjesto = Farmaceut_Dostava_Paketomati::jedan( 'HR10000-PLOCKER168' );
		$this->assertIsArray( $mjesto );
		Farmaceut_Dostava_Narudzba::spremi( $narudzba, $mjesto );
		$narudzba->save();

		$spremljena = wc_get_order( $narudzba->get_id() );
		$this->assertInstanceOf( WC_Order::class, $spremljena );
		$this->assertSame( 'HR10000-PLOCKER168', (string) $spremljena->get_meta( '_farmaceut_paketomat_id' ) );
		$this->assertStringContainsString( 'Vukovarska Ulica 32', (string) $spremljena->get_meta( '_farmaceut_paketomat' ) );

		Farmaceut_Dostava_Narudzba::obrisi( $spremljena );
		$spremljena->save();
		$ponovo = wc_get_order( $narudzba->get_id() );
		$this->assertInstanceOf( WC_Order::class, $ponovo );
		$this->assertSame( '', (string) $ponovo->get_meta( '_farmaceut_paketomat' ) );
		$narudzba->delete( true );
	}

	/**
	 * Ograničenje iznosa skriva pouzeće.
	 */
	public function test_najvisi_iznos_skriva_pouzece() {
		$proizvod = new WC_Product_Simple();
		$proizvod->set_name( 'Skupo' );
		$proizvod->set_regular_price( '80' );
		$proizvod->set_status( 'publish' );
		$proizvod->save();
		WC()->cart->add_to_cart( $proizvod->get_id(), 1 );
		WC()->customer->set_billing_country( 'HR' );
		WC()->customer->set_shipping_country( 'HR' );
		$stopa = $this->dostava_na_adresu();
		WC()->cart->calculate_shipping();
		WC()->session->set( 'chosen_shipping_methods', array( $stopa ) );
		WC()->cart->calculate_totals();

		update_option( 'farmaceut_pouzece_najvise', '50' );
		$this->assertFalse( Farmaceut_Dostava_Pouzece::dostupno() );

		$nacini = Farmaceut_Dostava_Pouzece::filtriraj_placanja(
			array(
				'cod'  => new WC_Gateway_COD(),
				'bacs' => new WC_Gateway_BACS(),
			)
		);
		$this->assertArrayNotHasKey( 'cod', $nacini );
		$this->assertArrayHasKey( 'bacs', $nacini );
	}
}
