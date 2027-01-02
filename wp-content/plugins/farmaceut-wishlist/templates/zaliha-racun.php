<?php
/**
 * Obavijesti o zalihi i popis praćenja na računu.
 *
 * @package Farmaceut_Wishlist
 *
 * @var array<int, array{proizvod:int, naziv:string, url:string, zelja:bool}> $obavijesti Notices.
 * @var object[]                                                 $pracenja   Active watches.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<?php if ( ! empty( $obavijesti ) ) : ?>
	<section class="racun-obavijesti zaliha-racun">
			<h2 class="racun-obavijesti__naslov"><?php esc_html_e( 'Obavijesti', 'farmaceut-wishlist' ); ?></h2>
		<div class="zaliha-obavijesti">
			<?php foreach ( $obavijesti as $farmaceut_zaliha_obavijest ) : ?>
				<a class="zaliha-obavijest" href="<?php echo esc_url( $farmaceut_zaliha_obavijest['url'] ); ?>">
					<span class="zaliha-obavijest__ikona"><?php farmaceut_ikona( 'bell-01.svg', 24, 24 ); ?></span>
					<span>
						<?php esc_html_e( 'Proizvod', 'farmaceut-wishlist' ); ?>
						<strong><?php echo esc_html( $farmaceut_zaliha_obavijest['naziv'] ); ?></strong>
						<?php
						if ( ! empty( $farmaceut_zaliha_obavijest['zelja'] ) ) {
							esc_html_e( 'iz liste želja je postao dostupan.', 'farmaceut-wishlist' );
						} else {
							esc_html_e( 'je postao dostupan.', 'farmaceut-wishlist' );
						}
						?>
					</span>
				</a>
			<?php endforeach; ?>
		</div>
	</section>
<?php endif; ?>
<?php if ( ! empty( $pracenja ) ) : ?>
	<section class="racun-nadzorna__blok zaliha-pracenja">
		<h2><?php esc_html_e( 'Obavijesti o zalihi', 'farmaceut-wishlist' ); ?></h2>
		<ul class="zaliha-pracenja__popis">
			<?php foreach ( $pracenja as $farmaceut_zaliha_red ) : ?>
				<?php
				$farmaceut_zaliha_cilj = wc_get_product( (int) $farmaceut_zaliha_red->variation_id > 0 ? (int) $farmaceut_zaliha_red->variation_id : (int) $farmaceut_zaliha_red->product_id );
				if ( ! $farmaceut_zaliha_cilj instanceof WC_Product ) {
					continue;
				}
				?>
				<li>
					<a href="<?php echo esc_url( $farmaceut_zaliha_cilj->get_permalink() ); ?>"><?php echo esc_html( $farmaceut_zaliha_cilj->get_name() ); ?></a>
				</li>
			<?php endforeach; ?>
		</ul>
	</section>
<?php endif; ?>
