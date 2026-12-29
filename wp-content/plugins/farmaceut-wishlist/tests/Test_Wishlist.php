<?php
/**
 * Integracijski testovi liste želja.
 *
 * @package Farmaceut_Wishlist
 */

/**
 * Spajanje gosta, dodavanje u košaricu i preskakanje nedostupnih.
 */
class Test_Wishlist extends WP_UnitTestCase {

	/**
	 * Učitaj WooCommerce i isprazni listu.
	 */
	public function set_up() {
		parent::set_up();
		if ( ! class_exists( 'WooCommerce' ) || ! class_exists( 'Farmaceut_Wishlist_Spremiste' ) ) {
			$this->markTestSkipped( 'WooCommerce ili lista želja nisu učitani.' );
		}
		if ( ! get_option( 'woocommerce_version' ) ) {
			WC_Install::install();
		}
		if ( null === WC()->cart ) {
			wc_load_cart();
		}
		WC()->cart->empty_cart();
		wp_set_current_user( 0 );
		unset( $_COOKIE[ Farmaceut_Wishlist_Spremiste::KOLACIC ] );
	}

	/**
	 * Stvori jednostavan proizvod.
	 *
	 * @param string $naziv Name.
	 * @param string $zaliha Stock status.
	 * @return WC_Product_Simple
	 */
	private function proizvod( string $naziv, string $zaliha = 'instock' ): WC_Product_Simple {
		$proizvod = new WC_Product_Simple();
		$proizvod->set_name( $naziv );
		$proizvod->set_regular_price( '10' );
		$proizvod->set_status( 'publish' );
		$proizvod->set_stock_status( $zaliha );
		$proizvod->save();
		return $proizvod;
	}

	/**
	 * Prijava spaja kolačić gosta s računom bez duplikata.
	 */
	public function test_spajanje_gosta_u_racun_bez_duplikata() {
		$prvi  = $this->proizvod( 'Želja jedan' );
		$drugi = $this->proizvod( 'Želja dva' );
		$treci = $this->proizvod( 'Želja tri' );

		$korisnik = self::factory()->user->create( array( 'role' => 'customer' ) );
		update_user_meta( $korisnik, Farmaceut_Wishlist_Spremiste::META, array( $prvi->get_id(), $drugi->get_id() ) );

		$_COOKIE[ Farmaceut_Wishlist_Spremiste::KOLACIC ] = $drugi->get_id() . ',' . $treci->get_id();

		$spoj = Farmaceut_Wishlist_Spremiste::spoji_gosta( $korisnik );

		$this->assertSame( array( $prvi->get_id(), $drugi->get_id(), $treci->get_id() ), $spoj );
		$this->assertSame( $spoj, Farmaceut_Wishlist_Spremiste::procitaj_meta( $korisnik ) );
		$this->assertArrayNotHasKey( Farmaceut_Wishlist_Spremiste::KOLACIC, $_COOKIE );
	}

	/**
	 * Dodaj sve ne zamjenjuje postojeću košaricu.
	 */
	public function test_dodaj_sve_ne_zamjenjuje_kosaricu() {
		$u_kosarici = $this->proizvod( 'Već u košarici' );
		$sa_liste   = $this->proizvod( 'S liste' );

		WC()->cart->add_to_cart( $u_kosarici->get_id(), 2 );
		Farmaceut_Wishlist_Spremiste::spremi( array( $sa_liste->get_id() ) );

		$ishod = Farmaceut_Wishlist_Kosarica::dodaj_sve_dostupne();

		$this->assertSame( 1, $ishod['dodano'] );
		$this->assertSame( 3, WC()->cart->get_cart_contents_count() );
		$this->assertNotEmpty( WC()->cart->find_product_in_cart( WC()->cart->generate_cart_id( $u_kosarici->get_id() ) ) );
		$this->assertSame( array( $sa_liste->get_id() ), Farmaceut_Wishlist_Spremiste::idovi() );
	}

	/**
	 * Nedostupni proizvodi se preskaču.
	 */
	public function test_nedostupni_se_preskacu() {
		$dostupan   = $this->proizvod( 'Dostupan' );
		$nedostupan = $this->proizvod( 'Nedostupan', 'outofstock' );

		Farmaceut_Wishlist_Spremiste::spremi( array( $dostupan->get_id(), $nedostupan->get_id() ) );

		$ishod = Farmaceut_Wishlist_Kosarica::dodaj_sve_dostupne();

		$this->assertSame( 1, $ishod['dodano'] );
		$this->assertSame( 1, $ishod['preskoceno'] );
		$this->assertSame( 1, WC()->cart->get_cart_contents_count() );
		$this->assertNotEmpty( WC()->cart->find_product_in_cart( WC()->cart->generate_cart_id( $dostupan->get_id() ) ) );
		$this->assertEmpty( WC()->cart->find_product_in_cart( WC()->cart->generate_cart_id( $nedostupan->get_id() ) ) );

		$pojedinacno = Farmaceut_Wishlist_Kosarica::dodaj_jedan( $nedostupan->get_id() );
		$this->assertWPError( $pojedinacno );
	}

