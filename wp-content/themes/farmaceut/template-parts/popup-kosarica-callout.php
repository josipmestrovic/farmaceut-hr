<?php
/**
 * Poziv gostu da spremi košaricu prijavom.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="preklop preklop--dijalog preklop--uski" id="kosarica-callout" data-preklop data-kosarica-callout-popup hidden>
	<div class="preklop__sloj" data-preklop-zatvori></div>
	<div class="preklop__okvir" role="dialog" aria-modal="true" aria-labelledby="kosarica-callout-naslov" tabindex="-1">
		<div class="preklop__zaglavlje">
			<p class="preklop__naslov" id="kosarica-callout-naslov"><?php esc_html_e( 'Sačuvaj proizvode u košarici', 'farmaceut' ); ?></p>
			<button class="preklop__zatvori" type="button" data-preklop-zatvori>
				<span class="preklop__zatvori-krug"><?php farmaceut_ikona( 'x-close.svg', 18, 18 ); ?></span>
				<span class="screen-reader-text"><?php esc_html_e( 'Zatvori', 'farmaceut' ); ?></span>
			</button>
		</div>
		<div class="preklop__sadrzaj kosarica-dijalog">
			<div class="kosarica-dijalog__tekst">
				<p>
					<?php esc_html_e( 'Proizvodi su', 'farmaceut' ); ?>
					<strong><?php esc_html_e( 'privremeno spremljeni', 'farmaceut' ); ?></strong>.
				</p>
				<p>
					<strong><?php esc_html_e( 'Prijavi se', 'farmaceut' ); ?></strong>
					<?php esc_html_e( 'kako bi tvoja košarica ostala', 'farmaceut' ); ?>
					<strong><?php esc_html_e( 'trajno sačuvana', 'farmaceut' ); ?></strong>
					<?php esc_html_e( 'i dostupna na svim tvojim uređajima.', 'farmaceut' ); ?>
				</p>
			</div>
			<div class="kosarica-dijalog__akcije">
				<a class="gumb" href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>">
					<span><?php esc_html_e( 'Prijavi se', 'farmaceut' ); ?></span>
					<?php farmaceut_ikona( 'user-prijava.svg', 18, 18 ); ?>
				</a>
				<button class="gumb gumb--outline" type="button" data-preklop-zatvori><?php esc_html_e( 'Nastavi bez prijave', 'farmaceut' ); ?></button>
			</div>
		</div>
	</div>
</div>
