<?php
/**
 * Popup i padajući popis količine.
 *
 * @package Farmaceut
 *
 * @var array $args Template args.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$farmaceut_proizvod = isset( $args['proizvod'] ) && $args['proizvod'] instanceof WC_Product ? $args['proizvod'] : null;
if ( ! $farmaceut_proizvod ) {
	return;
}

$farmaceut_izvor  = $farmaceut_proizvod->is_type( 'variable' ) ? farmaceut_kartica_proizvod_cijene( $farmaceut_proizvod ) : $farmaceut_proizvod;
$farmaceut_max    = farmaceut_pdp_max_kolicina( $farmaceut_izvor );
$farmaceut_min    = farmaceut_pdp_min_kolicina( $farmaceut_izvor );
$farmaceut_zaliha = farmaceut_pdp_zaliha( $farmaceut_izvor );
$farmaceut_niska  = 'niska' === $farmaceut_zaliha['stanje'];
?>
<div class="pdp-picker" id="pdp-glavna-picker" data-pdp-picker hidden>
	<div class="pdp-picker__sloj" data-pdp-picker-zatvori></div>
	<div class="pdp-picker__okvir" role="dialog" aria-modal="true" aria-labelledby="pdp-picker-naslov">
		<div class="pdp-picker__zaglavlje">
			<p class="pdp-picker__naslov" id="pdp-picker-naslov"><?php esc_html_e( 'Odaberi količinu', 'farmaceut' ); ?></p>
			<button type="button" class="pdp-picker__zatvori" data-pdp-picker-zatvori aria-label="<?php esc_attr_e( 'Zatvori', 'farmaceut' ); ?>">
				<span class="pdp-picker__zatvori-krug"><?php farmaceut_ikona( 'x-close.svg', 18, 18 ); ?></span>
			</button>
		</div>
		<div class="pdp-picker__popis" data-pdp-picker-popis role="listbox" aria-label="<?php esc_attr_e( 'Količina', 'farmaceut' ); ?>">
			<?php for ( $farmaceut_i = $farmaceut_min; $farmaceut_i <= $farmaceut_max; $farmaceut_i++ ) : ?>
				<button type="button" class="pdp-picker__red<?php echo $farmaceut_min === $farmaceut_i ? ' pdp-picker__red--odabrano' : ''; ?>" role="option" data-pdp-picker-opcija="<?php echo esc_attr( (string) $farmaceut_i ); ?>" aria-selected="<?php echo $farmaceut_min === $farmaceut_i ? 'true' : 'false'; ?>">
					<span class="pdp-picker__radio" aria-hidden="true"></span>
					<span><?php echo esc_html( (string) $farmaceut_i ); ?></span>
				</button>
			<?php endfor; ?>
		</div>
		<p class="pdp-picker__zaliha" data-pdp-picker-zaliha <?php echo $farmaceut_niska ? '' : 'hidden'; ?>>
			<?php echo esc_html( $farmaceut_zaliha['tekst'] ); ?>
		</p>
	</div>
</div>
