<?php
/**
 * Detalji narudžbe na blagajni.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$farmaceut_sazetak = farmaceut_blagajna_sazetak();
$farmaceut_broj    = (int) $farmaceut_sazetak['broj'];
?>
<div class="preklop preklop--sheet" id="blagajna-detalji" data-preklop data-blagajna-detalji-popup hidden>
	<div class="preklop__sloj" data-preklop-zatvori></div>
	<div class="preklop__okvir" role="dialog" aria-modal="true" aria-labelledby="blagajna-detalji-naslov" tabindex="-1">
		<div class="preklop__zaglavlje">
			<p class="preklop__naslov" id="blagajna-detalji-naslov"><?php esc_html_e( 'Detalji narudžbe', 'farmaceut' ); ?></p>
			<button class="preklop__zatvori" type="button" data-preklop-zatvori>
				<span class="preklop__zatvori-krug"><?php farmaceut_ikona( 'x-close.svg', 18, 18 ); ?></span>
				<span class="screen-reader-text"><?php esc_html_e( 'Zatvori', 'farmaceut' ); ?></span>
			</button>
		</div>
		<div class="preklop__sadrzaj blagajna-popup" data-blagajna-detalji-sadrzaj>
			<p class="blagajna-sazetak__red">
				<span><?php echo esc_html( sprintf( 'Međuzbroj (%1$d %2$s)', $farmaceut_broj, farmaceut_kosarica_mnozina_proizvoda( $farmaceut_broj ) ) ); ?></span>
				<strong><?php echo wp_kses_post( wc_price( (float) $farmaceut_sazetak['meduzbroj'] ) ); ?></strong>
			</p>
			<?php if ( (float) $farmaceut_sazetak['popust_proizvoda'] > 0 ) : ?>
				<p class="blagajna-sazetak__red blagajna-sazetak__red--popust">
					<span><?php esc_html_e( 'Popust na proizvode', 'farmaceut' ); ?></span>
					<strong><?php echo wp_kses_post( wc_price( -1 * (float) $farmaceut_sazetak['popust_proizvoda'] ) ); ?></strong>
				</p>
			<?php endif; ?>
			<?php foreach ( $farmaceut_sazetak['kuponi'] as $farmaceut_kupon ) : ?>
				<p class="blagajna-sazetak__red blagajna-sazetak__red--popust">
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
			<p class="blagajna-sazetak__red">
				<span><?php esc_html_e( 'Dostava', 'farmaceut' ); ?></span>
				<strong>
					<?php
					if ( (float) $farmaceut_sazetak['dostava'] <= 0 ) {
						esc_html_e( 'Besplatno', 'farmaceut' );
					} else {
						echo wp_kses_post( wc_price( (float) $farmaceut_sazetak['dostava'] ) );
					}
					?>
				</strong>
			</p>
			<p class="blagajna-sazetak__red">
				<span><?php esc_html_e( 'PDV', 'farmaceut' ); ?></span>
				<span><?php esc_html_e( 'uključen u cijenu', 'farmaceut' ); ?></span>
			</p>
			<p class="blagajna-sazetak__ukupno">
				<span><?php esc_html_e( 'Ukupna cijena:', 'farmaceut' ); ?></span>
				<strong><?php echo wp_kses_post( wc_price( (float) $farmaceut_sazetak['ukupno'] ) ); ?></strong>
			</p>
			<button class="gumb" type="button" data-preklop-zatvori><?php esc_html_e( 'Nastavi s narudžbom', 'farmaceut' ); ?></button>
		</div>
	</div>
</div>
