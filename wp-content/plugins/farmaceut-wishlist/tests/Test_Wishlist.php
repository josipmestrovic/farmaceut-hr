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
}
