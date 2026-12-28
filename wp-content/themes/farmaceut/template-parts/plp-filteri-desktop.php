<?php
/**
 * Bočna traka filtera na desktopu.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! farmaceut_filteri_aktivni() ) {
	return;
}

$farmaceut_filteri = farmaceut_filteri_trenutni();
$farmaceut_broj    = Farmaceut_Shop_Filter_Upit::broj_aktivnih( $farmaceut_filteri );
$farmaceut_osnova  = farmaceut_katalog_osnovni_url();
$farmaceut_ocisti  = farmaceut_katalog_osnovni_url();
if ( farmaceut_katalog_zadani_poredak() !== farmaceut_katalog_trenutni_poredak() ) {
	$farmaceut_ocisti = add_query_arg( 'orderby', farmaceut_katalog_trenutni_poredak(), $farmaceut_ocisti );
}
?>
<aside class="filter-bocna" aria-label="<?php esc_attr_e( 'Filteri', 'farmaceut' ); ?>">
	<div class="filter-zaglavlje">
		<p class="filter-zaglavlje__naslov">
			<?php
			echo esc_html(
				$farmaceut_broj
					? sprintf(
						/* translators: %d: active filter count. */
						__( 'Filteri (%d)', 'farmaceut' ),
						$farmaceut_broj
					)
					: __( 'Filteri', 'farmaceut' )
			);
			?>
		</p>
		<?php if ( $farmaceut_broj ) : ?>
			<a class="filter-ocisti" href="<?php echo esc_url( $farmaceut_ocisti ); ?>">
				<span class="filter-ocisti__ikona"><?php farmaceut_ikona( 'trash-01.svg', 18, 18 ); ?></span>
				<span><?php esc_html_e( 'Izbriši sve filtere', 'farmaceut' ); ?></span>
			</a>
		<?php endif; ?>
	</div>
	<?php get_template_part( 'template-parts/plp-aktivni-filteri' ); ?>
	<form class="filter-obrazac" method="get" action="<?php echo esc_url( $farmaceut_osnova ); ?>" data-filter-obrazac="desktop">
		<?php get_template_part( 'template-parts/katalog-skrivena-polja' ); ?>
		<?php if ( farmaceut_katalog_zadani_poredak() !== farmaceut_katalog_trenutni_poredak() ) : ?>
			<input type="hidden" name="orderby" value="<?php echo esc_attr( farmaceut_katalog_trenutni_poredak() ); ?>">
		<?php endif; ?>
		<?php get_template_part( 'template-parts/plp-filteri-polja', null, array( 'prefiks' => 'desktop' ) ); ?>
		<noscript>
			<button type="submit" class="gumb"><?php esc_html_e( 'Primijeni filtere', 'farmaceut' ); ?></button>
		</noscript>
	</form>
</aside>
