<?php
/**
 * Integracijski testovi stranice proizvoda.
 *
 * @package Farmaceut
 */

/**
 * Provjerava množinu niske zalihe, brend blok i korijen cjenika.
 */
class Test_PDP_Farmaceut extends WP_UnitTestCase {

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
	 * Niska zaliha koristi hrvatsku množinu i prag 10.
	 */
	public function test_mnozina_niske_zalihe() {
		$this->assertSame( 'Na zalihi samo 1 komad izabranog proizvoda', farmaceut_formatiraj_nisku_zalihu( 1 ) );
		$this->assertSame( 'Na zalihi samo 2 komada izabranog proizvoda', farmaceut_formatiraj_nisku_zalihu( 2 ) );
		$this->assertSame( 'Na zalihi samo 5 komada izabranog proizvoda', farmaceut_formatiraj_nisku_zalihu( 5 ) );
		$this->assertSame( 'Na zalihi samo 9 komada izabranog proizvoda', farmaceut_formatiraj_nisku_zalihu( 9 ) );
		$this->assertSame( '', farmaceut_formatiraj_nisku_zalihu( 10 ) );
		$this->assertSame( '', farmaceut_formatiraj_nisku_zalihu( 0 ) );
	}

	/**
	 * Brend blok se ne ispisuje kad opis nedostaje.
	 */
	public function test_brend_blok_bez_opisa() {
		if ( ! taxonomy_exists( 'product_brand' ) ) {
			$this->markTestSkipped( 'Taksonomija brenda nije dostupna.' );
		}

		$proizvod = new WC_Product_Simple();
		$proizvod->set_name( 'PDP brend test' );
		$proizvod->set_status( 'publish' );
		$proizvod->set_regular_price( '10' );
		$id = $proizvod->save();

		$pojam = wp_insert_term( 'Prazan brend', 'product_brand', array( 'slug' => 'prazan-brend-pdp' ) );
		$this->assertFalse( is_wp_error( $pojam ) );
		wp_set_object_terms( $id, (int) $pojam['term_id'], 'product_brand' );

		$proizvod = wc_get_product( $id );
		$this->assertInstanceOf( WC_Product::class, $proizvod );

		ob_start();
		get_template_part( 'template-parts/pdp-brend-blok', null, array( 'proizvod' => $proizvod ) );
		$html = (string) ob_get_clean();
		$this->assertSame( '', trim( $html ) );

		wp_update_term( (int) $pojam['term_id'], 'product_brand', array( 'description' => 'Opis brenda.' ) );
		ob_start();
		get_template_part( 'template-parts/pdp-brend-blok', null, array( 'proizvod' => wc_get_product( $id ) ) );
		$html = (string) ob_get_clean();
		$this->assertStringContainsString( 'pdp-brend', $html );
		$this->assertStringContainsString( 'Opis brenda.', $html );
	}

	/**
	 * Cjenik na PDP-u zadržava korijen koji mijenja skripta varijacija.
	 */
	public function test_cjenik_korijen() {
		$proizvod = new WC_Product_Simple();
		$proizvod->set_name( 'PDP cijena test' );
		$proizvod->set_status( 'publish' );
		$proizvod->set_regular_price( '12.90' );
		$proizvod->update_meta_data( '_farmaceut_neto_kolicina', '60' );
		$proizvod->update_meta_data( '_farmaceut_neto_jedinica', 'kom' );
		$proizvod->save();

		$html = farmaceut_pdp_cjenik_html( $proizvod );
		$this->assertStringContainsString( 'data-farmaceut-cjenik-root', $html );
		$this->assertStringContainsString( 'data-farmaceut-cjenik-jedinicna', $html );
		$this->assertStringContainsString( 'Jedinična cijena:', $html );
	}
}
