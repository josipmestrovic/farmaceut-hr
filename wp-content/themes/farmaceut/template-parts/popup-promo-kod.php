<?php
/**
 * Unos i potvrda koda za popust.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$farmaceut_kupon = '';
if ( function_exists( 'WC' ) && WC()->cart ) {
	$farmaceut_kodovi = WC()->cart->get_applied_coupons();
	$farmaceut_kupon  = $farmaceut_kodovi ? (string) $farmaceut_kodovi[0] : '';
}
?>
<div class="preklop preklop--dijalog preklop--uski" id="promo-kod" data-preklop data-promo-kod hidden>
	<div class="preklop__sloj" data-preklop-zatvori></div>
	<div class="preklop__okvir" role="dialog" aria-modal="true" aria-labelledby="promo-kod-naslov" tabindex="-1">
		<div class="preklop__zaglavlje">
			<p class="preklop__naslov" id="promo-kod-naslov"><?php esc_html_e( 'Kod za popust', 'farmaceut' ); ?></p>
			<button class="preklop__zatvori" type="button" data-preklop-zatvori>
				<span class="preklop__zatvori-krug"><?php farmaceut_ikona( 'x-close.svg', 18, 18 ); ?></span>
				<span class="screen-reader-text"><?php esc_html_e( 'Zatvori', 'farmaceut' ); ?></span>
			</button>
		</div>
		<div class="preklop__sadrzaj kosarica-dijalog" data-promo-unos <?php echo '' !== $farmaceut_kupon ? 'hidden' : ''; ?>>
			<p class="kosarica-dijalog__pomoc"><?php esc_html_e( 'Upiši kod i ostvari popust. Moguće je iskoristiti jedan kod po narudžbi.', 'farmaceut' ); ?></p>
			<form class="kosarica-kupon" data-promo-forma>
				<label class="screen-reader-text" for="promo-kod-polje"><?php esc_html_e( 'Kod za popust', 'farmaceut' ); ?></label>
				<input id="promo-kod-polje" class="kosarica-kupon__polje" type="text" name="kupon" placeholder="<?php esc_attr_e( 'npr. ZIMA20', 'farmaceut' ); ?>" autocomplete="off">
				<button class="kosarica-kupon__gumb" type="submit">
					<span class="kosarica-kupon__krug"><?php farmaceut_ikona( 'arrow-newsletter.svg', 24, 24 ); ?></span>
					<span class="screen-reader-text"><?php esc_html_e( 'Primijeni kod', 'farmaceut' ); ?></span>
				</button>
			</form>
			<p class="kosarica-dijalog__greska" data-promo-greska hidden></p>
			<button class="gumb gumb--outline" type="button" data-preklop-zatvori><?php esc_html_e( 'Odustani', 'farmaceut' ); ?></button>
		</div>
		<div class="preklop__sadrzaj kosarica-dijalog" data-promo-uspjeh <?php echo '' === $farmaceut_kupon ? 'hidden' : ''; ?>>
			<p class="kosarica-dijalog__pomoc"><?php esc_html_e( 'Popust je uračunat u tvoju košaricu.', 'farmaceut' ); ?></p>
			<p class="kosarica-kupon-uspjeh">
				<span>
					<?php esc_html_e( 'Kod', 'farmaceut' ); ?>
					<strong data-promo-kod-tekst><?php echo esc_html( strtoupper( $farmaceut_kupon ) ); ?></strong>
					<?php esc_html_e( 'je primijenjen.', 'farmaceut' ); ?>
				</span>
				<button class="kosarica-ikona" type="button" data-promo-ukloni>
					<span class="kosarica-ikona__krug"><?php farmaceut_ikona( 'trash-01.svg', 18, 18 ); ?></span>
					<span class="screen-reader-text"><?php esc_html_e( 'Ukloni kod', 'farmaceut' ); ?></span>
				</button>
			</p>
			<button class="gumb" type="button" data-preklop-zatvori><?php esc_html_e( 'Nastavi s kupnjom', 'farmaceut' ); ?></button>
		</div>
	</div>
</div>
