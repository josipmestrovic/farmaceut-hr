<?php
/**
 * Prijava, registracija i Moj račun.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Uključi registraciju s korisničkim imenom i lozinkom koju bira kupac.
 */
function farmaceut_racun_postavke(): void {
	if ( 'yes' !== get_option( 'woocommerce_enable_myaccount_registration' ) ) {
		update_option( 'woocommerce_enable_myaccount_registration', 'yes' );
	}
	if ( 'no' !== get_option( 'woocommerce_registration_generate_username' ) ) {
		update_option( 'woocommerce_registration_generate_username', 'no' );
	}
	if ( 'no' !== get_option( 'woocommerce_registration_generate_password' ) ) {
		update_option( 'woocommerce_registration_generate_password', 'no' );
	}
}
add_action( 'init', 'farmaceut_racun_postavke' );

/**
 * Siguran interni redirect.
 *
 * @param string $url      Traženi URL.
 * @param string $zamjena  Zamjena ako URL nije interni.
 * @return string
 */
function farmaceut_racun_siguran_redirect( string $url, string $zamjena = '' ): string {
	$provjeren = wp_validate_redirect( $url, '' );
	if ( ! is_string( $provjeren ) || '' === $provjeren ) {
		return $zamjena;
	}
	$host = wp_parse_url( $provjeren, PHP_URL_HOST );
	$svoj = wp_parse_url( home_url( '/' ), PHP_URL_HOST );
	if ( is_string( $host ) && is_string( $svoj ) && strtolower( $host ) !== strtolower( $svoj ) ) {
		return $zamjena;
	}
	return $provjeren;
}

/**
 * Je li URL obrazac prijave ili zaboravljene lozinke.
 *
 * @param string $url URL.
 * @return bool
 */
function farmaceut_racun_je_obrazac_prijave( string $url ): bool {
	$put   = untrailingslashit( (string) wp_parse_url( $url, PHP_URL_PATH ) );
	$racun = untrailingslashit( (string) wp_parse_url( (string) wc_get_page_permalink( 'myaccount' ), PHP_URL_PATH ) );
	if ( '' === $racun ) {
		return false;
	}
	if ( $put === $racun ) {
		return true;
	}
	return str_starts_with( $put, $racun . '/lost-password' );
}

/**
 * Interni URL na koji se kupac vraća nakon prijave.
 *
 * @return string
 */
