<?php
/**
 * Integracijski testovi prijave, registracije i računa.
 *
 * @package Farmaceut
 */

/**
 * Provjerava redirect, predloške i osnovno renderiranje računa.
 */
class Test_Racun extends WP_UnitTestCase {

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
		update_option( 'woocommerce_enable_myaccount_registration', 'yes' );
		update_option( 'woocommerce_registration_generate_username', 'no' );
		update_option( 'woocommerce_registration_generate_password', 'no' );
		wp_set_current_user( 0 );
	}

	/**
	 * Vanjski redirect se odbija.
	 */
	public function test_vanjski_redirect_se_odbija() {
		$cilj = farmaceut_racun_siguran_redirect( 'https://example.com/ukradi', home_url( '/' ) );

		$this->assertSame( home_url( '/' ), $cilj );
	}

	/**
	 * Interni redirect ostaje.
	 */
	public function test_interni_redirect_ostaje() {
		$unutra = home_url( '/cart/' );
		$cilj   = farmaceut_racun_siguran_redirect( $unutra, home_url( '/' ) );

		$this->assertSame( $unutra, $cilj );
	}

	/**
	 * Protokol-relativni i javascript URL-ovi se odbijaju.
	 */
	public function test_opasni_redirect_se_odbija() {
		$this->assertSame( home_url( '/' ), farmaceut_racun_siguran_redirect( '//example.com/ukradi', home_url( '/' ) ) );
		$this->assertSame( home_url( '/' ), farmaceut_racun_siguran_redirect( 'javascript:alert(1)', home_url( '/' ) ) );
	}

	/**
	 * Prijava nakon vanjskog redirecta vodi na račun.
	 */
	public function test_prijava_odbija_vanjski_redirect() {
		$cilj = farmaceut_racun_login_redirect( 'https://example.com/ukradi', new WP_User() );

		$this->assertStringStartsWith( wc_get_page_permalink( 'myaccount' ), $cilj );
		$this->assertStringContainsString( 'farmaceut_prijava=1', $cilj );

		$registracija = farmaceut_racun_registration_redirect( 'https://example.com/ukradi' );
		$this->assertStringContainsString( 'farmaceut_prijava=registracija', $registracija );
		$this->assertStringNotContainsString( 'example.com', $registracija );
		$this->assertStringNotContainsString( 'example.com', $cilj );
	}

	/**
	 * Predlošci računa nose WooCommerce oznaku verzije.
	 */
	public function test_predlosci_imaju_woo_verziju() {
		$predlosci = array(
			'my-account.php'                 => '3.5.0',
			'form-login.php'                 => '9.9.0',
			'navigation.php'                 => '9.3.0',
			'dashboard.php'                  => '4.4.0',
			'orders.php'                     => '9.5.0',
			'view-order.php'                 => '10.6.0',
			'my-address.php'                 => '9.3.0',
			'form-edit-address.php'          => '9.3.0',
			'form-edit-account.php'          => '11.0.0',
			'form-lost-password.php'         => '9.2.0',
			'form-reset-password.php'        => '9.2.0',
			'lost-password-confirmation.php' => '3.9.0',
		);

		foreach ( $predlosci as $datoteka => $verzija ) {
			$putanja = get_template_directory() . '/woocommerce/myaccount/' . $datoteka;
			$this->assertFileExists( $putanja );
			$sadrzaj = (string) file_get_contents( $putanja ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$this->assertStringContainsString( '@version ' . $verzija, $sadrzaj );
		}
	}

	/**
	 * Obrazac prijave prikazuje hrvatske natpise.
	 */
	public function test_prijava_ima_hrvatske_natpise() {
		ob_start();
		wc_get_template( 'myaccount/form-login.php' );
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( 'Prijava', $html );
		$this->assertStringContainsString( 'E-mail ili korisničko ime', $html );
		$this->assertStringContainsString( 'Registracija', $html );
		$this->assertStringContainsString( 'Uvjete korištenja', $html );
		$this->assertStringContainsString( 'Prijavi se', $html );
		$this->assertStringContainsString( 'name="redirect"', $html );
		$this->assertStringContainsString( 'Politiku privatnosti', $html );
		$this->assertStringContainsString( 'novalidate', $html );
	}

	/**
	 * Popis adresa prikazuje dostavu i naplatu.
	 */
	public function test_popis_adresa_prikazuje_oba_bloka() {
		$korisnik = self::factory()->user->create( array( 'role' => 'customer' ) );
		wp_set_current_user( $korisnik );
		foreach ( array( 'billing', 'shipping' ) as $vrsta ) {
			update_user_meta( $korisnik, $vrsta . '_first_name', 'Ana' );
			update_user_meta( $korisnik, $vrsta . '_last_name', 'Anic' );
			update_user_meta( $korisnik, $vrsta . '_address_1', 'Ilica 1' );
			update_user_meta( $korisnik, $vrsta . '_city', 'Zagreb' );
			update_user_meta( $korisnik, $vrsta . '_postcode', '10000' );
			update_user_meta( $korisnik, $vrsta . '_country', 'HR' );
		}

		ob_start();
		wc_get_template( 'myaccount/my-address.php' );
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( 'Adresa za dostavu', $html );
		$this->assertStringContainsString( 'Adresa za naplatu', $html );
		$this->assertStringNotContainsString( 'Adresa za naplatu ista je kao adresa za dostavu.', $html );
	}

	/**
	 * Nadzorna ploča i popis narudžbi se iscrtavaju.
	 */
	public function test_nadzorna_i_narudzbe_se_iscrtavaju() {
		$korisnik = self::factory()->user->create(
			array(
				'role'       => 'customer',
				'first_name' => 'Ana',
				'last_name'  => 'Anic',
			)
		);
		wp_set_current_user( $korisnik );

		ob_start();
		wc_get_template( 'myaccount/dashboard.php' );
		$nadzorna = (string) ob_get_clean();
		$this->assertStringContainsString( 'Nedavne narudžbe', $nadzorna );
		$this->assertStringContainsString( 'Obavijesti', $nadzorna );

		ob_start();
		wc_get_template(
			'myaccount/orders.php',
			array(
				'has_orders'      => false,
				'customer_orders' => (object) array(
					'orders'        => array(),
					'max_num_pages' => 1,
				),
				'current_page'    => 1,
			)
		);
		$narudzbe = (string) ob_get_clean();
		$this->assertStringContainsString( 'Još nemaš narudžbi.', $narudzbe );
	}

	/**
	 * Iste adrese na narudžbi prikazuju jedan blok.
	 */
	public function test_detalj_narudzbe_spaja_iste_adrese() {
		$korisnik = self::factory()->user->create( array( 'role' => 'customer' ) );
		wp_set_current_user( $korisnik );

		$proizvod = new WC_Product_Simple();
		$proizvod->set_name( 'Racun test' );
		$proizvod->set_regular_price( '12.90' );
		$proizvod->set_status( 'publish' );
		$proizvod->save();

		$adresa = array(
			'first_name' => 'Ana',
			'last_name'  => 'Anic',
			'address_1'  => 'Ilica 1',
			'city'       => 'Zagreb',
			'postcode'   => '10000',
			'country'    => 'HR',
			'email'      => 'ana@example.com',
		);
		$narudzba = wc_create_order( array( 'customer_id' => $korisnik ) );
		$narudzba->add_product( $proizvod, 1 );
		$narudzba->set_address( $adresa, 'billing' );
		$narudzba->set_address( $adresa, 'shipping' );
		$narudzba->calculate_totals();
		$narudzba->save();

		ob_start();
		wc_get_template( 'myaccount/view-order.php', array( 'order' => $narudzba ) );
		$iste = (string) ob_get_clean();
		$this->assertStringContainsString( 'Adresa za dostavu', $iste );
		$this->assertStringContainsString( 'Adresa za naplatu ista je kao adresa za dostavu.', $iste );
		$this->assertStringNotContainsString( '<h2>Adresa za naplatu</h2>', $iste );

		$narudzba->set_billing_address_1( 'Savska 2' );
		$narudzba->save();
		ob_start();
		wc_get_template( 'myaccount/view-order.php', array( 'order' => $narudzba ) );
		$razlicite = (string) ob_get_clean();
		$this->assertStringContainsString( '<h2>Adresa za naplatu</h2>', $razlicite );
		$this->assertStringNotContainsString( 'Adresa za naplatu ista je kao adresa za dostavu.', $razlicite );
	}

	/**
	 * Hrvatska množina broja proizvoda.
	 */
	public function test_mnozina_proizvoda() {
		$this->assertSame( '1 proizvod', farmaceut_racun_proizvodi( 1 ) );
		$this->assertSame( '2 proizvoda', farmaceut_racun_proizvodi( 2 ) );
		$this->assertSame( '11 proizvoda', farmaceut_racun_proizvodi( 11 ) );
		$this->assertSame( '21 proizvod', farmaceut_racun_proizvodi( 21 ) );
	}

	/**
	 * Registracija bez prihvaćenih uvjeta se odbija.
	 */
	public function test_registracija_trazi_uvjete() {
		$_POST['register'] = '1';
		$greske            = new WP_Error();
		farmaceut_racun_provjeri_registraciju( 'ana', 'ana@example.com', $greske );
		unset( $_POST['register'] );

		$this->assertTrue( $greske->has_errors() );
		$this->assertStringContainsString( 'uvjete', strtolower( $greske->get_error_message() ) );
	}

	/**
	 * Registracija na blagajni ne traži kvačicu s obrasca računa.
	 */
	public function test_registracija_na_blagajni_ne_trazi_uvjete_racuna() {
		unset( $_POST['register'], $_POST['farmaceut_uvjeti'] );
		$greske = new WP_Error();
		farmaceut_racun_provjeri_registraciju( 'ana', 'ana@example.com', $greske );

		$this->assertFalse( $greske->has_errors() );
	}

	/**
	 * Blagajna ne zahtijeva korisničko ime ni lozinku za novi račun.
	 */
	public function test_blagajna_ne_trazi_lozinku_racuna() {
		$polja = farmaceut_racun_checkout_polja(
			array(
				'account' => array(
					'account_username' => array( 'required' => true ),
					'account_password' => array( 'required' => true ),
				),
			)
		);

		$this->assertFalse( $polja['account']['account_username']['required'] );
		$this->assertFalse( $polja['account']['account_password']['required'] );
	}

	/**
	 * Prazna adresa dostave ne izgleda spremljeno zbog telefona ili e-maila.
	 */
	public function test_prazna_adresa_dostave_ostaje_prazna() {
		$korisnik = self::factory()->user->create(
			array(
				'role'       => 'customer',
				'user_email' => 'ana@example.com',
			)
		);
		wp_set_current_user( $korisnik );
		update_user_meta( $korisnik, 'billing_first_name', 'Ana' );
		update_user_meta( $korisnik, 'billing_last_name', 'Anic' );
		update_user_meta( $korisnik, 'billing_address_1', 'Ilica 1' );
		update_user_meta( $korisnik, 'billing_city', 'Zagreb' );
		update_user_meta( $korisnik, 'billing_postcode', '10000' );
		update_user_meta( $korisnik, 'billing_country', 'HR' );
		update_user_meta( $korisnik, 'billing_phone', '0911234567' );

		$this->assertFalse( farmaceut_racun_adresa_unesena( $korisnik, 'shipping' ) );

		ob_start();
		wc_get_template( 'myaccount/my-address.php' );
		$html = (string) ob_get_clean();

		$this->assertStringContainsString( 'Ova adresa još nije unesena.', $html );
		$this->assertMatchesRegularExpression( '/Adresa za dostavu[\s\S]*Dodaj[\s\S]*Ova adresa još nije unesena\./', $html );
		$this->assertDoesNotMatchRegularExpression( '/Adresa za dostavu[\s\S]*0911234567[\s\S]*Adresa za naplatu/', $html );
	}
}
