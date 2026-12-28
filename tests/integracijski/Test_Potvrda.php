<?php
/**
 * Integracijski testovi potvrde narudžbe.
 *
 * @package Farmaceut
 */

/**
 * Provjerava uspjeh, uplatu, neuspjeh i HUB-3 zapis.
 */
class Test_Potvrda extends WP_UnitTestCase {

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
		wp_set_current_user( 0 );
	}

	/**
	 * Stvori narudžbu s jednim proizvodom.
	 *
	 * @param string $placanje Gateway id.
	 * @param string $status   Order status.
	 * @return WC_Order
	 */
	private function narudzba( $placanje, $status = 'processing' ) {
		$proizvod = new WC_Product_Simple();
		$proizvod->set_name( 'Potvrda test' );
		$proizvod->set_regular_price( '12.90' );
		$proizvod->set_status( 'publish' );
		$proizvod->save();

		$narudzba = wc_create_order();
		$narudzba->add_product( $proizvod, 1 );
		$narudzba->set_payment_method( $placanje );
		$narudzba->set_payment_method_title( $placanje );
		$narudzba->set_billing_first_name( 'Ana' );
		$narudzba->set_billing_last_name( 'Anić' );
		$narudzba->set_billing_address_1( 'Ilica 1' );
		$narudzba->set_billing_city( 'Zagreb' );
		$narudzba->set_billing_postcode( '10000' );
		$narudzba->set_billing_email( 'ana@example.com' );
		$narudzba->set_billing_country( 'HR' );
		$narudzba->calculate_totals();
		$narudzba->set_status( $status );
		$narudzba->save();

		return $narudzba;
	}

	/**
	 * HUB-3 zapis ima 14 polja i iznos u centima.
	 */
	public function test_hub3_zapis_ima_iznos_i_poziv() {
		$zapis = farmaceut_potvrda_hub3(
			array(
				'iznos'     => 33.00,
				'platitelj' => 'Ana Anić',
				'adresa'    => 'Ilica 1',
				'mjesto'    => '10000 Zagreb',
				'primatelj' => 'Farmaceut d.o.o.',
				'iban'      => 'HR1234567890123456789',
				'model'     => 'HR00',
				'poziv'     => '78',
				'opis'      => 'Narudžba #78',
			)
		);
		$polja = explode( "\n", $zapis );

		$this->assertCount( 14, $polja );
		$this->assertSame( 'HRVHUB30', $polja[0] );
		$this->assertSame( 'EUR', $polja[1] );
		$this->assertSame( '000000000003300', $polja[2] );
		$this->assertSame( 'HR1234567890123456789', $polja[9] );
		$this->assertSame( 'HR00', $polja[10] );
		$this->assertSame( '78', $polja[11] );
	}

	/**
	 * Uspješna pouzećem narudžba kaže da se plaća pri preuzimanju.
	 */
	public function test_uspjeh_pouzecem_ima_poruku_dostave() {
		$narudzba = $this->narudzba( 'cod' );
		$html     = farmaceut_html_potvrde( $narudzba );

		$this->assertStringContainsString( 'Narudžba je uspješna.', $html );
		$this->assertStringContainsString( 'Narudžbu plaćaš dostavnoj službi kod predaje paketa.', $html );
		$this->assertStringContainsString( 'Broj narudžbe:', $html );
		$this->assertStringContainsString( '<h1', $html );
		$narudzba->delete( true );
	}

	/**
	 * Bankovna uplata prikazuje podatke za uplatu i HUB zapis.
	 */
	public function test_uplata_prikazuje_podatke_i_barkod() {
		update_option(
			'woocommerce_bacs_accounts',
			array(
				array(
					'account_name'   => 'Farmaceut d.o.o.',
					'account_number' => '',
					'bank_name'      => '',
					'sort_code'      => '',
					'iban'           => 'HR1234567890123456789',
					'bic'            => '',
				),
			)
		);
		$narudzba = $this->narudzba( 'bacs', 'on-hold' );
		$html     = farmaceut_html_potvrde( $narudzba );

		$this->assertStringContainsString( 'Narudžba je zaprimljena', $html );
		$this->assertStringContainsString( 'čeka se uplata', $html );
		$this->assertStringContainsString( 'Podaci za uplatu', $html );
		$this->assertStringContainsString( 'HR1234567890123456789', $html );
		$this->assertStringContainsString( 'HRVHUB30', $html );
		$this->assertStringContainsString( 'data-potvrda-barkod', $html );
		$narudzba->delete( true );
	}

	/**
	 * Neuspjela narudžba nudi povratak na blagajnu.
	 */
	public function test_neuspjeh_nudi_ponovni_pokusaj() {
		$narudzba = $this->narudzba( 'cod', 'failed' );
		$html     = farmaceut_html_potvrde( $narudzba );

		$this->assertStringContainsString( 'Narudžba nije uspješna.', $html );
		$this->assertStringContainsString( 'Pokušaj ponovo', $html );
		$this->assertStringContainsString( 'Razlog neuspjele narudžbe', $html );
		$this->assertStringNotContainsString( 'Podaci za uplatu', $html );
		$narudzba->delete( true );
	}

	/**
	 * Newsletter se skriva kad je kupac već označio prijavu na blagajni.
	 */
	public function test_newsletter_se_skriva_nakon_prijave() {
		$narudzba = $this->narudzba( 'cod' );
		$narudzba->update_meta_data( '_farmaceut_newsletter', '1' );
		$narudzba->save();
		$html = farmaceut_html_potvrde( $narudzba );

		$this->assertStringNotContainsString( 'Želiš znati za iduće popuste?', $html );
		$narudzba->delete( true );
	}

	/**
	 * Plaćena bankovna uplata više ne čeka uplatu.
	 */
	public function test_placena_uplata_nije_na_cekanju() {
		$narudzba = $this->narudzba( 'bacs', 'processing' );
		$html     = farmaceut_html_potvrde( $narudzba );

		$this->assertStringContainsString( 'Narudžba je uspješna.', $html );
		$this->assertStringNotContainsString( 'čeka se uplata', $html );
		$narudzba->delete( true );
	}

	/**
	 * Otkazana narudžba ne prikazuje uspjeh.
	 */
	public function test_otkazana_narudzba_nije_uspjeh() {
		$narudzba = $this->narudzba( 'cod', 'cancelled' );
		$html     = farmaceut_html_potvrde( $narudzba );

		$this->assertStringContainsString( 'Ova narudžba više nije aktivna.', $html );
		$this->assertStringNotContainsString( 'Narudžba je uspješna.', $html );
		$this->assertStringNotContainsString( 'račun nije terećen', $html );
		$this->assertStringNotContainsString( 'Pokušaj ponovo', $html );
		$narudzba->delete( true );
	}

	/**
	 * Pending kartična narudžba ne nudi ponovno plaćanje.
	 */
	public function test_pending_kartica_ne_nudi_ponovno_placanje() {
		$narudzba = $this->narudzba( 'cod', 'pending' );
		$html     = farmaceut_html_potvrde( $narudzba );

		$this->assertStringContainsString( 'Plaćanje se još potvrđuje.', $html );
		$this->assertStringNotContainsString( 'Pokušaj ponovo', $html );
		$this->assertStringNotContainsString( 'račun nije terećen', $html );
		$narudzba->delete( true );
	}

	/**
	 * Refundirana narudžba ne tvrdi da plaćanje nije provedeno.
	 */
	public function test_refundirana_narudzba_ne_kaze_da_racun_nije_terecen() {
		$narudzba = $this->narudzba( 'cod', 'refunded' );
		$html     = farmaceut_html_potvrde( $narudzba );

		$this->assertStringContainsString( 'Ova narudžba više nije aktivna.', $html );
		$this->assertStringNotContainsString( 'račun nije terećen', $html );
		$narudzba->delete( true );
	}

	/**
	 * Ponovni pokušaj vraća kupon, županiju i napomenu.
	 */
	public function test_ponovi_vraca_kupon_i_podatke() {
		$kupon = new WC_Coupon();
		$kupon->set_code( 'potvrda10' );
		$kupon->set_discount_type( 'percent' );
		$kupon->set_amount( 10 );
		$kupon->save();

		$narudzba = $this->narudzba( 'cod', 'failed' );
		$narudzba->set_billing_state( 'HR-01' );
		$narudzba->set_shipping_state( 'HR-01' );
		$narudzba->set_shipping_address_1( 'Ilica 1' );
		$narudzba->set_shipping_city( 'Zagreb' );
		$narudzba->set_shipping_postcode( '10000' );
		$narudzba->set_customer_note( 'Pozvoni dvaput' );
		$narudzba->apply_coupon( 'potvrda10' );
		$narudzba->save();

		$this->assertTrue( farmaceut_potvrda_vrati_kosaricu( $narudzba ) );
		$this->assertContains( 'potvrda10', WC()->cart->get_applied_coupons() );
		$this->assertSame( 'HR-01', WC()->customer->get_billing_state() );
		$this->assertSame( 'Pozvoni dvaput', farmaceut_potvrda_napomena( '', 'order_comments' ) );
		farmaceut_potvrda_ocisti_sesiju();
		$this->assertSame( '', farmaceut_potvrda_napomena( '', 'order_comments' ) );
		$this->assertFalse( farmaceut_potvrda_druga_naplata() );

		$narudzba->delete( true );
		$kupon->delete( true );
	}

	/**
	 * Neuspjelo plaćanje ne briše napomenu ni zasebnu naplatu prije ponovnog učitavanja blagajne.
	 */
	public function test_neuspjelo_placanje_zadrzava_napomenu_i_naplatu() {
		$narudzba = $this->narudzba( 'cod', 'failed' );
		$narudzba->set_billing_address_1( 'Ilica 1' );
		$narudzba->set_shipping_address_1( 'Vukovarska 2' );
		$narudzba->set_shipping_city( 'Zagreb' );
		$narudzba->set_shipping_postcode( '10000' );
		$narudzba->set_customer_note( 'Pozvoni dvaput' );
		$narudzba->save();

		$this->assertTrue( farmaceut_potvrda_vrati_kosaricu( $narudzba ) );
		$this->assertSame( 'Pozvoni dvaput', farmaceut_potvrda_napomena( '', 'order_comments' ) );
		$this->assertTrue( farmaceut_potvrda_druga_naplata() );

		$nova = $this->narudzba( 'cod', 'pending' );
		do_action( 'woocommerce_checkout_order_processed', $nova->get_id(), array(), $nova );

		$this->assertSame( 'Pozvoni dvaput', farmaceut_potvrda_napomena( '', 'order_comments' ) );
		$this->assertTrue( farmaceut_potvrda_druga_naplata() );

		$nova->update_status( 'failed' );
		$this->assertSame( 'Pozvoni dvaput', farmaceut_potvrda_napomena( '', 'order_comments' ) );
		$this->assertTrue( farmaceut_potvrda_druga_naplata() );

		$nova->update_status( 'processing' );
		$this->assertSame( '', farmaceut_potvrda_napomena( '', 'order_comments' ) );
		$this->assertFalse( farmaceut_potvrda_druga_naplata() );

		$narudzba->delete( true );
		$nova->delete( true );
	}

	/**
	 * Pending potvrda briše napomenu i zasebnu naplatu iako status ostaje pending.
	 */
	public function test_pending_potvrda_brise_sesiju_ponovnog_pokusa() {
		$narudzba = $this->narudzba( 'cod', 'failed' );
		$narudzba->set_billing_address_1( 'Ilica 1' );
		$narudzba->set_shipping_address_1( 'Vukovarska 2' );
		$narudzba->set_shipping_city( 'Zagreb' );
		$narudzba->set_shipping_postcode( '10000' );
		$narudzba->set_customer_note( 'Pozvoni dvaput' );
		$narudzba->save();

		$this->assertTrue( farmaceut_potvrda_vrati_kosaricu( $narudzba ) );
		$this->assertSame( 'Pozvoni dvaput', farmaceut_potvrda_napomena( '', 'order_comments' ) );
		$this->assertTrue( farmaceut_potvrda_druga_naplata() );

		$pending = $this->narudzba( 'cod', 'pending' );
		$order   = $pending;
		ob_start();
		include get_template_directory() . '/woocommerce/checkout/thankyou.php';
		ob_end_clean();

		$this->assertTrue( $pending->has_status( 'pending' ) );
		$this->assertSame( '', farmaceut_potvrda_napomena( '', 'order_comments' ) );
		$this->assertFalse( farmaceut_potvrda_druga_naplata() );

		$narudzba->delete( true );
		$pending->delete( true );
	}
}
