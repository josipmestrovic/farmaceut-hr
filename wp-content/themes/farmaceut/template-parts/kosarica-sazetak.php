<?php
/**
 * Sažetak narudžbe.
 *
 * @package Farmaceut
 *
 * @var array $args Template args.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$farmaceut_sazetak = isset( $args['sazetak'] ) && is_array( $args['sazetak'] ) ? $args['sazetak'] : farmaceut_kosarica_sazetak();
$farmaceut_broj    = isset( $farmaceut_sazetak['broj'] ) ? (int) $farmaceut_sazetak['broj'] : 0;
?>
<div class="kosarica-sazetak__okvir">
	<p class="kosarica-sazetak__naslov"><?php esc_html_e( 'Detalji narudžbe', 'farmaceut' ); ?></p>
	<div class="kosarica-sazetak__redovi">
		<p class="kosarica-sazetak__red kosarica-sazetak__red--meduzbroj">
			<span>
				<span><?php esc_html_e( 'Međuzbroj', 'farmaceut' ); ?></span>
				<strong>
					<?php
					echo esc_html(
						sprintf(
							'(%1$d %2$s)',
							$farmaceut_broj,
							farmaceut_kosarica_mnozina_proizvoda( $farmaceut_broj )
						)
					);
					?>
				</strong>
			</span>
			<strong><?php echo wp_kses_post( wc_price( (float) $farmaceut_sazetak['meduzbroj'] ) ); ?></strong>
		</p>
		<?php if ( (float) $farmaceut_sazetak['popust_proizvoda'] > 0 ) : ?>
			<p class="kosarica-sazetak__red kosarica-sazetak__red--popust">
				<span><?php esc_html_e( 'Popust na proizvode', 'farmaceut' ); ?></span>
				<strong><?php echo wp_kses_post( wc_price( -1 * (float) $farmaceut_sazetak['popust_proizvoda'] ) ); ?></strong>
			</p>
		<?php endif; ?>
		<?php foreach ( $farmaceut_sazetak['kuponi'] as $farmaceut_kupon ) : ?>
			<p class="kosarica-sazetak__red kosarica-sazetak__red--popust">
				<span>
					<?php
					echo esc_html(
						sprintf(
							/* translators: %s: coupon code */
							__( 'Popust (kod %s)', 'farmaceut' ),
							strtoupper( (string) $farmaceut_kupon['kod'] )
						)
					);
					?>
				</span>
				<strong><?php echo wp_kses_post( wc_price( -1 * (float) $farmaceut_kupon['iznos'] ) ); ?></strong>
			</p>
		<?php endforeach; ?>
		<p class="kosarica-sazetak__red">
			<span>
				<span><?php esc_html_e( 'Dostava', 'farmaceut' ); ?></span>
				<?php farmaceut_ikona( 'info-circle.svg', 18, 18 ); ?>
			</span>
			<span><?php esc_html_e( 'Izračun na blagajni', 'farmaceut' ); ?></span>
		</p>
		<p class="kosarica-sazetak__red">
			<span>
				<span><?php esc_html_e( 'PDV', 'farmaceut' ); ?></span>
				<?php farmaceut_ikona( 'info-circle.svg', 18, 18 ); ?>
			</span>
			<span><?php esc_html_e( 'uključen u cijenu', 'farmaceut' ); ?></span>
		</p>
	</div>
	<div class="kosarica-sazetak__akcija">
		<p class="kosarica-sazetak__ukupno">
			<span><?php esc_html_e( 'Ukupna cijena', 'farmaceut' ); ?></span>
			<strong><?php echo wp_kses_post( wc_price( (float) $farmaceut_sazetak['ukupno'] ) ); ?></strong>
		</p>
		<a class="gumb kosarica-sazetak__blagajna" href="<?php echo esc_url( wc_get_checkout_url() ); ?>" data-kosarica-blagajna>
			<?php
			echo esc_html(
				sprintf(
					/* translators: %d: number of products */
					__( 'Idi na blagajnu (%d)', 'farmaceut' ),
					$farmaceut_broj
				)
			);
			?>
		</a>
	</div>
	<?php get_template_part( 'template-parts/kosarica-placanje' ); ?>
</div>
