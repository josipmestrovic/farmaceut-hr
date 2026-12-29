<?php
/**
 * Integracijski testovi mega izbornika.
 *
 * @package Farmaceut
 */

/**
 * Stablo kategorija, skriveni ciljevi i brisanje keša.
 */
class Test_Mega_Menu extends WP_UnitTestCase {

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
		farmaceut_mega_obrisi_kes();
	}

	/**
	 * Stvori kategoriju.
	 *
	 * @param string $naziv    Name.
	 * @param int    $roditelj Parent id.
	 * @return int
	 */
	private function kategorija( string $naziv, int $roditelj = 0 ): int {
		$rezultat = wp_insert_term(
			$naziv,
			'product_cat',
			array(
				'parent' => $roditelj,
			)
		);
		$this->assertIsArray( $rezultat );

		return (int) $rezultat['term_id'];
	}

	/**
	 * Stablo sadrži podkategoriju.
	 */
	public function test_stablo_sadrzi_podkategoriju() {
		$roditelj = $this->kategorija( 'Vitamini izbornik' );
		$this->kategorija( 'Vitamin C izbornik', $roditelj );
		farmaceut_mega_obrisi_kes();

		$podaci = farmaceut_mega_podaci();
		$nazivi = wp_list_pluck( $podaci['kategorije'], 'naziv' );
		$this->assertContains( 'Vitamini izbornik', $nazivi );

		$djeca = array();
		foreach ( $podaci['kategorije'] as $stupac ) {
			if ( 'Vitamini izbornik' === $stupac['naziv'] ) {
				$djeca = wp_list_pluck( $stupac['djeca'], 'naziv' );
			}
		}
		$this->assertContains( 'Vitamin C izbornik', $djeca );
	}

	/**
	 * Tab ciljeva se skriva kad nema taksonomije cilja.
	 */
	public function test_prazni_ciljevi_se_skrivaju() {
		$this->assertSame( '', farmaceut_mega_ciljevi_taksonomija() );
		$podaci = farmaceut_mega_podaci();
		$this->assertFalse( $podaci['ima_ciljeve'] );
		$this->assertSame( array(), $podaci['ciljevi'] );
	}

	/**
	 * Keš se briše kad se kategorija stvori ili uredi.
	 */
	public function test_kes_se_brise_na_promjenu_kategorije() {
		farmaceut_mega_podaci();
		$this->assertIsArray( get_transient( FARMACEUT_MEGA_KES ) );

		$id = $this->kategorija( 'Minerali izbornik' );
		$this->assertFalse( get_transient( FARMACEUT_MEGA_KES ) );

		farmaceut_mega_podaci();
		$this->assertIsArray( get_transient( FARMACEUT_MEGA_KES ) );

		wp_update_term( $id, 'product_cat', array( 'name' => 'Minerali izbornik 2' ) );
		$this->assertFalse( get_transient( FARMACEUT_MEGA_KES ) );
	}

	/**
	 * Keš se briše kad se proizvod dodijeli brendu.
	 */
	public function test_kes_se_brise_na_dodjelu_brenda() {
		if ( ! taxonomy_exists( 'product_brand' ) ) {
			$this->markTestSkipped( 'Taksonomija brenda nije dostupna.' );
		}

		$pojam = wp_insert_term( 'Brend izbornik', 'product_brand', array( 'slug' => 'brend-izbornik' ) );
		$this->assertIsArray( $pojam );

		farmaceut_mega_podaci();
		$this->assertIsArray( get_transient( FARMACEUT_MEGA_KES ) );

		$proizvod = new WC_Product_Simple();
		$proizvod->set_name( 'Proizvod izbornik brend' );
		$proizvod->set_status( 'publish' );
		$proizvod->set_regular_price( '9.90' );
		$id = $proizvod->save();
		$this->assertFalse( get_transient( FARMACEUT_MEGA_KES ) );

		farmaceut_mega_podaci();
		$this->assertIsArray( get_transient( FARMACEUT_MEGA_KES ) );

		wp_set_object_terms( $id, (int) $pojam['term_id'], 'product_brand' );
		$this->assertFalse( get_transient( FARMACEUT_MEGA_KES ) );

		$podaci = farmaceut_mega_podaci();
		$nazivi = wp_list_pluck( $podaci['brendovi'], 'naziv' );
		$this->assertContains( 'Brend izbornik', $nazivi );
	}
}
