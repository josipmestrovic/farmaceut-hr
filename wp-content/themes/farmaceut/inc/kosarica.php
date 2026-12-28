<?php
/**
 * Mini-košarica, potvrda dodavanja i prag besplatne dostave.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$GLOBALS['farmaceut_zadnja_stavka']   = '';
$GLOBALS['farmaceut_zadnja_kolicina'] = 0;

/**
 * Pamti ključ stavke i količinu upravo dodanu u košaricu.
 *
 * @param string $kljuc    Cart item key.
 * @param int    $proizvod Product ID.
 * @param int    $kolicina Quantity added.
 */
function farmaceut_zapamti_stavku_kosarice( $kljuc, $proizvod = 0, $kolicina = 1 ) {
	unset( $proizvod );
	$GLOBALS['farmaceut_zadnja_stavka']   = (string) $kljuc;
	$GLOBALS['farmaceut_zadnja_kolicina'] = max( 1, (int) $kolicina );
}
add_action( 'woocommerce_add_to_cart', 'farmaceut_zapamti_stavku_kosarice', 10, 3 );

/**
 * Paket za odabir zone dostave kupca.
 *
 * @return array<string, mixed>
 */
function farmaceut_paket_dostave(): array {
	$kupac = function_exists( 'WC' ) && WC()->customer ? WC()->customer : null;

	return array(
		'destination' => array(
			'country'  => $kupac ? $kupac->get_shipping_country() : '',
			'state'    => $kupac ? $kupac->get_shipping_state() : '',
			'postcode' => $kupac ? $kupac->get_shipping_postcode() : '',
			'city'     => $kupac ? $kupac->get_shipping_city() : '',
		),
		'contents'    => function_exists( 'WC' ) && WC()->cart ? WC()->cart->get_cart() : array(),
	);
}

/**
 * Besplatna dostava iz zone koja odgovara kupcu.
 *
 * @return WC_Shipping_Free_Shipping|null
 */
function farmaceut_metoda_besplatne_dostave() {
	if ( ! class_exists( 'WC_Shipping_Zones' ) ) {
		return null;
	}

	$zona = WC_Shipping_Zones::get_zone_matching_package( farmaceut_paket_dostave() );
	foreach ( $zona->get_shipping_methods( true ) as $metoda ) {
		if ( $metoda instanceof WC_Shipping_Free_Shipping && 'yes' === $metoda->enabled ) {
			return $metoda;
		}
	}

	return null;
}

/**
 * Ima li košarica kupon koji daje besplatnu dostavu.
 *
 * @return bool
 */
function farmaceut_kupon_daje_dostavu(): bool {
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return false;
	}

	foreach ( WC()->cart->get_coupons() as $kupon ) {
		if ( $kupon->is_valid() && $kupon->get_free_shipping() ) {
			return true;
		}
	}

	return false;
}

/**
 * Prag besplatne dostave iz WooCommerce postavki.
 *
 * @return float|null Iznos praga ili null kad prag nije postavljen.
 */
function farmaceut_prag_besplatne_dostave() {
	$metoda = farmaceut_metoda_besplatne_dostave();
	if ( ! $metoda || ! in_array( $metoda->requires, array( 'min_amount', 'either', 'both' ), true ) ) {
		return null;
	}

	$prag = (float) $metoda->min_amount;
	return $prag > 0 ? $prag : null;
}

/**
 * Iznos košarice koji WooCommerce uspoređuje s pragom besplatne dostave.
 *
 * @return float
 */
function farmaceut_iznos_za_prag_dostave(): float {
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return 0.0;
	}

	$ukupno = (float) WC()->cart->get_displayed_subtotal();
	$metoda = farmaceut_metoda_besplatne_dostave();
	if ( $metoda && 'no' === $metoda->ignore_discounts ) {
		$ukupno -= (float) WC()->cart->get_discount_total();
		if ( WC()->cart->display_prices_including_tax() ) {
			$ukupno -= (float) WC()->cart->get_discount_tax();
		}
	}

	return (float) wc_format_decimal( $ukupno, wc_get_price_decimals() );
}