function farmaceut_racun_povratak(): string {
	$zadano    = (string) wc_get_page_permalink( 'myaccount' );
	$kandidati = array();
	if ( isset( $_POST['redirect'] ) && is_string( $_POST['redirect'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$kandidati[] = wp_unslash( $_POST['redirect'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	}
	if ( isset( $_GET['redirect'] ) && is_string( $_GET['redirect'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$kandidati[] = wp_unslash( $_GET['redirect'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	}
	$referer = wp_get_referer();
	if ( is_string( $referer ) && '' !== $referer ) {
		$kandidati[] = $referer;
	}
	if ( isset( $_COOKIE['farmaceut_racun_povratak'] ) && is_string( $_COOKIE['farmaceut_racun_povratak'] ) ) {
		$kandidati[] = wp_unslash( $_COOKIE['farmaceut_racun_povratak'] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	}
	foreach ( $kandidati as $kandidat ) {
		$cilj = farmaceut_racun_siguran_redirect( (string) $kandidat, '' );
		if ( '' === $cilj || farmaceut_racun_je_obrazac_prijave( $cilj ) ) {
			continue;
		}
		return $cilj;
	}
	return $zadano;
}

/**
 * URL gumba Natrag na prijavi.
 *
 * @return string
 */
function farmaceut_racun_natrag_url(): string {
	$cilj = farmaceut_racun_povratak();
	if ( (string) wc_get_page_permalink( 'myaccount' ) === $cilj ) {
		return home_url( '/' );
	}
	return $cilj;
}

/**
 * Zamjenski URL gumba Natrag na podstranici računa.
 *
 * @return string
 */
function farmaceut_racun_natrag_racuna(): string {
	$endpoint = farmaceut_racun_endpoint();
	if ( 'view-order' === $endpoint ) {
		return (string) wc_get_account_endpoint_url( 'orders' );
	}
	if ( 'edit-address' === $endpoint && '' !== (string) get_query_var( 'edit-address' ) ) {
		return (string) wc_get_account_endpoint_url( 'edit-address' );
	}
	return (string) wc_get_page_permalink( 'myaccount' );
}

/**
 * Zapamti internu stranicu s koje je gost došao na prijavu.
 */
function farmaceut_racun_zapamti_povratak(): void {
	if ( is_user_logged_in() || ! function_exists( 'is_account_page' ) || ! is_account_page() ) {
		return;
	}
	if ( isset( $_SERVER['REQUEST_METHOD'] ) && 'POST' === $_SERVER['REQUEST_METHOD'] ) {
		return;
	}
	$kandidat = '';
	if ( isset( $_GET['redirect'] ) && is_string( $_GET['redirect'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$kandidat = wp_unslash( $_GET['redirect'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	} else {
		$referer = wp_get_referer();
		if ( is_string( $referer ) ) {
			$kandidat = $referer;
		}
	}
	$cilj = farmaceut_racun_siguran_redirect( $kandidat, '' );
	if ( '' === $cilj || farmaceut_racun_je_obrazac_prijave( $cilj ) ) {
		return;
	}
	wc_setcookie( 'farmaceut_racun_povratak', $cilj, time() + HOUR_IN_SECONDS );
}
add_action( 'template_redirect', 'farmaceut_racun_zapamti_povratak' );

/**
 * Redirect nakon prijave.
 *
 * @param string           $redirect Traženi URL.
 * @param WP_User|WP_Error $korisnik Korisnik.
 * @return string
 */
function farmaceut_racun_login_redirect( $redirect, $korisnik ) {
	unset( $korisnik );
	$cilj = farmaceut_racun_siguran_redirect( (string) $redirect, '' );
	if ( '' === $cilj || farmaceut_racun_je_obrazac_prijave( $cilj ) ) {
		$cilj = farmaceut_racun_povratak();
	}
	if ( function_exists( 'wc_setcookie' ) ) {
		wc_setcookie( 'farmaceut_racun_povratak', '', time() - HOUR_IN_SECONDS );
	}
	return add_query_arg( 'farmaceut_prijava', '1', $cilj );
}
add_filter( 'woocommerce_login_redirect', 'farmaceut_racun_login_redirect', 20, 2 );

/**
 * Redirect nakon registracije.
 *
 * @param string $redirect Traženi URL.
 * @return string
 */
function farmaceut_racun_registration_redirect( $redirect ) {
	$cilj = farmaceut_racun_siguran_redirect( (string) $redirect, '' );
	if ( '' === $cilj || farmaceut_racun_je_obrazac_prijave( $cilj ) ) {
		$cilj = farmaceut_racun_povratak();
	}
	if ( function_exists( 'wc_setcookie' ) ) {
		wc_setcookie( 'farmaceut_racun_povratak', '', time() - HOUR_IN_SECONDS );
	}
	return add_query_arg( 'farmaceut_prijava', 'registracija', $cilj );
}
add_filter( 'woocommerce_registration_redirect', 'farmaceut_racun_registration_redirect', 20 );

/**
 * Odjava vodi na početnu.
 *
 * @param string $redirect Traženi URL.
 * @return string
 */
function farmaceut_racun_logout_redirect( $redirect ) {
	unset( $redirect );
	return add_query_arg( 'farmaceut_odjava', '1', home_url( '/' ) );
}
add_filter( 'woocommerce_logout_default_redirect_url', 'farmaceut_racun_logout_redirect' );

/**
 * Registracija traži prihvaćene uvjete.
 *
 * @param string   $korisnik Korisničko ime.
 * @param string   $email    E-mail.
 * @param WP_Error $greske   Greške.
 */
function farmaceut_racun_provjeri_registraciju( $korisnik, $email, $greske ): void {
	unset( $korisnik, $email );
	// Blagajna stvara račun bez kvačice s obrasca registracije. Uvjeti se tamo prihvaćaju gumbom narudžbe.
	if ( empty( $_POST['register'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		return;
	}
	$uvjeti = isset( $_POST['farmaceut_uvjeti'] ) ? sanitize_text_field( wp_unslash( $_POST['farmaceut_uvjeti'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	if ( '1' !== $uvjeti && $greske instanceof WP_Error ) {
		$greske->add( 'farmaceut_uvjeti', __( 'Za registraciju moraš prihvatiti uvjete korištenja i pravila privatnosti.', 'farmaceut' ) );
	}
}
add_action( 'woocommerce_register_post', 'farmaceut_racun_provjeri_registraciju', 10, 3 );

/**
 * Blagajna ne traži korisničko ime ni lozinku. WooCommerce ih generira.
 *
 * @param array<string,array<string,mixed>> $polja Checkout fields.
 * @return array<string,array<string,mixed>>
 */
function farmaceut_racun_checkout_polja( array $polja ): array {
	if ( isset( $polja['account']['account_username'] ) && is_array( $polja['account']['account_username'] ) ) {
		$polja['account']['account_username']['required'] = false;
	}
	if ( isset( $polja['account']['account_password'] ) && is_array( $polja['account']['account_password'] ) ) {
		$polja['account']['account_password']['required'] = false;
	}
	return $polja;
}
add_filter( 'woocommerce_checkout_fields', 'farmaceut_racun_checkout_polja' );

/**
 * Spremi newsletter izbor pri registraciji.
 *
 * @param int $korisnik_id User id.
 */
function farmaceut_racun_spremi_newsletter( $korisnik_id ): void {
	$zelja = isset( $_POST['farmaceut_newsletter'] ) ? '1' : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	update_user_meta( (int) $korisnik_id, '_farmaceut_newsletter', $zelja );
}
add_action( 'woocommerce_created_customer', 'farmaceut_racun_spremi_newsletter' );

/**
 * Spremi telefon i newsletter s podataka računa.
 *
 * @param int $korisnik_id User id.
 */
function farmaceut_racun_spremi_podatke( $korisnik_id ): void {
	if ( isset( $_POST['account_phone'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		update_user_meta( (int) $korisnik_id, 'billing_phone', sanitize_text_field( wp_unslash( $_POST['account_phone'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	}
	$zelja = isset( $_POST['farmaceut_newsletter'] ) ? '1' : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	update_user_meta( (int) $korisnik_id, '_farmaceut_newsletter', $zelja );
}
add_action( 'woocommerce_save_account_details', 'farmaceut_racun_spremi_podatke' );

/**
 * Stavke izbornika računa.
 *
 * @return array<int,array<string,mixed>>
 */
function farmaceut_racun_stavke(): array {
	$korisnik = wp_get_current_user();
	$adrese   = '' === (string) get_user_meta( $korisnik->ID, 'billing_address_1', true ) || '' === (string) get_user_meta( $korisnik->ID, 'shipping_address_1', true );
	$podaci   = '' === (string) $korisnik->first_name || '' === (string) $korisnik->last_name;
	$kosarica = function_exists( 'WC' ) && WC()->cart ? (int) WC()->cart->get_cart_contents_count() : 0;

	return array(
		array(
			'kljuc' => 'dashboard',
			'naziv' => __( 'Nadzorna ploča', 'farmaceut' ),
			'url'   => wc_get_page_permalink( 'myaccount' ),
			'tocka' => false,
			'broj'  => 0,
			'samo'  => 'ostalo',
		),
		array(
			'kljuc' => 'orders',
			'naziv' => __( 'Narudžbe', 'farmaceut' ),
			'url'   => wc_get_account_endpoint_url( 'orders' ),
			'tocka' => false,
			'broj'  => 0,
			'samo'  => '',
		),
		array(
			'kljuc' => 'edit-address',
			'naziv' => __( 'Adrese', 'farmaceut' ),
			'url'   => wc_get_account_endpoint_url( 'edit-address' ),
			'tocka' => $adrese,
			'broj'  => 0,
			'samo'  => '',
		),
		array(
			'kljuc' => 'edit-account',
			'naziv' => __( 'Podaci o računu', 'farmaceut' ),
			'url'   => wc_get_account_endpoint_url( 'edit-account' ),
			'tocka' => $podaci,
			'broj'  => 0,
			'samo'  => '',
		),
		array(
			'kljuc' => 'wishlist',
			'naziv' => __( 'Lista želja', 'farmaceut' ),
			'url'   => home_url( '/lista-zelja/' ),
			'tocka' => false,
			'broj'  => 0,
			'samo'  => '',
			'zelja' => true,
		),
		array(
			'kljuc' => 'cart',
			'naziv' => __( 'Košarica', 'farmaceut' ),
			'url'   => wc_get_cart_url(),
			'tocka' => false,
			'broj'  => $kosarica,
			'samo'  => '',
		),
	);
}

/**
 * Trenutni endpoint računa.
 *
 * @return string
 */
function farmaceut_racun_endpoint(): string {
	if ( ! function_exists( 'WC' ) || ! WC()->query ) {
		return 'dashboard';
	}
	foreach ( array( 'orders', 'view-order', 'edit-address', 'edit-account', 'lost-password' ) as $endpoint ) {
		if ( is_wc_endpoint_url( $endpoint ) ) {
			return $endpoint;
		}
	}
	return 'dashboard';
}

/**
 * Naslov podstranice računa.
 *
 * @return string
 */
function farmaceut_racun_naslov(): string {
	$endpoint = farmaceut_racun_endpoint();
	if ( 'view-order' === $endpoint ) {
		$broj = absint( get_query_var( 'view-order' ) );
		/* translators: %s: broj narudžbe. */
		return sprintf( __( 'Detalji narudžbe #%s', 'farmaceut' ), (string) $broj );
	}
	if ( 'edit-address' === $endpoint ) {
		$vrsta = get_query_var( 'edit-address' );
		if ( 'billing' === $vrsta ) {
			return __( 'Adresa za naplatu', 'farmaceut' );
		}
		if ( 'shipping' === $vrsta ) {
			return __( 'Adresa za dostavu', 'farmaceut' );
		}
		return __( 'Adrese', 'farmaceut' );
	}
	$naslovi = array(
		'orders'        => __( 'Narudžbe', 'farmaceut' ),
		'edit-account'  => __( 'Podaci o računu', 'farmaceut' ),
		'lost-password' => __( 'Zaboravljena lozinka', 'farmaceut' ),
		'dashboard'     => __( 'Korisnički račun', 'farmaceut' ),
	);
	return $naslovi[ $endpoint ] ?? __( 'Korisnički račun', 'farmaceut' );
}

/**
 * Oznaka i boja statusa narudžbe.
 *
 * @param string $status Status.
 * @return array<string,string>
 */
function farmaceut_racun_status( string $status ): array {
	$mapa = array(
		'completed'  => array(
			'naziv' => __( 'Dovršeno', 'farmaceut' ),
			'klasa' => 'dovrseno',
		),
		'processing' => array(
			'naziv' => __( 'U obradi', 'farmaceut' ),
			'klasa' => 'obrada',
		),
		'on-hold'    => array(
			'naziv' => __( 'Čeka uplatu', 'farmaceut' ),
			'klasa' => 'ceka',
		),
		'pending'    => array(
			'naziv' => __( 'Čeka uplatu', 'farmaceut' ),
			'klasa' => 'ceka',
		),
		'failed'     => array(
			'naziv' => __( 'Neuspjelo', 'farmaceut' ),
			'klasa' => 'neuspjeh',
		),
		'cancelled'  => array(
			'naziv' => __( 'Otkazano', 'farmaceut' ),
			'klasa' => 'otkazano',
		),
		'refunded'   => array(
			'naziv' => __( 'Refundirano', 'farmaceut' ),
			'klasa' => 'otkazano',
		),
	);
	return $mapa[ $status ] ?? array(
		'naziv' => wc_get_order_status_name( $status ),
		'klasa' => 'obrada',
	);
}

/**
 * Hrvatska množina proizvoda.
 *
 * @param int $broj Broj.
 * @return string
 */
function farmaceut_racun_proizvodi( int $broj ): string {
	$zadnje = $broj % 10;
	$deset  = $broj % 100;
	if ( 1 === $zadnje && 11 !== $deset ) {
		/* translators: %d: broj proizvoda. */
		return sprintf( __( '%d proizvod', 'farmaceut' ), $broj );
	}
	/* translators: %d: broj proizvoda. */
	return sprintf( __( '%d proizvoda', 'farmaceut' ), $broj );
}

/**
 * Datum narudžbe kao u Figmi.
 *
 * @param WC_Order $narudzba Order.
 * @return string
 */
function farmaceut_racun_datum( WC_Order $narudzba ): string {
	$datum = $narudzba->get_date_created();
	if ( ! $datum ) {
		return '';
	}
	return $datum->date_i18n( 'd. m. Y.' );
}

/**
 * Jesu li adrese iste.
 *
 * @param int $korisnik_id User id.
 * @return bool
 */
function farmaceut_racun_adrese_iste( int $korisnik_id ): bool {
	$polja = array( 'first_name', 'last_name', 'company', 'address_1', 'address_2', 'city', 'postcode', 'state', 'country' );
	foreach ( $polja as $polje ) {
		$naplata = (string) get_user_meta( $korisnik_id, 'billing_' . $polje, true );
		$dostava = (string) get_user_meta( $korisnik_id, 'shipping_' . $polje, true );
		if ( $naplata !== $dostava ) {
			return false;
		}
	}
	return '' !== (string) get_user_meta( $korisnik_id, 'billing_address_1', true );
}

/**
 * Jesu li adrese narudžbe iste.
 *
 * @param WC_Order $narudzba Order.
 * @return bool
 */
function farmaceut_racun_narudzba_adrese_iste( WC_Order $narudzba ): bool {
	$naplata = $narudzba->get_address( 'billing' );
	$dostava = $narudzba->get_address( 'shipping' );
	if ( '' === (string) ( $dostava['address_1'] ?? '' ) ) {
		return '' !== (string) ( $naplata['address_1'] ?? '' );
	}
	$polja = array( 'first_name', 'last_name', 'company', 'address_1', 'address_2', 'city', 'postcode', 'state', 'country' );
	foreach ( $polja as $polje ) {
		if ( (string) ( $naplata[ $polje ] ?? '' ) !== (string) ( $dostava[ $polje ] ?? '' ) ) {
			return false;
		}
	}
	return '' !== (string) ( $naplata['address_1'] ?? '' );
}

/**
 * Je li adresa unesena. Telefon i e-mail sami ne čine spremljenu adresu.
 *
 * @param int    $korisnik_id User id.
 * @param string $vrsta       billing|shipping.
 * @return bool
 */
function farmaceut_racun_adresa_unesena( int $korisnik_id, string $vrsta ): bool {
	return '' !== trim( (string) get_user_meta( $korisnik_id, $vrsta . '_address_1', true ) );
}

/**
 * Redovi adrese za prikaz.
 *
 * @param int    $korisnik_id User id.
 * @param string $vrsta       billing|shipping.
 * @return string[]
 */
function farmaceut_racun_adresa_redovi( int $korisnik_id, string $vrsta ): array {
	$drzava = (string) get_user_meta( $korisnik_id, $vrsta . '_country', true );
	$zupan  = (string) get_user_meta( $korisnik_id, $vrsta . '_state', true );
	$naziv  = $zupan;
	if ( $drzava && $zupan && function_exists( 'WC' ) && WC()->countries ) {
		$stanja = WC()->countries->get_states( $drzava );
		if ( is_array( $stanja ) && isset( $stanja[ $zupan ] ) ) {
			$naziv = (string) $stanja[ $zupan ];
		}
	}
	$zemlja = $drzava;
	if ( $drzava && function_exists( 'WC' ) && WC()->countries ) {
		$zemlje = WC()->countries->get_countries();
		if ( isset( $zemlje[ $drzava ] ) ) {
			$zemlja = (string) $zemlje[ $drzava ];
		}
	}
	$redovi = array(
		trim( (string) get_user_meta( $korisnik_id, $vrsta . '_first_name', true ) . ' ' . (string) get_user_meta( $korisnik_id, $vrsta . '_last_name', true ) ),
		(string) get_user_meta( $korisnik_id, $vrsta . '_address_1', true ),
		(string) get_user_meta( $korisnik_id, $vrsta . '_address_2', true ),
		(string) get_user_meta( $korisnik_id, $vrsta . '_postcode', true ),
		(string) get_user_meta( $korisnik_id, $vrsta . '_city', true ),
		$naziv,
		$zemlja,
		(string) get_user_meta( $korisnik_id, $vrsta . '_phone', true ),
		(string) get_user_meta( $korisnik_id, $vrsta . '_email', true ),
	);
	if ( 'shipping' === $vrsta && '' === $redovi[7] ) {
		$redovi[7] = (string) get_user_meta( $korisnik_id, 'billing_phone', true );
	}
	if ( 'shipping' === $vrsta && '' === $redovi[8] ) {
		$korisnik  = get_userdata( $korisnik_id );
		$redovi[8] = $korisnik ? (string) $korisnik->user_email : '';
	}
	return array_values( array_filter( $redovi, static fn( $red ) => '' !== $red ) );
}

/**
 * Redovi adrese narudžbe, s nazivom županije i države.
 *
 * @param array<string,string> $adresa Adresa narudžbe.
 * @return string[]
 */
function farmaceut_racun_adresa_narudzbe( array $adresa ): array {
	$drzava = (string) ( $adresa['country'] ?? '' );
	$zupan  = (string) ( $adresa['state'] ?? '' );
	$naziv  = $zupan;
	if ( $drzava && $zupan && function_exists( 'WC' ) && WC()->countries ) {
		$stanja = WC()->countries->get_states( $drzava );
		if ( is_array( $stanja ) && isset( $stanja[ $zupan ] ) ) {
			$naziv = (string) $stanja[ $zupan ];
		}
	}
	$zemlja = $drzava;
	if ( $drzava && function_exists( 'WC' ) && WC()->countries ) {
		$zemlje = WC()->countries->get_countries();
		if ( isset( $zemlje[ $drzava ] ) ) {
			$zemlja = (string) $zemlje[ $drzava ];
		}
	}
	$redovi = array(
		trim( (string) ( $adresa['first_name'] ?? '' ) . ' ' . (string) ( $adresa['last_name'] ?? '' ) ),
		(string) ( $adresa['address_1'] ?? '' ),
		(string) ( $adresa['address_2'] ?? '' ),
		(string) ( $adresa['postcode'] ?? '' ),
		(string) ( $adresa['city'] ?? '' ),
		$naziv,
		$zemlja,
	);
	return array_values( array_filter( $redovi, static fn( $red ) => '' !== $red ) );
}

/**
 * Gumb za prikaz lozinke.
 *
 * @param string $polje_id ID polja.
 */
function farmaceut_racun_gumb_lozinke( string $polje_id ): void {
	?>
	<button class="racun-lozinka__gumb" type="button" data-racun-lozinka aria-controls="<?php echo esc_attr( $polje_id ); ?>" aria-pressed="false">
		<span data-racun-oko="skriveno"><?php farmaceut_ikona( 'eye-off.svg', 18, 18 ); ?></span>
		<span data-racun-oko="vidljivo" hidden><?php farmaceut_ikona( 'eye.svg', 18, 18 ); ?></span>
		<span class="screen-reader-text"><?php esc_html_e( 'Prikaži lozinku', 'farmaceut' ); ?></span>
	</button>
	<?php
}

/**
 * Učitava stil i skriptu računa.
 */
function farmaceut_ucitaj_racun(): void {
	$racun = function_exists( 'is_account_page' ) && is_account_page();
	$toast = isset( $_GET['farmaceut_prijava'] ) || isset( $_GET['farmaceut_odjava'] ) || isset( $_GET['farmaceut_spremljeno'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! $racun && ! $toast ) {
		return;
	}
	$uri = get_template_directory_uri();
	if ( $racun ) {
		wp_enqueue_style(
			'farmaceut-racun',
			$uri . '/assets/css/racun.css',
			array( 'farmaceut-komponente' ),
			farmaceut_verzija_datoteke( '/assets/css/racun.css' )
		);
	}
	wp_enqueue_script(
		'farmaceut-racun',
		$uri . '/assets/js/racun.js',
		array( 'farmaceut-preklop' ),
		farmaceut_verzija_datoteke( '/assets/js/racun.js' ),
		true
	);
	wp_localize_script(
		'farmaceut-racun',
		'farmaceutRacun',
		array(
			'prijava'    => farmaceut_racun_poruka_prijave(),
			'odjava'     => isset( $_GET['farmaceut_odjava'] ) ? __( 'Uspješno ste odjavljeni', 'farmaceut' ) : '', // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			'spremljeno' => farmaceut_racun_poruka_spremljeno(),
			'prikazi'    => __( 'Prikaži lozinku', 'farmaceut' ),
			'sakrij'     => __( 'Sakrij lozinku', 'farmaceut' ),
			'obavezno'   => __( 'Ovo polje je obavezno.', 'farmaceut' ),
			'email'      => __( 'Upiši ispravan e-mail.', 'farmaceut' ),
			'uvjeti'     => __( 'Za registraciju moraš prihvatiti uvjete korištenja i pravila privatnosti.', 'farmaceut' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'farmaceut_ucitaj_racun', 30 );

/**
 * Poruka toasta nakon prijave ili registracije.
 *
 * @return string
 */
function farmaceut_racun_poruka_prijave(): string {
	if ( ! isset( $_GET['farmaceut_prijava'] ) || ! is_string( $_GET['farmaceut_prijava'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return '';
	}
	$vrsta = sanitize_key( wp_unslash( $_GET['farmaceut_prijava'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( 'registracija' === $vrsta ) {
		return __( 'Račun je uspješno kreiran.', 'farmaceut' );
	}
	return __( 'Uspješna prijava', 'farmaceut' );
}

/**
 * Poruka toasta nakon spremanja.
 *
 * @return string
 */
function farmaceut_racun_poruka_spremljeno(): string {
	if ( ! isset( $_GET['farmaceut_spremljeno'] ) || ! is_string( $_GET['farmaceut_spremljeno'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return '';
	}
	$vrsta = sanitize_key( wp_unslash( $_GET['farmaceut_spremljeno'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( 'racun' === $vrsta ) {
		return __( 'Podaci o računu su uspješno spremljeni.', 'farmaceut' );
	}
	return __( 'Promjene su spremljene.', 'farmaceut' );
}

/**
 * Toast nakon spremanja adrese ili podataka.
 *
 * @param string $url Redirect.
 * @return string
 */
function farmaceut_racun_spremljeno_redirect( $url ) {
	return add_query_arg( 'farmaceut_spremljeno', 'adresa', (string) $url );
}
add_filter( 'woocommerce_customer_save_address_redirect', 'farmaceut_racun_spremljeno_redirect' );

/**
 * Toast nakon spremanja podataka računa.
 *
 * @param string $location Redirect.
 * @return string
 */
function farmaceut_racun_spremljeni_podaci( $location ) {
	if ( ! is_string( $location ) || '' === $location ) {
		return $location;
	}
	if ( empty( $_POST['save_account_details'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		return $location;
	}
	return add_query_arg( 'farmaceut_spremljeno', 'racun', $location );
}
add_filter( 'wp_redirect', 'farmaceut_racun_spremljeni_podaci' );