	/**
	 * Stranica liste želja postoji i ima naslov.
	 */
	public function test_stranica_liste_zelja() {
		Farmaceut_Wishlist_Prikaz::osiguraj_stranicu();
		$stranica = get_page_by_path( 'lista-zelja' );
		$this->assertInstanceOf( WP_Post::class, $stranica );

		$html = Farmaceut_Wishlist_Prikaz::html_sadrzaja();
		$this->assertStringContainsString( 'Lista želja', $html );
		$this->assertStringContainsString( 'Na listi želja još nema proizvoda.', $html );
	}

	/**
	 * Obrisani proizvod ne ulazi u broj i nestaje s liste.
	 */
	public function test_obrisani_proizvod_ne_ulazi_u_broj() {
		$zivi = $this->proizvod( 'Živi' );
		$id   = $zivi->get_id();
		Farmaceut_Wishlist_Spremiste::spremi( array( $id, 999999 ) );

		$this->assertSame( array( $id ), Farmaceut_Wishlist_Spremiste::idovi() );
		$this->assertSame( 1, Farmaceut_Wishlist_Spremiste::broj() );
	}

	/**
	 * Skica ostaje spremljena i vraća se na listu kad se ponovno objavi.
	 */
	public function test_skica_ostaje_spremljena() {
		$proizvod = $this->proizvod( 'Skica' );
		$id       = $proizvod->get_id();
		Farmaceut_Wishlist_Spremiste::spremi( array( $id ) );

		$proizvod->set_status( 'draft' );
		$proizvod->save();

		$this->assertSame( array( $id ), Farmaceut_Wishlist_Spremiste::idovi() );
		$this->assertSame( 0, Farmaceut_Wishlist_Spremiste::broj() );
		$this->assertSame( array(), Farmaceut_Wishlist_Prikaz::proizvodi() );

		$proizvod->set_status( 'publish' );
		$proizvod->save();

		$this->assertSame( 1, Farmaceut_Wishlist_Spremiste::broj() );
		$this->assertCount( 1, Farmaceut_Wishlist_Prikaz::proizvodi() );
	}

	/**
	 * Puna lista ne prihvaća novi proizvod.
	 */
	public function test_puna_lista_ne_prihvaca_novi() {
		$idovi = array();
		for ( $i = 0; $i < Farmaceut_Wishlist_Spremiste::NAJVISE; $i++ ) {
			$idovi[] = $this->proizvod( 'Puna ' . $i )->get_id();
		}
		Farmaceut_Wishlist_Spremiste::spremi( $idovi );

		$novi = $this->proizvod( 'Preko limita' );
		$this->assertFalse( Farmaceut_Wishlist_Spremiste::dodaj( $novi->get_id() ) );
		$this->assertSame( Farmaceut_Wishlist_Spremiste::NAJVISE, Farmaceut_Wishlist_Spremiste::broj() );
		$this->assertFalse( Farmaceut_Wishlist_Spremiste::ima( $novi->get_id() ) );
	}

	/**
	 * Kad je zaliha već u košarici, proizvod više nije dostupan za dodavanje.
	 */
	public function test_zaliha_vec_u_kosarici_nije_dostupna() {
		$proizvod = $this->proizvod( 'Jedan komad' );
		$proizvod->set_manage_stock( true );
		$proizvod->set_stock_quantity( 1 );
		$proizvod->save();

		WC()->cart->add_to_cart( $proizvod->get_id(), 1 );

		$svjezi = wc_get_product( $proizvod->get_id() );
		$this->assertFalse( Farmaceut_Wishlist_Kosarica::dostupan( $svjezi ) );
		$this->assertTrue( Farmaceut_Wishlist_Kosarica::na_zalihi( $svjezi ) );
		$this->assertNotSame( 'nema', Farmaceut_Wishlist_Prikaz::zaliha( $svjezi )['kljuc'] );
		$this->assertWPError( Farmaceut_Wishlist_Kosarica::dodaj_jedan( $proizvod->get_id() ) );
		$this->assertSame( 1, WC()->cart->get_cart_contents_count() );
	}