/**
 * Stanje trake besplatne dostave.
 *
 * @return array{prag:float,ukupno:float,ostatak:float,besplatno:bool,postotak:int,kupon:bool,treba_kupon:bool}|null
 */
function farmaceut_stanje_dostave() {
	$metoda = farmaceut_metoda_besplatne_dostave();
	$prag   = farmaceut_prag_besplatne_dostave();
	if ( ! $metoda || null === $prag ) {
		return null;
	}

	$ukupno    = farmaceut_iznos_za_prag_dostave();
	$ostatak   = max( 0, $prag - $ukupno );
	$postotak  = (int) min( 100, round( ( $ukupno / $prag ) * 100 ) );
	$kupon     = farmaceut_kupon_daje_dostavu();
	$iznos_ok  = $ostatak <= 0;
	$besplatno = $iznos_ok;

	if ( 'either' === $metoda->requires ) {
		$besplatno = $iznos_ok || $kupon;
	} elseif ( 'both' === $metoda->requires ) {
		$besplatno = $iznos_ok && $kupon;
	}

	return array(
		'prag'        => $prag,
		'ukupno'      => $ukupno,
		'ostatak'     => $ostatak,
		'besplatno'   => $besplatno,
		'postotak'    => $besplatno ? 100 : $postotak,
		'kupon'       => in_array( $metoda->requires, array( 'either', 'both' ), true ) && ! $kupon,
		'treba_kupon' => 'both' === $metoda->requires && ! $kupon,
	);
}

/**
 * Podaci zadnje dodane stavke za popup.
 *
 * @return array<string, string>
 */
function farmaceut_podaci_dodane_stavke(): array {
	$prazno = array(
		'naziv'      => '',
		'varijacija' => '',
		'slika'      => '',
		'kolicina'   => '',
		'ukupno'     => '',
	);

	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return $prazno;
	}

	$kljuc  = isset( $GLOBALS['farmaceut_zadnja_stavka'] ) ? (string) $GLOBALS['farmaceut_zadnja_stavka'] : '';
	$stavke = WC()->cart->get_cart();
	if ( '' === $kljuc || ! isset( $stavke[ $kljuc ] ) ) {
		return $prazno;
	}

	$stavka   = $stavke[ $kljuc ];
	$proizvod = isset( $stavka['data'] ) && $stavka['data'] instanceof WC_Product ? $stavka['data'] : null;
	if ( ! $proizvod ) {
		return $prazno;
	}

	$u_kosarici = isset( $stavka['quantity'] ) ? (int) $stavka['quantity'] : 1;
	$kolicina   = isset( $GLOBALS['farmaceut_zadnja_kolicina'] ) ? (int) $GLOBALS['farmaceut_zadnja_kolicina'] : $u_kosarici;
	$kolicina   = max( 1, $kolicina );
	$linija     = isset( $stavka['line_total'] ) ? (float) $stavka['line_total'] : 0.0;
	if ( WC()->cart->display_prices_including_tax() ) {
		$linija += isset( $stavka['line_tax'] ) ? (float) $stavka['line_tax'] : 0.0;
	}
	$jedinicna = $u_kosarici > 0 ? $linija / $u_kosarici : $linija;
	$linija    = $jedinicna * $kolicina;

	$varijacija = '';
	if ( ! empty( $stavka['variation'] ) && is_array( $stavka['variation'] ) ) {
		$varijacija = wp_strip_all_tags( wc_get_formatted_variation( $stavka['variation'], true, false, true ) );
	}

	$roditelj = $proizvod->get_parent_id() ? wc_get_product( $proizvod->get_parent_id() ) : $proizvod;
	$naziv    = $roditelj instanceof WC_Product ? $roditelj->get_name() : $proizvod->get_name();

	return array(
		'naziv'      => $naziv,
		'varijacija' => $varijacija,
		'slika'      => $proizvod->get_image( 'woocommerce_thumbnail' ),
		'kolicina'   => sprintf(
			/* translators: 1: quantity 2: unit price */
			__( '%1$d x %2$s', 'farmaceut' ),
			$kolicina,
			html_entity_decode( wp_strip_all_tags( wc_price( $jedinicna ) ), ENT_QUOTES, 'UTF-8' )
		),
		'ukupno'     => wc_price( $linija ),
	);
}

