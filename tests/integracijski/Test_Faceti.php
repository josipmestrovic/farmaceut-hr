<?php
/**
 * Integracijski testovi naprednih faceta kataloga.
 *
 * @package Farmaceut
 */

/**
 * Brojevi uz kombinaciju filtera, nepostojeći atribut i URL stanje.
 */
class Test_Faceti extends WP_UnitTestCase {

	/**
	 * Učitaj WooCommerce i filtere.
	 */
	public function set_up() {
		parent::set_up();
		if ( ! class_exists( 'WooCommerce' ) || ! class_exists( 'Farmaceut_Shop_Filter_Upit' ) ) {
			$this->markTestSkipped( 'Filter modul nije učitan.' );
		}
		if ( ! get_option( 'woocommerce_version' ) ) {
			WC_Install::install();
		}
		Farmaceut_Shop_Filter_Upit::ponisti_kes();
	}

	/**
	 * Ukloni atribute stvorene u testu da drugi testovi ostanu izolirani.
	 */
	public function tear_down() {
		foreach ( array( 'zdravstveni-cilj', 'aktivni-sastojak' ) as $slug ) {
			$id = function_exists( 'wc_attribute_taxonomy_id_by_name' ) ? wc_attribute_taxonomy_id_by_name( $slug ) : 0;
			if ( $id ) {
				wc_delete_attribute( $id );
			}
			$taksonomija = function_exists( 'wc_attribute_taxonomy_name' ) ? wc_attribute_taxonomy_name( $slug ) : 'pa_' . $slug;
			if ( taxonomy_exists( $taksonomija ) ) {
				unregister_taxonomy( $taksonomija );
			}
		}
		delete_transient( 'wc_attribute_taxonomies' );
		parent::tear_down();
	}

	/**
	 * Nepostojeći atribut i nepostojeći pojam se ignoriraju.
	 */
	public function test_nepostojeci_atribut_se_ignorira() {
		$filteri = Farmaceut_Shop_Filter_Upit::iz_zahtjeva(
			array(
				'atribut' => array(
					'nema-ovog-atributa' => array( 'nesto' ),
					'zdravstveni-cilj'   => array( 'nema-ovog-pojma' ),
				),
			)
		);

		$this->assertArrayHasKey( 'atribut', $filteri );
		$this->assertSame( array(), $filteri['atribut'] );
		$this->assertArrayNotHasKey( 'atribut', Farmaceut_Shop_Filter_Upit::query_args( $filteri ) );
	}

	/**
	 * Broj po opciji prati aktivne filtere, a odabir u istoj skupini ne briše ostale opcije.
	 */
	public function test_brojevi_uz_kombinaciju_filtera() {
		$taksonomija = $this->registriraj_atribut( 'Zdravstveni cilj', 'zdravstveni-cilj' );
		$imunitet    = $this->pojam( $taksonomija, 'Imunitet', 'imunitet' );
		$probava     = $this->pojam( $taksonomija, 'Probava', 'probava' );

		$jeftin = $this->proizvod( 'Vitamin imunitet', 'FACET-IMU', '8', true );
		$skup   = $this->proizvod( 'Vitamin probava', 'FACET-PRO', '30', false );
		$this->dodijeli_atribut( $jeftin, $taksonomija, array( $imunitet ) );
		$this->dodijeli_atribut( $skup, $taksonomija, array( $probava ) );

		$filteri = Farmaceut_Shop_Filter_Upit::iz_zahtjeva(
			array(
				'na_zalihi' => '1',
				'cijena_od' => '5',
				'cijena_do' => '10',
				'atribut'   => array(
					'zdravstveni-cilj' => array( 'imunitet' ),
				),
			)
		);

		$this->assertSame( array( 'imunitet' ), $filteri['atribut']['zdravstveni-cilj'] );
		$this->assertSame( 1, Farmaceut_Shop_Filter_Upit::broj( $filteri ) );

		$faceti  = Farmaceut_Shop_Filter_Upit::faceti( $filteri );
		$brojevi = array();
		foreach ( $faceti['atributi']['zdravstveni-cilj']['pojmovi'] ?? array() as $pojam ) {
			$brojevi[ $pojam['slug'] ] = (int) $pojam['broj'];
		}

		$this->assertSame( 1, $brojevi['imunitet'] ?? 0 );
		$this->assertSame( 0, $brojevi['probava'] ?? -1 );
	}

	/**
	 * Histogram i granice cijene dolaze iz stvarnih cijena kategorije.
	 */
	public function test_histogram_iz_cijena_kategorije() {
		$kategorija = wp_insert_term( 'Facet vitamini', 'product_cat', array( 'slug' => 'facet-vitamini' ) );
		$this->assertIsArray( $kategorija );

		$jeftin = $this->proizvod( 'Jeftini facet', 'FACET-JEF', '6', true );
		$skup   = $this->proizvod( 'Skupi facet', 'FACET-SKU', '42', true );
		$jeftin->set_category_ids( array( (int) $kategorija['term_id'] ) );
		$skup->set_category_ids( array( (int) $kategorija['term_id'] ) );
		$jeftin->save();
		$skup->save();

		$filteri = Farmaceut_Shop_Filter_Upit::iz_zahtjeva( array() );
		$faceti  = Farmaceut_Shop_Filter_Upit::faceti( $filteri, 'product_cat:facet-vitamini' );

		$this->assertSame( 6.0, (float) $faceti['cijena_min'] );
		$this->assertSame( 42.0, (float) $faceti['cijena_max'] );
		$this->assertCount( 8, $faceti['histogram'] );
		$this->assertSame( 2, array_sum( $faceti['histogram'] ) );
		$this->assertGreaterThan( 0, (int) $faceti['histogram'][0] );
		$this->assertGreaterThan( 0, (int) $faceti['histogram'][7] );
	}

