<?php
/**
 * Mobilni sheet filtera.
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
$farmaceut_ukupno  = isset( $GLOBALS['wp_query']->found_posts ) ? (int) $GLOBALS['wp_query']->found_posts : 0;
$farmaceut_osnova  = farmaceut_katalog_osnovni_url();
?>
<div class="filter-sloj" id="katalog-filteri" data-filter-sloj hidden>
	<div class="filter-sloj__preklop" data-filter-zatvori tabindex="-1"></div>
	<div class="filter-sloj__okvir" role="dialog" aria-modal="true" aria-labelledby="katalog-filteri-naslov">
		<div class="filter-zaglavlje filter-zaglavlje__sheet">
			<p class="filter-zaglavlje__naslov" id="katalog-filteri-naslov">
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
			<button type="button" class="filter-ocisti" data-filter-ponisti>
				<span class="filter-ocisti__ikona"><?php farmaceut_ikona( 'trash-01.svg', 18, 18 ); ?></span>
				<span><?php esc_html_e( 'Izbriši sve filtere', 'farmaceut' ); ?></span>
			</button>
			<button type="button" class="filter-zatvori" data-filter-zatvori aria-label="<?php esc_attr_e( 'Zatvori filtere', 'farmaceut' ); ?>">
				<span class="filter-zatvori__krug"><?php farmaceut_ikona( 'x-close.svg', 18, 18 ); ?></span>
			</button>
		</div>
		<form class="filter-obrazac filter-obrazac--mobilni" method="get" action="<?php echo esc_url( $farmaceut_osnova ); ?>" data-filter-obrazac="mobilni">
			<?php get_template_part( 'template-parts/katalog-skrivena-polja' ); ?>
			<?php if ( farmaceut_katalog_zadani_poredak() !== farmaceut_katalog_trenutni_poredak() ) : ?>
				<input type="hidden" name="orderby" value="<?php echo esc_attr( farmaceut_katalog_trenutni_poredak() ); ?>">
			<?php endif; ?>
			<div class="filter-sloj__popis">
				<?php get_template_part( 'template-parts/plp-filteri-polja', null, array( 'prefiks' => 'mobilni' ) ); ?>
			</div>
			<div class="filter-sloj__podnozje">
				<?php get_template_part( 'template-parts/plp-aktivni-filteri', null, array( 'nacrt' => true ) ); ?>
				<button type="submit" class="gumb filter-potvrdi" data-filter-potvrdi>
					<?php
					echo esc_html(
						sprintf(
							/* translators: %d: result count. */
							__( 'Prikaži rezultate (%d)', 'farmaceut' ),
							$farmaceut_ukupno
						)
					);
					?>
				</button>
			</div>
		</form>
	</div>
</div>
