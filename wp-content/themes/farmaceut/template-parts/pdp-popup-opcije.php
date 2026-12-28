<?php
/**
 * Popup za odabir varijante.
 *
 * @package Farmaceut
 *
 * @var array $args Template args.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$farmaceut_proizvod = isset( $args['proizvod'] ) && $args['proizvod'] instanceof WC_Product_Variable ? $args['proizvod'] : null;
if ( ! $farmaceut_proizvod ) {
	return;
}

$farmaceut_grupe  = farmaceut_pdp_opcije_varijacija( $farmaceut_proizvod );
$farmaceut_izvor  = farmaceut_kartica_proizvod_cijene( $farmaceut_proizvod );
$farmaceut_zaliha = farmaceut_pdp_zaliha( $farmaceut_proizvod );
$farmaceut_max    = farmaceut_pdp_max_kolicina( $farmaceut_izvor );
$farmaceut_min    = farmaceut_pdp_min_kolicina( $farmaceut_izvor );
?>
<div class="pdp-opcije-popup" id="pdp-opcije-popup" data-pdp-opcije-popup hidden>
	<div class="pdp-opcije-popup__sloj" data-pdp-opcije-zatvori></div>
	<div class="pdp-opcije-popup__okvir" role="dialog" aria-modal="true" aria-labelledby="pdp-opcije-popup-naslov">
		<div class="pdp-opcije-popup__zaglavlje">
			<p class="pdp-opcije-popup__naslov" id="pdp-opcije-popup-naslov"><?php esc_html_e( 'Izaberi varijantu', 'farmaceut' ); ?></p>
			<button type="button" class="pdp-picker__zatvori" data-pdp-opcije-zatvori aria-label="<?php esc_attr_e( 'Zatvori', 'farmaceut' ); ?>">
				<span class="pdp-picker__zatvori-krug"><?php farmaceut_ikona( 'x-close.svg', 18, 18 ); ?></span>
			</button>
		</div>
		<div class="pdp-opcije-popup__tijelo">
			<?php
			get_template_part(
				'template-parts/pdp-cipovi',
				null,
				array(
					'grupe' => $farmaceut_grupe,
					'mreza' => true,
				)
			);
			?>
			<div class="pdp-zaliha pdp-zaliha--<?php echo esc_attr( $farmaceut_zaliha['stanje'] ); ?>" data-pdp-zaliha-popup>
				<span class="pdp-zaliha__tocka" aria-hidden="true"></span>
				<p class="pdp-zaliha__tekst"><?php echo esc_html( $farmaceut_zaliha['tekst'] ); ?></p>
			</div>
			<div class="pdp-opcije-popup__kupnja">
				<p class="pdp-opcije-popup__ukupno">
					<span><?php esc_html_e( 'Ukupno:', 'farmaceut' ); ?></span>
					<span data-pdp-popup-cijena><?php echo wp_kses_post( wc_price( (float) $farmaceut_izvor->get_price() ) ); ?></span>
				</p>
				<?php
				get_template_part(
					'template-parts/pdp-kolicina',
					null,
					array(
						'min' => $farmaceut_min,
						'max' => $farmaceut_max,
						'id'  => 'pdp-popup',
					)
				);
				?>
			</div>
			<button type="button" class="pdp-dodaj pdp-opcije-popup__dodaj" data-pdp-popup-dodaj>
				<span class="pdp-dodaj__tekst"><?php esc_html_e( 'Dodaj u košaricu', 'farmaceut' ); ?></span>
				<?php farmaceut_ikona( 'shopping-cart-01.svg', 18, 18 ); ?>
			</button>
		</div>
	</div>
</div>