	/**
	 * URL čuva atribute, a kanonski popis ostaje bez filtera.
	 */
	public function test_url_stanje_i_kanonski() {
		$taksonomija = $this->registriraj_atribut( 'Aktivni sastojak', 'aktivni-sastojak' );
		$magnezij    = $this->pojam( $taksonomija, 'Magnezij', 'magnezij' );
		$proizvod    = $this->proizvod( 'Magnezij facet', 'FACET-MAG', '14', true );
		$this->dodijeli_atribut( $proizvod, $taksonomija, array( $magnezij ) );

		$filteri = Farmaceut_Shop_Filter_Upit::iz_zahtjeva(
			array(
				'atribut'   => array(
					'aktivni-sastojak' => array( 'magnezij' ),
				),
				'na_zalihi' => '1',
			)
		);

		$args = Farmaceut_Shop_Filter_Upit::query_args( $filteri );
		$this->assertSame( array( 'magnezij' ), $args['atribut']['aktivni-sastojak'] );
		$this->assertSame( '1', $args['na_zalihi'] );

		$url       = Farmaceut_Shop_Filter_Upit::url( 'https://example.test/trgovina/', $filteri );
		$dekodiran = rawurldecode( $url );
		$this->assertStringContainsString( 'atribut[aktivni-sastojak]', $dekodiran );
		$this->assertStringContainsString( 'magnezij', $dekodiran );
		$this->assertStringContainsString( 'na_zalihi=1', $dekodiran );

		$this->assertTrue( Farmaceut_Shop_Filter_Upit::duboka_kombinacija( $filteri ) );
		$this->assertSame(
			'https://example.test/trgovina/',
			Farmaceut_Shop_Filter_Upit::kanonski_url( 'https://example.test/trgovina/', $filteri )
		);

		$plitko = Farmaceut_Shop_Filter_Upit::iz_zahtjeva( array( 'na_zalihi' => '1' ) );
		$this->assertFalse( Farmaceut_Shop_Filter_Upit::duboka_kombinacija( $plitko ) );
	}

	/**
	 * Registrira globalni atribut ako već ne postoji.
	 *
	 * @param string $naziv Label.
	 * @param string $slug  Slug without pa_.
	 */
	private function registriraj_atribut( string $naziv, string $slug ): string {
		$taksonomija = wc_attribute_taxonomy_name( $slug );
		if ( ! taxonomy_exists( $taksonomija ) ) {
			$id = wc_create_attribute(
				array(
					'name'         => $naziv,
					'slug'         => $slug,
					'type'         => 'select',
					'order_by'     => 'menu_order',
					'has_archives' => false,
				)
			);
			$this->assertIsInt( $id );
			delete_transient( 'wc_attribute_taxonomies' );
			register_taxonomy( $taksonomija, array( 'product' ), array( 'hierarchical' => false ) );
		}

		return $taksonomija;
	}

	/**
	 * Stvori pojam atributa.
	 *
	 * @param string $taksonomija Taxonomy.
	 * @param string $naziv       Name.
	 * @param string $slug        Slug.
	 */
	private function pojam( string $taksonomija, string $naziv, string $slug ): int {
		$postojeci = get_term_by( 'slug', $slug, $taksonomija );
		if ( $postojeci && ! is_wp_error( $postojeci ) ) {
			return (int) $postojeci->term_id;
		}
		$pojam = wp_insert_term( $naziv, $taksonomija, array( 'slug' => $slug ) );
		$this->assertIsArray( $pojam );
		return (int) $pojam['term_id'];
	}

	/**
	 * Stvori jednostavan proizvod.
	 *
	 * @param string $naziv  Name.
	 * @param string $sku    SKU.
	 * @param string $cijena Price.
	 * @param bool   $zaliha In stock.
	 */
	private function proizvod( string $naziv, string $sku, string $cijena, bool $zaliha ): WC_Product_Simple {
		$proizvod = new WC_Product_Simple();
		$proizvod->set_name( $naziv );
		$proizvod->set_sku( $sku );
		$proizvod->set_status( 'publish' );
		$proizvod->set_catalog_visibility( 'visible' );
		$proizvod->set_regular_price( $cijena );
		$proizvod->set_manage_stock( true );
		$proizvod->set_stock_quantity( $zaliha ? 8 : 0 );
		$proizvod->set_stock_status( $zaliha ? 'instock' : 'outofstock' );
		$proizvod->save();
		return $proizvod;
	}

	/**
	 * Dodijeli pojmove atributa proizvodu.
	 *
	 * @param WC_Product $proizvod    Product.
	 * @param string     $taksonomija Taxonomy.
	 * @param int[]      $pojmovi     Term IDs.
	 */
	private function dodijeli_atribut( WC_Product $proizvod, string $taksonomija, array $pojmovi ): void {
		wp_set_object_terms( $proizvod->get_id(), $pojmovi, $taksonomija );
		$atribut = new WC_Product_Attribute();
		$atribut->set_id( wc_attribute_taxonomy_id_by_name( $taksonomija ) );
		$atribut->set_name( $taksonomija );
		$atribut->set_options( $pojmovi );
		$atribut->set_visible( true );
		$atribut->set_variation( false );
		$proizvod->set_attributes( array( $atribut ) );
		$proizvod->save();
		Farmaceut_Shop_Filter_Upit::ponisti_kes();
	}
}
