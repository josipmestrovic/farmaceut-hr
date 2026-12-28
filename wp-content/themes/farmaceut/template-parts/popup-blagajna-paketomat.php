<?php
/**
 * Unos paketomata dok GLS birač nije povezan.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="preklop preklop--dijalog preklop--uski" id="blagajna-paketomat" data-preklop hidden>
	<div class="preklop__sloj" data-preklop-zatvori></div>
	<div class="preklop__okvir" role="dialog" aria-modal="true" aria-labelledby="blagajna-paketomat-naslov" tabindex="-1">
		<div class="preklop__zaglavlje">
			<p class="preklop__naslov" id="blagajna-paketomat-naslov"><?php esc_html_e( 'Odaberi paketomat', 'farmaceut' ); ?></p>
			<button class="preklop__zatvori" type="button" data-preklop-zatvori>
				<span class="preklop__zatvori-krug"><?php farmaceut_ikona( 'x-close.svg', 18, 18 ); ?></span>
				<span class="screen-reader-text"><?php esc_html_e( 'Zatvori', 'farmaceut' ); ?></span>
			</button>
		</div>
		<div class="preklop__sadrzaj kosarica-dijalog">
			<p class="kosarica-dijalog__tekst"><?php esc_html_e( 'Upiši naziv ili adresu GLS paketomata. Živi birač paketomata još nije povezan.', 'farmaceut' ); ?></p>
			<label class="polje">
				<span class="polje__natpis"><?php esc_html_e( 'Paketomat', 'farmaceut' ); ?></span>
				<input class="polje__unos" type="text" data-blagajna-paketomat-unos value="<?php echo esc_attr( farmaceut_blagajna_paketomat() ); ?>">
			</label>
			<button class="gumb" type="button" data-blagajna-paketomat-spremi><?php esc_html_e( 'Spremi paketomat', 'farmaceut' ); ?></button>
		</div>
	</div>
</div>
