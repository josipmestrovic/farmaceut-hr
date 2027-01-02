<?php
/**
 * Plugin Name: Farmaceut Wishlist
 * Description: Lista želja za goste i prijavljene kupce.
 * Version: 1.0.0
 * Author: Farmaceut.hr
 * Text Domain: farmaceut-wishlist
 * Requires at least: 6.0
 * Requires PHP: 8.2
 * WC requires at least: 8.0
 *
 * @package Farmaceut_Wishlist
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'FARMACEUT_WISHLIST_VERZIJA', '1.0.0' );
define( 'FARMACEUT_WISHLIST_DATOTEKA', __FILE__ );
define( 'FARMACEUT_WISHLIST_PUTANJA', plugin_dir_path( __FILE__ ) );
define( 'FARMACEUT_WISHLIST_URL', plugin_dir_url( __FILE__ ) );

require_once FARMACEUT_WISHLIST_PUTANJA . 'includes/klasa-spremiste.php';
require_once FARMACEUT_WISHLIST_PUTANJA . 'includes/pomocne.php';
require_once FARMACEUT_WISHLIST_PUTANJA . 'includes/klasa-kosarica.php';
require_once FARMACEUT_WISHLIST_PUTANJA . 'includes/klasa-prikaz.php';
require_once FARMACEUT_WISHLIST_PUTANJA . 'includes/klasa-zaliha-spremiste.php';
require_once FARMACEUT_WISHLIST_PUTANJA . 'includes/klasa-zaliha-mail.php';
require_once FARMACEUT_WISHLIST_PUTANJA . 'includes/klasa-zaliha.php';

/**
 * Pokreće listu želja kad je WooCommerce dostupan.
 */
function farmaceut_wishlist_pokreni(): void {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	Farmaceut_Wishlist_Spremiste::pokreni();
	Farmaceut_Wishlist_Kosarica::pokreni();
	Farmaceut_Wishlist_Prikaz::pokreni();
	Farmaceut_Zaliha::pokreni();
}
add_action( 'plugins_loaded', 'farmaceut_wishlist_pokreni' );

/**
 * Stvara stranicu liste želja pri aktivaciji.
 */
function farmaceut_wishlist_aktivacija(): void {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	Farmaceut_Wishlist_Prikaz::osiguraj_stranicu();
	Farmaceut_Zaliha_Spremiste::instaliraj();
}
register_activation_hook( __FILE__, 'farmaceut_wishlist_aktivacija' );
