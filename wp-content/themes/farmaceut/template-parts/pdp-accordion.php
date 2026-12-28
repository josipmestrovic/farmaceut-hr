<?php
/**
 * Opis, nutritivna vrijednost, upute i ostale informacije.
 * Na mobilnom je harmonika, na desktopu otvorene sekcije.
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

$farmaceut_placeholder = farmaceut_pdp_placeholderi();
$farmaceut_opis        = trim( (string) $farmaceut_proizvod->get_description() );
$farmaceut_nutri       = farmaceut_pdp_meta( $farmaceut_proizvod, '_farmaceut_nutritivna' );
$farmaceut_sastojci    = farmaceut_pdp_meta( $farmaceut_proizvod, '_farmaceut_ostali_sastojci' );
$farmaceut_upute       = farmaceut_pdp_meta( $farmaceut_proizvod, '_farmaceut_upute' );
$farmaceut_ostalo      = farmaceut_pdp_meta( $farmaceut_proizvod, '_farmaceut_ostale_info' );

$farmaceut_sekcije = array(
	array(
		'id'     => 'opis',
		'naslov' => __( 'Opis proizvoda', 'farmaceut' ),
		'html'   => '' !== $farmaceut_opis ? wp_kses_post( wpautop( $farmaceut_opis ) ) : '<p>' . esc_html( $farmaceut_placeholder['opis'] ) . '</p>',
	),
	array(
		'id'     => 'nutritivna',
		'naslov' => __( 'Nutritivna vrijednost', 'farmaceut' ),
		'html'   => ( '' !== $farmaceut_nutri || '' !== $farmaceut_sastojci )
			? wp_kses_post( wpautop( trim( $farmaceut_nutri . "\n\n" . $farmaceut_sastojci ) ) )
			: '<p>' . esc_html( $farmaceut_placeholder['nutritivna'] ) . '</p>',
	),
	array(
		'id'     => 'upute',
		'naslov' => __( 'Upute za primjenu', 'farmaceut' ),
		'html'   => '' !== $farmaceut_upute ? wp_kses_post( wpautop( $farmaceut_upute ) ) : '<p>' . esc_html( $farmaceut_placeholder['upute'] ) . '</p>',
	),
	array(
		'id'     => 'ostalo',
		'naslov' => __( 'Ostale informacije', 'farmaceut' ),
		'html'   => '' !== $farmaceut_ostalo ? wp_kses_post( wpautop( $farmaceut_ostalo ) ) : '<p>' . esc_html( $farmaceut_placeholder['ostalo'] ) . '</p>',
	),
);
?>
<div class="pdp-sekcije" data-pdp-sekcije>
	<?php foreach ( $farmaceut_sekcije as $farmaceut_sekcija ) : ?>
		<section class="pdp-sekcija" data-pdp-sekcija>
			<h2 class="pdp-sekcija__naslov">
				<button
					class="pdp-sekcija__gumb"
					type="button"
					data-pdp-sekcija-gumb
					aria-expanded="false"
					aria-controls="pdp-sekcija-<?php echo esc_attr( $farmaceut_sekcija['id'] ); ?>"
				>
					<span><?php echo esc_html( $farmaceut_sekcija['naslov'] ); ?></span>
					<span class="pdp-sekcija__ikona" aria-hidden="true"><?php farmaceut_ikona( 'chevron-down.svg', 18, 18 ); ?></span>
				</button>
				<span class="pdp-sekcija__desktop-naslov"><?php echo esc_html( $farmaceut_sekcija['naslov'] ); ?></span>
			</h2>
			<div class="pdp-sekcija__tijelo" id="pdp-sekcija-<?php echo esc_attr( $farmaceut_sekcija['id'] ); ?>" hidden>
				<?php
				if ( 'opis' === $farmaceut_sekcija['id'] ) {
					get_template_part( 'template-parts/pdp-informacije', null, array( 'proizvod' => $farmaceut_proizvod ) );
				}
				echo $farmaceut_sekcija['html']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				?>
			</div>
		</section>
	<?php endforeach; ?>
</div>
<div id="recenzije" class="pdp-recenzije-sidro" hidden></div>