/**
 * HTML sadržaja popupa Dodano u košaricu.
 *
 * @return string
 */
function farmaceut_html_dodano(): string {
	ob_start();
	get_template_part(
		'template-parts/popup-dodano-sadrzaj',
		null,
		array(
			'stavka'  => farmaceut_podaci_dodane_stavke(),
			'dostava' => farmaceut_stanje_dostave(),
		)
	);
	return (string) ob_get_clean();
}

/**
 * Fragmenti za osvježavanje popupa.
 *
 * @param array $fragmenti Fragments.
 * @return array
 */
function farmaceut_fragment_dodano( $fragmenti ) {
	$fragmenti['[data-dodano-sadrzaj]'] = '<div class="dodano__sadrzaj" data-dodano-sadrzaj>' . farmaceut_html_dodano() . '</div>';
	return $fragmenti;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'farmaceut_fragment_dodano' );

/**
 * Poruka greške iz WooCommerce obavijesti.
 *
 * @return string
 */
function farmaceut_poruka_greske_kosarice(): string {
	$poruke = wc_get_notices( 'error' );
	wc_clear_notices();
	if ( empty( $poruke ) ) {
		return __( 'Proizvod nije dodan u košaricu.', 'farmaceut' );
	}

	$tekstovi = array();
	foreach ( $poruke as $poruka ) {
		$tekst = '';
		if ( is_array( $poruka ) && isset( $poruka['notice'] ) && is_string( $poruka['notice'] ) ) {
			$tekst = $poruka['notice'];
		} elseif ( is_string( $poruka ) ) {
			$tekst = $poruka;
		}
		$tekst = trim( wp_strip_all_tags( $tekst ) );
		if ( '' !== $tekst ) {
			$tekstovi[] = $tekst;
		}
	}

	return $tekstovi ? implode( ' ', $tekstovi ) : __( 'Proizvod nije dodan u košaricu.', 'farmaceut' );
}

/**
 * AJAX dodavanje u košaricu s podacima za popup.
 */
