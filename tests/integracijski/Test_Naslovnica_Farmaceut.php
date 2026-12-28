<?php
/**
 * Integracijski testovi naslovnice.
 *
 * @package Farmaceut
 */

/**
 * Provjerava hero, redove proizvoda i skrivene sekcije faze 2.
 */
class Test_Naslovnica_Farmaceut extends WP_UnitTestCase {

	/**
	 * Učitaj WooCommerce kad je plugin dostupan.
	 */
	public function set_up() {
		parent::set_up();
		if ( ! class_exists( 'WooCommerce' ) || ! class_exists( 'WC_Install' ) ) {
			$this->markTestSkipped( 'WooCommerce nije učitan.' );
		}
		if ( ! get_option( 'woocommerce_version' ) ) {
			WC_Install::install();
		}
	}

	/**
	 * Stvori jednostavan proizvod.
	 *
	 * @param string $naziv Name.
	 * @param string $cijena Regular price.
	 * @param string $akcija Sale price or empty.
	 * @return int
	 */
	private function proizvod( string $naziv, string $cijena, string $akcija = '' ): int {
		$proizvod = new WC_Product_Simple();
		$proizvod->set_name( $naziv );
		$proizvod->set_status( 'publish' );
		$proizvod->set_catalog_visibility( 'visible' );
		$proizvod->set_regular_price( $cijena );
		if ( '' !== $akcija ) {
			$proizvod->set_sale_price( $akcija );
		}
		$proizvod->set_manage_stock( true );
		$proizvod->set_stock_quantity( 8 );
		$proizvod->set_stock_status( 'instock' );
		return $proizvod->save();
	}

	/**
	 * Naslovnica ima skriveni H1, hero i sekcije iz Figme, bez sekcija faze 2.
	 */
	public function test_naslovnica_ima_hero_i_sekcije() {
		$this->proizvod( 'Vitamin naslovnica', '12.90' );
		$this->proizvod( 'Magnezij naslovnica', '18.50', '14.80' );
		farmaceut_home_obrisi_kes();

		$stranica = self::factory()->post->create(
			array(
				'post_title'  => 'Početna',
				'post_status' => 'publish',
				'post_type'   => 'page',
			)
		);
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $stranica );

		$this->go_to( home_url( '/' ) );
		$this->assertTrue( is_front_page() );

		ob_start();
		include get_template_directory() . '/front-page.php';
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( 'Web trgovina farmaceut.hr', $html );
		$this->assertStringContainsString( 'data-home-hero', $html );
		$this->assertStringContainsString( '1/5', $html );
		$this->assertStringContainsString( 'Vidi ponudu', $html );
		$this->assertStringContainsString( 'popusta na prirodnu kozmetiku', $html );
		$this->assertStringNotContainsString( 'kozmeziku', $html );
		$this->assertStringContainsString( 'Najprodavanije', $html );
		$this->assertStringContainsString( 'Na akciji', $html );
		$this->assertStringContainsString( 'Popularne pretrage', $html );
		$this->assertStringContainsString( 'Brendovi', $html );
		$this->assertStringContainsString( 'Zašto kupovati kod nas?', $html );
		$this->assertStringContainsString( 'Pogledaj sve', $html );
		$this->assertStringContainsString( 'kartica-proizvoda__naslov', $html );
		$this->assertStringContainsString( '<h3 class="kartica-proizvoda__naslov">', $html );
		$this->assertStringNotContainsString( 'Nedavno pregledano', $html );
		$this->assertStringNotContainsString( 'Kupuj po kategoriji', $html );
		$this->assertStringNotContainsString( 'Customer Reviews', $html );
	}

	/**
	 * Hero ima najviše pet slajdova i kontrole karusela.
	 */
	public function test_hero_ima_pet_slajdova() {
		$slajdovi = farmaceut_home_slajdovi();
		$this->assertCount( 5, $slajdovi );
		$this->assertSame( 'Vidi ponudu', $slajdovi[0]['cta'] );
		$this->assertSame( '50% popusta na prirodnu kozmetiku', $slajdovi[0]['naslov'] );
		$this->assertStringContainsString( 'orderby=popularity', $slajdovi[0]['url'] );
	}

	/**
	 * Red najprodavanijih i red akcije vraćaju najviše deset proizvoda.
	 */
	public function test_redovi_imaju_najvise_deset_proizvoda() {
		for ( $i = 0; $i < 12; $i++ ) {
			$this->proizvod( 'Proizvod ' . $i, '10.00', 0 === $i % 2 ? '8.00' : '' );
		}
		farmaceut_home_obrisi_kes();

		$this->assertLessThanOrEqual( 10, count( farmaceut_home_najprodavaniji_ids() ) );
		$this->assertLessThanOrEqual( 10, count( farmaceut_home_akcija_ids() ) );
		$this->assertNotEmpty( farmaceut_home_akcija_ids() );
		$this->assertLessThanOrEqual( 10, count( farmaceut_home_akcija_ids() ) );
		$this->assertGreaterThanOrEqual( count( farmaceut_home_akcija_ids() ), count( farmaceut_home_akcija_svi_ids() ) );
	}
}
