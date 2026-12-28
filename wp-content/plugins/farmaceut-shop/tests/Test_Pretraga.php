<?php
/**
 * Testovi pretrage proizvoda.
 *
 * @package Farmaceut_Shop
 */

/**
 * Pretraga kataloga.
 */
class Test_Pretraga extends WP_UnitTestCase {

	/**
	 * Preskoči ako modul nije učitan.
	 */
	public function set_up() {
		parent::set_up();
		if ( ! class_exists( 'WooCommerce' ) || ! class_exists( 'Farmaceut_Shop_Pretraga' ) ) {
			$this->markTestSkipped( 'Pretraga nije učitana.' );
		}
		if ( ! get_option( 'woocommerce_version' ) ) {
			WC_Install::install();
		}
	}

	/**
	 * Stvori proizvod.
	 *
	 * @param string $naziv Name.
	 * @param string $sku   SKU.
	 * @param string $opis  Short description.
	 * @return int
	 */
	private function proizvod( string $naziv, string $sku, string $opis = '' ): int {
		$proizvod = new WC_Product_Simple();
		$proizvod->set_name( $naziv );
		$proizvod->set_status( 'publish' );
		$proizvod->set_catalog_visibility( 'visible' );
		$proizvod->set_regular_price( '12.00' );
		$proizvod->set_sku( $sku );
		$proizvod->set_short_description( $opis );
		return $proizvod->save();
	}

	/**
	 * Pretraga vraća samo proizvode, ne objave, i skriva exclude-from-search.
	 */
	public function test_samo_proizvodi_i_skriveni() {
		$id = $this->proizvod( 'Magnezij citrat', 'SKU-MAG' );
		self::factory()->post->create(
			array(
				'post_title'  => 'Magnezij članak',
				'post_status' => 'publish',
				'post_type'   => 'post',
			)
		);

		$skriven  = $this->proizvod( 'Magnezij skriven', 'SKU-HIDE' );
		$proizvod = wc_get_product( $skriven );
		$this->assertInstanceOf( WC_Product::class, $proizvod );
		$proizvod->set_catalog_visibility( 'hidden' );
		$proizvod->save();

		$ids = Farmaceut_Shop_Pretraga::ids_pojma( 'magnezij' );
		$this->assertContains( $id, $ids );
		$this->assertNotContains( $skriven, $ids );

		$this->go_to( home_url( '/?s=magnezij&post_type=product' ) );
		$this->assertTrue( is_search() );
		$this->assertFalse( apply_filters( 'woocommerce_redirect_single_search_result', true ) );
		$nadjeno = array();
		while ( have_posts() ) {
			the_post();
			$nadjeno[] = get_post_type();
			$this->assertSame( 'product', get_post_type() );
		}
		$this->assertNotEmpty( $nadjeno );
	}

	/**
	 * SKU i dijakritika pronalaze proizvod.
	 */
	public function test_sku_i_dijakritika() {
		$id = $this->proizvod( 'Čaj od kamilice', 'SKU-CAJ-99', 'Umirujući čaj' );

		$this->assertContains( $id, Farmaceut_Shop_Pretraga::ids_pojma( 'SKU-CAJ-99' ) );
		$this->assertContains( $id, Farmaceut_Shop_Pretraga::ids_pojma( 'caj' ) );
		$this->assertSame( 'caj', Farmaceut_Shop_Pretraga::bez_dijakritika( 'Čaj' ) );

		$vise = $this->proizvod( 'Magnezij citrat 400 mg', 'SKU-MAG-400' );
		$this->assertContains( $vise, Farmaceut_Shop_Pretraga::ids_pojma( 'citrat magnezij' ) );
		$this->assertContains( $vise, Farmaceut_Shop_Pretraga::ids_pojma( 'magnezij 400' ) );
	}

	/**
	 * Na pretrazi chip zadržava poredak Najprodavanije.
	 */
	public function test_chip_cuva_popularity_na_pretrazi() {
		$this->go_to( home_url( '/?s=cink&post_type=product&orderby=popularity&na_zalihi=1' ) );
		$filteri = Farmaceut_Shop_Filter_Upit::trenutni();
		$args    = Farmaceut_Shop_Filter_Upit::query_args( $filteri );
		$this->assertSame( 'popularity', $args['orderby'] );
	}

	/**
	 * Zadani poredak na pretrazi je relevantnost.
	 */
	public function test_zadani_poredak_je_relevantnost() {
		$this->proizvod( 'Cink', 'SKU-CINK' );
		$this->go_to( home_url( '/?s=cink&post_type=product' ) );
		$this->assertSame( 'relevance', farmaceut_katalog_trenutni_poredak() );
		$this->assertArrayHasKey( 'relevance', farmaceut_katalog_opcije_sorta() );
	}

	/**
	 * XSS u pojmu ostaje escapan u naslovu.
	 */
	public function test_pojam_se_escapira_u_predlosku() {
		$this->go_to( home_url( '/?s=' . rawurlencode( '<script>alert(1)</script>' ) . '&post_type=product' ) );
		ob_start();
		include get_query_template( 'search' );
		$html = (string) ob_get_clean();
		$this->assertStringNotContainsString( '<script>alert(1)</script>', $html );
		$this->assertStringContainsString( 'Rezultati pretrage za pojam', $html );
	}
}
