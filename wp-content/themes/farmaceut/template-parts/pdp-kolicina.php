<?php
/**
 * Birač količine.
 *
 * @package Farmaceut
 *
 * @var array $args Template args.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$farmaceut_max = isset( $args['max'] ) ? max( 1, (int) $args['max'] ) : 10;
$farmaceut_min = isset( $args['min'] ) ? max( 1, (int) $args['min'] ) : 1;
$farmaceut_id  = isset( $args['id'] ) ? (string) $args['id'] : 'pdp';
?>
<div class="pdp-kolicina" data-pdp-kolicina data-min="<?php echo esc_attr( (string) $farmaceut_min ); ?>" data-max="<?php echo esc_attr( (string) $farmaceut_max ); ?>">
	<button type="button" class="pdp-kolicina__gumb" data-pdp-kolicina-manje aria-label="<?php esc_attr_e( 'Smanji količinu', 'farmaceut' ); ?>">
		<span class="pdp-kolicina__ikona pdp-kolicina__ikona--manje"><?php farmaceut_ikona( 'minus.svg', 20, 20 ); ?></span>
	</button>
	<button type="button" class="pdp-kolicina__vrijednost" data-pdp-kolicina-otvori aria-haspopup="dialog" aria-expanded="false" aria-controls="<?php echo esc_attr( $farmaceut_id ); ?>-picker">
		<span data-pdp-kolicina-broj><?php echo esc_html( (string) $farmaceut_min ); ?></span>
	</button>
	<button type="button" class="pdp-kolicina__gumb" data-pdp-kolicina-vise aria-label="<?php esc_attr_e( 'Povećaj količinu', 'farmaceut' ); ?>">
		<span class="pdp-kolicina__ikona pdp-kolicina__ikona--vise"><?php farmaceut_ikona( 'plus.svg', 20, 20 ); ?></span>
	</button>
</div>
