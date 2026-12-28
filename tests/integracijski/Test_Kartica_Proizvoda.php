<?php
/**
 * Integracijski testovi kartice proizvoda.
 *
 * @package Farmaceut
 */

/**
 * Provjerava oznake, Omnibus retke i prag niske zalihe.
 */
class Test_Kartica_Proizvoda extends WP_UnitTestCase {

	/**
	 * Učitaj WooCommerce tablice kad je plugin dostupan.
	 */
	public function set_up() {
		parent::set_up();
		if ( ! class_exists( 'WooCommerce' ) || ! class_exists( 'WC_Install' ) ) {
			$this->markTestSkipped( 'WooCommerce nije učitan.' );
		}
		if ( ! get_option( 'woocommerce_version' ) ) {
			WC_Install::install();
		}
		$postavke                    = get_option( 'farmaceut_cjenik_postavke', array() );
		$postavke                    = is_array( $postavke ) ? $postavke : array();
		$postavke['omnibus_aktivan'] = '1';
		update_option( 'farmaceut_cjenik_postavke', $postavke );
	}

	/**
	 * Stvori jednostavan proizvod za karticu.
	 *
	 * @param array $args Product args.
	 * @return WC_Product
	 */
	private function proizvod( array $args ): WC_Product {
		$proizvod = new WC_Product_Simple();
		$proizvod->set_name( $args['naziv'] );
		$proizvod->set_status( 'publish' );
		$proizvod->set_regular_price( $args['cijena'] );
		if ( ! empty( $args['akcija'] ) ) {
			$proizvod->set_sale_price( $args['akcija'] );
		}
		$proizvod->set_manage_stock( true );
		$proizvod->set_stock_quantity( $args['zaliha'] );
		$proizvod->set_stock_status( $args['zaliha'] > 0 ? 'instock' : 'outofstock' );
		$proizvod->update_meta_data( '_farmaceut_bazna_cijena', $args['bazna'] );
		$proizvod->update_meta_data( '_farmaceut_bazna_datum', '2025-05-02' );
		$proizvod->update_meta_data( '_farmaceut_bazna_osnova', 'osnova_2025' );
		$proizvod->update_meta_data( '_farmaceut_bazna_potvrdeno', 'yes' );
		$proizvod->save();

		return wc_get_product( $proizvod->get_id() );
	}

	/**
	 * Render kartice.
	 *
	 * @param WC_Product $proizvod Product.
	 * @return string
	 */
	private function html( WC_Product $proizvod ): string {
		ob_start();
		get_template_part( 'template-parts/kartica-proizvoda', null, array( 'proizvod' => $proizvod ) );
		return (string) ob_get_clean();
	}

	/**
	 * Akcija prikazuje aktivnu cijenu, postotak, Omnibus redak i baznu cijenu bez precrtavanja.
	 */
	public function test_kartica_na_akciji() {
		$proizvod = $this->proizvod(
			array(
				'naziv'  => 'Magnezij test',
				'cijena' => '18.50',
				'akcija' => '14.80',
				'zaliha' => 12,
				'bazna'  => '18.50',
			)
		);
		$html     = $this->html( $proizvod );

		$this->assertStringContainsString( '14.80', $html );
		$this->assertStringContainsString( '-20 %', $html );
		$this->assertStringContainsString( 'Najniža cijena u zadnjih 30 dana:', $html );
		$this->assertStringContainsString( 'data-kartica-omnibus', $html );
		$this->assertStringContainsString( 'Cijena 2. 5. 2025.:', $html );
		$this->assertDoesNotMatchRegularExpression( '/kartica-proizvoda__bazna[^>]*>.*<(del|s)\b/s', $html );
	}

