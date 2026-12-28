<?php
/**
 * Mini-košarica, potvrda dodavanja i prag besplatne dostave.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$GLOBALS['farmaceut_zadnja_stavka'] = '';

/**
 * Pamti ključ stavke nakon dodavanja.
 *
 * @param string $kljuc Cart item key.
 */
function farmaceut_zapamti_stavku_kosarice( $kljuc ) {
	$GLOBALS['farmaceut_zadnja_stavka'] = (string) $kljuc;
}
add_action( 'woocommerce_add_to_cart', 'farmaceut_zapamti_stavku_kosarice' );

/**
 * Prag besplatne dostave iz WooCommerce postavki.
 *
 * @return float|null Iznos praga ili null kad prag nije postavljen.
 */
function farmaceut_prag_besplatne_dostave() {
	if ( ! class_exists( 'WC_Shipping_Zones' ) ) {
		return null;
	}

	$zone   = WC_Shipping_Zones::get_zones();
	$zone[] = array(
		'shipping_methods' => WC_Shipping_Zones::get_zone( 0 ) ? WC_Shipping_Zones::get_zone( 0 )->get_shipping_methods( true ) : array(),
	);

	foreach ( $zone as $zona ) {
		$metode = isset( $zona['shipping_methods'] ) ? $zona['shipping_methods'] : array();
		foreach ( $metode as $metoda ) {
			if ( ! $metoda instanceof WC_Shipping_Free_Shipping || 'yes' !== $metoda->enabled ) {
				continue;
			}
			if ( ! in_array( $metoda->requires, array( 'min_amount', 'either', 'both' ), true ) ) {
				continue;
			}
			$prag = (float) $metoda->min_amount;
			if ( $prag > 0 ) {
				return $prag;
			}
		}
	}

	return null;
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
	$zone   = WC_Shipping_Zones::get_zones();
	$zone[] = array(
		'shipping_methods' => WC_Shipping_Zones::get_zone( 0 ) ? WC_Shipping_Zones::get_zone( 0 )->get_shipping_methods( true ) : array(),
	);

	foreach ( $zone as $zona ) {
		$metode = isset( $zona['shipping_methods'] ) ? $zona['shipping_methods'] : array();
		foreach ( $metode as $metoda ) {
			if ( ! $metoda instanceof WC_Shipping_Free_Shipping || 'yes' !== $metoda->enabled ) {
				continue;
			}
			if ( 'no' === $metoda->ignore_discounts ) {
				$ukupno -= (float) WC()->cart->get_discount_total();
				if ( WC()->cart->display_prices_including_tax() ) {
					$ukupno -= (float) WC()->cart->get_discount_tax();
				}
			}
			return (float) wc_format_decimal( $ukupno, wc_get_price_decimals() );
		}
	}

	return (float) wc_format_decimal( $ukupno, wc_get_price_decimals() );
}

/**
 * Stanje trake besplatne dostave.
 *
 * @return array{prag:float,ukupno:float,ostatak:float,besplatno:bool,postotak:int}|null
 */
function farmaceut_stanje_dostave() {
	$prag = farmaceut_prag_besplatne_dostave();
	if ( null === $prag ) {
		return null;
	}

	$ukupno   = farmaceut_iznos_za_prag_dostave();
	$ostatak  = max( 0, $prag - $ukupno );
	$postotak = (int) min( 100, round( ( $ukupno / $prag ) * 100 ) );

	return array(
		'prag'      => $prag,
		'ukupno'    => $ukupno,
		'ostatak'   => $ostatak,
		'besplatno' => $ostatak <= 0,
		'postotak'  => $postotak,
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

	$kolicina = isset( $stavka['quantity'] ) ? (int) $stavka['quantity'] : 1;
	$linija   = isset( $stavka['line_total'] ) ? (float) $stavka['line_total'] : 0.0;
	if ( WC()->cart->display_prices_including_tax() ) {
		$linija += isset( $stavka['line_tax'] ) ? (float) $stavka['line_tax'] : 0.0;
	}
	$jedinicna = $kolicina > 0 ? $linija / $kolicina : $linija;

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
		array( 'farmaceut-kartica' ),
		farmaceut_verzija_datoteke( '/assets/css/kosarica.css' )
	);

	wp_enqueue_script(
		'farmaceut-kosarica',
		$uri . '/assets/js/kosarica.js',
		array( 'jquery' ),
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
