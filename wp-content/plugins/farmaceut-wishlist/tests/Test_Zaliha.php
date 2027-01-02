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
	 * Kad je uključeno, slanje e-maila pada.
	 *
	 * @var bool
	 */
	private bool $odbij_mail = false;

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
		$this->mailovi    = array();
		$this->odbij_mail = false;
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
		if ( $this->odbij_mail ) {
			return false;
		}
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
	 * Obrazac privole početno nije označen.
	 */
	public function test_obrazac_privola_nije_oznacena() {
		$proizvod = $this->rasprodani();
		ob_start();
		Farmaceut_Zaliha::ispisi_obrazac( $proizvod, 0, false, false );
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( 'name="privola"', $html );
		$this->assertDoesNotMatchRegularExpression( '/name="privola"[^>]*\schecked/', $html );
	}

	/**
	 * Neuspjelo slanje se ponavlja ograničen broj puta.
	 */
	public function test_neuspjelo_slanje_ima_granicu_ponavljanja() {
		$proizvod = $this->rasprodani();
		Farmaceut_Zaliha::obradi_prijavu(
			array(
				'nonce'    => wp_create_nonce( 'farmaceut-zaliha' ),
				'email'    => 'ponavljanje@example.com',
				'privola'  => '1',
				'proizvod' => $proizvod->get_id(),
			)
		);

		preg_match( '/token=([^"&]+)/', (string) $this->mailovi[0]['message'], $pogodak );
		$red = Farmaceut_Zaliha_Spremiste::po_potvrdi( Farmaceut_Zaliha_Spremiste::hash( rawurldecode( $pogodak[1] ) ) );
		$this->assertNotNull( $red );
		Farmaceut_Zaliha_Spremiste::potvrdi( (int) $red->id, Farmaceut_Zaliha_Spremiste::hash( 'odjava-ponavljanje' ) );

		$proizvod->set_stock_quantity( 3 );
		$proizvod->set_stock_status( 'instock' );
		$proizvod->save();

		$this->odbij_mail = true;
		$this->assertSame( 0, Farmaceut_Zaliha::posalji_obavijesti( $proizvod->get_id(), 0, 0 ) );
		$aktivna = Farmaceut_Zaliha_Spremiste::nadji( $proizvod->get_id(), 0, 'ponavljanje@example.com' );
		$this->assertNotNull( $aktivna );
		$this->assertSame( 'active', $aktivna->status );
		$this->assertNotFalse( $this->zakazano_ponavljanje( $proizvod->get_id(), 1 ) );

		$this->assertSame( 0, Farmaceut_Zaliha::posalji_obavijesti( $proizvod->get_id(), 0, 5 ) );
		$this->assertFalse( $this->zakazano_ponavljanje( $proizvod->get_id(), 6 ) );
		$jos = Farmaceut_Zaliha_Spremiste::nadji( $proizvod->get_id(), 0, 'ponavljanje@example.com' );
		$this->assertNotNull( $jos );
		$this->assertSame( 'active', $jos->status );
	}

	/**
	 * Je li zakazan sljedeći pokušaj slanja.
	 *
	 * @param int $product_id Product id.
	 * @param int $pokusaj    Attempt.
	 * @return bool
	 */
	private function zakazano_ponavljanje( int $product_id, int $pokusaj ): bool {
		$args = array( $product_id, 0, $pokusaj );
		if ( function_exists( 'as_next_scheduled_action' ) ) {
			return (bool) as_next_scheduled_action( Farmaceut_Zaliha::HOOK_OBAVIJEST, $args, 'farmaceut-zaliha' );
		}

		return (bool) wp_next_scheduled( Farmaceut_Zaliha::HOOK_OBAVIJEST, $args );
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
