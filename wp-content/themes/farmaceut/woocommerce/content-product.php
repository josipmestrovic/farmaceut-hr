<?php
/**
 * Stavka petlje proizvoda: kartica iz Figme.
 *
 * @package Farmaceut
 * @version 9.4.0
 */

defined( 'ABSPATH' ) || exit;

global $product;

if ( ! is_a( $product, WC_Product::class ) || ! $product->is_visible() ) {
	return;
}
?>
<li <?php wc_product_class( 'kartica-stavka', $product ); ?>>
	<?php get_template_part( 'template-parts/kartica-proizvoda', null, array( 'proizvod' => $product ) ); ?>
</li>
