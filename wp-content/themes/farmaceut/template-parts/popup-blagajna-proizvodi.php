<?php
/**
 * Proizvodi na blagajni.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$farmaceut_sazetak = farmaceut_blagajna_sazetak();
?>
<div class="preklop preklop--sheet" id="blagajna-proizvodi" data-preklop data-blagajna-proizvodi-popup hidden>
	<div class="preklop__sloj" data-preklop-zatvori></div>
	<div class="preklop__okvir" role="dialog" aria-modal="true" aria-labelledby="blagajna-proizvodi-naslov" tabindex="-1">
		<div class="preklop__zaglavlje">
			<p class="preklop__naslov" id="blagajna-proizvodi-naslov"><?php esc_html_e( 'Proizvodi za kupnju', 'farmaceut' ); ?></p>
			<button class="preklop__zatvori" type="button" data-preklop-zatvori>
				<span class="preklop__zatvori-krug"><?php farmaceut_ikona( 'x-close.svg', 18, 18 ); ?></span>
				<span class="screen-reader-text"><?php esc_html_e( 'Zatvori', 'farmaceut' ); ?></span>
			</button>
		</div>
		<div class="preklop__sadrzaj blagajna-popup" data-blagajna-proizvodi-sadrzaj>
			<?php
			if ( WC()->cart ) {
				foreach ( WC()->cart->get_cart() as $farmaceut_kljuc => $farmaceut_stavka ) {
					$farmaceut_proizvod = isset( $farmaceut_stavka['data'] ) && $farmaceut_stavka['data'] instanceof WC_Product ? $farmaceut_stavka['data'] : null;
					if ( ! $farmaceut_proizvod ) {
						continue;
					}
					$farmaceut_kolicina = isset( $farmaceut_stavka['quantity'] ) ? (int) $farmaceut_stavka['quantity'] : 1;
					$farmaceut_cijena   = farmaceut_kosarica_cijena( $farmaceut_proizvod, 'current' );
					?>
					<article class="blagajna-stavka" data-kljuc="<?php echo esc_attr( (string) $farmaceut_kljuc ); ?>">
						<span class="blagajna-stavka__slika"><?php echo wp_kses_post( $farmaceut_proizvod->get_image( 'woocommerce_gallery_thumbnail' ) ); ?></span>
						<div class="blagajna-stavka__podaci">
							<p class="blagajna-stavka__naziv"><?php echo esc_html( $farmaceut_proizvod->get_name() ); ?></p>
							<p class="blagajna-stavka__jedinicna"><?php echo esc_html( (string) $farmaceut_kolicina ); ?> × <?php echo wp_kses_post( wc_price( $farmaceut_cijena ) ); ?></p>
							<p class="blagajna-stavka__cijena"><?php echo wp_kses_post( wc_price( $farmaceut_cijena * $farmaceut_kolicina ) ); ?></p>
						</div>
						<div class="blagajna-stavka__kolicina">
							<button type="button" data-blagajna-manje aria-label="<?php esc_attr_e( 'Smanji količinu', 'farmaceut' ); ?>"><?php farmaceut_ikona( 'minus.svg', 18, 18 ); ?></button>
							<span><?php echo esc_html( (string) $farmaceut_kolicina ); ?></span>
							<button type="button" data-blagajna-vise aria-label="<?php esc_attr_e( 'Povećaj količinu', 'farmaceut' ); ?>"><?php farmaceut_ikona( 'plus.svg', 18, 18 ); ?></button>
						</div>
					</article>
					<?php
				}
			}
			?>
			<p class="blagajna-sazetak__ukupno">
				<span><?php esc_html_e( 'Ukupna cijena:', 'farmaceut' ); ?></span>
				<strong><?php echo wp_kses_post( wc_price( (float) $farmaceut_sazetak['ukupno'] ) ); ?></strong>
			</p>
			<button class="gumb" type="button" data-preklop-zatvori><?php esc_html_e( 'Nastavi s narudžbom', 'farmaceut' ); ?></button>
		</div>
	</div>
</div>
