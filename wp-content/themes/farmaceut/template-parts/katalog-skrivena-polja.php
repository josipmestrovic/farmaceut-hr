<?php
/**
 * Skrivena polja koja čuvaju pojam pretrage pri filteru i sortiranju.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'is_search' ) || ! is_search() ) {
	return;
}

$farmaceut_pojam = class_exists( 'Farmaceut_Shop_Pretraga' ) ? Farmaceut_Shop_Pretraga::trenutni_pojam() : get_search_query();
?>
<input type="hidden" name="s" value="<?php echo esc_attr( $farmaceut_pojam ); ?>">
<input type="hidden" name="post_type" value="product">
