<?php
/**
 * Integracijski testovi seeda razvojnih proizvoda.
 *
 * @package Farmaceut
 */

if ( ! defined( 'FARMACEUT_SEED_SAMO_UCITAJ' ) ) {
	define( 'FARMACEUT_SEED_SAMO_UCITAJ', true );
}

require_once dirname( __DIR__, 2 ) . '/alati/seed-dev-stranicu.php';

/**
 * Provjerava da uklanjanje seeda dira samo FARM-DEV- sadržaj.
 */
class Test_Seed_Dev extends WP_UnitTestCase {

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
	}

	/**
	 * Stvori jednostavan proizvod.
	 *
	 * @param string $naziv Name.
	 * @param string $sku   SKU.
	 * @return WC_Product_Simple
	 */
	private function proizvod( string $naziv, string $sku ): WC_Product_Simple {
		$proizvod = new WC_Product_Simple();
		$proizvod->set_name( $naziv );
		$proizvod->set_sku( $sku );
		$proizvod->set_status( 'publish' );
		$proizvod->set_regular_price( '10.00' );
		$proizvod->save();

		return $proizvod;
	}

	/**
	 * ukloni briše samo SKU s prefiksom FARM-DEV-.
	 */
	public function test_ukloni_brise_samo_farm_dev_sku() {
		$pravi = $this->proizvod( 'Pravi proizvod', 'PRAVI-SKU-1' );
		$seed  = $this->proizvod( 'Seed proizvod', 'FARM-DEV-TEST' );
		$skoro = $this->proizvod( 'Sličan SKU', 'FARM-DEV' );

		$kategorija = wp_insert_term( 'Prava kategorija', 'product_cat', array( 'slug' => 'prava-kategorija' ) );
		$this->assertIsArray( $kategorija );
		wp_set_object_terms( $pravi->get_id(), array( (int) $kategorija['term_id'] ), 'product_cat' );

		$korisnik = self::factory()->user->create( array( 'role' => 'customer' ) );
		$narudzba = wc_create_order();
		$narudzba->add_product( wc_get_product( $pravi->get_id() ), 1 );
		$narudzba->set_customer_id( $korisnik );
		$narudzba->save();

		$pravi_kupon = new WC_Coupon();
		$pravi_kupon->set_code( 'pravi-kupon' );
		$pravi_kupon->set_amount( 5 );
		$pravi_kupon->save();

		$seed_kupon = new WC_Coupon();
		$seed_kupon->set_code( 'farm-dev-kupon' );
		$seed_kupon->set_amount( 1 );
		$seed_kupon->save();
		update_post_meta( $seed_kupon->get_id(), '_farmaceut_dev_kupon', 'yes' );

		$ishod = farmaceut_dev_ukloni();

		$this->assertSame( 1, $ishod['proizvodi'] );
		$this->assertFalse( (bool) wc_get_product( $seed->get_id() ) );
		$this->assertInstanceOf( WC_Product::class, wc_get_product( $pravi->get_id() ) );
		$this->assertSame( 'PRAVI-SKU-1', wc_get_product( $pravi->get_id() )->get_sku() );
		$this->assertInstanceOf( WC_Product::class, wc_get_product( $skoro->get_id() ) );
		$this->assertSame( 'FARM-DEV', wc_get_product( $skoro->get_id() )->get_sku() );
		$this->assertNotEmpty( get_term_by( 'slug', 'prava-kategorija', 'product_cat' ) );
		$this->assertInstanceOf( WC_Order::class, wc_get_order( $narudzba->get_id() ) );
		$this->assertNotNull( get_user_by( 'id', $korisnik ) );
		$this->assertSame( $pravi_kupon->get_id(), wc_get_coupon_id_by_code( 'pravi-kupon' ) );
		$this->assertSame( 0, wc_get_coupon_id_by_code( 'farm-dev-kupon' ) );
		$this->assertSame( 1, $ishod['kuponi'] );
	}

	/**
	 * ukloni briše seed varijacije, a pravi varijabilni proizvod ostaje.
	 */
	public function test_ukloni_brise_seed_varijacije_ne_pravi_proizvod() {
		$pravi = new WC_Product_Variable();
		$pravi->set_name( 'Pravi varijabilni' );
		$pravi->set_sku( 'PRAVI-VAR' );
		$pravi->set_status( 'publish' );
		$pravi_id = $pravi->save();

		$pravi_var = new WC_Product_Variation();
		$pravi_var->set_parent_id( $pravi_id );
		$pravi_var->set_sku( 'PRAVI-VAR-1' );
		$pravi_var->set_regular_price( '11.00' );
		$pravi_var->save();

		farmaceut_dev_varijabilni( 'Seed varijabilni', 'FARM-DEV-TESTVAR', array(), false );

		$ishod = farmaceut_dev_ukloni();

		$this->assertSame( 1, $ishod['proizvodi'] );
		$this->assertSame( 0, wc_get_product_id_by_sku( 'FARM-DEV-TESTVAR' ) );
		$this->assertSame( 0, wc_get_product_id_by_sku( 'FARM-DEV-TESTVAR-60' ) );
		$this->assertInstanceOf( WC_Product::class, wc_get_product( $pravi_id ) );
		$this->assertSame( 'PRAVI-VAR-1', wc_get_product( wc_get_product_id_by_sku( 'PRAVI-VAR-1' ) )->get_sku() );
	}

	/**
	 * Lokalne postavke vraćaju testni IBAN za potvrdu narudžbe.
	 */
	public function test_lokalne_postavke_spremaju_bacs_racun() {
		delete_option( 'woocommerce_bacs_accounts' );

		farmaceut_dev_lokalne_postavke();

		$racuni = get_option( 'woocommerce_bacs_accounts' );
		$this->assertIsArray( $racuni );
		$this->assertSame( 'HR1234567890123456789', $racuni[0]['iban'] );
		$this->assertSame( 'Farmaceut d.o.o.', $racuni[0]['account_name'] );
	}

	/**
	 * Staging dodaj ne uključuje načine plaćanja.
	 */
	public function test_staging_dodaj_ne_mijenja_placanje() {
		update_option(
			'woocommerce_cod_settings',
			array(
				'enabled' => 'no',
			)
		);
		update_option(
			'woocommerce_bacs_settings',
			array(
				'enabled' => 'no',
			)
		);

		$prije_cod    = get_option( 'woocommerce_cod_settings' );
		$prije_bacs   = get_option( 'woocommerce_bacs_settings' );
		$prije_racuni = get_option( 'woocommerce_bacs_accounts' );

		farmaceut_dev_dodaj( false );

		$this->assertSame( $prije_cod, get_option( 'woocommerce_cod_settings' ) );
		$this->assertSame( $prije_bacs, get_option( 'woocommerce_bacs_settings' ) );
		$this->assertSame( $prije_racuni, get_option( 'woocommerce_bacs_accounts' ) );
		$this->assertGreaterThan( 0, wc_get_product_id_by_sku( 'FARM-DEV-VITC' ) );

		farmaceut_dev_ukloni();
	}

	/**
	 * Produkcija i krivi staging host se odbijaju.
	 */
	public function test_zastita_produkcije_i_staging_hosta() {
		$this->assertTrue( farmaceut_dev_host_je_produkcija( 'farmaceut.hr' ) );
		$this->assertTrue( farmaceut_dev_host_je_produkcija( 'www.farmaceut.hr' ) );
		$this->assertFalse( farmaceut_dev_host_je_produkcija( 'staging.farmaceut.hr' ) );
		$this->assertTrue( farmaceut_dev_sku_pripada_seedu( 'FARM-DEV-VITC' ) );
		$this->assertFalse( farmaceut_dev_sku_pripada_seedu( 'FARM-DEV' ) );
		$this->assertFalse( farmaceut_dev_sku_pripada_seedu( 'PRAVI-SKU-1' ) );

		$prije_home = get_option( 'home' );
		$prije_site = get_option( 'siteurl' );

		update_option( 'home', 'https://farmaceut.hr' );
		update_option( 'siteurl', 'https://farmaceut.hr' );
		$produkcija = farmaceut_dev_pokreni( 'ukloni', '' );
		$this->assertFalse( $produkcija['ok'] );
		$this->assertStringContainsString( 'produkciji', $produkcija['poruka'] );

		update_option( 'home', 'https://example.org' );
		update_option( 'siteurl', 'https://example.org' );
		$staging = farmaceut_dev_pokreni( 'dodaj', 'staging' );
		$this->assertFalse( $staging['ok'] );
		$this->assertStringContainsString( 'staging.farmaceut.hr', $staging['poruka'] );

		update_option( 'home', $prije_home );
		update_option( 'siteurl', $prije_site );
	}

	/**
	 * Lokalne postavke nisu dopuštene na staging hostu.
	 */
	public function test_staging_host_nema_lokalne_postavke() {
		$prije_home = get_option( 'home' );
		$prije_site = get_option( 'siteurl' );

		update_option( 'home', 'https://staging.farmaceut.hr' );
		update_option( 'siteurl', 'https://staging.farmaceut.hr' );

		$this->assertFalse( farmaceut_dev_smije_lokalne_postavke( 'staging' ) );
		$this->assertFalse( farmaceut_dev_smije_lokalne_postavke( '' ) );
		$this->assertSame( '', farmaceut_dev_provjeri_okolinu( 'staging' ) );

		update_option( 'home', $prije_home );
		update_option( 'siteurl', $prije_site );
	}
}
