<?php
/**
 * Pretplata, potvrda, slanje i odjava obavijesti o zalihi.
 *
 * @package Farmaceut_Wishlist
 */

/**
 * Okidač povratka na zalihu šalje jednu poruku, a odjava briše pretplatu.
 */
class Test_Zaliha extends WP_UnitTestCase {

	/**
	 * Uhvaćene poruke.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	private array $mailovi = array();

	/**
	 * Priprema tablice i hvata e-mail.
	 */
	public function set_up() {
		parent::set_up();
		if ( ! class_exists( 'WooCommerce' ) || ! class_exists( 'Farmaceut_Zaliha' ) ) {
			$this->markTestSkipped( 'WooCommerce ili obavijesti o zalihi nisu učitani.' );
		}
		if ( ! get_option( 'woocommerce_version' ) ) {
			WC_Install::install();
		}
		Farmaceut_Zaliha_Spremiste::instaliraj();
		$this->mailovi = array();
		add_filter( 'pre_wp_mail', array( $this, 'uhvati_mail' ), 10, 2 );
		wp_set_current_user( 0 );
	}

	/**
	 * Skida filter e-maila.
	 */
	public function tear_down() {
		remove_filter( 'pre_wp_mail', array( $this, 'uhvati_mail' ), 10 );
		parent::tear_down();
	}

	/**
	 * Sprema poruku i sprječava stvarno slanje.
	 *
	 * @param null|bool            $kratko Short-circuit.
	 * @param array<string, mixed> $podaci Mail args.
	 * @return bool
	 */
	public function uhvati_mail( $kratko, $podaci ) {
		unset( $kratko );
		$this->mailovi[] = $podaci;
		return true;
	}

	/**
	 * Proizvod bez zalihe.
	 *
	 * @return WC_Product_Simple
	 */
	private function rasprodani(): WC_Product_Simple {
		$proizvod = new WC_Product_Simple();
		$proizvod->set_name( 'Cink test' );
		$proizvod->set_regular_price( '9.40' );
		$proizvod->set_status( 'publish' );
		$proizvod->set_manage_stock( true );
		$proizvod->set_stock_quantity( 0 );
		$proizvod->set_stock_status( 'outofstock' );
		$proizvod->save();
		return $proizvod;
	}

	/**
	 * Prijava bez privole se odbija.
	 */
	public function test_prijava_trazi_privolu() {
		$proizvod = $this->rasprodani();
		$ishod    = Farmaceut_Zaliha::obradi_prijavu(
			array(
				'nonce'    => wp_create_nonce( 'farmaceut-zaliha' ),
				'email'    => 'kupac@example.com',
				'proizvod' => $proizvod->get_id(),
			)
		);

		$this->assertWPError( $ishod );
		$this->assertCount( 0, $this->mailovi );
	}

	/**
	 * Neispravan e-mail se odbija.
	 */
	public function test_neispravan_email() {
		$proizvod = $this->rasprodani();
		$ishod    = Farmaceut_Zaliha::obradi_prijavu(
			array(
				'nonce'    => wp_create_nonce( 'farmaceut-zaliha' ),
				'email'    => 'nije-email',
				'privola'  => '1',
				'proizvod' => $proizvod->get_id(),
			)
		);

		$this->assertWPError( $ishod );
	}

