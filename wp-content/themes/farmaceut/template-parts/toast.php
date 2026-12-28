<?php
/**
 * Zajednički toast.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="preklop-toast" data-preklop-toast hidden role="status">
	<span class="preklop-toast__ikona"><?php farmaceut_ikona( 'check-circle-broken.svg', 18, 18 ); ?></span>
	<p class="preklop-toast__tekst" data-preklop-toast-tekst></p>
	<button class="preklop-toast__zatvori" type="button" data-preklop-toast-zatvori>
		<span class="preklop__zatvori-krug"><?php farmaceut_ikona( 'x-close.svg', 18, 18 ); ?></span>
		<span class="screen-reader-text"><?php esc_html_e( 'Zatvori', 'farmaceut' ); ?></span>
	</button>
</div>
