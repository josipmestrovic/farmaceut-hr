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
<div class="preklop preklop--sheet dodano" data-preklop data-dodano hidden>
	<div class="preklop__sloj" data-preklop-zatvori data-dodano-zatvori></div>
	<div class="preklop__okvir dodano__okvir" role="dialog" aria-modal="true" aria-labelledby="dodano-naslov" tabindex="-1">
		<div class="preklop__zaglavlje dodano__zaglavlje">
			<p class="preklop__naslov dodano__naslov" id="dodano-naslov">
				<?php farmaceut_ikona( 'check-circle.svg', 24, 24 ); ?>
				<span><?php esc_html_e( 'Dodano u košaricu', 'farmaceut' ); ?></span>
			</p>
			<button class="preklop__zatvori dodano__zatvori" type="button" data-preklop-zatvori data-dodano-zatvori>
				<span class="preklop__zatvori-krug dodano__zatvori-krug"><?php farmaceut_ikona( 'x-close.svg', 18, 18 ); ?></span>
				<span class="screen-reader-text"><?php esc_html_e( 'Zatvori', 'farmaceut' ); ?></span>
			</button>
		</div>
		<div class="dodano__sadrzaj" data-dodano-sadrzaj></div>
	</div>
</div>
<div class="preklop preklop--sheet opcije-kartice" data-preklop data-opcije-kartice hidden>
	<div class="preklop__sloj" data-preklop-zatvori data-opcije-kartice-zatvori></div>
	<div class="preklop__okvir opcije-kartice__okvir" role="dialog" aria-modal="true" aria-labelledby="opcije-kartice-naslov" tabindex="-1">
		<div class="preklop__zaglavlje dodano__zaglavlje">
			<p class="preklop__naslov dodano__naslov" id="opcije-kartice-naslov"><?php esc_html_e( 'Izaberi varijantu', 'farmaceut' ); ?></p>
			<button class="preklop__zatvori dodano__zatvori" type="button" data-preklop-zatvori data-opcije-kartice-zatvori>
				<span class="preklop__zatvori-krug dodano__zatvori-krug"><?php farmaceut_ikona( 'x-close.svg', 18, 18 ); ?></span>
				<span class="screen-reader-text"><?php esc_html_e( 'Zatvori', 'farmaceut' ); ?></span>
			</button>
		</div>
		<div class="opcije-kartice__tijelo" data-opcije-kartice-tijelo></div>
		<template data-opcija-minus><?php farmaceut_ikona( 'minus.svg', 20, 20 ); ?></template>
		<template data-opcija-plus><?php farmaceut_ikona( 'plus.svg', 20, 20 ); ?></template>
	</div>
</div>
