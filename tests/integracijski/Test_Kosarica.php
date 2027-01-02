<?php
/**
 * Integracijski testovi stranice košarice.
 *
 * @package Farmaceut
 */

/**
 * Provjerava predložak košarice, zalihu, varijacije i iznose.
 */
class Test_Kosarica extends WP_UnitTestCase {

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
		delete_transient( farmaceut_kupon_limit_kljuc() );
		wp_set_current_user( 0 );
	}

	/**
	 * Stvori jednostavan proizvod.
	 *
	 * @param string $cijena Price.
	 * @param int    $zaliha Stock quantity, or 0 to skip stock management.
	 * @return WC_Product_Simple
	 */
	private function proizvod( $cijena, $zaliha = 0 ) {
		$proizvod = new WC_Product_Simple();
		$proizvod->set_name( 'Košarica test' );
		$proizvod->set_regular_price( $cijena );
		$proizvod->set_status( 'publish' );
		if ( $zaliha > 0 ) {
			$proizvod->set_manage_stock( true );
			$proizvod->set_stock_quantity( $zaliha );
			$proizvod->set_stock_status( 'instock' );
		}
		$proizvod->save();
		return $proizvod;
	}

	/**
	 * Stvori varijabilni proizvod s jednom dostupnom varijacijom.
	 *
	 * @return array{0:WC_Product_Variable,1:WC_Product_Variation}
	 */
	private function varijabilni() {
		$roditelj = new WC_Product_Variable();
		$roditelj->set_name( 'Košarica varijacija' );
		$roditelj->set_status( 'publish' );
		$atribut = new WC_Product_Attribute();
		$atribut->set_name( 'okus' );
		$atribut->set_options( array( 'tamna', 'mlijecna' ) );
		$atribut->set_visible( true );
		$atribut->set_variation( true );
		$roditelj->set_attributes( array( $atribut ) );
		$roditelj->save();

		$varijacija = new WC_Product_Variation();
		$varijacija->set_parent_id( $roditelj->get_id() );
		$varijacija->set_attributes( array( 'okus' => 'tamna' ) );
		$varijacija->set_regular_price( '12' );
		$varijacija->set_status( 'publish' );
		$varijacija->save();

		$druga = new WC_Product_Variation();
		$druga->set_parent_id( $roditelj->get_id() );
		$druga->set_attributes( array( 'okus' => 'mlijecna' ) );
		$druga->set_regular_price( '13' );
		$druga->set_status( 'publish' );
		$druga->save();

		WC_Product_Variable::sync( $roditelj->get_id() );

		return array( wc_get_product( $roditelj->get_id() ), wc_get_product( $varijacija->get_id() ) );
	}

	/**
	 * HTML stranice košarice.
	 *
	 * @return string
	 */
	private function html_kosarice() {
		return farmaceut_html_stranice_kosarice();
	}

	/**
	 * Predložak zadržava WooCommerce kuke i naslov Košarica.
	 */
	public function test_predlozak_sadrzi_kuke_i_naslov() {
		$proizvod = $this->proizvod( '10' );
		WC()->cart->add_to_cart( $proizvod->get_id(), 1 );

		$html = $this->html_kosarice();

		$this->assertStringContainsString( 'woocommerce_before_cart', $this->predlozak( 'cart/cart.php' ) );
		$this->assertStringContainsString( 'woocommerce_cart_collaterals', $this->predlozak( 'cart/cart.php' ) );
		$this->assertStringContainsString( 'Košarica', $html );
		$this->assertStringContainsString( 'data-kosarica', $html );
		$this->assertStringContainsString( 'Idi na blagajnu', $html );
		$this->assertStringNotContainsString( 'woocommerce-notices-wrapper', $html );
	}

	/**
	 * Gumb za promjenu varijacije stoji samo uz varijabilni proizvod.
	 */
	public function test_promijeni_samo_za_varijabilni() {
		$jednostavni = $this->proizvod( '10' );
		WC()->cart->add_to_cart( $jednostavni->get_id(), 1 );
		$html_jednostavni = $this->html_kosarice();
		$this->assertStringNotContainsString( 'data-kosarica-promijeni', $html_jednostavni );

		WC()->cart->empty_cart();
		list( $roditelj, $varijacija ) = $this->varijabilni();
		WC()->cart->add_to_cart( $roditelj->get_id(), 1, $varijacija->get_id(), array( 'attribute_okus' => 'tamna' ) );
		$html_varijacija = $this->html_kosarice();
		$this->assertStringContainsString( 'data-kosarica-promijeni', $html_varijacija );
	}

	/**
	 * Stavka ima i koš i minus, a vidljiv je samo jedan.
	 */
	public function test_kontrole_kolicine_imaju_kos_i_minus() {
		$proizvod = $this->proizvod( '10' );
		WC()->cart->add_to_cart( $proizvod->get_id(), 1 );
		$html_min = $this->html_kosarice();
		$this->assertStringContainsString( 'data-kosarica-ukloni', $html_min );
		$this->assertStringContainsString( 'data-kosarica-manje', $html_min );
		$this->assertMatchesRegularExpression( '/data-kosarica-manje[^>]*hidden/', $html_min );

		WC()->cart->empty_cart();
		WC()->cart->add_to_cart( $proizvod->get_id(), 2 );
		$html_vise = $this->html_kosarice();
		$this->assertMatchesRegularExpression( '/data-kosarica-ukloni[^>]*hidden/', $html_vise );
		$this->assertDoesNotMatchRegularExpression( '/data-kosarica-manje[^>]*hidden/', $html_vise );
	}

	/**
	 * Niska zaliha koristi prag 5 i tekst košarice.
	 */
	public function test_niska_zaliha_prag_pet() {
		$niska = $this->proizvod( '10', 3 );
		WC()->cart->add_to_cart( $niska->get_id(), 1 );
		$html_niska = $this->html_kosarice();
		$this->assertStringContainsString( 'Zaliha: još', $html_niska );
		$this->assertStringContainsString( '3 komada', $html_niska );
		$this->assertStringNotContainsString( 'Na zalihi samo', $html_niska );

		WC()->cart->empty_cart();
		$na_pragu = $this->proizvod( '10', 5 );
		WC()->cart->add_to_cart( $na_pragu->get_id(), 1 );
		$html_prag = $this->html_kosarice();
		$this->assertStringContainsString( 'Na zalihi', $html_prag );
		$this->assertStringNotContainsString( 'Zaliha: još', $html_prag );
	}

	/**
	 * Potvrda pražnjenja koristi zajedničku ljusku.
	 */
	public function test_popup_brisanja_je_dijalog() {
		$html = farmaceut_html_ukloni_kosaricu();
		$this->assertStringContainsString( 'data-preklop', $html );
		$this->assertStringContainsString( 'role="dialog"', $html );
		$this->assertStringContainsString( 'Ukloni sve proizvode', $html );
		$this->assertStringContainsString( 'Zadrži proizvode', $html );
		$this->assertStringContainsString( 'sve proizvode iz košarice', $html );
	}

	/**
	 * Poziv na prijavu vidi samo gost.
	 */
	public function test_callout_samo_za_gosta() {
		$proizvod = $this->proizvod( '10' );
		WC()->cart->add_to_cart( $proizvod->get_id(), 1 );

		$html_gost = $this->html_kosarice();
		$this->assertStringContainsString( 'data-kosarica-callout', $html_gost );

		$korisnik = self::factory()->user->create();
		wp_set_current_user( $korisnik );
		$html_prijavljen = $this->html_kosarice();
		$this->assertStringNotContainsString( 'data-kosarica-callout', $html_prijavljen );
	}

	/**
	 * Prazna košarica nudi povratak u trgovinu.
	 */
	public function test_prazna_kosarica() {
		$html = $this->html_kosarice();
		$this->assertStringContainsString( 'Košarica je prazna', $html );
		$this->assertStringContainsString( wc_get_page_permalink( 'shop' ), $html );
	}

	/**
	 * Promjena količine mijenja ukupni iznos košarice.
	 */
	public function test_kolicina_mijenja_ukupno() {
		$proizvod = $this->proizvod( '10' );
		$kljuc    = WC()->cart->add_to_cart( $proizvod->get_id(), 1 );
		$this->assertNotEmpty( $kljuc );

		$prije = (float) WC()->cart->get_total( 'edit' );
		$this->assertTrue( farmaceut_kosarica_postavi_kolicinu( $kljuc, 3 ) );
		WC()->cart->calculate_totals();
		$poslije = (float) WC()->cart->get_total( 'edit' );

		$this->assertGreaterThan( $prije, $poslije );
		$this->assertSame( 3, WC()->cart->get_cart_item( $kljuc )['quantity'] );
	}

	/**
	 * Drugi kupon zamjenjuje prvi jer je dopušten jedan kod.
	 */
	public function test_jedan_kupon_po_narudzbi() {
		$proizvod = $this->proizvod( '20' );
		WC()->cart->add_to_cart( $proizvod->get_id(), 1 );

		$prvi = new WC_Coupon();
		$prvi->set_code( 'zima20' );
		$prvi->set_discount_type( 'fixed_cart' );
		$prvi->set_amount( 2 );
		$prvi->save();

		$drugi = new WC_Coupon();
		$drugi->set_code( 'ljeto20' );
		$drugi->set_discount_type( 'fixed_cart' );
		$drugi->set_amount( 3 );
		$drugi->save();

		$this->assertTrue( farmaceut_kosarica_primijeni_kupon( 'zima20' ) );
		$this->assertTrue( farmaceut_kosarica_primijeni_kupon( 'ljeto20' ) );
		$this->assertSame( array( 'ljeto20' ), array_values( WC()->cart->get_applied_coupons() ) );
	}

	/**
	 * Neispravan kod ne smije skinuti već primijenjeni popust.
	 */
	public function test_neuspjeli_kupon_zadrzava_postojeci() {
		$proizvod = $this->proizvod( '20' );
		WC()->cart->add_to_cart( $proizvod->get_id(), 1 );

		$kupon = new WC_Coupon();
		$kupon->set_code( 'zima20' );
		$kupon->set_discount_type( 'fixed_cart' );
		$kupon->set_amount( 2 );
		$kupon->save();

		$this->assertTrue( farmaceut_kosarica_primijeni_kupon( 'zima20' ) );
		$this->assertFalse( farmaceut_kosarica_primijeni_kupon( 'nepostojeci-kod' ) );
		$this->assertSame( array( 'zima20' ), array_values( WC()->cart->get_applied_coupons() ) );
		$this->assertSame( 'zima20', farmaceut_kosarica_primijenjeni_kupon() );
	}

	/**
	 * Nepostojeći kod vraća hrvatsku poruku.
	 */
	public function test_nepostojeci_kupon_ima_hrvatsku_poruku() {
		$proizvod = $this->proizvod( '20' );
		WC()->cart->add_to_cart( $proizvod->get_id(), 1 );

		$this->assertFalse( farmaceut_kosarica_primijeni_kupon( 'nema-koda' ) );
		$poruka = farmaceut_kupon_zadnja_poruka();
		$this->assertSame( 'Kod za popust ne postoji.', $poruka );
	}

	/**
	 * Previše neuspjelih pokušaja blokira pogađanje kodova.
	 */
	public function test_kupon_rate_limit() {
		$proizvod = $this->proizvod( '20' );
		WC()->cart->add_to_cart( $proizvod->get_id(), 1 );

		for ( $i = 0; $i < 8; $i++ ) {
			$this->assertFalse( farmaceut_kosarica_primijeni_kupon( 'pogodak-' . $i ) );
		}

		$this->assertFalse( farmaceut_kosarica_primijeni_kupon( 'pogodak-jos' ) );
		$this->assertSame( 'Previše pokušaja. Pričekaj nekoliko minuta.', farmaceut_kupon_zadnja_poruka() );
	}

	/**
	 * Kupon ne mijenja jediničnu cijenu stavke ni Omnibus iznos.
	 */
	public function test_kupon_ne_mijenja_cijenu_stavke() {
		$proizvod = $this->proizvod( '20' );
		$proizvod->set_sale_price( '16' );
		$proizvod->save();
		WC()->cart->add_to_cart( $proizvod->get_id(), 1 );

		$kupon = new WC_Coupon();
		$kupon->set_code( 'zima20' );
		$kupon->set_discount_type( 'fixed_cart' );
		$kupon->set_amount( 2 );
		$kupon->save();

		$prije = farmaceut_kosarica_cijena( $proizvod );
		$this->assertTrue( farmaceut_kosarica_primijeni_kupon( 'zima20' ) );
		$poslije = farmaceut_kosarica_cijena( wc_get_product( $proizvod->get_id() ) );
		$this->assertSame( $prije, $poslije );

		$sazetak = farmaceut_kosarica_sazetak();
		$this->assertNotEmpty( $sazetak['kuponi'] );
		$this->assertSame( 'zima20', $sazetak['kuponi'][0]['kod'] );
		$this->assertGreaterThan( 0, $sazetak['kuponi'][0]['iznos'] );
	}

	/**
	 * Ukupna cijena prati retke sažetka i ne uključuje dostavu.
	 */
	public function test_ukupno_ne_ukljucuje_dostavu() {
		$proizvod = $this->proizvod( '10' );
		WC()->cart->add_to_cart( $proizvod->get_id(), 1 );

		$zona     = WC_Shipping_Zones::get_zone( 0 );
		$instanca = $zona->add_shipping_method( 'flat_rate' );
		update_option(
			'woocommerce_flat_rate_' . $instanca . '_settings',
			array(
				'title'      => 'Dostava',
				'tax_status' => 'none',
				'cost'       => '5',
			)
		);

		if ( WC()->customer ) {
			WC()->customer->set_billing_country( 'HR' );
			WC()->customer->set_shipping_country( 'HR' );
		}

		WC()->cart->calculate_shipping();
		WC()->cart->calculate_totals();

		$sazetak = farmaceut_kosarica_sazetak();
		$stavke  = (float) WC()->cart->get_cart_contents_total() + (float) WC()->cart->get_cart_contents_tax();

		$this->assertGreaterThan( 0, (float) WC()->cart->get_shipping_total() );
		$this->assertEqualsWithDelta( $stavke, (float) $sazetak['ukupno'], 0.001 );
		$this->assertEqualsWithDelta( (float) WC()->cart->get_total( 'edit' ) - (float) WC()->cart->get_shipping_total() - (float) WC()->cart->get_shipping_tax(), (float) $sazetak['ukupno'], 0.001 );

		$zona->delete_shipping_method( $instanca );
	}

	/**
	 * WooCommerce obavijest ostaje vidljiva na stranici košarice.
	 */
	public function test_obavijest_kosarice_je_vidljiva() {
		$proizvod = $this->proizvod( '10' );
		WC()->cart->add_to_cart( $proizvod->get_id(), 1 );
		wc_add_notice( 'Količina je smanjena zbog zalihe.', 'error' );

		$html = $this->html_kosarice();

		$this->assertStringContainsString( 'Količina je smanjena zbog zalihe.', $html );
		$this->assertStringContainsString( 'data-kosarica-obavijesti-wc', $html );
		wc_clear_notices();
	}

	/**
	 * Gumb za izmjenu nosi trenutne atribute varijacije.
	 */
	public function test_promijeni_nosi_trenutne_atribute() {
		list( $roditelj, $varijacija ) = $this->varijabilni();
		WC()->cart->add_to_cart( $roditelj->get_id(), 2, $varijacija->get_id(), array( 'attribute_okus' => 'tamna' ) );

		$html = $this->html_kosarice();

		$this->assertMatchesRegularExpression( '/data-kosarica-atributi="[^"]*attribute_okus[^"]*tamna/', $html );
	}

	/**
	 * Skriveni paneli i uski dijalog ne smiju izgubiti zadani prikaz.
	 */
	public function test_stilovi_skrivaju_panel_i_drze_uski_dijalog() {
		$preklop = (string) file_get_contents( get_template_directory() . '/assets/css/preklop.css' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- lokalni CSS teme.

		$this->assertMatchesRegularExpression( '/\.preklop \[hidden\][^{]*\{[^}]*display:\s*none/', $preklop );
		$this->assertStringContainsString( '.preklop--dijalog.preklop--uski .preklop__okvir', $preklop );
	}

	/**
	 * Očekivana dostava nestaje kad stavka nije na zalihi.
	 */
	public function test_dostava_skrivena_kad_nema_zalihe() {
		$proizvod = $this->proizvod( '10', 4 );
		WC()->cart->add_to_cart( $proizvod->get_id(), 1 );
		$this->assertStringContainsString( 'Očekivana dostava', $this->html_kosarice() );

		$proizvod->set_stock_quantity( 0 );
		$proizvod->set_stock_status( 'outofstock' );
		$proizvod->save();
		$this->assertStringNotContainsString( 'Očekivana dostava', $this->html_kosarice() );
	}

	/**
	 * Sadržaj predloška teme.
	 *
	 * @param string $relativna Template path under woocommerce/.
	 * @return string
	 */
	private function predlozak( $relativna ) {
		$putanja = get_template_directory() . '/woocommerce/' . $relativna;
		$this->assertFileExists( $putanja );
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- lokalni predložak teme.
		return (string) file_get_contents( $putanja );
	}
}
