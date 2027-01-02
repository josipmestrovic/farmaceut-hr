<?php
/**
 * Objašnjenje zašto pouzeće nije dostupno uz paketomat.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="preklop preklop--dijalog preklop--uski" id="blagajna-pouzece" data-preklop hidden>
	<div class="preklop__sloj" data-preklop-zatvori></div>
	<div class="preklop__okvir" role="dialog" aria-modal="true" aria-labelledby="blagajna-pouzece-naslov" tabindex="-1">
		<div class="preklop__zaglavlje">
			<p class="preklop__naslov" id="blagajna-pouzece-naslov"><?php esc_html_e( 'Plaćanje pouzećem', 'farmaceut' ); ?></p>
			<button class="preklop__zatvori" type="button" data-preklop-zatvori>
				<span class="preklop__zatvori-krug"><?php farmaceut_ikona( 'x-close.svg', 18, 18 ); ?></span>
				<span class="screen-reader-text"><?php esc_html_e( 'Zatvori', 'farmaceut' ); ?></span>
			</button>
		</div>
		<div class="preklop__sadrzaj kosarica-dijalog">
			<p class="kosarica-dijalog__tekst"><?php esc_html_e( 'Plaćanje pouzećem nije moguće za dostavu na', 'farmaceut' ); ?> <strong><?php esc_html_e( 'GLS paketomat', 'farmaceut' ); ?></strong>.</p>
			<p class="kosarica-dijalog__tekst"><?php esc_html_e( 'Za plaćanje pouzećem odaberi', 'farmaceut' ); ?> <strong><?php esc_html_e( 'dostavu na kućnu adresu', 'farmaceut' ); ?></strong> <?php esc_html_e( 'ili plati drugom metodom za dostavu na paketomat.', 'farmaceut' ); ?></p>
			<button class="gumb" type="button" data-preklop-zatvori><?php esc_html_e( 'Razumijem', 'farmaceut' ); ?></button>
		</div>
	</div>
</div>
