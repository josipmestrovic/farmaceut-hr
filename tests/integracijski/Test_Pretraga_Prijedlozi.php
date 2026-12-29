<?php
/**
 * Integracijski testovi REST prijedloga pretrage.
 *
 * @package Farmaceut
 */

/**
 * Prazan upit, XSS i limit prijedloga.
 */
class Test_Pretraga_Prijedlozi extends WP_UnitTestCase {

	/**
	 * Učitaj WooCommerce i rute.
	 */
	public function set_up() {
		parent::set_up();
		if ( ! class_exists( 'WooCommerce' ) || ! class_exists( 'Farmaceut_Shop_Pretraga' ) ) {
			$this->markTestSkipped( 'Pretraga nije učitana.' );
		}
		if ( ! get_option( 'woocommerce_version' ) ) {
			WC_Install::install();
		}
		do_action( 'rest_api_init' );
		Farmaceut_Shop_Pretraga::ponisti_kes_prijedloga();
	}

	/**
	 * Stvori proizvod.
	 *
	 * @param string $naziv Name.
	 * @param string $sku   SKU.
	 * @return int
	 */
	private function proizvod( string $naziv, string $sku ): int {
		$proizvod = new WC_Product_Simple();
		$proizvod->set_name( $naziv );
		$proizvod->set_status( 'publish' );
		$proizvod->set_catalog_visibility( 'visible' );
		$proizvod->set_regular_price( '12.00' );
		$proizvod->set_sku( $sku );
		return $proizvod->save();
	}

	/**
	 * GET prijedloga.
	 *
	 * @param array<string, scalar> $upit Query args.
	 * @return array<string, mixed>
	 */
	private function prijedlozi( array $upit ): array {
		$zahtjev = new WP_REST_Request( 'GET', '/farmaceut/v1/prijedlozi' );
		foreach ( $upit as $kljuc => $vrijednost ) {
			$zahtjev->set_param( $kljuc, $vrijednost );
		}
		$odgovor = rest_get_server()->dispatch( $zahtjev );
		$this->assertSame( 200, $odgovor->get_status() );
		$podaci = $odgovor->get_data();
		$this->assertIsArray( $podaci );

		return $podaci;
	}

	/**
	 * Prazan i prekratak upit ne vraća prijedloge.
	 */
	public function test_prazan_upit() {
		$this->proizvod( 'Magnezij citrat', 'SKU-PRIJEDLOG-1' );

		$prazan = $this->prijedlozi( array( 'q' => '' ) );
		$this->assertSame( array(), $prazan['pojmovi'] );
		$this->assertSame( array(), $prazan['proizvodi'] );
		$this->assertSame( 0, $prazan['broj'] );

		$kratak = $this->prijedlozi( array( 'q' => 'm' ) );
		$this->assertSame( array(), $kratak['proizvodi'] );
	}

	/**
	 * XSS u upitu se sanitizira i ne vraća se kao HTML.
	 */
	public function test_xss_u_upitu() {
		$this->proizvod( 'Cink kelat', 'SKU-PRIJEDLOG-XSS' );
		$zahtjev = new WP_REST_Request( 'GET', '/farmaceut/v1/prijedlozi' );
		$zahtjev->set_param( 'q', '<script>alert(1)</script>cink' );
		$odgovor = rest_get_server()->dispatch( $zahtjev );
		$json    = wp_json_encode( $odgovor->get_data() );

		$this->assertSame( 200, $odgovor->get_status() );
		$this->assertIsString( $json );
		$this->assertStringNotContainsString( '<script>', $json );
		$this->assertStringNotContainsString( '<', (string) $zahtjev->get_param( 'q' ) );
	}

	/**
	 * Limit reže broj proizvoda.
	 */
	public function test_limit_proizvoda() {
		for ( $i = 1; $i <= 5; $i++ ) {
			$this->proizvod( 'Limit magnezij ' . (string) $i, 'SKU-LIMIT-' . (string) $i );
		}

		$podaci = $this->prijedlozi(
			array(
				'q'     => 'magnezij',
				'limit' => 2,
			)
		);

		$this->assertLessThanOrEqual( 2, count( $podaci['proizvodi'] ) );
		$this->assertGreaterThan( 0, $podaci['broj'] );
		$this->assertLessThanOrEqual( 6, count( $podaci['pojmovi'] ) );
		$this->assertNotEmpty( $podaci['pojmovi'] );
		foreach ( $podaci['pojmovi'] as $pojam ) {
			$this->assertSame( $pojam['tekst'], mb_strtolower( (string) $pojam['tekst'], 'UTF-8' ) );
		}
		$this->assertContains( 'limit magnezij 1', array_column( $podaci['pojmovi'], 'tekst' ) );
	}

	/**
	 * Popularne pretrage dolaze iz admin postavke.
	 */
	public function test_popularne_iz_postavke() {
		update_option( 'farmaceut_popularne_pretrage', "omega\nkolagen" );
		$this->assertSame( array( 'omega', 'kolagen' ), farmaceut_pretraga_popularne() );
		delete_option( 'farmaceut_popularne_pretrage' );
	}
}
