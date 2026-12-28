<?php
/**
 * Blok cijena stranice proizvoda.
 *
 * @package Farmaceut
 *
 * @var array $args Template args.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$farmaceut_proizvod = isset( $args['proizvod'] ) && $args['proizvod'] instanceof WC_Product ? $args['proizvod'] : null;
if ( ! $farmaceut_proizvod ) {
	return;
}

$farmaceut_izvor = $farmaceut_proizvod->is_type( 'variable' ) ? farmaceut_kartica_proizvod_cijene( $farmaceut_proizvod ) : $farmaceut_proizvod;
$farmaceut_dan   = farmaceut_pdp_cijena_dana( $farmaceut_proizvod );
$farmaceut_klasa = $farmaceut_izvor->is_on_sale() ? ' pdp-ukupno__iznos--akcija' : '';
?>
<div class="pdp-cijene">
	<?php echo farmaceut_pdp_cjenik_html( $farmaceut_proizvod ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
	<div class="pdp-ukupno">
		<p class="pdp-ukupno__natpis"><?php esc_html_e( 'Ukupna cijena', 'farmaceut' ); ?></p>
		<p class="pdp-ukupno__red">
			<span class="pdp-ukupno__iznos<?php echo esc_attr( $farmaceut_klasa ); ?>"><?php echo wp_kses_post( wc_price( (float) $farmaceut_izvor->get_price() ) ); ?></span>
			<?php if ( '' !== $farmaceut_dan ) : ?>
				<span class="pdp-ukupno__razdjelnik" aria-hidden="true"></span>
				<span class="pdp-ukupno__dan"><?php echo wp_kses_post( $farmaceut_dan ); ?></span>
			<?php endif; ?>
		</p>
	</div>
</div>
