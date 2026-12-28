<?php
/**
 * Detalji narudžbe na mobilnom.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$farmaceut_sazetak = farmaceut_kosarica_sazetak();
?>
<div class="preklop preklop--sheet" id="kosarica-detalji" data-preklop data-kosarica-detalji-popup hidden>
	<div class="preklop__sloj" data-preklop-zatvori></div>
	<div class="preklop__okvir" role="dialog" aria-modal="true" aria-labelledby="kosarica-detalji-naslov" tabindex="-1">
		<div class="preklop__zaglavlje">
			<p class="preklop__naslov" id="kosarica-detalji-naslov"><?php esc_html_e( 'Detalji narudžbe', 'farmaceut' ); ?></p>
			<button class="preklop__zatvori" type="button" data-preklop-zatvori>
				<span class="preklop__zatvori-krug"><?php farmaceut_ikona( 'x-close.svg', 18, 18 ); ?></span>
				<span class="screen-reader-text"><?php esc_html_e( 'Zatvori', 'farmaceut' ); ?></span>
			</button>
		</div>
		<div class="kosarica-detalji" data-kosarica-detalji-sadrzaj>
			<?php get_template_part( 'template-parts/kosarica-sazetak', null, array( 'sazetak' => $farmaceut_sazetak ) ); ?>
		</div>
	</div>
</div>
