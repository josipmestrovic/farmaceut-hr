<?php
/**
 * Rezultati pretrage proizvoda.
 *
 * @package Farmaceut
 */

defined( 'ABSPATH' ) || exit;

get_header();

global $wp_query;

$farmaceut_ukupno   = isset( $wp_query->found_posts ) ? (int) $wp_query->found_posts : 0;
$farmaceut_stranica = max( 1, (int) get_query_var( 'paged' ) );
$farmaceut_po       = farmaceut_katalog_po_stranici();
$farmaceut_vidljivo = min( $farmaceut_ukupno, $farmaceut_po * $farmaceut_stranica );
$farmaceut_pojam    = class_exists( 'Farmaceut_Shop_Pretraga' ) ? Farmaceut_Shop_Pretraga::trenutni_pojam() : get_search_query();
?>
<main id="main" class="katalog katalog--pretraga">
	<header class="pretraga-zaglavlje">
		<p class="pretraga-zaglavlje__oznaka"><?php esc_html_e( 'Rezultati pretrage za pojam', 'farmaceut' ); ?></p>
		<h1 class="pretraga-zaglavlje__pojam"><?php echo esc_html( '“' . $farmaceut_pojam . '”' ); ?></h1>
		<div class="katalog-razdjelnik pretraga-zaglavlje__crta" aria-hidden="true"></div>
	</header>

	<?php if ( woocommerce_product_loop() || farmaceut_filteri_aktivni() ) : ?>
		<div class="katalog-raspored">
			<?php get_template_part( 'template-parts/plp-filteri-desktop' ); ?>
			<div class="katalog-glavno">
				<?php get_template_part( 'template-parts/katalog-alatna' ); ?>
				<div class="katalog-cipovi-mobilni">
					<?php get_template_part( 'template-parts/plp-aktivni-filteri' ); ?>
				</div>

				<?php if ( woocommerce_product_loop() ) : ?>
					<div class="katalog-popis" data-katalog-popis>
						<?php
						woocommerce_product_loop_start();
						while ( have_posts() ) {
							the_post();
							wc_get_template_part( 'content', 'product' );
						}
						woocommerce_product_loop_end();
						?>
					</div>

					<?php
					get_template_part(
						'template-parts/katalog-stranicenje',
						null,
						array(
							'ukupno'   => $farmaceut_ukupno,
							'vidljivo' => $farmaceut_vidljivo,
							'stranica' => $farmaceut_stranica,
						)
					);
					?>
				<?php else : ?>
					<?php get_template_part( 'template-parts/pretraga-prazno', null, array( 'pojam' => $farmaceut_pojam ) ); ?>
				<?php endif; ?>
			</div>
		</div>
		<?php get_template_part( 'template-parts/plp-filteri-mobile' ); ?>
	<?php else : ?>
		<?php get_template_part( 'template-parts/pretraga-prazno', null, array( 'pojam' => $farmaceut_pojam ) ); ?>
	<?php endif; ?>
</main>
<?php
get_footer();
