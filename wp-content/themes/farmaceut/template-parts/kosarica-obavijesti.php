<?php
/**
 * Obavijesti o dostavi na košarici.
 *
 * @package Farmaceut
 *
 * @var array $args Template args.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$farmaceut_raspon = isset( $args['raspon'] ) ? (string) $args['raspon'] : '';
$farmaceut_rok    = isset( $args['rok'] ) && is_array( $args['rok'] ) ? $args['rok'] : null;
?>
<?php if ( '' !== $farmaceut_raspon ) : ?>
	<p class="kosarica-poruka kosarica-poruka--dostava">
		<?php farmaceut_ikona( 'kosarica-dostava.svg', 24, 24 ); ?>
		<span>
			<span><?php esc_html_e( 'Očekivana dostava:', 'farmaceut' ); ?></span>
			<strong><?php echo esc_html( $farmaceut_raspon ); ?></strong>
		</span>
	</p>
<?php endif; ?>
<?php if ( is_array( $farmaceut_rok ) ) : ?>
	<p
		class="kosarica-poruka kosarica-poruka--rok"
		data-rok
		data-rok-kraj="<?php echo esc_attr( (string) (int) $farmaceut_rok['kraj'] ); ?>"
		data-rok-sada="<?php echo esc_attr( (string) (int) $farmaceut_rok['sada'] ); ?>"
	>
		<?php farmaceut_ikona( 'kosarica-rok.svg', 24, 24 ); ?>
		<span>
			<span><?php esc_html_e( 'Naruči unutar', 'farmaceut' ); ?></span>
			<strong data-rok-tekst aria-live="off"><?php echo esc_html( (string) $farmaceut_rok['tekst'] ); ?></strong>
			<span><?php esc_html_e( 'i šaljemo već danas!', 'farmaceut' ); ?></span>
			<span class="screen-reader-text" data-rok-najava aria-live="polite"></span>
		</span>
	</p>
<?php endif; ?>
