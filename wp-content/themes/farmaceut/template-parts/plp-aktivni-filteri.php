<?php
/**
 * Aktivni chipovi filtera.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! farmaceut_filteri_aktivni() ) {
	return;
}

$farmaceut_cipovi = Farmaceut_Shop_Filter_Upit::cipovi( farmaceut_filteri_trenutni(), farmaceut_katalog_osnovni_url() );
if ( ! $farmaceut_cipovi ) {
	return;
}

$farmaceut_nacrt = ! empty( $args['nacrt'] );
?>
<div class="filter-cipovi<?php echo $farmaceut_nacrt ? ' filter-cipovi--sheet' : ''; ?>" data-filter-cipovi>
	<ul class="filter-cipovi__popis">
		<?php foreach ( $farmaceut_cipovi as $farmaceut_cip ) : ?>
			<li>
				<a class="filter-cip" href="<?php echo esc_url( $farmaceut_cip['url'] ); ?>">
					<span class="filter-cip__sadrzaj">
						<span><?php echo esc_html( $farmaceut_cip['oznaka'] ); ?></span>
						<?php farmaceut_ikona( 'x-cip.svg', 18, 18 ); ?>
					</span>
					<span class="screen-reader-text"><?php esc_html_e( 'Ukloni filter', 'farmaceut' ); ?></span>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
</div>
