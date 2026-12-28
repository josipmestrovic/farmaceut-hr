<?php
/**
 * Ključne informacije, doziranje i certifikati.
 * Na mobilnom stoje iznad harmonike, na desktopu unutar opisa.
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

$farmaceut_cinjenice   = farmaceut_pdp_cinjenice( $farmaceut_proizvod );
$farmaceut_certifikati = farmaceut_pdp_certifikati( $farmaceut_proizvod );
if ( ! $farmaceut_cinjenice['kljucne'] && ! $farmaceut_cinjenice['doziranje'] && ! $farmaceut_certifikati ) {
	return;
}
?>
<section class="pdp-info" aria-label="<?php esc_attr_e( 'Informacije o proizvodu', 'farmaceut' ); ?>">
	<?php if ( $farmaceut_cinjenice['kljucne'] ) : ?>
		<div class="pdp-info__grupa">
			<h3 class="pdp-info__naslov"><?php esc_html_e( 'Ključne informacije', 'farmaceut' ); ?></h3>
			<dl class="pdp-info__mreza">
				<?php foreach ( $farmaceut_cinjenice['kljucne'] as $farmaceut_red ) : ?>
					<div class="pdp-info__stavka">
						<dt><?php echo esc_html( $farmaceut_red['naziv'] ); ?></dt>
						<dd><?php echo esc_html( $farmaceut_red['vrijednost'] ); ?></dd>
					</div>
				<?php endforeach; ?>
			</dl>
		</div>
	<?php endif; ?>

	<?php if ( $farmaceut_cinjenice['doziranje'] ) : ?>
		<div class="pdp-info__grupa">
			<h3 class="pdp-info__naslov"><?php esc_html_e( 'Doziranje i pakiranje', 'farmaceut' ); ?></h3>
			<dl class="pdp-info__mreza">
				<?php foreach ( $farmaceut_cinjenice['doziranje'] as $farmaceut_red ) : ?>
					<div class="pdp-info__stavka">
						<dt><?php echo esc_html( $farmaceut_red['naziv'] ); ?></dt>
						<dd><?php echo esc_html( $farmaceut_red['vrijednost'] ); ?></dd>
					</div>
				<?php endforeach; ?>
			</dl>
		</div>
	<?php endif; ?>

	<?php if ( $farmaceut_certifikati ) : ?>
		<div class="pdp-info__grupa">
			<h3 class="pdp-info__naslov"><?php esc_html_e( 'Prehrana i certifikati', 'farmaceut' ); ?></h3>
			<ul class="pdp-certifikati">
				<?php foreach ( $farmaceut_certifikati as $farmaceut_cert ) : ?>
					<li class="pdp-certifikat"><?php echo esc_html( $farmaceut_cert ); ?></li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>
</section>
