<?php
/**
 * Varijabilni proizvod: skriveni WooCommerce odabir i gumb košarice.
 *
 * @package Farmaceut
 * @version 11.1.0
 */

defined( 'ABSPATH' ) || exit;

global $product;

/** @var array<string, array<int, string>> $attributes */
/** @var array<int, array<string, mixed>>|false $available_variations */
$attribute_keys  = array_keys( $attributes );
$variations_json = wp_json_encode( $available_variations );
$variations_attr = function_exists( 'wc_esc_json' ) ? wc_esc_json( $variations_json ) : _wp_specialchars( $variations_json, ENT_QUOTES, 'UTF-8', true );

do_action( 'woocommerce_before_add_to_cart_form' );
?>
<form class="variations_form cart" action="<?php echo esc_url( apply_filters( 'woocommerce_add_to_cart_form_action', $product->get_permalink() ) ); ?>" method="post" enctype="multipart/form-data" data-product_id="<?php echo absint( $product->get_id() ); ?>" data-product_variations="<?php echo $variations_attr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>" data-pdp-min="<?php echo esc_attr( (string) farmaceut_pdp_min_kolicina( $product ) ); ?>" data-pdp-max="<?php echo esc_attr( (string) farmaceut_pdp_max_kolicina( $product ) ); ?>">
	<?php do_action( 'woocommerce_before_variations_form' ); ?>

	<?php if ( empty( $available_variations ) && false !== $available_variations ) : ?>
		<p class="stock out-of-stock"><?php echo esc_html( apply_filters( 'woocommerce_out_of_stock_message', __( 'This product is currently out of stock and unavailable.', 'woocommerce' ) ) ); ?></p>
	<?php else : ?>
		<div class="variations pdp-varijacije-izvornik">
			<?php foreach ( $attributes as $attribute_name => $options ) : ?>
				<?php
				wc_dropdown_variation_attribute_options(
					array(
						'options'   => $options,
						'attribute' => $attribute_name,
						'product'   => $product,
					)
				);
				?>
			<?php endforeach; ?>
			<?php
			echo wp_kses_post( apply_filters( 'woocommerce_reset_variations_link', '<a class="reset_variations" href="#">' . esc_html__( 'Clear', 'woocommerce' ) . '</a>' ) );
			?>
		</div>
		<div class="reset_variations_alert screen-reader-text" role="alert" aria-live="polite" aria-relevant="all"></div>
		<?php do_action( 'woocommerce_after_variations_table' ); ?>

		<div class="single_variation_wrap">
			<?php
			do_action( 'woocommerce_before_single_variation' );
			do_action( 'woocommerce_single_variation' );
			do_action( 'woocommerce_after_single_variation' );
			?>
		</div>
	<?php endif; ?>

	<?php do_action( 'woocommerce_after_variations_form' ); ?>
</form>
<?php
do_action( 'woocommerce_after_add_to_cart_form' );
