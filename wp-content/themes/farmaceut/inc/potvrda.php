<?php
/**
 * Potvrda narudžbe: uspjeh, uplata i neuspjeh.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Skrati HUB polje na najveći broj znakova.
 *
 * @param string $tekst Text.
 * @param int    $duljina Max characters.
 * @return string
 */
function farmaceut_potvrda_hub_polje( string $tekst, int $duljina ): string {
	$tekst = trim( preg_replace( '/\s+/', ' ', $tekst ) ?? '' );
	if ( function_exists( 'mb_substr' ) ) {
		return mb_substr( $tekst, 0, $duljina );
	}
	return substr( $tekst, 0, $duljina );
}

/**
 * HUB-3 zapis za PDF417 barkod.
 *
 * @param array<string,mixed> $podaci Payment fields.
 * @return string
 */
function farmaceut_potvrda_hub3( array $podaci ): string {
	$centi = (int) round( ( (float) ( $podaci['iznos'] ?? 0 ) ) * 100 );
	$iban  = strtoupper( preg_replace( '/\s+/', '', (string) ( $podaci['iban'] ?? '' ) ) ?? '' );
	$polja = array(
		'HRVHUB30',
		'EUR',
		str_pad( (string) max( 0, $centi ), 15, '0', STR_PAD_LEFT ),
		farmaceut_potvrda_hub_polje( (string) ( $podaci['platitelj'] ?? '' ), 30 ),
		farmaceut_potvrda_hub_polje( (string) ( $podaci['adresa'] ?? '' ), 27 ),
		farmaceut_potvrda_hub_polje( (string) ( $podaci['mjesto'] ?? '' ), 27 ),
		farmaceut_potvrda_hub_polje( (string) ( $podaci['primatelj'] ?? '' ), 25 ),
		farmaceut_potvrda_hub_polje( (string) ( $podaci['primatelj_adresa'] ?? '' ), 25 ),
		farmaceut_potvrda_hub_polje( (string) ( $podaci['primatelj_mjesto'] ?? '' ), 27 ),
		farmaceut_potvrda_hub_polje( $iban, 21 ),
		farmaceut_potvrda_hub_polje( (string) ( $podaci['model'] ?? 'HR00' ), 4 ),
		farmaceut_potvrda_hub_polje( (string) ( $podaci['poziv'] ?? '' ), 22 ),
		farmaceut_potvrda_hub_polje( (string) ( $podaci['namjena'] ?? '' ), 4 ),
		farmaceut_potvrda_hub_polje( (string) ( $podaci['opis'] ?? '' ), 35 ),
	);

	return implode( "\n", $polja );
}

/**
 * Prvi BACS račun iz WooCommerce postavki.
 *
 * @return array<string,string>
 */
function farmaceut_potvrda_bacs_racun(): array {
	$racuni = get_option( 'woocommerce_bacs_accounts', array() );
	if ( ! is_array( $racuni ) || ! isset( $racuni[0] ) || ! is_array( $racuni[0] ) ) {
		return array(
			'primatelj' => (string) get_bloginfo( 'name' ),
			'iban'      => '',
		);
	}
	$racun = $racuni[0];
	return array(
		'primatelj' => isset( $racun['account_name'] ) && '' !== $racun['account_name'] ? (string) $racun['account_name'] : (string) get_bloginfo( 'name' ),
		'iban'      => isset( $racun['iban'] ) ? strtoupper( preg_replace( '/\s+/', '', (string) $racun['iban'] ) ?? '' ) : '',
	);
}

/**
 * IBAN u skupinama od četiri znaka.
 *
 * @param string $iban IBAN.
 * @return string
 */
function farmaceut_potvrda_iban_prikaz( string $iban ): string {
	$iban = strtoupper( preg_replace( '/\s+/', '', $iban ) ?? '' );
	return trim( chunk_split( $iban, 4, ' ' ) );
}

/**
 * Natpis načina plaćanja kao na blagajni.
 *
 * @param WC_Order $narudzba Order.
 * @return string
 */
function farmaceut_potvrda_nacin_placanja( WC_Order $narudzba ): string {
	$id = $narudzba->get_payment_method();
	if ( 'bacs' === $id ) {
		return __( 'Općom uplatnicom / internet bankarstvom', 'farmaceut' );
	}
	if ( 'cod' === $id ) {
		return __( 'Pouzećem', 'farmaceut' );
	}
	$naslov = $narudzba->get_payment_method_title();
	if ( function_exists( 'farmaceut_blagajna_je_kartica' ) && farmaceut_blagajna_je_kartica( $id, $naslov ) ) {
		return __( 'Kreditnom karticom', 'farmaceut' );
	}
	return $naslov;
}

