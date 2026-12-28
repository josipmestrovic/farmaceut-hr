<?php
/**
 * Zaglavlje, badge košarice i poveznice izbornika.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Broj artikala u košarici. Bez WooCommercea vraća 0.
 *
 * @return int
 */
function farmaceut_broj_kosarice() {
	if ( ! function_exists( 'WC' ) || ! WC() || ! WC()->cart ) {
		return 0;
	}

	return (int) WC()->cart->get_cart_contents_count();
}

/**
 * Tekst badgea: prazno za 0, broj do 99, inače 99+.
 *
 * @param int $broj Broj artikala.
 * @return string
 */
function farmaceut_oznaka_broja( $broj ) {
	$broj = (int) $broj;

	if ( $broj < 1 ) {
		return '';
	}

	if ( $broj > 99 ) {
		return '99+';
	}

	return (string) $broj;
}

/**
 * Varijanta zaglavlja prema stranici.
 *
 * @return string zadano|kosarica|naplata|prijava
 */
function farmaceut_varijanta_zaglavlja() {
	if ( function_exists( 'is_checkout' ) && is_checkout() && ! is_order_received_page() ) {
		return 'naplata';
	}

	if ( function_exists( 'is_account_page' ) && is_account_page() && ! is_user_logged_in() ) {
		return 'prijava';
	}

	if ( function_exists( 'is_cart' ) && is_cart() ) {
		return 'kosarica';
	}

	if ( function_exists( 'is_account_page' ) && is_account_page() ) {
		return 'kosarica';
	}

	return 'zadano';
}

/**
 * URL košarice ili početne ako WooCommerce nije aktivan.
 *
 * @return string
 */
function farmaceut_url_kosarice() {
	if ( function_exists( 'wc_get_cart_url' ) ) {
		return wc_get_cart_url();
	}

	return home_url( '/' );
}

/**
 * URL računa.
 *
 * @return string
 */
function farmaceut_url_racuna() {
	if ( function_exists( 'wc_get_page_permalink' ) ) {
		$url = wc_get_page_permalink( 'myaccount' );
		if ( $url ) {
			return $url;
		}
	}

	return home_url( '/' );
}

/**
 * URL registracije. Kad je registracija uključena, vodi na obrazac na stranici računa.
 *
 * @return string
 */
function farmaceut_url_registracije() {
	$url = farmaceut_url_racuna();
	if ( 'yes' === get_option( 'woocommerce_enable_myaccount_registration' ) ) {
		return $url . '#registracija';
	}

	return $url;
}

/**
 * Označava WooCommerce obrazac registracije sidrom iz zaglavlja.
 */
function farmaceut_sidro_registracije() {
	echo '<span id="registracija" class="zaglavlje-sidro"></span>';
}
add_action( 'woocommerce_register_form_start', 'farmaceut_sidro_registracije' );

/**
 * URL trgovine.
 *
 * @return string
 */
function farmaceut_url_trgovine() {
	if ( function_exists( 'wc_get_page_permalink' ) ) {
		$url = wc_get_page_permalink( 'shop' );
		if ( $url ) {
			return $url;
		}
	}

	return home_url( '/' );
}

/**
 * Markup badgea košarice. Prazan badge ostaje u DOM-u radi fragmenta, ali je skriven.
 *
 * @return string
 */
function farmaceut_badge_kosarice() {
	$oznaka  = farmaceut_oznaka_broja( farmaceut_broj_kosarice() );
	$skriven = '' === $oznaka ? ' hidden' : '';

	return sprintf(
		'<span class="zaglavlje-badge" aria-live="polite"%1$s>%2$s</span>',
		$skriven,
		esc_html( $oznaka )
	);
}

/**
 * Osvježava badge nakon AJAX izmjene košarice.
 *
 * @param array $fragmenti Fragmenti.
 * @return array
 */
function farmaceut_fragment_badgea( $fragmenti ) {
	$fragmenti['span.zaglavlje-badge'] = farmaceut_badge_kosarice();
	return $fragmenti;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'farmaceut_fragment_badgea' );
