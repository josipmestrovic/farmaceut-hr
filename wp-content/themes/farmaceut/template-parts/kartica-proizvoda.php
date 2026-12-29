<?php
/**
 * Kartica proizvoda.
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

$farmaceut_url          = get_permalink( $farmaceut_proizvod->get_id() );
$farmaceut_cijene       = farmaceut_kartica_cijene( $farmaceut_proizvod );
$farmaceut_oznake       = farmaceut_kartica_oznake( $farmaceut_proizvod );
$farmaceut_ocjena       = (float) $farmaceut_proizvod->get_average_rating();
$farmaceut_recenzije    = (int) $farmaceut_proizvod->get_review_count();
$farmaceut_moze         = $farmaceut_proizvod->is_purchasable() && $farmaceut_proizvod->is_in_stock();
$farmaceut_varijacije   = farmaceut_kartica_varijacije( $farmaceut_proizvod );
$farmaceut_klasa_cijene = $farmaceut_cijene['akcija'] ? ' kartica-proizvoda__cijena--akcija' : '';
$farmaceut_razina       = isset( $args['naslov_razina'] ) ? (int) $args['naslov_razina'] : 2;
$farmaceut_razina       = in_array( $farmaceut_razina, array( 2, 3 ), true ) ? $farmaceut_razina : 2;
$farmaceut_naslov_tag   = 'h' . (string) $farmaceut_razina;
?>
<article class="kartica-proizvoda">
	<div class="kartica-proizvoda__okvir-medija">
		<a class="kartica-proizvoda__medij" href="<?php echo esc_url( $farmaceut_url ); ?>">
			<span class="kartica-proizvoda__slika">
				<?php
				echo wp_kses_post(
					$farmaceut_proizvod->get_image(
						'woocommerce_thumbnail',
						array(
							'loading' => 'lazy',
							'alt'     => $farmaceut_proizvod->get_name(),
							'sizes'   => '(min-width: 1024px) 25vw, 50vw',
						)
					)
				);
				?>
			</span>
			<?php if ( $farmaceut_oznake['niska_zaliha'] ) : ?>
				<span class="kartica-proizvoda__zaliha"><?php esc_html_e( 'Zalihe pri kraju', 'farmaceut' ); ?></span>
			<?php endif; ?>
			<?php if ( $farmaceut_oznake['postotak'] || $farmaceut_oznake['najprodavanije'] || $farmaceut_oznake['novo'] ) : ?>
				<span class="kartica-proizvoda__oznake">
					<?php if ( $farmaceut_oznake['postotak'] ) : ?>
						<span class="kartica-proizvoda__oznaka kartica-proizvoda__oznaka--akcija"><?php echo esc_html( '-' . (string) $farmaceut_oznake['postotak'] . ' %' ); ?></span>
					<?php endif; ?>
					<?php if ( $farmaceut_oznake['najprodavanije'] ) : ?>
						<span class="kartica-proizvoda__oznaka kartica-proizvoda__oznaka--najprodavanije"><?php esc_html_e( 'Najprodavanije', 'farmaceut' ); ?></span>
					<?php endif; ?>
					<?php if ( $farmaceut_oznake['novo'] ) : ?>
						<span class="kartica-proizvoda__oznaka kartica-proizvoda__oznaka--novo"><?php esc_html_e( 'Novo u ponudi', 'farmaceut' ); ?></span>
					<?php endif; ?>
				</span>
			<?php endif; ?>
		</a>
		<?php do_action( 'farmaceut_kartica_zelja', $farmaceut_proizvod ); ?>
	</div>
	<div class="kartica-proizvoda__sadrzaj">
		<?php if ( 3 === $farmaceut_razina ) : ?>
			<h3 class="kartica-proizvoda__naslov">
				<a href="<?php echo esc_url( $farmaceut_url ); ?>"><?php echo esc_html( $farmaceut_proizvod->get_name() ); ?></a>
			</h3>
		<?php else : ?>
			<h2 class="kartica-proizvoda__naslov">
				<a href="<?php echo esc_url( $farmaceut_url ); ?>"><?php echo esc_html( $farmaceut_proizvod->get_name() ); ?></a>
			</h2>
		<?php endif; ?>
		<div class="kartica-proizvoda__ocjena">
			<?php if ( $farmaceut_recenzije > 0 ) : ?>
				<span class="kartica-proizvoda__prosjek"><?php echo esc_html( number_format_i18n( $farmaceut_ocjena, 1 ) ); ?></span>
				<?php farmaceut_ikona( 'zvjezdica-ocjene.svg', 14, 14 ); ?>
				<span class="kartica-proizvoda__broj">(<?php echo esc_html( (string) $farmaceut_recenzije ); ?>)</span>
			<?php endif; ?>
		</div>
		<div class="kartica-proizvoda__blok-cijene">
			<div class="kartica-proizvoda__red-cijene">
				<p class="kartica-proizvoda__cijena<?php echo esc_attr( $farmaceut_klasa_cijene ); ?>"><?php echo wp_kses_post( $farmaceut_cijene['cijena'] ); ?></p>
				<span class="kartica-proizvoda__akcija">
					<span class="kartica-proizvoda__razdjelnik" aria-hidden="true"></span>
					<?php if ( $farmaceut_proizvod->is_type( 'variable' ) ) : ?>
						<button
							class="kartica-proizvoda__kosarica"
							type="button"
							data-kartica-opcije
							data-naziv="<?php echo esc_attr( $farmaceut_proizvod->get_name() ); ?>"
							data-varijacije="<?php echo esc_attr( wp_json_encode( $farmaceut_varijacije ) ); ?>"
							data-kartica-opcije-podaci="<?php echo esc_attr( wp_json_encode( $farmaceut_proizvod instanceof WC_Product_Variable ? farmaceut_kartica_opcije_podaci( $farmaceut_proizvod ) : array() ) ); ?>"
							<?php disabled( ! $farmaceut_moze ); ?>
						>
							<span class="kartica-proizvoda__kosarica-krug" aria-hidden="true"><?php farmaceut_ikona( 'shopping-cart-menu.svg', 18, 18 ); ?></span>
							<span class="screen-reader-text"><?php echo esc_html( sprintf( /* translators: %s: product name */ __( 'Odaberi opcije: %s', 'farmaceut' ), $farmaceut_proizvod->get_name() ) ); ?></span>
						</button>
					<?php else : ?>
						<button
							class="kartica-proizvoda__kosarica"
							type="button"
							data-kartica-dodaj
							data-proizvod="<?php echo esc_attr( (string) $farmaceut_proizvod->get_id() ); ?>"
							data-min="<?php echo esc_attr( (string) farmaceut_pdp_min_kolicina( $farmaceut_proizvod ) ); ?>"
							<?php disabled( ! $farmaceut_moze ); ?>
						>
							<span class="kartica-proizvoda__kosarica-krug" aria-hidden="true"><?php farmaceut_ikona( 'shopping-cart-menu.svg', 18, 18 ); ?></span>
							<span class="screen-reader-text"><?php echo esc_html( sprintf( /* translators: %s: product name */ __( 'Dodaj u košaricu: %s', 'farmaceut' ), $farmaceut_proizvod->get_name() ) ); ?></span>
						</button>
					<?php endif; ?>
				</span>
			</div>
			<?php if ( $farmaceut_cijene['omnibus'] || $farmaceut_cijene['bazna_iznos'] ) : ?>
				<div class="kartica-proizvoda__ostale-cijene">
					<?php if ( $farmaceut_cijene['omnibus'] ) : ?>
						<p class="kartica-proizvoda__omnibus" data-kartica-omnibus>
							<?php esc_html_e( 'Najniža cijena u zadnjih 30 dana:', 'farmaceut' ); ?>
							<span class="kartica-proizvoda__iznos"><?php echo wp_kses_post( $farmaceut_cijene['omnibus'] ); ?></span>
						</p>
					<?php endif; ?>
					<?php if ( $farmaceut_cijene['bazna_iznos'] ) : ?>
						<p class="kartica-proizvoda__bazna" data-kartica-bazna data-farmaceut-cjenik-bazna>
							<?php
							echo esc_html(
								sprintf(
									/* translators: %s: formatted base price date */
									__( 'Cijena %s:', 'farmaceut' ),
									$farmaceut_cijene['bazna_datum']
								)
							);
							?>
							<span class="kartica-proizvoda__iznos"><?php echo wp_kses_post( $farmaceut_cijene['bazna_iznos'] ); ?></span>
						</p>
					<?php endif; ?>
				</div>
			<?php endif; ?>
		</div>
	</div>
</article>