/**
 * Podaci za prikaz potvrde.
 *
 * @param WC_Order $narudzba Order.
 * @return array<string,mixed>
 */
function farmaceut_potvrda_podaci( WC_Order $narudzba ): array {
	$racun      = farmaceut_potvrda_bacs_racun();
	$dostava    = $narudzba->get_shipping_method();
	$placanje   = $narudzba->get_payment_method();
	$neuspjeh   = $narudzba->has_status( 'failed' );
	$uplata     = ! $neuspjeh && 'bacs' === $placanje && $narudzba->has_status( array( 'pending', 'on-hold' ) );
	$cekanje    = ! $neuspjeh && ! $uplata && $narudzba->has_status( 'pending' );
	$zatvorena  = $narudzba->has_status( array( 'cancelled', 'refunded' ) );
	$pouzece    = 'cod' === $placanje;
	$newsletter = '1' === (string) $narudzba->get_meta( '_farmaceut_newsletter' );
	$platitelj  = trim( $narudzba->get_billing_first_name() . ' ' . $narudzba->get_billing_last_name() );
	$mjesto     = trim( $narudzba->get_billing_postcode() . ' ' . $narudzba->get_billing_city() );
	$hub        = farmaceut_potvrda_hub3(
		array(
			'iznos'            => (float) $narudzba->get_total(),
			'platitelj'        => $platitelj,
			'adresa'           => $narudzba->get_billing_address_1(),
			'mjesto'           => $mjesto,
			'primatelj'        => $racun['primatelj'],
			'primatelj_adresa' => (string) get_option( 'woocommerce_store_address', '' ),
			'primatelj_mjesto' => trim( (string) get_option( 'woocommerce_store_postcode', '' ) . ' ' . (string) get_option( 'woocommerce_store_city', '' ) ),
			'iban'             => $racun['iban'],
			'model'            => 'HR00',
			'poziv'            => (string) $narudzba->get_order_number(),
			'opis'             => sprintf( 'Narudžba #%s', $narudzba->get_order_number() ),
		)
	);

	return array(
		'narudzba'    => $narudzba,
		'neuspjeh'    => $neuspjeh,
		'uplata'      => $uplata,
		'cekanje'     => $cekanje,
		'zatvorena'   => $zatvorena,
		'pouzece'     => $pouzece,
		'newsletter'  => ! $newsletter,
		'broj'        => $narudzba->get_order_number(),
		'ukupno'      => (float) $narudzba->get_total(),
		'placanje'    => farmaceut_potvrda_nacin_placanja( $narudzba ),
		'dostava'     => $dostava,
		'paketomat'   => function_exists( 'farmaceut_dostava_paketomat_narudzbe' ) ? farmaceut_dostava_paketomat_narudzbe( $narudzba ) : (string) $narudzba->get_meta( '_farmaceut_paketomat' ),
		'primatelj'   => $racun['primatelj'],
		'iban'        => $racun['iban'],
		'iban_prikaz' => farmaceut_potvrda_iban_prikaz( $racun['iban'] ),
		'hub'         => $hub,
		'email'       => $narudzba->get_billing_email(),
	);
}

/**
 * HTML potvrde narudžbe.
 *
 * @param WC_Order $narudzba Order.
 * @return string
 */
function farmaceut_html_potvrde( WC_Order $narudzba ): string {
	$farmaceut_potvrda = farmaceut_potvrda_podaci( $narudzba );
	ob_start();
	include get_template_directory() . '/template-parts/potvrda-narudzbe.php';
	return (string) ob_get_clean();
}

/**
 * Vrati stavke i podatke neuspjele narudžbe na blagajnu.
 */
