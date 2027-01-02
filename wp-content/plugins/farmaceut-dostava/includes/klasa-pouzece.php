<?php
/**
 * Naknada i ograničenja plaćanja pouzećem.
 *
 * @package Farmaceut_Dostava
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pravila pouzeća čitaju se iz postavki, ne iz koda teme.
 */
class Farmaceut_Dostava_Pouzece {

	/**
	 * Spaja naknadu, porez i nedostupnost.
	 */
	public static function pokreni(): void {
		add_action( 'woocommerce_cart_calculate_fees', array( self::class, 'dodaj_naknadu' ) );
		add_filter( 'woocommerce_available_payment_gateways', array( self::class, 'filtriraj_placanja' ) );
		add_action( 'woocommerce_checkout_process', array( self::class, 'provjeri_narudzbu' ) );
		add_action( 'woocommerce_checkout_update_order_review', array( self::class, 'zapamti_placanje' ) );
	}

	/**
	 * Iznos naknade iz postavki, zaokružen na decimale trgovine.
	 *
	 * @return string
	 */
	public static function iznos(): string {
		$sirovo = (string) get_option( 'farmaceut_pouzece_naknada', '1.50' );
		if ( ! is_numeric( $sirovo ) ) {
			$sirovo = '0';
		}
		return wc_format_decimal( $sirovo, wc_get_price_decimals() );
	}

	/**
	 * Najviši iznos košarice za pouzeće. Prazno ili 0 znači bez ograničenja.
	 *
	 * @return float
	 */
	public static function najvise(): float {
		$sirovo = (string) get_option( 'farmaceut_pouzece_najvise', '' );
		if ( '' === $sirovo || ! is_numeric( $sirovo ) ) {
			return 0.0;
		}
		return (float) wc_format_decimal( $sirovo, wc_get_price_decimals() );
	}

	/**
	 * Iznos koji kupac vidi uz opciju pouzeća.
	 *
	 * @return float
	 */
	public static function iznos_za_prikaz(): float {
		$neto = (float) self::iznos();
		if ( $neto <= 0 || ! wc_tax_enabled() || 'yes' !== get_option( 'farmaceut_pouzece_porez', 'yes' ) ) {
			return $neto;
		}
		if ( wc_prices_include_tax() ) {
			return $neto;
		}
		$porezi = WC_Tax::calc_tax( $neto, WC_Tax::get_rates( '' ), false );
		return (float) wc_format_decimal( $neto + array_sum( $porezi ), wc_get_price_decimals() );
	}

	/**
	 * Je li pouzeće dopušteno za trenutnu košaricu i dostavu.
	 *
	 * @return bool
	 */
	public static function dostupno(): bool {
		if ( self::paketomat_odabran() ) {
			return false;
		}
		$najvise = self::najvise();
		if ( $najvise <= 0 || ! function_exists( 'WC' ) || ! WC()->cart ) {
			return true;
		}
		$ukupno  = (float) WC()->cart->get_total( 'edit' );
		$naknada = self::naknada_u_kosarici();
		return ( $ukupno - $naknada ) <= $najvise;
	}

	/**
	 * Dodaje naknadu kad je pouzeće odabrano i dopušteno.
	 *
	 * @param WC_Cart $kosarica Cart.
	 */
	public static function dodaj_naknadu( $kosarica ): void {
		if ( ! $kosarica instanceof WC_Cart || ( is_admin() && ! wp_doing_ajax() ) ) {
			return;
		}
		if ( 'cod' !== self::odabrano_placanje() || ! self::dostupno() ) {
			return;
		}
		$iznos = (float) self::iznos();
		if ( $iznos <= 0 ) {
			return;
		}

		$oporezivo = wc_tax_enabled() && 'yes' === get_option( 'farmaceut_pouzece_porez', 'yes' );
		$neto      = $iznos;
		if ( $oporezivo && wc_prices_include_tax() ) {
			$porezi = WC_Tax::calc_tax( $iznos, WC_Tax::get_rates( '' ), true );
			$neto   = (float) wc_format_decimal( $iznos - array_sum( $porezi ), wc_get_price_decimals() );
		}

		$kosarica->add_fee( __( 'Naknada za pouzeće', 'farmaceut-dostava' ), $neto, $oporezivo, '' );
	}