function farmaceut_ajax_dodaj_u_kosaricu() {
	$proizvod_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$kolicina    = isset( $_POST['quantity'] ) ? wc_stock_amount( wp_unslash( $_POST['quantity'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$proizvod    = $proizvod_id ? wc_get_product( $proizvod_id ) : null;

	if ( ! $proizvod ) {
		wp_send_json(
			array(
				'error'  => true,
				'poruka' => __( 'Proizvod nije dodan u košaricu.', 'farmaceut' ),
			)
		);
	}

	$variation_id = 0;
	$variation    = array();
	if ( $proizvod instanceof WC_Product_Variation ) {
		$variation_id = $proizvod_id;
		$proizvod_id  = $proizvod->get_parent_id();
		$variation    = $proizvod->get_variation_attributes();
		foreach ( $_POST as $kljuc => $vrijednost ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			if ( ! is_string( $kljuc ) || ! str_starts_with( $kljuc, 'attribute_' ) || ! is_string( $vrijednost ) ) {
				continue;
			}
			$variation[ $kljuc ] = wc_clean( wp_unslash( $vrijednost ) );
		}
	}

	$dodano = WC()->cart->add_to_cart( $proizvod_id, $kolicina, $variation_id, $variation );
	if ( ! $dodano ) {
		wp_send_json(
			array(
				'error'  => true,
				'poruka' => farmaceut_poruka_greske_kosarice(),
			)
		);
	}

	WC_AJAX::get_refreshed_fragments();
}
add_action( 'wc_ajax_farmaceut_dodaj', 'farmaceut_ajax_dodaj_u_kosaricu' );
add_action( 'wc_ajax_nopriv_farmaceut_dodaj', 'farmaceut_ajax_dodaj_u_kosaricu' );

/**
 * Podaci popupa za odabir varijante na kartici.
 *
 * @param WC_Product_Variable $proizvod Variable product.
 * @return array{grupe:array<int,array<string,mixed>>,varijacije:array<int,array<string,mixed>>}
 */
function farmaceut_kartica_opcije_podaci( WC_Product_Variable $proizvod ): array {
	$grupe = array();
	foreach ( farmaceut_pdp_opcije_varijacija( $proizvod ) as $grupa ) {
		$opcije = array();
		foreach ( $grupa['opcije'] as $opcija ) {
			$opcije[] = array(
				'vrijednost' => $opcija['vrijednost'],
				'naziv'      => $opcija['naziv'],
				'cijena'     => wp_strip_all_tags( $opcija['cijena'] ),
				'jedinicna'  => $opcija['jedinicna'],
				'slika'      => $opcija['slika'],
			);
		}
		$grupe[] = array(
			'kljuc'  => sanitize_title( $grupa['naziv'] ),
			'oznaka' => $grupa['oznaka'],
			'okus'   => ! empty( $grupa['okus'] ),
			'opcije' => $opcije,
		);
	}

	$varijacije = array();
	foreach ( $proizvod->get_available_variations() as $varijacija ) {
		$objekt = wc_get_product( $varijacija['variation_id'] );
		if ( ! $objekt instanceof WC_Product ) {
			continue;
		}
		$cijene       = farmaceut_kartica_cijene( $objekt );
		$zaliha       = farmaceut_pdp_zaliha( $objekt );
		$varijacije[] = array(
			'id'       => (int) $varijacija['variation_id'],
			'atributi' => isset( $varijacija['attributes'] ) ? $varijacija['attributes'] : array(),
			'cijena'   => (float) $objekt->get_price(),
			'omnibus'  => $cijene['omnibus'] ? wp_strip_all_tags( $cijene['omnibus'] ) : '',
			'bazna'    => $cijene['bazna_iznos'] ? sprintf( 'Cijena %1$s: %2$s', $cijene['bazna_datum'], wp_strip_all_tags( $cijene['bazna_iznos'] ) ) : '',
			'zaliha'   => $zaliha['tekst'],
			'stanje'   => $zaliha['stanje'],
			'min'      => farmaceut_pdp_min_kolicina( $objekt ),
			'max'      => farmaceut_pdp_max_kolicina( $objekt ),
			'dostupna' => ! empty( $varijacija['is_in_stock'] ) && ! empty( $varijacija['is_purchasable'] ),
		);
	}

	return array(
		'grupe'      => $grupe,
		'varijacije' => $varijacije,
	);
}

/**
 * Učitava stil i skriptu mini-košarice.
 */
function farmaceut_ucitaj_kosaricu() {
	if ( ! function_exists( 'WC' ) ) {
		return;
	}

	$uri = get_template_directory_uri();

	wp_enqueue_style(
		'farmaceut-kosarica',
		$uri . '/assets/css/kosarica.css',
		array( 'farmaceut-kartica', 'farmaceut-preklop' ),
		farmaceut_verzija_datoteke( '/assets/css/kosarica.css' )
	);

	wp_enqueue_script(
		'farmaceut-kosarica',
		$uri . '/assets/js/kosarica.js',
		array( 'jquery', 'farmaceut-preklop' ),
		farmaceut_verzija_datoteke( '/assets/js/kosarica.js' ),
		true
	);

	wp_localize_script(
		'farmaceut-kosarica',
		'farmaceutKosarica',
		array(
			'ajax'     => home_url( '/?wc-ajax=farmaceut_dodaj' ),
			'greska'   => __( 'Proizvod nije dodan u košaricu.', 'farmaceut' ),
			'kosarica' => wc_get_cart_url(),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'farmaceut_ucitaj_kosaricu', 20 );
