<?php
/**
 * Plugin Name: Farmaceut Dostava
 * Description: GLS paketomat, birač mjesta preuzimanja i pravila pouzeća.
 * Version: 1.0.0
 * Author: Farmaceut.hr
 * Text Domain: farmaceut-dostava
 * Requires at least: 6.0
 * Requires PHP: 8.2
 * WC requires at least: 8.0
 *
 * @package Farmaceut_Dostava
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'FARMACEUT_DOSTAVA_VERZIJA', '1.0.0' );
define( 'FARMACEUT_DOSTAVA_DATOTEKA', __FILE__ );
define( 'FARMACEUT_DOSTAVA_PUTANJA', plugin_dir_path( __FILE__ ) );

require_once FARMACEUT_DOSTAVA_PUTANJA . 'includes/klasa-paketomati.php';
require_once FARMACEUT_DOSTAVA_PUTANJA . 'includes/klasa-pouzece.php';
require_once FARMACEUT_DOSTAVA_PUTANJA . 'includes/klasa-narudzba.php';
require_once FARMACEUT_DOSTAVA_PUTANJA . 'includes/klasa-postavke.php';
require_once FARMACEUT_DOSTAVA_PUTANJA . 'includes/pomocne.php';

/**
 * Registrira metodu dostave.
 *
 * @param array<string,string> $metode Shipping methods.
 * @return array<string,string>
 */
function farmaceut_dostava_metode( array $metode ): array {
	$metode['farmaceut_paketomat'] = 'Farmaceut_Dostava_Metoda_Paketomat';
	return $metode;
}

/**
 * Učitava klasu metode kad WooCommerce učita dostavu.
 */
function farmaceut_dostava_ucitaj_metodu(): void {
	require_once FARMACEUT_DOSTAVA_PUTANJA . 'includes/klasa-metoda-paketomat.php';
}

/**
 * Dodaje metodu u zonu 0 ako je još nema.
 */
function farmaceut_dostava_dodaj_u_zonu(): void {
	if ( ! class_exists( 'WC_Shipping_Zones' ) ) {
		return;
	}
	$zona = WC_Shipping_Zones::get_zone( 0 );
	if ( ! $zona ) {
		return;
	}
	foreach ( $zona->get_shipping_methods( true ) as $metoda ) {
		if ( 'farmaceut_paketomat' === $metoda->id ) {
			return;
		}
	}
	$instanca = $zona->add_shipping_method( 'farmaceut_paketomat' );
	update_option(
		'woocommerce_farmaceut_paketomat_' . $instanca . '_settings',
		array(
			'title'      => 'GLS paketomat',
			'tax_status' => 'taxable',
			'cost'       => '2.50',
		)
	);
}

/**
 * AJAX pretraga paketomata.
 */
function farmaceut_dostava_ajax_trazi(): void {
	check_ajax_referer( 'farmaceut-blagajna', 'nonce' );
	$upit  = isset( $_POST['upit'] ) ? sanitize_text_field( wp_unslash( $_POST['upit'] ) ) : '';
	$popis = array();
	foreach ( Farmaceut_Dostava_Paketomati::trazi( $upit ) as $mjesto ) {
		$popis[] = Farmaceut_Dostava_Paketomati::za_prikaz( $mjesto );
	}
	wp_send_json_success( array( 'mjesta' => $popis ) );
}

/**
 * Pokreće dostavu kad je WooCommerce dostupan.
 */
function farmaceut_dostava_pokreni(): void {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	Farmaceut_Dostava_Postavke::zadano();
	Farmaceut_Dostava_Pouzece::pokreni();
	Farmaceut_Dostava_Narudzba::pokreni();
	Farmaceut_Dostava_Postavke::pokreni();

	add_action( 'woocommerce_shipping_init', 'farmaceut_dostava_ucitaj_metodu' );
	add_filter( 'woocommerce_shipping_methods', 'farmaceut_dostava_metode' );
	add_action( 'wc_ajax_farmaceut_dostava_paketomati', 'farmaceut_dostava_ajax_trazi' );
	add_action( 'wc_ajax_nopriv_farmaceut_dostava_paketomati', 'farmaceut_dostava_ajax_trazi' );
	add_action( 'woocommerce_init', 'farmaceut_dostava_dodaj_u_zonu' );
}
add_action( 'plugins_loaded', 'farmaceut_dostava_pokreni' );

/**
 * Aktivacija dodaje zadane postavke i metodu dostave.
 */
function farmaceut_dostava_aktivacija(): void {
	Farmaceut_Dostava_Postavke::zadano();
	if ( class_exists( 'WooCommerce' ) ) {
		farmaceut_dostava_ucitaj_metodu();
		farmaceut_dostava_dodaj_u_zonu();
	}
}
register_activation_hook( __FILE__, 'farmaceut_dostava_aktivacija' );
