<?php
/**
 * Napredak prikaza i učitavanje sljedećih proizvoda.
 *
 * @package Farmaceut
 *
 * @var array $args Template args.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$farmaceut_ukupno   = isset( $args['ukupno'] ) ? (int) $args['ukupno'] : 0;
$farmaceut_vidljivo = isset( $args['vidljivo'] ) ? (int) $args['vidljivo'] : 0;
$farmaceut_stranica = isset( $args['stranica'] ) ? (int) $args['stranica'] : 1;
$farmaceut_ostatak  = max( 0, $farmaceut_ukupno - $farmaceut_vidljivo );
$farmaceut_sljedeci = min( farmaceut_katalog_po_stranici(), $farmaceut_ostatak );
$farmaceut_udio     = $farmaceut_ukupno > 0 ? (int) round( ( $farmaceut_vidljivo / $farmaceut_ukupno ) * 100 ) : 0;
?>
<section class="katalog-stranicenje" data-katalog-stranicenje>
	<div
		class="katalog-napredak"
		role="progressbar"
		aria-valuemin="0"
		aria-valuemax="<?php echo esc_attr( (string) $farmaceut_ukupno ); ?>"
		aria-valuenow="<?php echo esc_attr( (string) $farmaceut_vidljivo ); ?>"
		aria-label="<?php esc_attr_e( 'Prikazani proizvodi', 'farmaceut' ); ?>"
	>
		<span class="katalog-napredak__ispuna" style="--katalog-udio: <?php echo esc_attr( (string) $farmaceut_udio ); ?>%;"></span>
	</div>
	<p class="katalog-stranicenje__sazetak">
		<span><?php esc_html_e( 'Prikazano', 'farmaceut' ); ?></span>
		<span class="katalog-stranicenje__omjer"><?php echo esc_html( $farmaceut_vidljivo . ' od ' . $farmaceut_ukupno ); ?></span>
		<span><?php echo esc_html( farmaceut_katalog_rijec_proizvoda( $farmaceut_ukupno ) ); ?></span>
	</p>
	<?php if ( $farmaceut_sljedeci > 0 ) : ?>
		<a class="gumb katalog-stranicenje__jos" href="<?php echo esc_url( farmaceut_katalog_url_stranice( $farmaceut_stranica + 1 ) ); ?>" data-katalog-jos>
			<span>
				<?php
				echo esc_html(
					sprintf(
						/* translators: %d: number of products loaded next. */
						__( 'Učitaj još proizvoda (%d)', 'farmaceut' ),
						$farmaceut_sljedeci
					)
				);
				?>
			</span>
			<?php farmaceut_ikona( 'chevron-down-bijeli.svg', 18, 18 ); ?>
		</a>
	<?php endif; ?>
</section>
