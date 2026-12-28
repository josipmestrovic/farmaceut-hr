<?php
/**
 * Testovi sanitizacije i brojanja MVP filtera.
 *
 * @package Farmaceut_Shop
 */

/**
 * Filter upit.
 */
class Test_Filter_Upit extends WP_UnitTestCase {

	/**
	 * Preskoči ako klasa nije učitana.
	 */
	public function set_up() {
		parent::set_up();
		if ( ! class_exists( 'Farmaceut_Shop_Filter_Upit' ) ) {
			$this->markTestSkipped( 'Filter modul nije učitan.' );
		}
	}

	/**
	 * Negativna cijena i nepostojeći slug se odbacuju, a obrnuti raspon se zamijeni.
	 */
	public function test_sanitizacija_neispravnih_parametara() {
		$filteri = Farmaceut_Shop_Filter_Upit::iz_zahtjeva(
			array(
				'na_zalihi'  => '1',
				'cijena_od'  => '-4',
				'cijena_do'  => 'abc',
				'kategorija' => array( 'nema-ove-kategorije' ),
				'brend'      => array( 'nema-ovog-brenda' ),
			)
		);

		$this->assertTrue( $filteri['na_zalihi'] );
		$this->assertNull( $filteri['cijena_od'] );
		$this->assertNull( $filteri['cijena_do'] );
		$this->assertSame( array(), $filteri['kategorija'] );
		$this->assertSame( array(), $filteri['brend'] );

		$obrnuto = Farmaceut_Shop_Filter_Upit::iz_zahtjeva(
			array(
				'cijena_od' => '40',
				'cijena_do' => '10',
			)
		);
		$this->assertSame( 10.0, $obrnuto['cijena_od'] );
		$this->assertSame( 40.0, $obrnuto['cijena_do'] );
	}

	/**
	 * Kombinacija zalihe, akcije i cijene vraća isti broj kao upit.
	 */
	public function test_kombinacija_i_brojac() {
		if ( ! class_exists( 'WooCommerce' ) || ! class_exists( 'WC_Product_Simple' ) ) {
			$this->markTestSkipped( 'WooCommerce nije učitan.' );
		}

		$kategorija = wp_insert_term( 'Filter vitamini', 'product_cat', array( 'slug' => 'filter-vitamini' ) );
		$this->assertIsArray( $kategorija );

		$jeftin = new WC_Product_Simple();
		$jeftin->set_name( 'Jeftini vitamin' );
		$jeftin->set_status( 'publish' );
		$jeftin->set_regular_price( '8' );
		$jeftin->set_sale_price( '6' );
		$jeftin->set_stock_status( 'instock' );
		$jeftin->set_category_ids( array( (int) $kategorija['term_id'] ) );
		$jeftin->save();

		$skup = new WC_Product_Simple();
		$skup->set_name( 'Skupi vitamin' );
		$skup->set_status( 'publish' );
		$skup->set_regular_price( '30' );
		$skup->set_stock_status( 'outofstock' );
		$skup->set_category_ids( array( (int) $kategorija['term_id'] ) );
		$skup->save();

		$filteri = Farmaceut_Shop_Filter_Upit::iz_zahtjeva(
			array(
				'na_zalihi'  => '1',
				'na_akciji'  => '1',
				'kategorija' => array( 'filter-vitamini' ),
				'cijena_od'  => '5',
				'cijena_do'  => '10',
			)
		);

		$broj = Farmaceut_Shop_Filter_Upit::broj( $filteri );
		$ids  = Farmaceut_Shop_Filter_Upit::ids( $filteri );

		$this->assertSame( 1, $broj );
		$this->assertSame( array( $jeftin->get_id() ), $ids );
		$this->assertSame( $broj, count( $ids ) );
	}

	/**
	 * Skriveni proizvod ne ulazi u brojač, a roditelj broji dijete.
	 */
	public function test_vidljivost_i_broj_roditelja() {
		if ( ! class_exists( 'WooCommerce' ) || ! class_exists( 'WC_Product_Simple' ) ) {
			$this->markTestSkipped( 'WooCommerce nije učitan.' );
		}

		$roditelj = wp_insert_term( 'Filter dodaci', 'product_cat', array( 'slug' => 'filter-dodaci' ) );
		$dijete   = wp_insert_term(
			'Filter minerali',
			'product_cat',
			array(
				'slug'   => 'filter-minerali',
				'parent' => (int) $roditelj['term_id'],
			)
		);
		$this->assertIsArray( $roditelj );
		$this->assertIsArray( $dijete );

		$vidljiv = new WC_Product_Simple();
		$vidljiv->set_name( 'Vidljivi mineral' );
		$vidljiv->set_status( 'publish' );
		$vidljiv->set_catalog_visibility( 'visible' );
		$vidljiv->set_regular_price( '11' );
		$vidljiv->set_category_ids( array( (int) $dijete['term_id'] ) );
		$vidljiv->save();

		$skriven = new WC_Product_Simple();
		$skriven->set_name( 'Skriveni mineral' );
		$skriven->set_status( 'publish' );
		$skriven->set_catalog_visibility( 'hidden' );
		$skriven->set_regular_price( '11' );
		$skriven->set_category_ids( array( (int) $dijete['term_id'] ) );
		$skriven->save();

		$filteri = Farmaceut_Shop_Filter_Upit::iz_zahtjeva( array() );
		$broj    = Farmaceut_Shop_Filter_Upit::broj( $filteri, 'product_cat:filter-dodaci' );
		$this->assertSame( 1, $broj );

		$faceti  = Farmaceut_Shop_Filter_Upit::faceti( $filteri, 'product_cat:filter-dodaci' );
		$po_slug = array();
		foreach ( $faceti['kategorije'] as $pojam ) {
			$po_slug[ $pojam['slug'] ] = (int) $pojam['broj'];
		}
		$this->assertSame( 1, $po_slug['filter-dodaci'] ?? 0 );
		$this->assertSame( 1, $po_slug['filter-minerali'] ?? 0 );
	}
}
