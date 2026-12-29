<?php
/**
 * Integracijski testovi teme Farmaceut.
 *
 * @package Farmaceut
 */

/**
 * Provjerava stvarnu WordPress integraciju teme farmaceut.
 */
class Test_Tema_Farmaceut extends WP_UnitTestCase {

	/**
	 * WordPress prepoznaje i aktivira temu farmaceut.
	 */
	public function test_tema_je_aktivna_i_prepoznata() {
		$this->assertSame( 'farmaceut', get_template() );
		$this->assertSame( 'farmaceut', get_stylesheet() );

		$tema = wp_get_theme();
		$this->assertTrue( $tema->exists(), 'Tema farmaceut mora postojati.' );
		$this->assertSame( 'Farmaceut', $tema->get( 'Name' ) );
	}

	/**
	 * Tema registrira lokaciju navigacije glavni_izbornik.
	 */
	public function test_registriran_glavni_izbornik() {
		$lokacije = get_registered_nav_menus();

		$this->assertIsArray( $lokacije );
		$this->assertArrayHasKey( 'glavni_izbornik', $lokacije );
	}

	/**
	 * Tema deklarira očekivane WordPress mogućnosti.
	 */
	public function test_podrska_teme() {
		$this->assertTrue( current_theme_supports( 'title-tag' ) );
		$this->assertTrue( current_theme_supports( 'post-thumbnails' ) );
	}

	/**
	 * Sadržaj se sprema kroz WP API, a tema enqueuea vlastiti stil.
	 */
	public function test_sadrzaj_i_stil_teme() {
		$post_id = self::factory()->post->create(
			array(
				'post_title'   => 'Testna objava Farmaceut',
				'post_content' => 'Sadržaj za integracijski test.',
				'post_status'  => 'publish',
				'post_type'    => 'post',
			)
		);

		$this->assertIsInt( $post_id );
		$this->assertGreaterThan( 0, $post_id );

		$post = get_post( $post_id );
		$this->assertInstanceOf( WP_Post::class, $post );
		$this->assertSame( 'Testna objava Farmaceut', $post->post_title );
		$this->assertSame( 'Sadržaj za integracijski test.', $post->post_content );

		$this->go_to( get_permalink( $post_id ) );
		$this->assertQueryTrue( 'is_single', 'is_singular' );

		do_action( 'wp_enqueue_scripts' );
		$this->assertTrue(
			wp_style_is( 'farmaceut-tokeni', 'enqueued' ),
			'Tema mora učitati stil farmaceut-tokeni.'
		);
		$this->assertTrue(
			wp_style_is( 'farmaceut-glavni', 'enqueued' ),
			'Tema mora učitati stil farmaceut-glavni.'
		);
		$this->assertTrue(
			wp_style_is( 'farmaceut-komponente', 'enqueued' ),
			'Tema mora učitati stil farmaceut-komponente.'
		);
		$this->assertTrue(
			wp_style_is( 'farmaceut-header-footer', 'enqueued' ),
			'Tema mora učitati stil farmaceut-header-footer.'
		);

		$stilovi = wp_styles();
		$this->assertSame( array( 'farmaceut-tokeni' ), $stilovi->registered['farmaceut-glavni']->deps );
		$this->assertSame( array( 'farmaceut-glavni' ), $stilovi->registered['farmaceut-komponente']->deps );
		$this->assertSame( array( 'farmaceut-komponente' ), $stilovi->registered['farmaceut-header-footer']->deps );
	}

	/**
	 * Nepostojeća adresa koristi 404 predložak, status 404 i poveznicu na početnu.
	 */
	public function test_404_predlozak_ima_status_i_pocetnu() {
		$this->set_permalink_structure( '/%postname%/' );
		$this->go_to( home_url( '/ova-stranica-ne-postoji-farmaceut/' ) );
		$this->assertTrue( is_404() );

		$predlozak = get_404_template();
		$this->assertNotSame( '', $predlozak );
		$this->assertStringEndsWith( '404.php', $predlozak );

		ob_start();
		include $predlozak;
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( 'Stranica nije pronađena', $html );
		$this->assertStringContainsString( 'Na početnu stranicu', $html );
		$this->assertStringContainsString( 'name="s"', $html );
		$this->assertStringContainsString( esc_url( home_url( '/' ) ), $html );
	}

	/**
	 * Tekstualna stranica koristi page.php i ispisuje naslov.
	 */
	public function test_page_predlozak_ispisuje_naslov() {
		$stranica_id = self::factory()->post->create(
			array(
				'post_type'    => 'page',
				'post_status'  => 'publish',
				'post_title'   => 'Uvjeti poslovanja',
				'post_content' => 'Tekst uvjeta.',
			)
		);

		$this->go_to( get_permalink( $stranica_id ) );
		$this->assertTrue( is_page() );

		$predlozak = get_page_template();
		$this->assertStringEndsWith( 'page.php', $predlozak );

		ob_start();
		include $predlozak;
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( 'Uvjeti poslovanja', $html );
		$this->assertStringContainsString( 'Tekst uvjeta.', $html );
		$this->assertStringContainsString( 'Putanja stranice', $html );
	}

	/**
	 * Mreža kartica nije na tekstualnoj stranici, ali stil kartice treba overlayu pretrage.
	 */
	public function test_kartica_nije_na_tekstualnoj_stranici() {
		$stranica_id = self::factory()->post->create(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
				'post_title'  => 'Dostava',
			)
		);

		update_option( 'show_on_front', 'posts' );
		$this->set_permalink_structure( '' );
		$this->go_to( get_permalink( $stranica_id ) );

		$stilovi        = wp_styles();
		$stilovi->queue = array();
		$stilovi->done  = array();
		do_action( 'wp_enqueue_scripts' );

		$this->assertTrue( is_page() );
		$this->assertFalse( farmaceut_treba_karticu() );
		$this->assertTrue( wp_style_is( 'farmaceut-kartica', 'enqueued' ) );
		$this->assertTrue( wp_style_is( 'farmaceut-stranica', 'enqueued' ) );
	}

	/**
	 * Product schema zadržava cijenu i dostupnost.
	 */
	public function test_schema_proizvoda_ima_cijenu_i_dostupnost() {
		if ( ! class_exists( 'WC_Product_Simple' ) ) {
			$this->markTestSkipped( 'WooCommerce nije dostupan.' );
		}

		$proizvod = new WC_Product_Simple();
		$proizvod->set_name( 'Vitamin test' );
		$proizvod->set_regular_price( '12.50' );
		$proizvod->set_price( '12.50' );
		$proizvod->set_stock_status( 'instock' );
		$proizvod->save();

		$markup = farmaceut_schema_proizvoda(
			array(
				'@type' => 'Product',
				'name'  => 'Vitamin test',
			),
			$proizvod
		);

		$this->assertArrayHasKey( 'offers', $markup );
		$this->assertSame( '12.50', $markup['offers']['price'] );
		$this->assertSame( 'https://schema.org/InStock', $markup['offers']['availability'] );
		$this->assertNotEmpty( $markup['offers']['priceCurrency'] );
	}
}
