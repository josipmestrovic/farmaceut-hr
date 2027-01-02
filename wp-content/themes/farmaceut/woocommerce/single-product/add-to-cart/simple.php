<?php
/**
 * Jednostavan proizvod: količina i gumb košarice.
 *
 * @package Farmaceut
 * @version 10.2.0
 */

defined( 'ABSPATH' ) || exit;

global $product;

if ( ! $product->is_purchasable() ) {
	return;
}

echo wc_get_stock_html( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

if ( $product->is_in_stock() ) :
	$farmaceut_max = farmaceut_pdp_max_kolicina( $product );
	$farmaceut_min = farmaceut_pdp_min_kolicina( $product );
	?>
	<?php do_action( 'woocommerce_before_add_to_cart_form' ); ?>

	<form class="cart" action="<?php echo esc_url( apply_filters( 'woocommerce_add_to_cart_form_action', $product->get_permalink() ) ); ?>" method="post" enctype="multipart/form-data" data-pdp-min="<?php echo esc_attr( (string) $farmaceut_min ); ?>" data-pdp-max="<?php echo esc_attr( (string) $farmaceut_max ); ?>">
		<?php do_action( 'woocommerce_before_add_to_cart_button' ); ?>
		<?php do_action( 'woocommerce_before_add_to_cart_quantity' ); ?>
		<div class="pdp-kupnja-akcije">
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

			<button type="submit" name="add-to-cart" value="<?php echo esc_attr( (string) $product->get_id() ); ?>" class="single_add_to_cart_button button alt pdp-dodaj<?php echo esc_attr( wc_wp_theme_get_element_class_name( 'button' ) ? ' ' . wc_wp_theme_get_element_class_name( 'button' ) : '' ); ?>">
				<span class="pdp-dodaj__tekst"><?php esc_html_e( 'Dodaj u košaricu', 'farmaceut' ); ?></span>
				<?php farmaceut_ikona( 'shopping-cart-01.svg', 18, 18 ); ?>
			</button>
		</div>
		<?php do_action( 'woocommerce_after_add_to_cart_button' ); ?>
	</form>

	<?php do_action( 'woocommerce_after_add_to_cart_form' ); ?>
	<?php
else :
	do_action( 'farmaceut_zaliha_obrazac', $product );
endif;
?>