	/**
	 * Zajednička zaliha roditelja vrijedi za sve varijacije.
	 */
	public function test_zajednicka_zaliha_roditelja() {
		list( $roditelj, $prva, $druga ) = $this->varijabilni();
		$roditelj->set_manage_stock( true );
		$roditelj->set_stock_quantity( 1 );
		$roditelj->save();

		$prva->set_manage_stock( false );
		$prva->set_stock_quantity( null );
		$prva->save();
		$druga->set_manage_stock( false );
		$druga->set_stock_quantity( null );
		$druga->save();
		WC_Product_Variable::sync( $roditelj->get_id() );

		WC()->cart->add_to_cart( $roditelj->get_id(), 1, $prva->get_id(), $prva->get_variation_attributes() );

		$svjezi = wc_get_product( $roditelj->get_id() );
		$this->assertTrue( Farmaceut_Wishlist_Kosarica::na_zalihi( $svjezi ) );
		$this->assertFalse( Farmaceut_Wishlist_Kosarica::dostupan( $svjezi ) );
		$this->assertNull( Farmaceut_Wishlist_Kosarica::varijacija_za_dodavanje( $svjezi ) );
	}

	/**
	 * Neuspjelo dodavanje vraća prethodne WooCommerce obavijesti.
	 */
	public function test_neuspjelo_dodavanje_ne_ostavlja_obavijesti() {
		$proizvod = $this->proizvod( 'Validacija' );
		wc_clear_notices();
		wc_add_notice( 'Postojeća poruka', 'success' );

		$odbij = static function () {
			wc_add_notice( 'Nova greška', 'error' );
			return 0;
		};
		add_filter( 'woocommerce_add_to_cart_quantity', $odbij );

		$ishod = Farmaceut_Wishlist_Kosarica::dodaj_jedan( $proizvod->get_id() );

		remove_filter( 'woocommerce_add_to_cart_quantity', $odbij );

		$this->assertWPError( $ishod );
		$obavijesti = wc_get_notices();
		$this->assertCount( 1, $obavijesti['success'] );
		$this->assertSame( 'Postojeća poruka', $obavijesti['success'][0]['notice'] );
		$this->assertEmpty( $obavijesti['error'] ?? array() );
	}

	/**
	 * Varijabilni proizvod dodaje sljedeću varijaciju kad je prva već u košarici.
	 */
	public function test_varijacija_preskace_iscrpljenu_zalihu() {
		list( $roditelj, $prva, $druga ) = $this->varijabilni();

		WC()->cart->add_to_cart( $roditelj->get_id(), 1, $prva->get_id(), $prva->get_variation_attributes() );

		$odabrana = Farmaceut_Wishlist_Kosarica::varijacija_za_dodavanje( wc_get_product( $roditelj->get_id() ) );
		$this->assertInstanceOf( WC_Product_Variation::class, $odabrana );
		$this->assertSame( $druga->get_id(), $odabrana->get_id() );

		$prikaz = Farmaceut_Wishlist_Kosarica::proizvod_za_prikaz( wc_get_product( $roditelj->get_id() ) );
		$this->assertSame( $druga->get_id(), $prikaz->get_id() );

		$zaliha = Farmaceut_Wishlist_Prikaz::zaliha( wc_get_product( $roditelj->get_id() ) );
		$this->assertSame( 'niska', $zaliha['kljuc'] );
		$this->assertStringContainsString( '2', $zaliha['broj'] );

		$this->assertTrue( Farmaceut_Wishlist_Kosarica::dodaj_jedan( $roditelj->get_id() ) );
		$this->assertNotEmpty( WC()->cart->find_product_in_cart( WC()->cart->generate_cart_id( $roditelj->get_id(), $druga->get_id(), $druga->get_variation_attributes() ) ) );
	}

	/**
	 * Varijabilni proizvod s dvije varijacije na zalihi.
	 *
	 * @return array{0:WC_Product_Variable,1:WC_Product_Variation,2:WC_Product_Variation}
	 */
	private function varijabilni(): array {
		$roditelj = new WC_Product_Variable();
		$roditelj->set_name( 'Želja varijacija' );
		$roditelj->set_status( 'publish' );
		$atribut = new WC_Product_Attribute();
		$atribut->set_name( 'okus' );
		$atribut->set_options( array( 'tamna', 'mlijecna' ) );
		$atribut->set_visible( true );
		$atribut->set_variation( true );
		$roditelj->set_attributes( array( $atribut ) );
		$roditelj->save();

		$prva = new WC_Product_Variation();
		$prva->set_parent_id( $roditelj->get_id() );
		$prva->set_attributes( array( 'okus' => 'tamna' ) );
		$prva->set_regular_price( '8' );
		$prva->set_manage_stock( true );
		$prva->set_stock_quantity( 1 );
		$prva->set_status( 'publish' );
		$prva->save();

		$druga = new WC_Product_Variation();
		$druga->set_parent_id( $roditelj->get_id() );
		$druga->set_attributes( array( 'okus' => 'mlijecna' ) );
		$druga->set_regular_price( '14' );
		$druga->set_manage_stock( true );
		$druga->set_stock_quantity( 2 );
		$druga->set_status( 'publish' );
		$druga->save();

		WC_Product_Variable::sync( $roditelj->get_id() );

		return array(
			wc_get_product( $roditelj->get_id() ),
			wc_get_product( $prva->get_id() ),
			wc_get_product( $druga->get_id() ),
		);
	}
}
