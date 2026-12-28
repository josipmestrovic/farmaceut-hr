<?php
/**
 * Plugin Name: Farmaceut Shop
 * Description: MVP filteri popisa proizvoda i pretraga kataloga.
 * Version: 1.0.0
 * Author: Farmaceut.hr
 * Text Domain: farmaceut-shop
 * Requires at least: 6.0
 * Requires PHP: 8.2
 * WC requires at least: 8.0
 *
 * @package Farmaceut_Shop
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'FARMACEUT_SHOP_VERZIJA', '1.0.0' );
define( 'FARMACEUT_SHOP_DATOTEKA', __FILE__ );
define( 'FARMACEUT_SHOP_PUTANJA', plugin_dir_path( __FILE__ ) );

require_once FARMACEUT_SHOP_PUTANJA . 'includes/klasa-filter-upit.php';
require_once FARMACEUT_SHOP_PUTANJA . 'includes/klasa-pretraga.php';

/**
 * Pokreće filtere kad je WooCommerce dostupan.
 */
function farmaceut_shop_pokreni(): void {
	if ( ! class_exists( 'WooCommerce' ) ) {
		return;
	}

	Farmaceut_Shop_Filter_Upit::pokreni();
	Farmaceut_Shop_Pretraga::pokreni();
}
add_action( 'plugins_loaded', 'farmaceut_shop_pokreni' );