	/**
	 * Potvrda aktivira pretplatu, a povratak na zalihu šalje jednu poruku.
	 */
	public function test_povratak_salje_jednu_poruku() {
		$proizvod = $this->rasprodani();
		$ishod    = Farmaceut_Zaliha::obradi_prijavu(
			array(
				'nonce'    => wp_create_nonce( 'farmaceut-zaliha' ),
				'email'    => 'kupac@example.com',
				'privola'  => '1',
				'proizvod' => $proizvod->get_id(),
			)
		);

		$this->assertIsString( $ishod );
		$this->assertCount( 1, $this->mailovi );
		$this->assertSame( 0, Farmaceut_Zaliha::posalji_obavijesti( $proizvod->get_id(), 0 ) );

		preg_match( '/token=([^"&]+)/', (string) $this->mailovi[0]['message'], $pogodak );
		$this->assertNotEmpty( $pogodak[1] ?? '' );
		$red = Farmaceut_Zaliha_Spremiste::po_potvrdi( Farmaceut_Zaliha_Spremiste::hash( rawurldecode( $pogodak[1] ) ) );
		$this->assertNotNull( $red );
		Farmaceut_Zaliha_Spremiste::potvrdi( (int) $red->id, Farmaceut_Zaliha_Spremiste::hash( 'odjava-test' ) );

		$proizvod->set_stock_quantity( 4 );
		$proizvod->set_stock_status( 'instock' );
		$proizvod->save();

		$this->mailovi = array();
		$prvo          = Farmaceut_Zaliha::posalji_obavijesti( $proizvod->get_id(), 0 );
		$drugo         = Farmaceut_Zaliha::posalji_obavijesti( $proizvod->get_id(), 0 );

		$this->assertSame( 1, $prvo );
		$this->assertSame( 0, $drugo );
		$this->assertCount( 1, $this->mailovi );
		$this->assertSame( 'Proizvod je ponovno na stanju', $this->mailovi[0]['subject'] );
		$poslana = Farmaceut_Zaliha_Spremiste::nadji( $proizvod->get_id(), 0, 'kupac@example.com' );
		$this->assertNotNull( $poslana );
		$this->assertSame( 'notified', $poslana->status );
		preg_match( '/token=([^"&]+)/', (string) $this->mailovi[0]['message'], $odjava );
		$this->assertNotEmpty( $odjava[1] ?? '' );
		$this->assertNotNull( Farmaceut_Zaliha_Spremiste::po_odjavi( Farmaceut_Zaliha_Spremiste::hash( rawurldecode( $odjava[1] ) ) ) );
	}

	/**
	 * Odjava briše pretplatu.
	 */
	public function test_odjava_brise_pretplatu() {
		$proizvod = $this->rasprodani();
		Farmaceut_Zaliha::obradi_prijavu(
			array(
				'nonce'    => wp_create_nonce( 'farmaceut-zaliha' ),
				'email'    => 'odjava@example.com',
				'privola'  => '1',
				'proizvod' => $proizvod->get_id(),
			)
		);

		preg_match( '/token=([^"&]+)/', (string) $this->mailovi[0]['message'], $pogodak );
		$red = Farmaceut_Zaliha_Spremiste::po_potvrdi( Farmaceut_Zaliha_Spremiste::hash( rawurldecode( $pogodak[1] ) ) );
		$this->assertNotNull( $red );

		$token = 'odjava-token-test';
		Farmaceut_Zaliha_Spremiste::potvrdi( (int) $red->id, Farmaceut_Zaliha_Spremiste::hash( $token ) );
		$aktivna = Farmaceut_Zaliha_Spremiste::po_odjavi( Farmaceut_Zaliha_Spremiste::hash( $token ) );
		$this->assertNotNull( $aktivna );

		Farmaceut_Zaliha_Spremiste::obrisi( (int) $aktivna->id );
		$this->assertNull( Farmaceut_Zaliha_Spremiste::nadji( $proizvod->get_id(), 0, 'odjava@example.com' ) );
	}

	/**
	 * Šesta prijava u kratkom roku se odbija.
	 */
	public function test_rate_limit() {
		$proizvod = $this->rasprodani();
		$zadnji   = null;
		for ( $i = 0; $i < 6; $i++ ) {
			$zadnji = Farmaceut_Zaliha::obradi_prijavu(
				array(
					'nonce'    => wp_create_nonce( 'farmaceut-zaliha' ),
					'email'    => 'limit@example.com',
					'privola'  => '1',
					'proizvod' => $proizvod->get_id(),
				)
			);
		}

		$this->assertWPError( $zadnji );
	}
}