function farmaceut_potvrda_ponovi(): void {
	if ( ! isset( $_GET['farmaceut_ponovi'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return;
	}
	$narudzba_id = isset( $_GET['narudzba'] ) ? absint( $_GET['narudzba'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$kljuc       = isset( $_GET['kljuc'] ) ? sanitize_text_field( wp_unslash( $_GET['kljuc'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$nonce       = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	if ( ! wp_verify_nonce( $nonce, 'farmaceut-ponovi-' . $narudzba_id ) ) {
		return;
	}
	$narudzba = wc_get_order( $narudzba_id );
	if ( ! $narudzba || ! $narudzba->has_status( 'failed' ) || ! hash_equals( $narudzba->get_order_key(), $kljuc ) || ! function_exists( 'WC' ) || ! WC()->cart ) {
		return;
	}

	$vraceno = farmaceut_potvrda_vrati_kosaricu( $narudzba );
	if ( ! $vraceno ) {
		wc_add_notice( __( 'Neke stavke ili kupon iz narudžbe više nisu dostupni. Provjeri košaricu prije ponovne narudžbe.', 'farmaceut' ), 'error' );
		wp_safe_redirect( wc_get_cart_url() );
		exit;
	}

	wp_safe_redirect( wc_get_checkout_url() );
	exit;
}

/**
 * Vrati košaricu, kupon i podatke iz narudžbe.
 *
 * @param WC_Order $narudzba Order.
 * @return bool
 */
function farmaceut_potvrda_vrati_kosaricu( WC_Order $narudzba ): bool {
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return false;
	}

	WC()->cart->empty_cart();
	$potpuno = true;
	foreach ( $narudzba->get_items() as $stavka ) {
		if ( ! $stavka instanceof WC_Order_Item_Product ) {
			continue;
		}
		$proizvod = $stavka->get_product();
		$atributi = $proizvod instanceof WC_Product_Variation ? $proizvod->get_variation_attributes() : array();
		$dodano   = WC()->cart->add_to_cart( $stavka->get_product_id(), $stavka->get_quantity(), $stavka->get_variation_id(), $atributi );
		if ( ! $dodano ) {
			$potpuno = false;
		}
	}

	foreach ( $narudzba->get_coupon_codes() as $kupon ) {
		if ( ! WC()->cart->apply_coupon( $kupon ) ) {
			$potpuno = false;
		}
	}

	if ( WC()->customer ) {
		WC()->customer->set_billing_first_name( $narudzba->get_billing_first_name() );
		WC()->customer->set_billing_last_name( $narudzba->get_billing_last_name() );
		WC()->customer->set_billing_company( $narudzba->get_billing_company() );
		WC()->customer->set_billing_email( $narudzba->get_billing_email() );
		WC()->customer->set_billing_phone( $narudzba->get_billing_phone() );
		WC()->customer->set_billing_address_1( $narudzba->get_billing_address_1() );
		WC()->customer->set_billing_address_2( $narudzba->get_billing_address_2() );
		WC()->customer->set_billing_city( $narudzba->get_billing_city() );
		WC()->customer->set_billing_postcode( $narudzba->get_billing_postcode() );
		WC()->customer->set_billing_state( $narudzba->get_billing_state() );
		WC()->customer->set_billing_country( $narudzba->get_billing_country() ? $narudzba->get_billing_country() : 'HR' );
		WC()->customer->set_shipping_first_name( $narudzba->get_shipping_first_name() );
		WC()->customer->set_shipping_last_name( $narudzba->get_shipping_last_name() );
		WC()->customer->set_shipping_company( $narudzba->get_shipping_company() );
		WC()->customer->set_shipping_address_1( $narudzba->get_shipping_address_1() );
		WC()->customer->set_shipping_address_2( $narudzba->get_shipping_address_2() );
		WC()->customer->set_shipping_city( $narudzba->get_shipping_city() );
		WC()->customer->set_shipping_postcode( $narudzba->get_shipping_postcode() );
		WC()->customer->set_shipping_state( $narudzba->get_shipping_state() );
		WC()->customer->set_shipping_country( $narudzba->get_shipping_country() ? $narudzba->get_shipping_country() : 'HR' );
		WC()->customer->save();
	}

	if ( WC()->session ) {
		$metode = array();
		foreach ( $narudzba->get_shipping_methods() as $dostava ) {
			$metode[] = $dostava->get_method_id() . ':' . $dostava->get_instance_id();
		}
		if ( $metode ) {
			WC()->session->set( 'chosen_shipping_methods', $metode );
		}
		WC()->session->set( 'farmaceut_paketomat', (string) $narudzba->get_meta( '_farmaceut_paketomat' ) );
		WC()->session->set( 'farmaceut_napomena', $narudzba->get_customer_note() );
		WC()->session->set( 'farmaceut_druga_naplata', farmaceut_potvrda_adrese_razlicite( $narudzba ) ? '1' : '' );
		WC()->session->set( 'chosen_payment_method', $narudzba->get_payment_method() );
	}

	return $potpuno && ! WC()->cart->is_empty();
}

/**
 * Vrati napomenu narudžbe na blagajnu.
 *
 * @param mixed  $vrijednost Current value.
 * @param string $kljuc      Field key.
 * @return mixed
 */
function farmaceut_potvrda_napomena( $vrijednost, string $kljuc ) {
	if ( 'order_comments' !== $kljuc || ! function_exists( 'WC' ) || ! WC()->session ) {
		return $vrijednost;
	}
	if ( isset( $_POST['order_comments'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		return $vrijednost;
	}
	$napomena = WC()->session->get( 'farmaceut_napomena' );
	return is_string( $napomena ) && '' !== $napomena ? $napomena : $vrijednost;
}
add_filter( 'woocommerce_checkout_get_value', 'farmaceut_potvrda_napomena', 10, 2 );

/**
 * Jesu li adrese narudžbe različite.
 *
 * @param WC_Order $narudzba Order.
 * @return bool
 */
function farmaceut_potvrda_adrese_razlicite( WC_Order $narudzba ): bool {
	$parovi = array(
		$narudzba->get_billing_first_name() !== $narudzba->get_shipping_first_name(),
		$narudzba->get_billing_last_name() !== $narudzba->get_shipping_last_name(),
		$narudzba->get_billing_address_1() !== $narudzba->get_shipping_address_1(),
		$narudzba->get_billing_address_2() !== $narudzba->get_shipping_address_2(),
		$narudzba->get_billing_city() !== $narudzba->get_shipping_city(),
		$narudzba->get_billing_postcode() !== $narudzba->get_shipping_postcode(),
		$narudzba->get_billing_state() !== $narudzba->get_shipping_state(),
	);
	return in_array( true, $parovi, true ) && '' !== $narudzba->get_billing_address_1();
}

/**
 * Treba li blagajna otvoriti zasebnu adresu naplate nakon ponovnog pokušaja.
 *
 * @return bool
 */
function farmaceut_potvrda_druga_naplata(): bool {
	if ( ! function_exists( 'WC' ) || ! WC()->session ) {
		return false;
	}
	return '1' === (string) WC()->session->get( 'farmaceut_druga_naplata' );
}

/**
 * Obriši podatke ponovnog pokušaja nakon završene blagajne ili prikaza potvrde.
 *
 * @param int $narudzba_id Order id from WooCommerce hooks.
 */
function farmaceut_potvrda_ocisti_sesiju( int $narudzba_id = 0 ): void {
	unset( $narudzba_id );
	if ( ! function_exists( 'WC' ) || ! WC()->session ) {
		return;
	}
	WC()->session->set( 'farmaceut_napomena', '' );
	WC()->session->set( 'farmaceut_druga_naplata', '' );
}
add_action( 'woocommerce_order_status_processing', 'farmaceut_potvrda_ocisti_sesiju' );
add_action( 'woocommerce_order_status_completed', 'farmaceut_potvrda_ocisti_sesiju' );
add_action( 'woocommerce_order_status_on-hold', 'farmaceut_potvrda_ocisti_sesiju' );
add_action( 'template_redirect', 'farmaceut_potvrda_ponovi' );

/**
 * Učitava stil i skriptu potvrde.
 */
function farmaceut_ucitaj_potvrdu(): void {
	if ( ! function_exists( 'is_order_received_page' ) || ! is_order_received_page() ) {
		return;
	}
	$uri = get_template_directory_uri();
	wp_enqueue_style(
		'farmaceut-potvrda',
		$uri . '/assets/css/potvrda.css',
		array( 'farmaceut-komponente' ),
		farmaceut_verzija_datoteke( '/assets/css/potvrda.css' )
	);
	wp_enqueue_script(
		'farmaceut-pdf417',
		$uri . '/assets/js/pdf417barcode.js',
		array(),
		farmaceut_verzija_datoteke( '/assets/js/pdf417barcode.js' ),
		true
	);
	wp_enqueue_script(
		'farmaceut-potvrda',
		$uri . '/assets/js/potvrda.js',
		array( 'farmaceut-preklop', 'farmaceut-pdf417' ),
		farmaceut_verzija_datoteke( '/assets/js/potvrda.js' ),
		true
	);
	wp_localize_script(
		'farmaceut-potvrda',
		'farmaceutPotvrda',
		array(
			'kopirano'   => __( 'Kopirano.', 'farmaceut' ),
			'greskaMail' => __( 'Upiši ispravnu e-mail adresu.', 'farmaceut' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'farmaceut_ucitaj_potvrdu', 30 );
