<?php
/**
 * Integracijski testovi zaglavlja.
 *
 * @package Farmaceut
 */

/**
 * Provjerava badge košarice i pomoćne funkcije zaglavlja.
 */
class Test_Header_Farmaceut extends WP_UnitTestCase {

	/**
	 * Badge je prazan za 0, prikazuje broj do 99 i 99+ od 100.
	 */
	public function test_oznaka_broja_kosarice() {
		$this->assertSame( '', farmaceut_oznaka_broja( 0 ) );
		$this->assertSame( '12', farmaceut_oznaka_broja( 12 ) );
		$this->assertSame( '99', farmaceut_oznaka_broja( 99 ) );
		$this->assertSame( '99+', farmaceut_oznaka_broja( 100 ) );
	}

	/**
	 * Bez WooCommerce košarice broj je 0, a badge je skriven.
	 */
	public function test_badge_bez_kosarice_je_skriven() {
		if ( function_exists( 'WC' ) && WC() && WC()->cart ) {
			$this->markTestSkipped( 'WooCommerce košarica je učitana.' );
		}

		$this->assertSame( 0, farmaceut_broj_kosarice() );
		$this->assertStringContainsString( 'hidden', farmaceut_badge_kosarice() );
	}

	/**
	 * Fragment badgea zamjenjuje oznaku kad je filter pozvan.
	 */
	public function test_fragment_badgea() {
		$fragmenti = farmaceut_fragment_badgea( array() );

		$this->assertArrayHasKey( 'span.zaglavlje-badge', $fragmenti );
		$this->assertStringContainsString( 'zaglavlje-badge', $fragmenti['span.zaglavlje-badge'] );
	}

	/**
	 * Na običnoj stranici zaglavlje je zadana varijanta.
	 */
	public function test_zadana_varijanta_zaglavlja() {
		$this->assertSame( 'zadano', farmaceut_varijanta_zaglavlja() );
	}

	/**
	 * Kad je registracija uključena, poveznica vodi na sidro obrasca.
	 */
	public function test_url_registracije_vodi_na_sidro() {
		$prije = get_option( 'woocommerce_enable_myaccount_registration' );
		update_option( 'woocommerce_enable_myaccount_registration', 'yes' );
		$this->assertStringEndsWith( '#registracija', farmaceut_url_registracije() );

		update_option( 'woocommerce_enable_myaccount_registration', 'no' );
		$this->assertStringNotContainsString( '#registracija', farmaceut_url_registracije() );

		if ( false === $prije ) {
			delete_option( 'woocommerce_enable_myaccount_registration' );
		} else {
			update_option( 'woocommerce_enable_myaccount_registration', $prije );
		}
	}
}
