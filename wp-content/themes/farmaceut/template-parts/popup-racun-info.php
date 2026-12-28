<?php
/**
 * Napomene za adrese i podatke računa.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$farmaceut_korisnik = wp_get_current_user();
$farmaceut_adrese   = '' === (string) get_user_meta( $farmaceut_korisnik->ID, 'billing_address_1', true ) || '' === (string) get_user_meta( $farmaceut_korisnik->ID, 'shipping_address_1', true );
$farmaceut_podaci   = '' === (string) $farmaceut_korisnik->first_name || '' === (string) $farmaceut_korisnik->last_name;
?>
<div class="preklop preklop--dijalog preklop--uski" id="racun-adrese-info" data-preklop hidden>
	<div class="preklop__sloj" data-preklop-zatvori></div>
	<div class="preklop__okvir" role="dialog" aria-modal="true" aria-labelledby="racun-adrese-info-naslov" tabindex="-1">
		<div class="preklop__zaglavlje">
			<p class="preklop__naslov" id="racun-adrese-info-naslov"><?php esc_html_e( 'Napomene', 'farmaceut' ); ?></p>
			<button class="preklop__zatvori" type="button" data-preklop-zatvori>
				<span class="preklop__zatvori-krug"><?php farmaceut_ikona( 'x-close.svg', 18, 18 ); ?></span>
				<span class="screen-reader-text"><?php esc_html_e( 'Zatvori', 'farmaceut' ); ?></span>
			</button>
		</div>
		<div class="preklop__sadrzaj racun-napomene">
			<?php if ( $farmaceut_adrese ) : ?>
				<p><?php farmaceut_ikona( 'info-circle.svg', 18, 18 ); ?> <?php esc_html_e( 'Tvoji podaci o adresi nisu potpuni.', 'farmaceut' ); ?></p>
			<?php endif; ?>
			<p><?php farmaceut_ikona( 'info-circle.svg', 18, 18 ); ?> <?php esc_html_e( 'Navedene adrese će biti korištene na blagajni.', 'farmaceut' ); ?></p>
		</div>
	</div>
</div>
<div class="preklop preklop--dijalog preklop--uski" id="racun-podaci-info" data-preklop hidden>
	<div class="preklop__sloj" data-preklop-zatvori></div>
	<div class="preklop__okvir" role="dialog" aria-modal="true" aria-labelledby="racun-podaci-info-naslov" tabindex="-1">
		<div class="preklop__zaglavlje">
			<p class="preklop__naslov" id="racun-podaci-info-naslov"><?php esc_html_e( 'Napomene', 'farmaceut' ); ?></p>
			<button class="preklop__zatvori" type="button" data-preklop-zatvori>
				<span class="preklop__zatvori-krug"><?php farmaceut_ikona( 'x-close.svg', 18, 18 ); ?></span>
				<span class="screen-reader-text"><?php esc_html_e( 'Zatvori', 'farmaceut' ); ?></span>
			</button>
		</div>
		<div class="preklop__sadrzaj racun-napomene">
			<?php if ( $farmaceut_podaci ) : ?>
				<p><?php farmaceut_ikona( 'info-circle.svg', 18, 18 ); ?> <?php esc_html_e( 'Trenutačno nemaš spremljenih podataka za račun.', 'farmaceut' ); ?></p>
			<?php endif; ?>
			<p><?php farmaceut_ikona( 'info-circle.svg', 18, 18 ); ?> <?php esc_html_e( 'Spremljeni podaci o računu primijenit će se na blagajni.', 'farmaceut' ); ?></p>
		</div>
	</div>
</div>
