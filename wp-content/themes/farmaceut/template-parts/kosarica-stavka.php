<?php
/**
 * Stavka košarice.
 *
 * @package Farmaceut
 *
 * @var array $args Template args.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$farmaceut_kljuc    = isset( $args['kljuc'] ) ? (string) $args['kljuc'] : '';
$farmaceut_stavka   = isset( $args['stavka'] ) && is_array( $args['stavka'] ) ? $args['stavka'] : array();
$farmaceut_proizvod = isset( $farmaceut_stavka['data'] ) && $farmaceut_stavka['data'] instanceof WC_Product ? $farmaceut_stavka['data'] : null;
if ( ! $farmaceut_proizvod || '' === $farmaceut_kljuc ) {
	return;
}

$farmaceut_kolicina   = isset( $farmaceut_stavka['quantity'] ) ? (int) $farmaceut_stavka['quantity'] : 1;
$farmaceut_roditelj   = $farmaceut_proizvod->get_parent_id() ? wc_get_product( $farmaceut_proizvod->get_parent_id() ) : $farmaceut_proizvod;
$farmaceut_naziv      = $farmaceut_roditelj instanceof WC_Product ? $farmaceut_roditelj->get_name() : $farmaceut_proizvod->get_name();
$farmaceut_url        = $farmaceut_roditelj instanceof WC_Product ? $farmaceut_roditelj->get_permalink() : $farmaceut_proizvod->get_permalink();
$farmaceut_zaliha     = farmaceut_kosarica_zaliha( $farmaceut_proizvod );
$farmaceut_jedinicna  = farmaceut_kosarica_cijena( $farmaceut_proizvod );
$farmaceut_redovna    = farmaceut_kosarica_cijena( $farmaceut_proizvod, 'regular' );
$farmaceut_linija     = $farmaceut_jedinicna * $farmaceut_kolicina;
$farmaceut_akcija     = $farmaceut_proizvod->is_on_sale() && $farmaceut_redovna > $farmaceut_jedinicna;
$farmaceut_varijacija = '';
if ( ! empty( $farmaceut_stavka['variation'] ) && is_array( $farmaceut_stavka['variation'] ) ) {
	$farmaceut_varijacija = wp_strip_all_tags( wc_get_formatted_variation( $farmaceut_stavka['variation'], true, false, true ) );
}
$farmaceut_promijeni = farmaceut_kosarica_moze_promijeniti( $farmaceut_proizvod );
$farmaceut_max       = farmaceut_pdp_max_kolicina( $farmaceut_proizvod );
$farmaceut_min       = farmaceut_pdp_min_kolicina( $farmaceut_proizvod );
$farmaceut_opcije    = '';
$farmaceut_atributi  = '';
if ( $farmaceut_promijeni && $farmaceut_roditelj instanceof WC_Product_Variable ) {
	$farmaceut_opcije = wp_json_encode( farmaceut_kartica_opcije_podaci( $farmaceut_roditelj ) );
	if ( ! empty( $farmaceut_stavka['variation'] ) && is_array( $farmaceut_stavka['variation'] ) ) {
		$farmaceut_atributi = wp_json_encode( $farmaceut_stavka['variation'] );
	}
}
?>
<article class="kosarica-stavka" data-kosarica-stavka data-kljuc="<?php echo esc_attr( $farmaceut_kljuc ); ?>" data-kolicina="<?php echo esc_attr( (string) $farmaceut_kolicina ); ?>" data-min="<?php echo esc_attr( (string) $farmaceut_min ); ?>" data-max="<?php echo esc_attr( (string) $farmaceut_max ); ?>">
	<a class="kosarica-stavka__veza" href="<?php echo esc_url( $farmaceut_url ); ?>">
		<span class="kosarica-stavka__medij"><?php echo wp_kses_post( $farmaceut_proizvod->get_image( 'woocommerce_thumbnail' ) ); ?></span>
		<span class="kosarica-stavka__opis">
			<span class="kosarica-stavka__naziv"><?php echo esc_html( $farmaceut_naziv ); ?></span>
			<span class="kosarica-zaliha kosarica-zaliha--<?php echo esc_attr( $farmaceut_zaliha['stanje'] ); ?>">
				<span class="kosarica-zaliha__tocka" aria-hidden="true"></span>
				<?php if ( 'niska' === $farmaceut_zaliha['stanje'] ) : ?>
					<span><?php esc_html_e( 'Zaliha: još', 'farmaceut' ); ?></span>
					<strong><?php echo esc_html( (string) $farmaceut_zaliha['broj'] . ' ' . farmaceut_pdp_mnozina_komada( (int) $farmaceut_zaliha['broj'] ) ); ?></strong>
				<?php else : ?>
					<span><?php echo esc_html( $farmaceut_zaliha['tekst'] ); ?></span>
				<?php endif; ?>
			</span>
			<span class="kosarica-stavka__cijene">
				<span class="kosarica-stavka__jedinicna">
					<?php
					echo esc_html(
						sprintf(
							/* translators: 1: quantity 2: unit price */
							__( '%1$d x %2$s', 'farmaceut' ),
							$farmaceut_kolicina,
							html_entity_decode( wp_strip_all_tags( wc_price( $farmaceut_jedinicna ) ), ENT_QUOTES, 'UTF-8' )
						)
					);
					?>
				</span>
				<span class="kosarica-stavka__iznosi">
					<span class="kosarica-stavka__cijena<?php echo $farmaceut_akcija ? ' kosarica-stavka__cijena--akcija' : ''; ?>"><?php echo wp_kses_post( wc_price( $farmaceut_linija ) ); ?></span>
					<?php if ( $farmaceut_akcija ) : ?>
						<span class="kosarica-stavka__stara"><?php echo wp_kses_post( wc_price( $farmaceut_redovna * $farmaceut_kolicina ) ); ?></span>
					<?php endif; ?>
				</span>
			</span>
		</span>
	</a>
	<div class="kosarica-stavka__kontrole">
		<?php if ( $farmaceut_promijeni ) : ?>
			<button class="kosarica-ikona" type="button" data-kosarica-promijeni data-kartica-opcije data-kartica-opcije-podaci="<?php echo esc_attr( (string) $farmaceut_opcije ); ?>" data-kosarica-atributi="<?php echo esc_attr( (string) $farmaceut_atributi ); ?>" data-kosarica-kljuc="<?php echo esc_attr( $farmaceut_kljuc ); ?>" data-kosarica-kolicina="<?php echo esc_attr( (string) $farmaceut_kolicina ); ?>">
				<span class="kosarica-ikona__krug kosarica-ikona__krug--cetvrt"><?php farmaceut_ikona( 'edit-05.svg', 18, 18 ); ?></span>
				<span class="screen-reader-text"><?php esc_html_e( 'Promijeni varijaciju', 'farmaceut' ); ?></span>
			</button>
		<?php endif; ?>
		<?php if ( '' !== $farmaceut_varijacija ) : ?>
			<p class="kosarica-stavka__varijacija"><?php echo esc_html( $farmaceut_varijacija ); ?></p>
		<?php else : ?>
			<p class="kosarica-stavka__varijacija"></p>
		<?php endif; ?>
		<div class="kosarica-kolicina">
			<button class="kosarica-kolicina__gumb" type="button" data-kosarica-ukloni aria-label="<?php esc_attr_e( 'Ukloni proizvod', 'farmaceut' ); ?>" <?php echo $farmaceut_kolicina <= $farmaceut_min ? '' : 'hidden'; ?>>
				<span class="kosarica-kolicina__krug"><?php farmaceut_ikona( 'trash-01.svg', 18, 18 ); ?></span>
			</button>
			<button class="kosarica-kolicina__gumb" type="button" data-kosarica-manje aria-label="<?php esc_attr_e( 'Smanji količinu', 'farmaceut' ); ?>" <?php echo $farmaceut_kolicina <= $farmaceut_min ? 'hidden' : ''; ?>>
				<span class="kosarica-kolicina__krug"><?php farmaceut_ikona( 'minus.svg', 20, 20 ); ?></span>
			</button>
			<button class="kosarica-kolicina__vrijednost" type="button" data-kosarica-picker aria-haspopup="dialog" aria-label="<?php esc_attr_e( 'Odaberi količinu', 'farmaceut' ); ?>">
				<?php echo esc_html( (string) $farmaceut_kolicina ); ?>
			</button>
			<button class="kosarica-kolicina__gumb" type="button" data-kosarica-vise aria-label="<?php esc_attr_e( 'Povećaj količinu', 'farmaceut' ); ?>" <?php disabled( $farmaceut_kolicina >= $farmaceut_max ); ?>>
				<span class="kosarica-kolicina__krug kosarica-kolicina__krug--vise"><?php farmaceut_ikona( 'plus.svg', 20, 20 ); ?></span>
			</button>
		</div>
	</div>
</article>