	/**
	 * Skriva pouzeće samo kad prelazi ograničenje iznosa. Uz paketomat ostaje vidljivo i onemogućeno.
	 *
	 * @param array<string,WC_Payment_Gateway> $nacini Gateways.
	 * @return array<string,WC_Payment_Gateway>
	 */
	public static function filtriraj_placanja( array $nacini ): array {
		if ( ! isset( $nacini['cod'] ) ) {
			return $nacini;
		}
		if ( self::paketomat_odabran() ) {
			return $nacini;
		}
		if ( ! self::dostupno() ) {
			unset( $nacini['cod'] );
		}
		return $nacini;
	}

	/**
	 * Odbija narudžbu pouzećem kad pravila to ne dopuštaju.
	 */
	public static function provjeri_narudzbu(): void {
		$placanje = isset( $_POST['payment_method'] ) ? sanitize_text_field( wp_unslash( $_POST['payment_method'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( 'cod' !== $placanje ) {
			return;
		}
		if ( self::paketomat_odabran() ) {
			wc_add_notice( __( 'Plaćanje pouzećem nije moguće za dostavu na GLS paketomat.', 'farmaceut-dostava' ), 'error' );
			return;
		}
		if ( ! self::dostupno() ) {
			wc_add_notice( __( 'Plaćanje pouzećem nije dostupno za ovaj iznos narudžbe.', 'farmaceut-dostava' ), 'error' );
		}
	}

	/**
	 * Pamti način plaćanja prije ponovnog izračuna naknade.
	 *
	 * @param string $podaci Posted checkout fields.
	 */
	public static function zapamti_placanje( $podaci ): void {
		if ( ! WC()->session ) {
			return;
		}
		parse_str( (string) $podaci, $polja );
		if ( isset( $polja['payment_method'] ) ) {
			WC()->session->set( 'chosen_payment_method', sanitize_text_field( (string) $polja['payment_method'] ) );
		}
	}

	/**
	 * Odabrani način plaćanja.
	 *
	 * @return string
	 */
	private static function odabrano_placanje(): string {
		if ( isset( $_POST['payment_method'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return sanitize_text_field( wp_unslash( $_POST['payment_method'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		}
		if ( isset( $_POST['post_data'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			parse_str( sanitize_text_field( wp_unslash( $_POST['post_data'] ) ), $polja ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
			if ( isset( $polja['payment_method'] ) ) {
				return sanitize_text_field( (string) $polja['payment_method'] );
			}
		}
		if ( function_exists( 'WC' ) && WC()->session ) {
			return (string) WC()->session->get( 'chosen_payment_method' );
		}
		return '';
	}

	/**
	 * Je li odabrana dostava paketomat.
	 *
	 * @return bool
	 */
	private static function paketomat_odabran(): bool {
		if ( function_exists( 'farmaceut_blagajna_odabran_paketomat' ) ) {
			return farmaceut_blagajna_odabran_paketomat();
		}
		if ( ! function_exists( 'WC' ) || ! WC()->session ) {
			return false;
		}
		$odabrano = WC()->session->get( 'chosen_shipping_methods' );
		$id       = is_array( $odabrano ) && isset( $odabrano[0] ) ? (string) $odabrano[0] : '';
		return str_starts_with( $id, 'farmaceut_paketomat' );
	}

	/**
	 * Već dodana naknada, da ograničenje gleda iznos bez nje.
	 *
	 * @return float
	 */
	private static function naknada_u_kosarici(): float {
		if ( ! WC()->cart ) {
			return 0.0;
		}
		$zbroj = 0.0;
		foreach ( WC()->cart->get_fees() as $naknada ) {
			$zbroj += isset( $naknada->total ) ? (float) $naknada->total : 0.0;
			$zbroj += isset( $naknada->tax ) ? (float) $naknada->tax : 0.0;
		}
		return $zbroj;
	}
}
