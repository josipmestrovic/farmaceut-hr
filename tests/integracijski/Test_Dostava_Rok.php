<?php
/**
 * Pravila odbrojavanja do odlaska kurira.
 *
 * @package Farmaceut
 */

/**
 * Odbrojavanje ovisi o radnom danu, prozoru i zalihi.
 */
class Test_Dostava_Rok extends WP_UnitTestCase {

	/**
	 * Učitaj WooCommerce i isprazni košaricu.
	 */
	public function set_up() {
		parent::set_up();
		if ( ! class_exists( 'WooCommerce' ) || ! function_exists( 'farmaceut_rok_dostave' ) ) {
			$this->markTestSkipped( 'WooCommerce ili rok dostave nisu učitani.' );
		}
		if ( ! get_option( 'woocommerce_version' ) ) {
			WC_Install::install();
		}
		if ( null === WC()->cart ) {
			wc_load_cart();
		}
		WC()->cart->empty_cart();
		delete_option( 'farmaceut_dostava_cutoff' );
		delete_option( 'farmaceut_dostava_prozor' );
		delete_option( 'farmaceut_dostava_dani' );
		delete_option( 'farmaceut_dostava_praznici' );
	}

	/**
	 * Vrijeme u zoni trgovine.
	 *
	 * @param string $vrijeme Local datetime.
	 * @return DateTimeImmutable
	 */
	private function vrijeme( string $vrijeme ): DateTimeImmutable {
		return new DateTimeImmutable( $vrijeme, new DateTimeZone( 'Europe/Zagreb' ) );
	}

	/**
	 * Subota ne prikazuje odbrojavanje.
	 */
	public function test_vikend_skriva_odbrojavanje() {
		$this->assertNull( farmaceut_rok_dostave( $this->vrijeme( '2027-01-02 13:00:00' ), true ) );
	}

	/**
	 * Hrvatski blagdan ne prikazuje odbrojavanje.
	 */
	public function test_praznik_skriva_odbrojavanje() {
		$this->assertNull( farmaceut_rok_dostave( $this->vrijeme( '2027-01-01 13:00:00' ), true ) );
	}

	/**
	 * Izvan dvosatnog prozora odbrojavanje se ne prikazuje.
	 */
	public function test_izvan_prozora_skriva_odbrojavanje() {
		$this->assertNull( farmaceut_rok_dostave( $this->vrijeme( '2027-01-04 11:30:00' ), true ) );
		$this->assertNull( farmaceut_rok_dostave( $this->vrijeme( '2027-01-04 14:00:00' ), true ) );
	}

	/**
	 * Unutar prozora vraća preostalo vrijeme.
	 */
	public function test_unutar_prozora_vraca_preostalo() {
		$rok = farmaceut_rok_dostave( $this->vrijeme( '2027-01-04 12:15:00' ), true );
		$this->assertIsArray( $rok );
		$this->assertSame( 1, $rok['sati'] );
		$this->assertSame( 45, $rok['minute'] );
		$this->assertSame( '1 h 45 min', $rok['tekst'] );
	}

	/**
	 * Stavka bez zalihe skriva odbrojavanje.
	 */
	public function test_rasprodano_skriva_odbrojavanje() {
		$this->assertNull( farmaceut_rok_dostave( $this->vrijeme( '2027-01-04 13:00:00' ), false ) );
	}

	/**
	 * Cutoff iz postavki pomiče prozor.
	 */
	public function test_cutoff_iz_postavki() {
		update_option( 'farmaceut_dostava_cutoff', '15:30' );
		$this->assertNull( farmaceut_rok_dostave( $this->vrijeme( '2027-01-04 13:00:00' ), true ) );
		$rok = farmaceut_rok_dostave( $this->vrijeme( '2027-01-04 14:00:00' ), true );
		$this->assertIsArray( $rok );
		$this->assertSame( '1 h 30 min', $rok['tekst'] );
	}

	/**
	 * Dodatni praznik iz postavki skriva odbrojavanje.
	 */
	public function test_dodatni_praznik_iz_postavki() {
		update_option( 'farmaceut_dostava_praznici', "2027-01-04\n" );
		$this->assertNull( farmaceut_rok_dostave( $this->vrijeme( '2027-01-04 13:00:00' ), true ) );
	}
}
