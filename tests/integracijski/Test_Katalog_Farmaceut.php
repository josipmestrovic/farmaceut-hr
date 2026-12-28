<?php
/**
 * Integracijski testovi popisa proizvoda i sortiranja.
 *
 * @package Farmaceut
 */

/**
 * Provjerava predložak kataloga, podkategorije i poredak.
 */
class Test_Katalog_Farmaceut extends WP_UnitTestCase {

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
		$this->set_permalink_structure( '/%postname%/' );
	}

	/**
	 * Stvori jednostavan proizvod u kategoriji.
	 *
	 * @param string $naziv    Name.
	 * @param string $cijena   Regular price.
	 * @param int    $kategorija Category id.
	 * @param string $akcija   Sale price or empty.
	 * @return int
	 */
	private function proizvod( string $naziv, string $cijena, int $kategorija, string $akcija = '' ): int {
		$proizvod = new WC_Product_Simple();
		$proizvod->set_name( $naziv );
		$proizvod->set_status( 'publish' );
		$proizvod->set_catalog_visibility( 'visible' );
		$proizvod->set_regular_price( $cijena );
		if ( '' !== $akcija ) {
			$proizvod->set_sale_price( $akcija );
		}
		$proizvod->set_category_ids( array( $kategorija ) );
		$proizvod->set_manage_stock( true );
		$proizvod->set_stock_quantity( 8 );
		$proizvod->set_stock_status( 'instock' );
		return $proizvod->save();
	}

	/**
	 * Kategorija ima H1, podkategorije, sortiranje, filtere i kartice.
	 */
	public function test_kategorija_ima_naslov_cipove_i_sort() {
		$roditelj = self::factory()->term->create(
			array(
				'taxonomy' => 'product_cat',
				'name'     => 'Dodaci prehrani',
				'slug'     => 'dodaci-prehrani',
			)
		);
		$dijete   = self::factory()->term->create(
			array(
				'taxonomy' => 'product_cat',
				'name'     => 'Minerali',
				'slug'     => 'minerali-katalog',
				'parent'   => $roditelj,
			)
		);
		$this->proizvod( 'Magnezij katalog', '18.50', $dijete, '14.80' );

		$veza = get_term_link( (int) $roditelj, 'product_cat' );
		$this->assertIsString( $veza );
		$this->go_to( $veza );

		ob_start();
		include get_template_directory() . '/woocommerce/archive-product.php';
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( '<h1 class="katalog-zaglavlje__naslov">Dodaci prehrani</h1>', $html );
		$this->assertStringContainsString( 'Minerali', $html );
		$this->assertStringContainsString( 'data-katalog-sort-gumb', $html );
		$this->assertStringContainsString( 'Najprodavanije', $html );
		$this->assertStringContainsString( 'Najveći popust', $html );
		$this->assertStringContainsString( 'Sortiraj po', $html );
		$this->assertStringContainsString( 'kartica-proizvoda', $html );
		$this->assertStringContainsString( '<h2 class="kartica-proizvoda__naslov">', $html );
		$this->assertStringContainsString( 'Filteri', $html );
		$this->assertStringContainsString( 'Samo na zalihi', $html );
		$this->assertStringContainsString( 'Prikaži rezultate', $html );
	}

	/**
	 * Sortiranje po cijeni stavlja jeftiniji proizvod prvi.
	 */
	public function test_poredak_cijene_od_najnize() {
		$kategorija = self::factory()->term->create(
			array(
				'taxonomy' => 'product_cat',
				'name'     => 'Vitamini katalog',
				'slug'     => 'vitamini-katalog',
			)
		);
		$this->proizvod( 'Skupi vitamin', '30.00', $kategorija );
		$this->proizvod( 'Jeftini vitamin', '9.00', $kategorija );

		$veza = get_term_link( (int) $kategorija, 'product_cat' );
		$this->assertIsString( $veza );
		$this->go_to( add_query_arg( 'orderby', 'price', $veza ) );

		$nazivi = array();
		while ( have_posts() ) {
			the_post();
			$nazivi[] = get_the_title();
		}

		$this->assertSame( 'Jeftini vitamin', $nazivi[0] );
		$this->assertSame( 'price', farmaceut_katalog_trenutni_poredak() );
	}

	/**
	 * Više od 24 proizvoda prikazuje gumb za učitavanje.
	 */
	public function test_ucitaj_jos_kad_ima_vise_od_stranice() {
		$kategorija = self::factory()->term->create(
			array(
				'taxonomy' => 'product_cat',
				'name'     => 'Probava katalog',
				'slug'     => 'probava-katalog',
			)
		);
		for ( $i = 1; $i <= 25; $i++ ) {
			$this->proizvod( 'Proizvod katalog ' . $i, '10.00', $kategorija );
		}

		$veza = get_term_link( (int) $kategorija, 'product_cat' );
		$this->assertIsString( $veza );
		$this->go_to( $veza );

		ob_start();
		include get_template_directory() . '/woocommerce/archive-product.php';
		$html = (string) ob_get_clean();

		$this->assertSame( 24, substr_count( $html, 'kartica-stavka' ) );
		$this->assertStringContainsString( 'Učitaj još proizvoda (1)', $html );
		$this->assertStringContainsString( 'Prikazano', $html );
		$this->assertStringContainsString( '24 od 25', $html );

		$this->go_to( add_query_arg( 'paged', '2', $veza ) );
		ob_start();
		include get_template_directory() . '/woocommerce/archive-product.php';
		$html_druga = (string) ob_get_clean();

		$this->assertSame( 25, substr_count( $html_druga, 'kartica-stavka' ) );
		$this->assertStringContainsString( '25 od 25', $html_druga );
		$this->assertStringNotContainsString( 'Učitaj još proizvoda', $html_druga );
	}

	/**
	 * Najveći popust uzima akciju s varijacije, ne samo s roditelja.
	 */
	public function test_poredak_popusta_ukljucuje_varijacije() {
		$kategorija = self::factory()->term->create(
			array(
				'taxonomy' => 'product_cat',
				'name'     => 'Popust katalog',
				'slug'     => 'popust-katalog',
			)
		);
		$this->proizvod( 'Mali popust', '20.00', $kategorija, '18.00' );

		$roditelj = new WC_Product_Variable();
		$roditelj->set_name( 'Veliki popust varijacije' );
		$roditelj->set_status( 'publish' );
		$roditelj->set_catalog_visibility( 'visible' );
		$roditelj->set_category_ids( array( $kategorija ) );
		$roditelj_id = $roditelj->save();

		$varijacija = new WC_Product_Variation();
		$varijacija->set_parent_id( $roditelj_id );
		$varijacija->set_status( 'publish' );
		$varijacija->set_regular_price( '20.00' );
		$varijacija->set_sale_price( '10.00' );
		$varijacija->set_manage_stock( true );
		$varijacija->set_stock_quantity( 4 );
		$varijacija->set_stock_status( 'instock' );
		$varijacija->save();
		WC_Product_Variable::sync( $roditelj_id );

		$veza = get_term_link( (int) $kategorija, 'product_cat' );
		$this->assertIsString( $veza );
		$this->go_to( add_query_arg( 'orderby', 'discount', $veza ) );

		$nazivi = array();
		while ( have_posts() ) {
			the_post();
			$nazivi[] = get_the_title();
		}

		$this->assertSame( 'Veliki popust varijacije', $nazivi[0] );
		$this->assertSame( 'Mali popust', $nazivi[1] );
	}

	/**
	 * Množina rezultata prati hrvatski oblik.
	 */
	public function test_mnozina_rezultata() {
		$this->assertSame( '1 rezultat', farmaceut_katalog_tekst_rezultata( 1 ) );
		$this->assertSame( '2 rezultata', farmaceut_katalog_tekst_rezultata( 2 ) );
		$this->assertSame( '5 rezultata', farmaceut_katalog_tekst_rezultata( 5 ) );
		$this->assertSame( '21 rezultat', farmaceut_katalog_tekst_rezultata( 21 ) );
	}
}
