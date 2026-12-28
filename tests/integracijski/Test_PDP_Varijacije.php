<?php
/**
 * Integracijski testovi varijacija i količine na stranici proizvoda.
 *
 * @package Farmaceut
 */

/**
 * Provjerava markup forme varijacija i granicu količine.
 */
class Test_PDP_Varijacije extends WP_UnitTestCase {

	/**
	 * Učitaj WooCommerce kad je dostupan.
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
	 * Stvori varijabilni proizvod s ograničenom zalihom.
	 *
	 * @return WC_Product_Variable
	 */
	private function varijabilni_proizvod() {
		$atribut = new WC_Product_Attribute();
		$atribut->set_name( 'Veličina' );
		$atribut->set_options( array( '60 kapsula', '120 kapsula' ) );
		$atribut->set_visible( true );
		$atribut->set_variation( true );

		$roditelj = new WC_Product_Variable();
		$roditelj->set_name( 'PDP varijacije test' );
		$roditelj->set_status( 'publish' );
		$roditelj->set_attributes( array( $atribut ) );
		$roditelj_id = $roditelj->save();

		foreach ( array( '60 kapsula' => 3, '120 kapsula' => 0 ) as $opc => $zaliha ) {
			$varijacija = new WC_Product_Variation();
			$varijacija->set_parent_id( $roditelj_id );
			$varijacija->set_attributes( array( sanitize_title( 'Veličina' ) => $opc ) );
			$varijacija->set_regular_price( '12' );
			$varijacija->set_manage_stock( true );
			$varijacija->set_stock_quantity( $zaliha );
			$varijacija->set_stock_status( $zaliha > 0 ? 'instock' : 'outofstock' );
			$varijacija->save();
		}

		WC_Product_Variable::sync( $roditelj_id );
		$proizvod = wc_get_product( $roditelj_id );
		$this->assertInstanceOf( WC_Product_Variable::class, $proizvod );

		return $proizvod;
	}

	/**
	 * Forma zadržava izvorni select i JSON varijacija, a chip prikazuje opcije.
	 */
	public function test_forma_ima_select_i_json_varijacija() {
		$proizvod = $this->varijabilni_proizvod();
		$GLOBALS['product'] = $proizvod;

		ob_start();
		wc_get_template(
			'single-product/add-to-cart/variable.php',
			array(
				'available_variations' => $proizvod->get_available_variations(),
				'attributes'           => $proizvod->get_variation_attributes(),
				'selected_attributes'  => $proizvod->get_default_attributes(),
			)
		);
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( 'variations_form', $html );
		$this->assertStringContainsString( 'data-product_variations', $html );
		$this->assertStringContainsString( '<select', $html );
		$this->assertStringContainsString( 'attribute_', $html );

		$grupe = farmaceut_pdp_opcije_varijacija( $proizvod );
		$this->assertNotEmpty( $grupe );
		$this->assertSame( '60 kapsula', $grupe[0]['opcije'][0]['vrijednost'] );
		$this->assertSame( '', $grupe[0]['opcije'][0]['nedostupno'] );
		$this->assertSame( '1', $grupe[0]['opcije'][1]['nedostupno'] );
	}

	/**
	 * Najveća količina prati zalihu varijacije.
	 */
	public function test_max_kolicina_prati_zalihu() {
		$proizvod = $this->varijabilni_proizvod();
		$prva = null;
		foreach ( $proizvod->get_children() as $dijete_id ) {
			$kandidat = wc_get_product( $dijete_id );
			if ( $kandidat instanceof WC_Product && 3 === (int) $kandidat->get_stock_quantity() ) {
				$prva = $kandidat;
				break;
			}
		}
		$this->assertInstanceOf( WC_Product::class, $prva );
		$this->assertSame( 3, farmaceut_pdp_max_kolicina( $prva ) );

		$jednostavan = new WC_Product_Simple();
		$jednostavan->set_name( 'PDP kolicina bez zalihe' );
		$jednostavan->set_regular_price( '8' );
		$jednostavan->set_manage_stock( false );
		$jednostavan->save();
		$this->assertSame( 10, farmaceut_pdp_max_kolicina( $jednostavan ) );
	}
}
