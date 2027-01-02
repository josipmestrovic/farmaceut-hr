<?php
/**
 * Birač GLS paketomata i ParcelShopa.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$farmaceut_mjesta = class_exists( 'Farmaceut_Dostava_Paketomati' ) ? Farmaceut_Dostava_Paketomati::svi() : array();
?>
<div class="preklop preklop--dijalog preklop--uski" id="blagajna-paketomat" data-preklop hidden>
	<div class="preklop__sloj" data-preklop-zatvori></div>
	<div class="preklop__okvir" role="dialog" aria-modal="true" aria-labelledby="blagajna-paketomat-naslov" tabindex="-1">
		<div class="preklop__zaglavlje">
			<p class="preklop__naslov" id="blagajna-paketomat-naslov"><?php esc_html_e( 'Odaberi paketomat', 'farmaceut' ); ?></p>
			<button class="preklop__zatvori" type="button" data-preklop-zatvori>
				<span class="preklop__zatvori-krug"><?php farmaceut_ikona( 'x-close.svg', 18, 18 ); ?></span>
				<span class="screen-reader-text"><?php esc_html_e( 'Zatvori', 'farmaceut' ); ?></span>
			</button>
		</div>
		<div class="preklop__sadrzaj kosarica-dijalog">
			<label class="polje">
				<span class="polje__natpis"><?php esc_html_e( 'Pretraži paketomat ili ParcelShop', 'farmaceut' ); ?></span>
				<input class="polje__unos" type="search" data-blagajna-paketomat-pretraga autocomplete="off">
			</label>
			<ul class="blagajna-paketomat-popis" data-blagajna-paketomat-popis></ul>
			<p class="kosarica-dijalog__tekst" data-blagajna-paketomat-prazno hidden><?php esc_html_e( 'Nema paketomata za tu pretragu.', 'farmaceut' ); ?></p>
			<noscript>
				<label class="polje">
					<span class="polje__natpis"><?php esc_html_e( 'Paketomat', 'farmaceut' ); ?></span>
					<select class="polje__unos" name="farmaceut_paketomat_id" form="checkout" data-blagajna-paketomat-bez-js>
						<option value=""><?php esc_html_e( 'Odaberi paketomat', 'farmaceut' ); ?></option>
						<?php foreach ( $farmaceut_mjesta as $farmaceut_mjesto ) : ?>
							<option value="<?php echo esc_attr( (string) $farmaceut_mjesto['id'] ); ?>" <?php selected( farmaceut_blagajna_paketomat_id(), (string) $farmaceut_mjesto['id'] ); ?>>
								<?php echo esc_html( Farmaceut_Dostava_Paketomati::prikaz( $farmaceut_mjesto ) ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</label>
			</noscript>
		</div>
	</div>
</div>
