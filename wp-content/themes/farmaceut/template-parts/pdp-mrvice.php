<?php
/**
 * Krušne mrvice stranice proizvoda.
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

$farmaceut_mrvice = farmaceut_pdp_mrvice( $farmaceut_proizvod );
$farmaceut_brend  = farmaceut_pdp_mrvice_brend( $farmaceut_proizvod );
$farmaceut_zadnja = count( $farmaceut_mrvice ) - 1;
?>
<nav class="pdp-mrvice" aria-label="<?php esc_attr_e( 'Putanja stranice', 'farmaceut' ); ?>">
	<ol class="pdp-mrvice__popis">
		<?php foreach ( $farmaceut_mrvice as $farmaceut_i => $farmaceut_stavka ) : ?>
			<li class="pdp-mrvice__stavka<?php echo ( $farmaceut_i > 0 && $farmaceut_i < $farmaceut_zadnja - 1 ) ? ' pdp-mrvice__stavka--sredina' : ''; ?>">
				<?php if ( 0 === $farmaceut_i ) : ?>
					<a class="pdp-mrvice__pocetna" href="<?php echo esc_url( $farmaceut_stavka['url'] ); ?>">
						<?php farmaceut_ikona( 'home-03.svg', 18, 18 ); ?>
						<span class="screen-reader-text"><?php echo esc_html( $farmaceut_stavka['naziv'] ); ?></span>
					</a>
				<?php elseif ( $farmaceut_i === $farmaceut_zadnja || '' === $farmaceut_stavka['url'] ) : ?>
					<span class="pdp-mrvice__trenutna" aria-current="page"><?php echo esc_html( $farmaceut_stavka['naziv'] ); ?></span>
				<?php else : ?>
					<a class="pdp-mrvice__veza" href="<?php echo esc_url( $farmaceut_stavka['url'] ); ?>"><?php echo esc_html( $farmaceut_stavka['naziv'] ); ?></a>
				<?php endif; ?>
				<?php if ( $farmaceut_i !== $farmaceut_zadnja ) : ?>
					<span class="pdp-mrvice__strelica" aria-hidden="true"><?php farmaceut_ikona( 'chevron-right-mrvica.svg', 18, 18 ); ?></span>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ol>
	<button class="pdp-mrvice__vise" type="button" data-pdp-mrvice-otvori aria-expanded="false" aria-controls="pdp-mrvice-popup">
		<?php farmaceut_ikona( 'chevron-down.svg', 18, 18 ); ?>
		<span class="screen-reader-text"><?php esc_html_e( 'Otvori navigaciju', 'farmaceut' ); ?></span>
	</button>
</nav>

<div class="pdp-mrvice-popup" id="pdp-mrvice-popup" data-pdp-mrvice-popup hidden>
	<div class="pdp-mrvice-popup__okvir" role="dialog" aria-modal="true" aria-labelledby="pdp-mrvice-naslov">
		<div class="pdp-mrvice-popup__zaglavlje">
			<h2 class="pdp-mrvice-popup__naslov" id="pdp-mrvice-naslov"><?php esc_html_e( 'Navigacija', 'farmaceut' ); ?></h2>
			<button class="pdp-mrvice-popup__zatvori" type="button" data-pdp-mrvice-zatvori>
				<?php farmaceut_ikona( 'x-close.svg', 18, 18 ); ?>
				<span class="screen-reader-text"><?php esc_html_e( 'Zatvori', 'farmaceut' ); ?></span>
			</button>
		</div>
		<ol class="pdp-mrvice-popup__trag">
			<?php foreach ( $farmaceut_mrvice as $farmaceut_i => $farmaceut_stavka ) : ?>
				<li>
					<?php if ( '' !== $farmaceut_stavka['url'] ) : ?>
						<a href="<?php echo esc_url( $farmaceut_stavka['url'] ); ?>"><?php echo esc_html( $farmaceut_stavka['naziv'] ); ?></a>
					<?php else : ?>
						<span><?php echo esc_html( $farmaceut_stavka['naziv'] ); ?></span>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ol>
		<?php if ( $farmaceut_brend ) : ?>
			<ol class="pdp-mrvice-popup__trag">
				<?php foreach ( $farmaceut_brend as $farmaceut_stavka ) : ?>
					<li>
						<?php if ( '' !== $farmaceut_stavka['url'] ) : ?>
							<a href="<?php echo esc_url( $farmaceut_stavka['url'] ); ?>"><?php echo esc_html( $farmaceut_stavka['naziv'] ); ?></a>
						<?php else : ?>
							<span><?php echo esc_html( $farmaceut_stavka['naziv'] ); ?></span>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ol>
		<?php endif; ?>
	</div>
</div>
