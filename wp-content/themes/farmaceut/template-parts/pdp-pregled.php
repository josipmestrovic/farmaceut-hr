<?php
/**
 * Naslov, brend i ocjena proizvoda.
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

$farmaceut_oznake    = farmaceut_kartica_oznake( $farmaceut_proizvod );
$farmaceut_brend     = farmaceut_pdp_brend( $farmaceut_proizvod );
$farmaceut_ocjena    = (float) $farmaceut_proizvod->get_average_rating();
$farmaceut_recenzije = (int) $farmaceut_proizvod->get_review_count();
$farmaceut_prodano   = farmaceut_pdp_prodano( $farmaceut_proizvod );
?>
<div class="pdp-pregled">
	<?php if ( $farmaceut_oznake['postotak'] || $farmaceut_oznake['najprodavanije'] || $farmaceut_oznake['novo'] ) : ?>
		<p class="pdp-pregled__oznake">
			<?php if ( $farmaceut_oznake['postotak'] ) : ?>
				<span class="pdp-oznaka pdp-oznaka--akcija"><?php echo esc_html( '-' . (string) $farmaceut_oznake['postotak'] . ' %' ); ?></span>
			<?php endif; ?>
			<?php if ( $farmaceut_oznake['najprodavanije'] ) : ?>
				<span class="pdp-oznaka pdp-oznaka--najprodavanije"><?php esc_html_e( 'Najprodavanije', 'farmaceut' ); ?></span>
			<?php endif; ?>
			<?php if ( $farmaceut_oznake['novo'] ) : ?>
				<span class="pdp-oznaka pdp-oznaka--novo"><?php esc_html_e( 'Novo', 'farmaceut' ); ?></span>
			<?php endif; ?>
		</p>
	<?php endif; ?>

	<h1 class="pdp-pregled__naslov"><?php echo esc_html( $farmaceut_proizvod->get_name() ); ?></h1>

	<?php if ( $farmaceut_brend ) : ?>
		<p class="pdp-pregled__brend">
			<span><?php esc_html_e( 'Brend:', 'farmaceut' ); ?></span>
			<?php if ( '' !== $farmaceut_brend['url'] ) : ?>
				<a href="<?php echo esc_url( $farmaceut_brend['url'] ); ?>"><?php echo esc_html( $farmaceut_brend['naziv'] ); ?></a>
			<?php else : ?>
				<span><?php echo esc_html( $farmaceut_brend['naziv'] ); ?></span>
			<?php endif; ?>
		</p>
	<?php endif; ?>

	<?php if ( $farmaceut_recenzije > 0 || '' !== $farmaceut_prodano ) : ?>
		<p class="pdp-pregled__ocjena">
			<?php if ( $farmaceut_recenzije > 0 ) : ?>
				<a class="pdp-pregled__ocjena-veza" href="#recenzije">
					<span><?php echo esc_html( number_format_i18n( $farmaceut_ocjena, 1 ) ); ?></span>
					<?php farmaceut_ikona( 'zvjezdica-ocjene.svg', 14, 14 ); ?>
					<span class="pdp-pregled__razdjelnik" aria-hidden="true"></span>
					<span>
						<?php
						echo esc_html(
							sprintf(
								/* translators: 1: review count 2: recenzija or recenzije */
								__( '%1$s %2$s', 'farmaceut' ),
								number_format_i18n( $farmaceut_recenzije ),
								farmaceut_pdp_mnozina_recenzija( $farmaceut_recenzije )
							)
						);
						?>
					</span>
				</a>
			<?php endif; ?>
			<?php if ( '' !== $farmaceut_prodano ) : ?>
				<?php if ( $farmaceut_recenzije > 0 ) : ?>
					<span class="pdp-pregled__razdjelnik" aria-hidden="true"></span>
				<?php endif; ?>
				<span><?php echo esc_html( $farmaceut_prodano ); ?></span>
			<?php endif; ?>
		</p>
	<?php endif; ?>
</div>
