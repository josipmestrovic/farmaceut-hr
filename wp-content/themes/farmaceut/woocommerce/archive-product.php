<?php
/**
 * Popis proizvoda u trgovini i kategoriji.
 *
 * @package Farmaceut
 * @version 8.6.0
 */

defined( 'ABSPATH' ) || exit;

get_header();

global $wp_query;

$farmaceut_ukupno   = isset( $wp_query->found_posts ) ? (int) $wp_query->found_posts : 0;
$farmaceut_stranica = max( 1, (int) get_query_var( 'paged' ) );
$farmaceut_po       = farmaceut_katalog_po_stranici();
$farmaceut_vidljivo = min( $farmaceut_ukupno, $farmaceut_po * $farmaceut_stranica );
?>
<main id="main" class="katalog">
	<?php get_template_part( 'template-parts/katalog-mrvice' ); ?>
	<?php get_template_part( 'template-parts/katalog-zaglavlje' ); ?>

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
					<section class="katalog-prazno">
						<h2><?php esc_html_e( 'Nema proizvoda', 'farmaceut' ); ?></h2>
						<p>
							<?php
							if ( function_exists( 'is_product_category' ) && is_product_category() ) {
								esc_html_e( 'U ovoj kategoriji trenutno nema proizvoda.', 'farmaceut' );
							} else {
								esc_html_e( 'Trenutno nema proizvoda.', 'farmaceut' );
							}
							?>
						</p>
					</section>
				<?php endif; ?>
			</div>
		</div>
		<?php get_template_part( 'template-parts/plp-filteri-mobile' ); ?>
	<?php else : ?>
		<section class="katalog-prazno">
			<h2><?php esc_html_e( 'Nema proizvoda', 'farmaceut' ); ?></h2>
			<p>
				<?php
				if ( function_exists( 'is_product_category' ) && is_product_category() ) {
					esc_html_e( 'U ovoj kategoriji trenutno nema proizvoda.', 'farmaceut' );
				} else {
					esc_html_e( 'Trenutno nema proizvoda.', 'farmaceut' );
				}
				?>
			</p>
		</section>
	<?php endif; ?>
</main>
<?php
get_footer();
