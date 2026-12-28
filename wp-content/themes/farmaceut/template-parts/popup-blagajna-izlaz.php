<?php
/**
 * Potvrda izlaska s blagajne.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="preklop preklop--dijalog preklop--uski" id="blagajna-izlaz" data-preklop data-blagajna-izlaz-popup hidden>
	<div class="preklop__sloj" data-preklop-zatvori></div>
	<div class="preklop__okvir" role="dialog" aria-modal="true" aria-labelledby="blagajna-izlaz-naslov" tabindex="-1">
		<div class="preklop__zaglavlje">
			<p class="preklop__naslov" id="blagajna-izlaz-naslov"><?php esc_html_e( 'Prekid narudžbe', 'farmaceut' ); ?></p>
			<button class="preklop__zatvori" type="button" data-preklop-zatvori>
				<span class="preklop__zatvori-krug"><?php farmaceut_ikona( 'x-close.svg', 18, 18 ); ?></span>
				<span class="screen-reader-text"><?php esc_html_e( 'Zatvori', 'farmaceut' ); ?></span>
			</button>
		</div>
		<div class="preklop__sadrzaj kosarica-dijalog">
			<p class="kosarica-dijalog__tekst"><?php esc_html_e( 'Želiš li napustiti blagajnu?', 'farmaceut' ); ?></p>
			<p class="kosarica-dijalog__tekst"><?php esc_html_e( 'Artikli ostaju u tvojoj košarici, no uneseni podaci za dostavu i plaćanje neće biti spremljeni.', 'farmaceut' ); ?></p>
			<div class="kosarica-dijalog__akcije">
				<a class="gumb" href="<?php echo esc_url( farmaceut_url_kosarice() ); ?>"><?php esc_html_e( 'Napusti blagajnu', 'farmaceut' ); ?></a>
				<button class="gumb gumb--outline" type="button" data-preklop-zatvori><?php esc_html_e( 'Ostani na blagajni', 'farmaceut' ); ?></button>
			</div>
		</div>
	</div>
</div>
