<?php
/**
 * Popup potvrde da je proizvod dodan u košaricu.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="dodano" data-dodano hidden>
	<div class="dodano__sloj" data-dodano-zatvori></div>
	<div class="dodano__okvir" role="dialog" aria-modal="true" aria-labelledby="dodano-naslov" tabindex="-1">
		<div class="dodano__zaglavlje">
			<p class="dodano__naslov" id="dodano-naslov">
				<?php farmaceut_ikona( 'check-circle.svg', 24, 24 ); ?>
				<span><?php esc_html_e( 'Dodano u košaricu', 'farmaceut' ); ?></span>
			</p>
			<button class="dodano__zatvori" type="button" data-dodano-zatvori>
				<span class="dodano__zatvori-krug"><?php farmaceut_ikona( 'x-close.svg', 18, 18 ); ?></span>
				<span class="screen-reader-text"><?php esc_html_e( 'Zatvori', 'farmaceut' ); ?></span>
			</button>
		</div>
		<div class="dodano__sadrzaj" data-dodano-sadrzaj></div>
	</div>
</div>
<div class="kosarica-toast" data-kosarica-toast hidden role="status">
	<span class="kosarica-toast__ikona"><?php farmaceut_ikona( 'check-circle-broken.svg', 18, 18 ); ?></span>
	<p class="kosarica-toast__tekst" data-kosarica-toast-tekst></p>
	<button class="kosarica-toast__zatvori" type="button" data-kosarica-toast-zatvori>
		<span class="dodano__zatvori-krug"><?php farmaceut_ikona( 'x-close.svg', 18, 18 ); ?></span>
		<span class="screen-reader-text"><?php esc_html_e( 'Zatvori', 'farmaceut' ); ?></span>
	</button>
</div>
<div class="opcije-kartice" data-opcije-kartice hidden>
	<div class="opcije-kartice__sloj" data-opcije-kartice-zatvori></div>
	<div class="opcije-kartice__okvir" role="dialog" aria-modal="true" aria-labelledby="opcije-kartice-naslov" tabindex="-1">
		<div class="dodano__zaglavlje">
			<p class="dodano__naslov" id="opcije-kartice-naslov"><?php esc_html_e( 'Izaberi varijantu', 'farmaceut' ); ?></p>
			<button class="dodano__zatvori" type="button" data-opcije-kartice-zatvori>
				<span class="dodano__zatvori-krug"><?php farmaceut_ikona( 'x-close.svg', 18, 18 ); ?></span>
				<span class="screen-reader-text"><?php esc_html_e( 'Zatvori', 'farmaceut' ); ?></span>
			</button>
		</div>
		<div class="opcije-kartice__tijelo" data-opcije-kartice-tijelo></div>
		<template data-opcija-minus><?php farmaceut_ikona( 'minus.svg', 20, 20 ); ?></template>
		<template data-opcija-plus><?php farmaceut_ikona( 'plus.svg', 20, 20 ); ?></template>
	</div>
</div>
