<?php
/**
 * Količina i gumb košarice za varijaciju.
 *
 * @package Farmaceut
 * @version 10.5.2
 */

defined( 'ABSPATH' ) || exit;

global $product;

$farmaceut_max = farmaceut_pdp_max_kolicina( $product );
$farmaceut_min = farmaceut_pdp_min_kolicina( $product );
?>
<div class="woocommerce-variation-add-to-cart variations_button pdp-kupnja-akcije">
	<?php do_action( 'woocommerce_before_add_to_cart_button' ); ?>
	<?php do_action( 'woocommerce_before_add_to_cart_quantity' ); ?>
	<div class="pdp-kolicina-izvornik">
		<?php
		woocommerce_quantity_input(
			array(
				'min_value'   => $product->get_min_purchase_quantity(),
				'max_value'   => $product->get_max_purchase_quantity(),
				'input_value' => isset( $_POST['quantity'] ) ? wc_stock_amount( wp_unslash( $_POST['quantity'] ) ) : $product->get_min_purchase_quantity(), // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			)
		);
		?>
	</div>
	<?php
	get_template_part(
		'template-parts/pdp-kolicina',
		null,
		array(
			'min' => $farmaceut_min,
			'max' => $farmaceut_max,
			'id'  => 'pdp-glavna',
		)
	);
	?>
	<?php do_action( 'woocommerce_after_add_to_cart_quantity' ); ?>

	<button type="submit" class="single_add_to_cart_button button alt pdp-dodaj<?php echo esc_attr( wc_wp_theme_get_element_class_name( 'button' ) ? ' ' . wc_wp_theme_get_element_class_name( 'button' ) : '' ); ?>">
		<span class="pdp-dodaj__tekst"><?php esc_html_e( 'Dodaj u košaricu', 'farmaceut' ); ?></span>
		<?php farmaceut_ikona( 'shopping-cart-01.svg', 18, 18 ); ?>
	</button>

	<?php do_action( 'woocommerce_after_add_to_cart_button' ); ?>

	<input type="hidden" name="add-to-cart" value="<?php echo absint( $product->get_id() ); ?>" />
	<input type="hidden" name="product_id" value="<?php echo absint( $product->get_id() ); ?>" />
	<input type="hidden" name="variation_id" class="variation_id" value="0" />
</div>
