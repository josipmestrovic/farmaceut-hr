<?php
/**
 * Integracijski testovi blagajne.
 *
 * @package Farmaceut
 */

/**
 * Provjerava predložak blagajne, sažetak i pravila paketomata.
 */
class Test_Blagajna extends WP_UnitTestCase {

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
		wp_set_current_user( 0 );
	}

	/**
	 * Stvori jednostavan proizvod.
	 *
	 * @param string $cijena Price.
	 * @return WC_Product_Simple
	 */
	private function proizvod( $cijena ) {
		$proizvod = new WC_Product_Simple();
		$proizvod->set_name( 'Blagajna test' );
		$proizvod->set_regular_price( $cijena );
		$proizvod->set_status( 'publish' );
		$proizvod->save();
		return $proizvod;
	}

	/**
	 * HTML blagajne.
	 *
	 * @return string
	 */
	private function html() {
		return farmaceut_html_blagajne();
	}

	/**
	 * Predložak ima sekcije iz Figme i gumb narudžbe.
	 */
	public function test_predlozak_ima_sekcije_i_gumb() {
		$proizvod = $this->proizvod( '12' );
		WC()->cart->add_to_cart( $proizvod->get_id(), 1 );

		$html = $this->html();

		$this->assertStringContainsString( 'data-blagajna', $html );
		$this->assertStringContainsString( 'Kontakt informacije', $html );
		$this->assertStringContainsString( 'Adresa za dostavu', $html );
		$this->assertStringContainsString( 'Samo unutar Hrvatske', $html );
		$this->assertStringContainsString( 'Adresa za naplatu', $html );
		$this->assertStringContainsString( 'Izmijeni adresu za naplatu', $html );
		$this->assertStringContainsString( 'Način dostave', $html );
		$this->assertStringContainsString( 'Imaš kod za popust?', $html );
		$this->assertStringContainsString( 'Želiš ostaviti napomenu?', $html );
		$this->assertStringContainsString( 'Način plaćanja', $html );
		$this->assertStringContainsString( 'Plati i naruči', $html );
		$this->assertStringContainsString( 'woocommerce-process-checkout-nonce', $html );
		$this->assertStringNotContainsString( 'Iskoristi nagradni kredit?', $html );
	}

	/**
	 * Sažetak blagajne uključuje dostavu, za razliku od košarice.
	 */
	public function test_sazetak_ukljucuje_dostavu() {
		$proizvod = $this->proizvod( '10' );
		WC()->cart->add_to_cart( $proizvod->get_id(), 1 );

		$sazetak  = farmaceut_blagajna_sazetak();
		$kosarica = farmaceut_kosarica_sazetak();

		$this->assertArrayHasKey( 'dostava', $sazetak );
		$this->assertGreaterThanOrEqual( (float) $kosarica['ukupno'], (float) $sazetak['ukupno'] );
	}

	/**
	 * Paketomat se prepoznaje po nazivu metode.
	 */
	public function test_paketomat_se_prepoznaje() {
		$this->assertTrue( farmaceut_blagajna_je_paketomat( 'flat_rate:2', 'GLS paketomat' ) );
		$this->assertFalse( farmaceut_blagajna_je_paketomat( 'flat_rate:1', 'GLS dostava na adresu' ) );
	}

	/**
	 * Ista adresa kopira dostavu u naplatu.
	 */
	public function test_ista_adresa_kopira_dostavu() {
		$_POST['farmaceut_ista_naplata'] = '1';
		$podaci                          = farmaceut_blagajna_ista_adresa(
			array(
				'shipping_first_name' => 'Ana',
				'shipping_last_name'  => 'Anić',
				'shipping_address_1'  => 'Ilica 1',
				'shipping_city'       => 'Zagreb',
				'shipping_postcode'   => '10000',
				'shipping_state'      => 'HR-01',
				'shipping_country'    => 'HR',
			)
		);

		$this->assertSame( 'Ana', $podaci['billing_first_name'] );
		$this->assertSame( 'Zagreb', $podaci['billing_city'] );
		$this->assertSame( 'HR', $podaci['billing_country'] );
		unset( $_POST['farmaceut_ista_naplata'] );
	}

	/**
	 * Prazna oznaka iste adrese ne prepisuje izmijenjenu naplatu.
	 */
	public function test_izmijenjena_naplata_se_ne_prepisuje() {
		$_POST['farmaceut_ista_naplata'] = '';
		$podaci                          = farmaceut_blagajna_ista_adresa(
			array(
				'shipping_city' => 'Zagreb',
				'billing_city'  => 'Split',
			)
		);

		$this->assertSame( 'Split', $podaci['billing_city'] );
		unset( $_POST['farmaceut_ista_naplata'] );
	}

	/**
	 * Paketomat se sprema samo kad je odabrana dostava na paketomat.
	 */
	public function test_paketomat_se_ne_sprema_uz_dostavu_na_adresu() {
		$narudzba = wc_create_order();
		$this->assertInstanceOf( WC_Order::class, $narudzba );

		$_POST['shipping_method']        = array( 'flat_rate:1' );
		$_POST['farmaceut_paketomat_id'] = 'HR10000-PLOCKER168';
		farmaceut_blagajna_spremi_dodatke( $narudzba->get_id() );

		$spremljena = wc_get_order( $narudzba->get_id() );
		$this->assertInstanceOf( WC_Order::class, $spremljena );
		$this->assertSame( '', (string) $spremljena->get_meta( '_farmaceut_paketomat' ) );

		$_POST['shipping_method'] = array( 'farmaceut_paketomat:1' );
		farmaceut_blagajna_spremi_dodatke( $narudzba->get_id() );

		$spremljena = wc_get_order( $narudzba->get_id() );
		$this->assertInstanceOf( WC_Order::class, $spremljena );
		$this->assertSame( 'HR10000-PLOCKER168', (string) $spremljena->get_meta( '_farmaceut_paketomat_id' ) );
		$this->assertStringContainsString( 'GLS Paketomat 1728', (string) $spremljena->get_meta( '_farmaceut_paketomat' ) );

		unset( $_POST['shipping_method'], $_POST['farmaceut_paketomat_id'] );
		$narudzba->delete( true );
	}

	/**
	 * Fragmenti popupa nose aktualni sažetak nakon promjene dostave.
	 */
	public function test_fragmenti_popupa_nose_sazetak() {
		$proizvod = $this->proizvod( '12' );
		WC()->cart->add_to_cart( $proizvod->get_id(), 1 );

		$fragmenti = farmaceut_blagajna_fragmenti( array() );
		$sazetak   = farmaceut_blagajna_sazetak();

		$this->assertArrayHasKey( '[data-blagajna-detalji-sadrzaj]', $fragmenti );
		$this->assertArrayHasKey( '[data-blagajna-proizvodi-sadrzaj]', $fragmenti );
		$this->assertStringContainsString( 'data-blagajna-detalji-sadrzaj', $fragmenti['[data-blagajna-detalji-sadrzaj]'] );
		$this->assertStringContainsString( 'Dostava', $fragmenti['[data-blagajna-detalji-sadrzaj]'] );
		$ukupno = html_entity_decode( wp_strip_all_tags( wc_price( (float) $sazetak['ukupno'] ) ), ENT_QUOTES, 'UTF-8' );
		$this->assertStringContainsString( $ukupno, html_entity_decode( wp_strip_all_tags( $fragmenti['[data-blagajna-detalji-sadrzaj]'] ), ENT_QUOTES, 'UTF-8' ) );
		$this->assertStringContainsString( 'data-blagajna-proizvodi-sadrzaj', $fragmenti['[data-blagajna-proizvodi-sadrzaj]'] );
		$this->assertStringContainsString( 'Blagajna test', $fragmenti['[data-blagajna-proizvodi-sadrzaj]'] );
		$this->assertStringContainsString( $ukupno, html_entity_decode( wp_strip_all_tags( $fragmenti['[data-blagajna-proizvodi-sadrzaj]'] ), ENT_QUOTES, 'UTF-8' ) );
	}

	/**
	 * Klasični shortcode zamjenjuje blok blagajne.
	 */
	public function test_sadrzaj_koristi_klasicni_obrazac() {
		$izvor = (string) file_get_contents( get_template_directory() . '/inc/blagajna.php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- lokalni kod teme.
		$this->assertStringContainsString( '[woocommerce_checkout]', $izvor );
		$obrazac = (string) file_get_contents( get_template_directory() . '/woocommerce/checkout/form-checkout.php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- lokalni kod teme.
		$this->assertStringContainsString( 'data-index=', $obrazac );
		$this->assertFileExists( get_template_directory() . '/woocommerce/checkout/form-checkout.php' );
		$this->assertFileExists( get_template_directory() . '/woocommerce/checkout/payment.php' );
		$this->assertFileExists( get_template_directory() . '/template-parts/popup-blagajna-izlaz.php' );
	}
}
