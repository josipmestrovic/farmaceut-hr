<?php
/**
 * PHPStan bootstrap: konstante plugina i Action Scheduler stubovi.
 * Ne učitava glavnu datoteku plugina, jer ona odmah zove WordPress funkcije.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

$farmaceut_cjenik_korijen = dirname( __DIR__ ) . '/wp-content/plugins/farmaceut-cjenik/';

if ( ! defined( 'FARMACEUT_CJENIK_VERZIJA' ) ) {
	define( 'FARMACEUT_CJENIK_VERZIJA', '1.0.0' );
}
if ( ! defined( 'FARMACEUT_CJENIK_DATOTEKA' ) ) {
	define( 'FARMACEUT_CJENIK_DATOTEKA', $farmaceut_cjenik_korijen . 'farmaceut-cjenik.php' );
}
if ( ! defined( 'FARMACEUT_CJENIK_PUTANJA' ) ) {
	define( 'FARMACEUT_CJENIK_PUTANJA', $farmaceut_cjenik_korijen );
}
if ( ! defined( 'FARMACEUT_CJENIK_URL' ) ) {
	define( 'FARMACEUT_CJENIK_URL', '' );
}

$farmaceut_shop_korijen = dirname( __DIR__ ) . '/wp-content/plugins/farmaceut-shop/';

if ( ! defined( 'FARMACEUT_SHOP_VERZIJA' ) ) {
	define( 'FARMACEUT_SHOP_VERZIJA', '1.0.0' );
}
if ( ! defined( 'FARMACEUT_SHOP_DATOTEKA' ) ) {
	define( 'FARMACEUT_SHOP_DATOTEKA', $farmaceut_shop_korijen . 'farmaceut-shop.php' );
}
if ( ! defined( 'FARMACEUT_SHOP_PUTANJA' ) ) {
	define( 'FARMACEUT_SHOP_PUTANJA', $farmaceut_shop_korijen );
}

$farmaceut_wishlist_korijen = dirname( __DIR__ ) . '/wp-content/plugins/farmaceut-wishlist/';

if ( ! defined( 'FARMACEUT_WISHLIST_VERZIJA' ) ) {
	define( 'FARMACEUT_WISHLIST_VERZIJA', '1.0.0' );
}
if ( ! defined( 'FARMACEUT_WISHLIST_DATOTEKA' ) ) {
	define( 'FARMACEUT_WISHLIST_DATOTEKA', $farmaceut_wishlist_korijen . 'farmaceut-wishlist.php' );
}
if ( ! defined( 'FARMACEUT_WISHLIST_PUTANJA' ) ) {
	define( 'FARMACEUT_WISHLIST_PUTANJA', $farmaceut_wishlist_korijen );
}
if ( ! defined( 'FARMACEUT_WISHLIST_URL' ) ) {
	define( 'FARMACEUT_WISHLIST_URL', '' );
}

$farmaceut_dostava_korijen = dirname( __DIR__ ) . '/wp-content/plugins/farmaceut-dostava/';

if ( ! defined( 'FARMACEUT_DOSTAVA_VERZIJA' ) ) {
	define( 'FARMACEUT_DOSTAVA_VERZIJA', '1.0.0' );
}
if ( ! defined( 'FARMACEUT_DOSTAVA_DATOTEKA' ) ) {
	define( 'FARMACEUT_DOSTAVA_DATOTEKA', $farmaceut_dostava_korijen . 'farmaceut-dostava.php' );
}
if ( ! defined( 'FARMACEUT_DOSTAVA_PUTANJA' ) ) {
	define( 'FARMACEUT_DOSTAVA_PUTANJA', $farmaceut_dostava_korijen );
}

require_once __DIR__ . '/phpstan-action-scheduler-stubs.php';
