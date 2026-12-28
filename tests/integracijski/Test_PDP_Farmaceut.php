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
	 * Niska zaliha koristi hrvatsku množinu i prag 5.
	 */
	public function test_mnozina_niske_zalihe() {
		$this->assertSame( 'Na zalihi samo 1 komad izabranog proizvoda', farmaceut_formatiraj_nisku_zalihu( 1 ) );
		$this->assertSame( 'Na zalihi samo 2 komada izabranog proizvoda', farmaceut_formatiraj_nisku_zalihu( 2 ) );
		$this->assertSame( 'Na zalihi samo 4 komada izabranog proizvoda', farmaceut_formatiraj_nisku_zalihu( 4 ) );
		$this->assertSame( '', farmaceut_formatiraj_nisku_zalihu( 5 ) );
		$this->assertSame( '', farmaceut_formatiraj_nisku_zalihu( 9 ) );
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

	/**
	 * Množina recenzija prati hrvatski oblik.
	 */
	public function test_mnozina_recenzija() {
		$this->assertSame( 'recenzija', farmaceut_pdp_mnozina_recenzija( 1 ) );
		$this->assertSame( 'recenzije', farmaceut_pdp_mnozina_recenzija( 2 ) );
		$this->assertSame( 'recenzije', farmaceut_pdp_mnozina_recenzija( 4 ) );
		$this->assertSame( 'recenzija', farmaceut_pdp_mnozina_recenzija( 5 ) );
		$this->assertSame( 'recenzija', farmaceut_pdp_mnozina_recenzija( 11 ) );
		$this->assertSame( 'recenzije', farmaceut_pdp_mnozina_recenzija( 22 ) );
		$this->assertSame( 'recenzija', farmaceut_pdp_mnozina_recenzija( 236 ) );
	}

	/**
	 * Tijelovo je neradni dan.
	 */
	public function test_tijelovo_je_neradno() {
		$zona = new DateTimeZone( 'Europe/Zagreb' );
		$this->assertTrue( farmaceut_pdp_neradni( new DateTimeImmutable( '2025-06-19', $zona ) ) );
		$this->assertFalse( farmaceut_pdp_neradni( new DateTimeImmutable( '2025-06-18', $zona ) ) );
	}

	/**
	 * Mrvice uključuju potkategoriju.
	 */
	public function test_mrvice_potkategorija() {
		$roditelj = wp_insert_term( 'Minerali PDP', 'product_cat', array( 'slug' => 'minerali-pdp' ) );
		$this->assertFalse( is_wp_error( $roditelj ) );
		$dijete = wp_insert_term(
			'Magnezij PDP',
			'product_cat',
			array(
				'slug'   => 'magnezij-pdp',
				'parent' => (int) $roditelj['term_id'],
			)
		);
		$this->assertFalse( is_wp_error( $dijete ) );

		$proizvod = new WC_Product_Simple();
		$proizvod->set_name( 'PDP mrvice test' );
		$proizvod->set_status( 'publish' );
		$proizvod->set_regular_price( '9' );
		$id = $proizvod->save();
		wp_set_object_terms( $id, array( (int) $roditelj['term_id'], (int) $dijete['term_id'] ), 'product_cat' );

		$proizvod = wc_get_product( $id );
		$this->assertInstanceOf( WC_Product::class, $proizvod );
		$nazivi = wp_list_pluck( farmaceut_pdp_mrvice( $proizvod ), 'naziv' );
		$this->assertContains( 'Minerali PDP', $nazivi );
		$this->assertContains( 'Magnezij PDP', $nazivi );
	}

	/**
	 * Osvrt ostaje vidljiv i kad brend nema opis.
	 */
	public function test_osvrt_bez_opisa_brenda() {
		$proizvod = new WC_Product_Simple();
		$proizvod->set_name( 'PDP osvrt test' );
		$proizvod->set_status( 'publish' );
		$proizvod->set_regular_price( '11' );
		$proizvod->update_meta_data( '_farmaceut_strucni_osvrt', 'Osvrt magistra.' );
		$id = $proizvod->save();

		if ( taxonomy_exists( 'product_brand' ) ) {
			$pojam = wp_insert_term( 'Brend bez opisa', 'product_brand', array( 'slug' => 'brend-bez-opisa-pdp' ) );
			$this->assertFalse( is_wp_error( $pojam ) );
			wp_set_object_terms( $id, (int) $pojam['term_id'], 'product_brand' );
		}

		ob_start();
		get_template_part( 'template-parts/pdp-brend-blok', null, array( 'proizvod' => wc_get_product( $id ) ) );
		$html = (string) ob_get_clean();
		$this->assertStringContainsString( 'Osvrt magistra.', $html );
		$this->assertStringNotContainsString( 'pdp-brend', $html );
	}
}
