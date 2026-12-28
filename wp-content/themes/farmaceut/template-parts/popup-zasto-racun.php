<?php
/**
 * Popup prednosti korisničkog računa.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="preklop preklop--dijalog" id="zasto-racun" data-preklop data-zasto-racun-popup hidden>
	<div class="preklop__sloj" data-preklop-zatvori></div>
	<div class="preklop__okvir" role="dialog" aria-modal="true" aria-labelledby="zasto-racun-naslov" tabindex="-1">
		<div class="preklop__zaglavlje">
			<p class="preklop__naslov" id="zasto-racun-naslov"><?php esc_html_e( 'Prednosti korisničkog računa', 'farmaceut' ); ?></p>
			<button class="preklop__zatvori" type="button" data-preklop-zatvori>
				<span class="preklop__zatvori-krug"><?php farmaceut_ikona( 'x-close.svg', 18, 18 ); ?></span>
				<span class="screen-reader-text"><?php esc_html_e( 'Zatvori', 'farmaceut' ); ?></span>
			</button>
		</div>
		<div class="preklop__sadrzaj zasto-racun">
			<div class="zasto-racun__tekst">
				<p>
					<?php esc_html_e( 'Korisnički račun omogućuje ti', 'farmaceut' ); ?>
					<strong><?php esc_html_e( 'bržu i jednostavniju kupnju', 'farmaceut' ); ?></strong>
					<?php esc_html_e( 'jer ne moraš svaki put iznova unositi podatke za dostavu.', 'farmaceut' ); ?>
				</p>
				<p>
					<?php esc_html_e( 'Na jednom mjestu možeš', 'farmaceut' ); ?>
					<strong><?php esc_html_e( 'pratiti status svojih narudžbi i nagrada', 'farmaceut' ); ?></strong>.
				</p>
				<p>
					<?php esc_html_e( 'Tvoja košarica i lista želja', 'farmaceut' ); ?>
					<strong><?php esc_html_e( 'ostaju spremljene', 'farmaceut' ); ?></strong>
					<?php esc_html_e( 'za sljedeći posjet.', 'farmaceut' ); ?>
				</p>
			</div>
			<button class="gumb zasto-racun__nastavi" type="button" data-preklop-zatvori><?php esc_html_e( 'Nastavi prijavu', 'farmaceut' ); ?></button>
		</div>
	</div>
</div>
