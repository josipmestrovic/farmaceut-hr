<?php
/**
 * Spremanje i prikaz paketomata na narudžbi.
 *
 * @package Farmaceut_Dostava
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Meta podaci paketomata na narudžbi, e-mailu i adminu.
 */
class Farmaceut_Dostava_Narudzba {

	/**
	 * Kuke prikaza.
	 */
	public static function pokreni(): void {
		add_action( 'woocommerce_checkout_update_order_review', array( self::class, 'ocisti_ako_nije_paketomat' ) );
		add_action( 'woocommerce_admin_order_data_after_shipping_address', array( self::class, 'admin' ) );
		add_action( 'woocommerce_email_after_order_table', array( self::class, 'email' ), 15, 1 );
		add_action( 'woocommerce_order_details_after_order_table', array( self::class, 'racun' ) );
	}

	/**
	 * Briše odabir kad kupac promijeni način dostave.
	 *
	 * @param string $podaci Posted checkout fields.
	 */
	public static function ocisti_ako_nije_paketomat( $podaci ): void {
		if ( ! function_exists( 'WC' ) || ! WC()->session ) {
			return;
		}
		parse_str( (string) $podaci, $polja );
		$id = '';
		if ( isset( $polja['shipping_method'][0] ) ) {
			$id = sanitize_text_field( (string) $polja['shipping_method'][0] );
		}
		if ( '' !== $id && ! farmaceut_dostava_je_paketomat( $id ) ) {
			WC()->session->set( 'farmaceut_paketomat', '' );
			WC()->session->set( 'farmaceut_paketomat_id', '' );
		}
	}

	/**
	 * Sprema odabrano mjesto na narudžbu.
	 *
	 * @param WC_Order             $narudzba Order.
	 * @param array<string,mixed>  $mjesto Place.
	 */
	public static function spremi( WC_Order $narudzba, array $mjesto ): void {
		$narudzba->update_meta_data( '_farmaceut_paketomat_id', (string) $mjesto['id'] );
		$narudzba->update_meta_data( '_farmaceut_paketomat', Farmaceut_Dostava_Paketomati::prikaz( $mjesto ) );
		$narudzba->update_meta_data( '_farmaceut_paketomat_naziv', (string) $mjesto['naziv'] );
		$narudzba->update_meta_data( '_farmaceut_paketomat_adresa', (string) $mjesto['adresa'] );
		$narudzba->update_meta_data( '_farmaceut_paketomat_grad', (string) $mjesto['grad'] );
		$narudzba->update_meta_data( '_farmaceut_paketomat_posta', (string) $mjesto['posta'] );
		$narudzba->update_meta_data( '_farmaceut_paketomat_lat', (string) $mjesto['lat'] );
		$narudzba->update_meta_data( '_farmaceut_paketomat_lng', (string) $mjesto['lng'] );
	}

	/**
	 * Briše meta podatke kad narudžba nije na paketomat.
	 *
	 * @param WC_Order $narudzba Order.
	 */
	public static function obrisi( WC_Order $narudzba ): void {
		foreach ( array( '_farmaceut_paketomat', '_farmaceut_paketomat_id', '_farmaceut_paketomat_naziv', '_farmaceut_paketomat_adresa', '_farmaceut_paketomat_grad', '_farmaceut_paketomat_posta', '_farmaceut_paketomat_lat', '_farmaceut_paketomat_lng' ) as $kljuc ) {
			$narudzba->delete_meta_data( $kljuc );
		}
	}

	/**
	 * Tekst paketomata s narudžbe.
	 *
	 * @param WC_Order $narudzba Order.
	 * @return string
	 */
	public static function tekst( WC_Order $narudzba ): string {
		return (string) $narudzba->get_meta( '_farmaceut_paketomat' );
	}

	/**
	 * Admin detalj narudžbe.
	 *
	 * @param WC_Order $narudzba Order.
	 */
	public static function admin( $narudzba ): void {
		if ( ! $narudzba instanceof WC_Order ) {
			return;
		}
		$tekst = self::tekst( $narudzba );
		if ( '' === $tekst ) {
			return;
		}
		echo '<p><strong>' . esc_html__( 'Paketomat', 'farmaceut-dostava' ) . ':</strong><br>' . esc_html( $tekst ) . '</p>';
	}

	/**
	 * E-mail narudžbe.
	 *
	 * @param WC_Order $narudzba Order.
	 */
	public static function email( $narudzba ): void {
		if ( ! $narudzba instanceof WC_Order ) {
			return;
		}
		$tekst = self::tekst( $narudzba );
		if ( '' === $tekst ) {
			return;
		}
		echo '<p><strong>' . esc_html__( 'Paketomat', 'farmaceut-dostava' ) . ':</strong> ' . esc_html( $tekst ) . '</p>';
	}

	/**
	 * Detalj narudžbe na računu, ako tema ne ispisuje vlastiti predložak.
	 *
	 * @param WC_Order $narudzba Order.
	 */
	public static function racun( $narudzba ): void {
		if ( ! $narudzba instanceof WC_Order || ! is_account_page() ) {
			return;
		}
		if ( locate_template( 'woocommerce/myaccount/view-order.php' ) ) {
			return;
		}
		self::email( $narudzba );
	}
}
