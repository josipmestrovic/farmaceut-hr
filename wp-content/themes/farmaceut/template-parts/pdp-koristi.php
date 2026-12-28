<?php
/**
 * Kratke koristi proizvoda.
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

$farmaceut_kratki = trim( (string) $farmaceut_proizvod->get_short_description() );
if ( '' === $farmaceut_kratki ) {
	return;
}
?>
<section class="pdp-koristi" aria-labelledby="pdp-koristi-naslov">
	<h2 class="pdp-koristi__naslov" id="pdp-koristi-naslov"><?php esc_html_e( 'O proizvodu', 'farmaceut' ); ?></h2>
	<div class="pdp-koristi__tekst">
		<?php echo wp_kses_post( wpautop( $farmaceut_kratki ) ); ?>
	</div>
</section>
