<?php
/**
 * Proizvodi na blagajni.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="preklop preklop--sheet" id="blagajna-proizvodi" data-preklop data-blagajna-proizvodi-popup hidden>
	<div class="preklop__sloj" data-preklop-zatvori></div>
	<div class="preklop__okvir" role="dialog" aria-modal="true" aria-labelledby="blagajna-proizvodi-naslov" tabindex="-1">
		<div class="preklop__zaglavlje">
			<p class="preklop__naslov" id="blagajna-proizvodi-naslov"><?php esc_html_e( 'Proizvodi za kupnju', 'farmaceut' ); ?></p>
			<button class="preklop__zatvori" type="button" data-preklop-zatvori>
				<span class="preklop__zatvori-krug"><?php farmaceut_ikona( 'x-close.svg', 18, 18 ); ?></span>
				<span class="screen-reader-text"><?php esc_html_e( 'Zatvori', 'farmaceut' ); ?></span>
			</button>
		</div>
		<?php echo farmaceut_blagajna_proizvodi_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup je escapan u helperu. ?>
	</div>
</div>
