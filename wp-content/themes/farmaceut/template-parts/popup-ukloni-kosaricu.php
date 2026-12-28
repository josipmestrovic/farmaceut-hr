<?php
/**
 * Potvrda pražnjenja košarice.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="preklop preklop--dijalog preklop--uski" id="ukloni-kosaricu" data-preklop data-ukloni-kosaricu hidden>
	<div class="preklop__sloj" data-preklop-zatvori></div>
	<div class="preklop__okvir" role="dialog" aria-modal="true" aria-labelledby="ukloni-kosaricu-naslov" tabindex="-1">
		<div class="preklop__zaglavlje">
			<p class="preklop__naslov" id="ukloni-kosaricu-naslov"><?php esc_html_e( 'Ukloni sve proizvode', 'farmaceut' ); ?></p>
			<button class="preklop__zatvori" type="button" data-preklop-zatvori>
				<span class="preklop__zatvori-krug"><?php farmaceut_ikona( 'x-close.svg', 18, 18 ); ?></span>
				<span class="screen-reader-text"><?php esc_html_e( 'Zatvori', 'farmaceut' ); ?></span>
			</button>
		</div>
		<div class="preklop__sadrzaj kosarica-dijalog">
			<p class="kosarica-dijalog__tekst">
				<?php esc_html_e( 'Želiš li ukloniti', 'farmaceut' ); ?>
				<strong><?php esc_html_e( 'sve proizvode iz košarice', 'farmaceut' ); ?></strong>?
			</p>
			<div class="kosarica-dijalog__akcije">
				<button class="gumb" type="button" data-kosarica-isprazni-potvrda><?php esc_html_e( 'Ukloni sve', 'farmaceut' ); ?></button>
				<button class="gumb gumb--outline" type="button" data-preklop-zatvori><?php esc_html_e( 'Zadrži proizvode', 'farmaceut' ); ?></button>
			</div>
		</div>
	</div>
</div>
