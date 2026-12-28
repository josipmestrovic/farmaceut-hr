<?php
/**
 * Sadržaj stranice proizvoda.
 *
 * @package Farmaceut
 */

defined( 'ABSPATH' ) || exit;

global $product;

if ( ! $product instanceof WC_Product ) {
	return;
}

$farmaceut_zaliha = farmaceut_pdp_zaliha( $product );
?>
<main id="main" class="pdp">
	<?php get_template_part( 'template-parts/pdp-mrvice', null, array( 'proizvod' => $product ) ); ?>

	<div id="product-<?php echo esc_attr( (string) $product->get_id() ); ?>" <?php wc_product_class( 'pdp-proizvod', $product ); ?>>
		<div class="pdp-kupnja-mreza">
			<div class="pdp-sredina">
				<div class="pdp-pregled-omot">
					<?php get_template_part( 'template-parts/pdp-pregled', null, array( 'proizvod' => $product ) ); ?>
				</div>

				<div class="summary pdp-sazetak">
					<div class="pdp-zaliha pdp-zaliha--sazetak pdp-zaliha--<?php echo esc_attr( $farmaceut_zaliha['stanje'] ); ?>">
						<span class="pdp-zaliha__tocka" aria-hidden="true"></span>
						<p class="pdp-zaliha__tekst"><?php echo esc_html( $farmaceut_zaliha['tekst'] ); ?></p>
					</div>

					<?php get_template_part( 'template-parts/pdp-koristi', null, array( 'proizvod' => $product ) ); ?>
				</div>
			</div>

			<div class="pdp-medij">
				<?php get_template_part( 'template-parts/pdp-galerija', null, array( 'proizvod' => $product ) ); ?>
			</div>

			<aside class="pdp-ponuda">
				<?php get_template_part( 'template-parts/pdp-cijene', null, array( 'proizvod' => $product ) ); ?>
				<div class="pdp-zaliha pdp-zaliha--ponuda pdp-zaliha--<?php echo esc_attr( $farmaceut_zaliha['stanje'] ); ?>">
					<span class="pdp-zaliha__tocka" aria-hidden="true"></span>
					<p class="pdp-zaliha__tekst"><?php echo esc_html( $farmaceut_zaliha['tekst'] ); ?></p>
				</div>
				<div class="pdp-kosarica">
					<?php woocommerce_template_single_add_to_cart(); ?>
				</div>
				<?php get_template_part( 'template-parts/pdp-pogodnosti', null, array( 'proizvod' => $product ) ); ?>
			</aside>
		</div>

		<?php get_template_part( 'template-parts/pdp-informacije', null, array( 'proizvod' => $product ) ); ?>
		<?php get_template_part( 'template-parts/pdp-accordion', null, array( 'proizvod' => $product ) ); ?>
		<?php get_template_part( 'template-parts/pdp-brend-blok', null, array( 'proizvod' => $product ) ); ?>
	</div>
</main>
<div class="pdp-toast" data-pdp-toast hidden role="status"></div>
