<?php
/**
 * Poziv gostu da spremi listu želja prijavom.
 *
 * @package Farmaceut_Wishlist
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$farmaceut_wishlist_prijava = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : wp_login_url();
?>
<div class="preklop preklop--dijalog preklop--uski" id="lista-zelja-callout" data-preklop data-zelja-callout-popup hidden>
	<div class="preklop__sloj" data-preklop-zatvori></div>
	<div class="preklop__okvir" role="dialog" aria-modal="true" aria-labelledby="lista-zelja-callout-naslov" tabindex="-1">
		<div class="preklop__zaglavlje">
			<p class="preklop__naslov" id="lista-zelja-callout-naslov"><?php esc_html_e( 'Sačuvaj svoju listu želja', 'farmaceut-wishlist' ); ?></p>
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
			<div class="lista-zelja-dijalog__tekst">
				<p>
					<?php esc_html_e( 'Proizvodi su', 'farmaceut-wishlist' ); ?>
					<strong><?php esc_html_e( 'privremeno spremljeni', 'farmaceut-wishlist' ); ?></strong>.
				</p>
				<p>
					<strong><?php esc_html_e( 'Prijavi se', 'farmaceut-wishlist' ); ?></strong>
					<?php esc_html_e( 'kako bi tvoja lista ostala', 'farmaceut-wishlist' ); ?>
					<strong><?php esc_html_e( 'trajno sačuvana', 'farmaceut-wishlist' ); ?></strong>
					<?php esc_html_e( 'i dostupna na svim tvojim uređajima.', 'farmaceut-wishlist' ); ?>
				</p>
			</div>
			<div class="lista-zelja-dijalog__akcije">
				<a class="gumb" href="<?php echo esc_url( $farmaceut_wishlist_prijava ); ?>">
					<span><?php esc_html_e( 'Prijavi se', 'farmaceut-wishlist' ); ?></span>
					<?php
					if ( function_exists( 'farmaceut_ikona' ) ) {
						farmaceut_ikona( 'user-prijava.svg', 18, 18 );
					}
					?>
				</a>
				<button class="gumb gumb--outline" type="button" data-preklop-zatvori><?php esc_html_e( 'Nastavi bez prijave', 'farmaceut-wishlist' ); ?></button>
			</div>
		</div>
	</div>
</div>
