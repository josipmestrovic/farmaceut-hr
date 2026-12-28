<?php
/**
 * Blok brenda. Skriva se kad brend nema opis.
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

$farmaceut_brend     = farmaceut_pdp_brend( $farmaceut_proizvod );
$farmaceut_strucni   = farmaceut_pdp_meta( $farmaceut_proizvod, '_farmaceut_strucni_osvrt' );
$farmaceut_ima_brend = $farmaceut_brend && '' !== $farmaceut_brend['opis'];
if ( ! $farmaceut_ima_brend && '' === $farmaceut_strucni ) {
	return;
}
?>
<?php if ( '' !== $farmaceut_strucni ) : ?>
	<section class="pdp-strucni" aria-labelledby="pdp-strucni-naslov">
		<h2 class="pdp-strucni__naslov" id="pdp-strucni-naslov"><?php esc_html_e( 'Osvrt stručne osobe', 'farmaceut' ); ?></h2>
		<div class="pdp-strucni__tekst"><?php echo wp_kses_post( wpautop( $farmaceut_strucni ) ); ?></div>
	</section>
<?php endif; ?>

<?php if ( ! $farmaceut_ima_brend ) : ?>
	<?php return; ?>
<?php endif; ?>

<section class="pdp-brend" aria-labelledby="pdp-brend-naslov">
	<p class="pdp-brend__nadnaslov"><?php esc_html_e( 'Više o brendu', 'farmaceut' ); ?></p>
	<div class="pdp-brend__glava">
		<h2 class="pdp-brend__naslov" id="pdp-brend-naslov">
			<?php echo esc_html( $farmaceut_brend['naziv'] ); ?>
			<?php farmaceut_ikona( 'check-verified-02.svg', 18, 18 ); ?>
		</h2>
		<?php if ( '' !== $farmaceut_brend['logo'] ) : ?>
			<img class="pdp-brend__logo" src="<?php echo esc_url( $farmaceut_brend['logo'] ); ?>" alt="" width="41" height="30">
		<?php endif; ?>
	</div>
	<p class="pdp-brend__opis"><?php echo esc_html( $farmaceut_brend['opis'] ); ?></p>
	<?php if ( '' !== $farmaceut_brend['web'] ) : ?>
		<a class="pdp-brend__web" href="<?php echo esc_url( $farmaceut_brend['web'] ); ?>" target="_blank" rel="noopener noreferrer">
			<?php esc_html_e( 'Stranica proizvođača', 'farmaceut' ); ?>
			<?php farmaceut_ikona( 'arrow-narrow-up-right.svg', 18, 18 ); ?>
		</a>
	<?php elseif ( '' !== $farmaceut_brend['url'] ) : ?>
		<a class="pdp-brend__web" href="<?php echo esc_url( $farmaceut_brend['url'] ); ?>">
			<?php esc_html_e( 'Svi proizvodi brenda', 'farmaceut' ); ?>
			<?php farmaceut_ikona( 'arrow-narrow-up-right.svg', 18, 18 ); ?>
		</a>
	<?php endif; ?>
</section>
