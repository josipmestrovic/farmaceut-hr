<?php
/**
 * Popis narudžbi.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package Farmaceut
 * @version 9.5.0
 *
 * @var bool     $has_orders      Whether the customer has orders.
 * @var stdClass $customer_orders Orders query result.
 * @var int      $current_page    Current page.
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_account_orders', $has_orders );
?>
<?php if ( $has_orders ) : ?>
	<div class="racun-narudzbe">
		<div class="racun-narudzbe__zaglavlje" aria-hidden="true">
			<span><?php esc_html_e( 'Narudžba', 'farmaceut' ); ?></span>
			<span><?php esc_html_e( 'Datum', 'farmaceut' ); ?></span>
			<span><?php esc_html_e( 'Status', 'farmaceut' ); ?></span>
			<span><?php esc_html_e( 'Ukupno', 'farmaceut' ); ?></span>
		</div>
		<?php foreach ( $customer_orders->orders as $farmaceut_kupac_narudzba ) : ?>
			<?php
			$farmaceut_narudzba = wc_get_order( $farmaceut_kupac_narudzba );
			if ( ! $farmaceut_narudzba ) {
				continue;
			}
			$farmaceut_status = farmaceut_racun_status( $farmaceut_narudzba->get_status() );
			$farmaceut_broj   = (int) $farmaceut_narudzba->get_item_count() - (int) $farmaceut_narudzba->get_item_count_refunded();
			$farmaceut_url    = $farmaceut_narudzba->get_view_order_url();
			?>
			<article class="racun-kartica">
				<a class="racun-kartica__broj" href="<?php echo esc_url( $farmaceut_url ); ?>">
					<span class="racun-kartica__oznaka"><?php esc_html_e( 'Narudžba', 'farmaceut' ); ?></span>
					<span class="racun-kartica__desno">
						<span class="racun-kartica__brojka">#<?php echo esc_html( $farmaceut_narudzba->get_order_number() ); ?></span>
						<span class="racun-kartica__strelica"><?php farmaceut_ikona( 'chevron-right-menu.svg', 18, 18 ); ?></span>
					</span>
				</a>
				<p class="racun-kartica__red">
					<span><?php esc_html_e( 'Datum', 'farmaceut' ); ?></span>
					<span><?php echo esc_html( farmaceut_racun_datum( $farmaceut_narudzba ) ); ?></span>
				</p>
				<p class="racun-kartica__red">
					<span><?php esc_html_e( 'Status', 'farmaceut' ); ?></span>
					<span class="racun-status racun-status--<?php echo esc_attr( $farmaceut_status['klasa'] ); ?>">
						<span class="racun-status__tocka" aria-hidden="true"></span>
						<?php echo esc_html( $farmaceut_status['naziv'] ); ?>
					</span>
				</p>
				<p class="racun-kartica__red">
					<span><?php esc_html_e( 'Ukupno', 'farmaceut' ); ?></span>
					<span class="racun-kartica__ukupno">
						<span><?php echo wp_kses_post( $farmaceut_narudzba->get_formatted_order_total() ); ?></span>
						<span class="racun-kartica__crta" aria-hidden="true"></span>
						<span><?php echo esc_html( farmaceut_racun_proizvodi( (int) $farmaceut_broj ) ); ?></span>
					</span>
				</p>
			</article>
		<?php endforeach; ?>
	</div>
	<?php if ( 1 < $customer_orders->max_num_pages ) : ?>
		<nav class="racun-stranicenje" aria-label="<?php esc_attr_e( 'Stranice narudžbi', 'farmaceut' ); ?>">
			<?php if ( 1 !== $current_page ) : ?>
				<a class="gumb gumb--outline" href="<?php echo esc_url( wc_get_endpoint_url( 'orders', (string) ( $current_page - 1 ) ) ); ?>"><?php esc_html_e( 'Prethodna', 'farmaceut' ); ?></a>
			<?php endif; ?>
			<?php if ( (int) $customer_orders->max_num_pages !== (int) $current_page ) : ?>
				<a class="gumb gumb--outline" href="<?php echo esc_url( wc_get_endpoint_url( 'orders', (string) ( $current_page + 1 ) ) ); ?>"><?php esc_html_e( 'Sljedeća', 'farmaceut' ); ?></a>
			<?php endif; ?>
		</nav>
	<?php endif; ?>
<?php else : ?>
	<p class="racun-prazno"><?php esc_html_e( 'Još nemaš narudžbi.', 'farmaceut' ); ?></p>
	<a class="gumb" href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'Idi u trgovinu', 'farmaceut' ); ?></a>
<?php endif; ?>
<?php
do_action( 'woocommerce_after_account_orders', $has_orders );
