<?php
/**
 * Krušne mrvice tekstualne stranice.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$farmaceut_mrvice = farmaceut_stranica_mrvice();
$farmaceut_zadnja = count( $farmaceut_mrvice ) - 1;
?>
<nav class="katalog-mrvice stranica-mrvice" aria-label="<?php esc_attr_e( 'Putanja stranice', 'farmaceut' ); ?>">
	<ol class="katalog-mrvice__popis">
		<?php foreach ( $farmaceut_mrvice as $farmaceut_i => $farmaceut_stavka ) : ?>
			<li class="katalog-mrvice__stavka">
				<?php if ( 0 === $farmaceut_i ) : ?>
					<a class="katalog-mrvice__pocetna" href="<?php echo esc_url( $farmaceut_stavka['url'] ); ?>">
						<?php farmaceut_ikona( 'home-03.svg', 18, 18 ); ?>
						<span class="screen-reader-text"><?php echo esc_html( $farmaceut_stavka['naziv'] ); ?></span>
					</a>
				<?php elseif ( $farmaceut_i === $farmaceut_zadnja || '' === $farmaceut_stavka['url'] ) : ?>
					<span class="katalog-mrvice__trenutna" aria-current="page"><?php echo esc_html( $farmaceut_stavka['naziv'] ); ?></span>
				<?php else : ?>
					<a class="katalog-mrvice__veza" href="<?php echo esc_url( $farmaceut_stavka['url'] ); ?>"><?php echo esc_html( $farmaceut_stavka['naziv'] ); ?></a>
				<?php endif; ?>
				<?php if ( $farmaceut_i !== $farmaceut_zadnja ) : ?>
					<span class="katalog-mrvice__strelica" aria-hidden="true"><?php farmaceut_ikona( 'chevron-right-mrvica.svg', 18, 18 ); ?></span>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ol>
</nav>
