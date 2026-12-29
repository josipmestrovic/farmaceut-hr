<?php
/**
 * Potvrda brisanja liste želja.
 *
 * @package Farmaceut_Wishlist
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="preklop preklop--dijalog preklop--uski" id="ukloni-listu-zelja" data-preklop data-zelja-ukloni-popup hidden>
	<div class="preklop__sloj" data-preklop-zatvori></div>
	<div class="preklop__okvir" role="dialog" aria-modal="true" aria-labelledby="ukloni-listu-zelja-naslov" tabindex="-1">
		<div class="preklop__zaglavlje">
			<p class="preklop__naslov" id="ukloni-listu-zelja-naslov"><?php esc_html_e( 'Ukloni sve proizvode', 'farmaceut-wishlist' ); ?></p>
			<button class="preklop__zatvori" type="button" data-preklop-zatvori>
				<span class="preklop__zatvori-krug">
					<?php
					if ( function_exists( 'farmaceut_ikona' ) ) {
						farmaceut_ikona( 'x-close.svg', 18, 18 );
					}
					?>
				</span>
				<span class="screen-reader-text"><?php esc_html_e( 'Zatvori', 'farmaceut-wishlist' ); ?></span>
			</button>
		</div>
		<div class="preklop__sadrzaj lista-zelja-dijalog">
			<p class="lista-zelja-dijalog__tekst">
				<?php esc_html_e( 'Želiš li ukloniti', 'farmaceut-wishlist' ); ?>
				<strong><?php esc_html_e( 'sve proizvode s liste želja', 'farmaceut-wishlist' ); ?></strong>?
			</p>
			<div class="lista-zelja-dijalog__akcije">
				<button class="gumb" type="button" data-zelja-isprazni-potvrda><?php esc_html_e( 'Ukloni sve', 'farmaceut-wishlist' ); ?></button>
				<button class="gumb gumb--outline" type="button" data-preklop-zatvori><?php esc_html_e( 'Zadrži proizvode', 'farmaceut-wishlist' ); ?></button>
			</div>
		</div>
	</div>
</div>
