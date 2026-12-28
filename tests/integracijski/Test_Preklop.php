<?php
/**
 * Integracijski testovi ljuske preklopa i toasta.
 *
 * @package Farmaceut
 */

/**
 * Provjerava zajedničku ljusku modala, toast i popup Zašto račun.
 */
class Test_Preklop extends WP_UnitTestCase {

	/**
	 * Toast ljuska ima status, tekst i gumb za zatvaranje.
	 */
	public function test_toast_ljuska_ima_status_i_zatvaranje() {
		$html = farmaceut_html_toasta();

		$this->assertStringContainsString( 'data-preklop-toast', $html );
		$this->assertStringContainsString( 'role="status"', $html );
		$this->assertStringContainsString( 'data-preklop-toast-tekst', $html );
		$this->assertStringContainsString( 'data-preklop-toast-zatvori', $html );
	}

	/**
	 * Popup Zašto račun koristi dijalog s naslovom iz Figme.
	 */
	public function test_popup_zasto_racun_je_dijalog() {
		$html = farmaceut_html_zasto_racun();

		$this->assertStringContainsString( 'data-preklop', $html );
		$this->assertStringContainsString( 'role="dialog"', $html );
		$this->assertStringContainsString( 'aria-modal="true"', $html );
		$this->assertStringContainsString( 'Prednosti korisničkog računa', $html );
		$this->assertStringContainsString( 'Nastavi prijavu', $html );
		$this->assertStringContainsString( 'bržu i jednostavniju kupnju', $html );
	}

	/**
	 * Popupovi košarice koriste istu ljusku preklopa.
	 */
	public function test_popup_kosarice_koristi_ljusku() {
		if ( ! function_exists( 'WC' ) ) {
			$this->markTestSkipped( 'WooCommerce nije učitan.' );
		}

		ob_start();
		get_template_part( 'template-parts/popup-dodano' );
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( 'data-dodano', $html );
		$this->assertStringContainsString( 'data-preklop', $html );
		$this->assertStringContainsString( 'data-opcije-kartice', $html );
		$this->assertStringContainsString( 'aria-modal="true"', $html );
	}
}