	/**
	 * Bez akcije nema retka najniže cijene, a bazna cijena ostaje.
	 */
	public function test_kartica_bez_akcije() {
		$proizvod = $this->proizvod(
			array(
				'naziv'  => 'Vitamin test',
				'cijena' => '12.90',
				'zaliha' => 24,
				'bazna'  => '12.90',
			)
		);
		$html     = $this->html( $proizvod );

		$this->assertStringContainsString( '12.90', $html );
		$this->assertStringNotContainsString( 'data-kartica-omnibus', $html );
		$this->assertStringNotContainsString( '-%', $html );
		$this->assertStringContainsString( 'data-kartica-bazna', $html );
	}

	/**
	 * Prag niske zalihe na kartici je 5.
	 */
	public function test_prag_niske_zalihe() {
		$cetiri = $this->proizvod(
			array(
				'naziv'  => 'Zaliha 4',
				'cijena' => '10.00',
				'zaliha' => 4,
				'bazna'  => '10.00',
			)
		);
		$pet    = $this->proizvod(
			array(
				'naziv'  => 'Zaliha 5',
				'cijena' => '10.00',
				'zaliha' => 5,
				'bazna'  => '10.00',
			)
		);
		$nula   = $this->proizvod(
			array(
				'naziv'  => 'Zaliha 0',
				'cijena' => '10.00',
				'zaliha' => 0,
				'bazna'  => '10.00',
			)
		);

		$this->assertTrue( farmaceut_kartica_niska_zaliha( $cetiri ) );
		$this->assertFalse( farmaceut_kartica_niska_zaliha( $pet ) );
		$this->assertFalse( farmaceut_kartica_niska_zaliha( $nula ) );
		$this->assertStringContainsString( 'Zalihe pri kraju', $this->html( $cetiri ) );
		$this->assertStringNotContainsString( 'Zalihe pri kraju', $this->html( $pet ) );
		$this->assertStringContainsString( 'disabled', $this->html( $nula ) );
	}

	/**
	 * Skrivena varijacija s niskom zalihom ne pali oznaku na kartici.
	 */
	public function test_niska_zaliha_preskace_nedostupnu_varijaciju() {
		$roditelj = new WC_Product_Variable();
		$roditelj->set_name( 'Varijabilni prag' );
		$roditelj->set_status( 'publish' );
		$roditelj_id = $roditelj->save();

		$vidljiva = new WC_Product_Variation();
		$vidljiva->set_parent_id( $roditelj_id );
		$vidljiva->set_regular_price( '10.00' );
		$vidljiva->set_manage_stock( true );
		$vidljiva->set_stock_quantity( 12 );
		$vidljiva->set_stock_status( 'instock' );
		$vidljiva->set_status( 'publish' );
		$vidljiva->save();

		$skrivena = new WC_Product_Variation();
		$skrivena->set_parent_id( $roditelj_id );
		$skrivena->set_regular_price( '10.00' );
		$skrivena->set_manage_stock( true );
		$skrivena->set_stock_quantity( 3 );
		$skrivena->set_stock_status( 'instock' );
		$skrivena->set_status( 'private' );
		$skrivena->save();

		WC_Product_Variable::sync( $roditelj_id );
		$proizvod = wc_get_product( $roditelj_id );

		$this->assertInstanceOf( WC_Product::class, $proizvod );
		$this->assertFalse( farmaceut_kartica_niska_zaliha( $proizvod ) );
	}

	/**
	 * Taksonomski atribut u dijalogu prikazuje naziv pojma, ne slug.
	 */
	public function test_naziv_varijacije_cita_naziv_pojma() {
		$taksonomija = 'pa_velicina_kartica';
		if ( ! taxonomy_exists( $taksonomija ) ) {
			register_taxonomy( $taksonomija, 'product' );
		}
		$pojam = wp_insert_term( '60 kapsula', $taksonomija, array( 'slug' => '60-kapsula' ) );
		$this->assertIsArray( $pojam );

		$naziv = farmaceut_kartica_naziv_varijacije(
			array(
				'attribute_pa_velicina_kartica' => '60-kapsula',
			),
			'Zamjena'
		);

		$this->assertSame( '60 kapsula', $naziv );
	}
}
