<?php
/**
 * Ljepljiva traka za dodavanje u košaricu.
 *
 * @package Farmaceut
 *
 * @var array $args Template args.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$farmaceut_proizvod = isset( $args['proizvod'] ) && $args['proizvod'] instanceof WC_Product ? $args['proizvod'] : null;
if ( ! $farmaceut_proizvod || ! $farmaceut_proizvod->is_purchasable() ) {
	return;
}

$farmaceut_izvor     = $farmaceut_proizvod->is_type( 'variable' ) ? farmaceut_kartica_proizvod_cijene( $farmaceut_proizvod ) : $farmaceut_proizvod;
$farmaceut_jedinicna = farmaceut_pdp_jedinicna_tekst( $farmaceut_izvor );
$farmaceut_max       = farmaceut_pdp_max_kolicina( $farmaceut_izvor );
$farmaceut_min       = farmaceut_pdp_min_kolicina( $farmaceut_izvor );
$farmaceut_moze      = $farmaceut_proizvod->is_in_stock();
?>
<div class="pdp-sticky" data-pdp-sticky>
	<div class="pdp-sticky__okvir">
		<p class="pdp-sticky__cijena">
			<span class="pdp-sticky__natpis pdp-sticky__natpis--mobile"><?php esc_html_e( 'Ukupno:', 'farmaceut' ); ?></span>
			<span class="pdp-sticky__natpis pdp-sticky__natpis--desktop"><?php esc_html_e( 'Ukupna cijena:', 'farmaceut' ); ?></span>
			<span class="pdp-sticky__iznos" data-pdp-sticky-cijena><?php echo wp_kses_post( wc_price( (float) $farmaceut_izvor->get_price() ) ); ?></span>
			<?php if ( '' !== $farmaceut_jedinicna ) : ?>
				<span class="pdp-sticky__razdjelnik" aria-hidden="true" data-pdp-sticky-razdjelnik></span>
				<span class="pdp-sticky__jedinicna" data-pdp-sticky-jedinicna><?php echo esc_html( $farmaceut_jedinicna ); ?></span>
			<?php else : ?>
				<span class="pdp-sticky__razdjelnik" aria-hidden="true" data-pdp-sticky-razdjelnik hidden></span>
				<span class="pdp-sticky__jedinicna" data-pdp-sticky-jedinicna hidden></span>
			<?php endif; ?>
		</p>
		<div class="pdp-sticky__akcije">
			<?php
			if ( $farmaceut_moze ) {
				get_template_part(
					'template-parts/pdp-kolicina',
					null,
					array(
						'min' => $farmaceut_min,
						'max' => $farmaceut_max,
						'id'  => 'pdp-sticky',
					)
				);
			}
			?>
			<button type="button" class="pdp-dodaj pdp-sticky__dodaj" data-pdp-sticky-dodaj <?php echo $farmaceut_moze ? '' : 'data-zaliha-otvori'; ?>>
				<span class="pdp-dodaj__tekst"><?php echo $farmaceut_moze ? esc_html__( 'Dodaj u košaricu', 'farmaceut' ) : esc_html__( 'Obavijesti me', 'farmaceut' ); ?></span>
				<span class="pdp-dodaj__ikona" data-pdp-ikona-kosarica <?php echo $farmaceut_moze ? '' : 'hidden'; ?>><?php farmaceut_ikona( 'shopping-cart-01.svg', 18, 18 ); ?></span>
				<span class="pdp-dodaj__ikona" data-pdp-ikona-zaliha <?php echo $farmaceut_moze ? 'hidden' : ''; ?>><?php farmaceut_ikona( 'bell-01.svg', 18, 18 ); ?></span>
			</button>
		</div>
	</div>
</div>
