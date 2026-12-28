<?php
/**
 * Sažetak narudžbe na blagajni.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$farmaceut_sazetak = farmaceut_blagajna_sazetak();
$farmaceut_broj    = (int) $farmaceut_sazetak['broj'];
$farmaceut_slike   = array();
if ( WC()->cart ) {
	foreach ( WC()->cart->get_cart() as $farmaceut_stavka ) {
		$farmaceut_proizvod = isset( $farmaceut_stavka['data'] ) && $farmaceut_stavka['data'] instanceof WC_Product ? $farmaceut_stavka['data'] : null;
		if ( $farmaceut_proizvod ) {
			$farmaceut_slike[] = $farmaceut_proizvod->get_image( 'woocommerce_gallery_thumbnail' );
		}
		if ( count( $farmaceut_slike ) >= 4 ) {
			break;
		}
	}
}
?>
<div class="blagajna-sazetak woocommerce-checkout-review-order-table">
	<h2 class="blagajna-sazetak__naslov"><?php esc_html_e( 'Potvrda narudžbe', 'farmaceut' ); ?></h2>
	<div class="blagajna-proizvodi-red">
		<div class="blagajna-proizvodi-red__slike">
			<?php foreach ( $farmaceut_slike as $farmaceut_slika ) : ?>
				<span class="blagajna-proizvodi-red__slika"><?php echo wp_kses_post( $farmaceut_slika ); ?></span>
			<?php endforeach; ?>
		</div>
		<button class="blagajna-ikona" type="button" data-blagajna-proizvodi aria-haspopup="dialog" aria-controls="blagajna-proizvodi" aria-expanded="false">
			<span class="blagajna-ikona__krug"><?php farmaceut_ikona( 'chevron-down.svg', 18, 18 ); ?></span>
			<span class="screen-reader-text"><?php esc_html_e( 'Proizvodi za kupnju', 'farmaceut' ); ?></span>
		</button>
	</div>
	<div class="blagajna-sazetak__redovi">
		<p class="blagajna-sazetak__red">
			<span>
				<?php esc_html_e( 'Međuzbroj', 'farmaceut' ); ?>
				<?php
				echo esc_html(
					sprintf(
						'(%1$d %2$s)',
						$farmaceut_broj,
						farmaceut_kosarica_mnozina_proizvoda( $farmaceut_broj )
					)
				);
				?>
			</span>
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
			<span>
				<?php esc_html_e( 'Dostava', 'farmaceut' ); ?>
				<?php farmaceut_ikona( 'info-circle.svg', 18, 18 ); ?>
			</span>
			<strong data-blagajna-dostava-iznos data-iznos="<?php echo esc_attr( (string) (float) $farmaceut_sazetak['dostava'] ); ?>">
				<?php
				if ( (float) $farmaceut_sazetak['dostava'] <= 0 ) {
					esc_html_e( 'Besplatno', 'farmaceut' );
				} else {
					echo wp_kses_post( wc_price( (float) $farmaceut_sazetak['dostava'] ) );
				}
				?>
			</strong>
		</p>
		<?php if ( (float) $farmaceut_sazetak['naknada'] > 0 ) : ?>
			<p class="blagajna-sazetak__red">
				<span>
					<?php esc_html_e( 'Naknada za pouzeće', 'farmaceut' ); ?>
					<?php farmaceut_ikona( 'info-circle.svg', 18, 18 ); ?>
				</span>
				<strong><?php echo wp_kses_post( wc_price( (float) $farmaceut_sazetak['naknada'] ) ); ?></strong>
			</p>
		<?php endif; ?>
		<p class="blagajna-sazetak__red">
			<span>
				<?php esc_html_e( 'PDV', 'farmaceut' ); ?>
				<?php farmaceut_ikona( 'info-circle.svg', 18, 18 ); ?>
			</span>
			<span><?php esc_html_e( 'uključen u cijenu', 'farmaceut' ); ?></span>
		</p>
	</div>
	<p class="blagajna-sazetak__ukupno">
		<span><?php esc_html_e( 'Ukupna cijena:', 'farmaceut' ); ?></span>
		<strong data-blagajna-ukupno><?php echo wp_kses_post( wc_price( (float) $farmaceut_sazetak['ukupno'] ) ); ?></strong>
	</p>
	<button class="gumb blagajna-sazetak__gumb" type="submit" name="woocommerce_checkout_place_order" value="<?php esc_attr_e( 'Plati i naruči', 'farmaceut' ); ?>"><?php esc_html_e( 'Plati i naruči', 'farmaceut' ); ?></button>
	<p class="blagajna-uvjeti">
		<?php esc_html_e( 'Klikom na „Plati i naruči” prihvaćaš', 'farmaceut' ); ?>
		<a href="<?php echo esc_url( farmaceut_blagajna_url_uvjeta() ); ?>"><?php esc_html_e( 'Uvjete poslovanja', 'farmaceut' ); ?></a>
		<?php esc_html_e( 'i', 'farmaceut' ); ?>
		<a href="<?php echo esc_url( home_url( '/pravila-privatnosti/' ) ); ?>"><?php esc_html_e( 'Politiku privatnosti', 'farmaceut' ); ?></a>
		<?php esc_html_e( 'web trgovine farmaceut.hr.', 'farmaceut' ); ?>
	</p>
</div>
