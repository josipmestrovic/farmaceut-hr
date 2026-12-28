<?php
/**
 * Opcije za kupnju na stranici proizvoda.
 *
 * @package Farmaceut
 *
 * @var array $args Template args.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$farmaceut_proizvod = isset( $args['proizvod'] ) && $args['proizvod'] instanceof WC_Product_Variable ? $args['proizvod'] : null;
if ( ! $farmaceut_proizvod ) {
	return;
}

$farmaceut_grupe  = farmaceut_pdp_opcije_varijacija( $farmaceut_proizvod );
$farmaceut_zaliha = farmaceut_pdp_zaliha( $farmaceut_proizvod );
if ( ! $farmaceut_grupe ) {
	return;
}
?>
<section class="pdp-opcije" data-pdp-opcije>
	<div class="pdp-opcije__zaglavlje">
		<h2 class="pdp-opcije__naslov"><?php esc_html_e( 'Opcije za kupnju', 'farmaceut' ); ?></h2>
		<button type="button" class="pdp-opcije__vise" data-pdp-opcije-otvori aria-haspopup="dialog" aria-controls="pdp-opcije-popup">
			<span class="pdp-opcije__vise-krug"><?php farmaceut_ikona( 'chevron-right.svg', 18, 18 ); ?></span>
			<span class="screen-reader-text"><?php esc_html_e( 'Izaberi varijantu', 'farmaceut' ); ?></span>
		</button>
		<div class="pdp-zaliha pdp-zaliha--opcije pdp-zaliha--<?php echo esc_attr( $farmaceut_zaliha['stanje'] ); ?>" data-pdp-zaliha-opcije>
			<span class="pdp-zaliha__tocka" aria-hidden="true"></span>
			<p class="pdp-zaliha__tekst"><?php echo esc_html( $farmaceut_zaliha['tekst'] ); ?></p>
		</div>
	</div>
	<?php
	get_template_part(
		'template-parts/pdp-cipovi',
		null,
		array(
			'grupe' => $farmaceut_grupe,
			'mreza' => false,
		)
	);
	?>
</section>
