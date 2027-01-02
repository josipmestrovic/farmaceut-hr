<?php
/**
 * Nadzorna ploča računa.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package Farmaceut
 * @version 4.4.0
 */

defined( 'ABSPATH' ) || exit;

$farmaceut_korisnik = wp_get_current_user();
$farmaceut_adrese   = '' === (string) get_user_meta( $farmaceut_korisnik->ID, 'billing_address_1', true ) || '' === (string) get_user_meta( $farmaceut_korisnik->ID, 'shipping_address_1', true );
$farmaceut_podaci   = '' === (string) $farmaceut_korisnik->first_name || '' === (string) $farmaceut_korisnik->last_name;
$farmaceut_narudzbe = wc_get_orders(
	array(
		'customer_id' => $farmaceut_korisnik->ID,
		'limit'       => 3,
		'orderby'     => 'date',
		'order'       => 'DESC',
	)
);
?>
<div class="racun-nadzorna">
	<?php if ( $farmaceut_adrese || $farmaceut_podaci ) : ?>
		<section class="racun-obavijesti">
			<h2 class="racun-obavijesti__naslov"><?php esc_html_e( 'Obavijesti', 'farmaceut' ); ?></h2>
			<div class="racun-napomene">
				<?php if ( $farmaceut_adrese ) : ?>
					<p>
						<?php farmaceut_ikona( 'info-circle.svg', 18, 18 ); ?>
						<span>
							<?php esc_html_e( 'Tvoji podaci o adresi nisu potpuni.', 'farmaceut' ); ?>
							<a class="racun-veza" href="<?php echo esc_url( wc_get_account_endpoint_url( 'edit-address' ) ); ?>"><?php esc_html_e( 'Uredi adrese', 'farmaceut' ); ?></a>
						</span>
					</p>
				<?php endif; ?>
				<?php if ( $farmaceut_podaci ) : ?>
					<p>
						<?php farmaceut_ikona( 'info-circle.svg', 18, 18 ); ?>
						<span>
							<?php esc_html_e( 'Trenutačno nemaš spremljenih podataka za račun.', 'farmaceut' ); ?>
							<a class="racun-veza" href="<?php echo esc_url( wc_get_account_endpoint_url( 'edit-account' ) ); ?>"><?php esc_html_e( 'Uredi podatke', 'farmaceut' ); ?></a>
						</span>
					</p>
				<?php endif; ?>
			</div>
		</section>
	<?php endif; ?>

	<?php
	if ( function_exists( 'farmaceut_zaliha_dashboard' ) ) {
		farmaceut_zaliha_dashboard();
	}
	?>

	<section class="racun-nadzorna__blok">
		<h2><?php esc_html_e( 'Nedavne narudžbe', 'farmaceut' ); ?></h2>
		<?php if ( $farmaceut_narudzbe ) : ?>
			<div class="racun-narudzbe">
				<?php foreach ( $farmaceut_narudzbe as $farmaceut_narudzba ) : ?>
					<?php
					if ( ! $farmaceut_narudzba instanceof WC_Order ) {
						continue;
					}
					$farmaceut_status = farmaceut_racun_status( $farmaceut_narudzba->get_status() );
					$farmaceut_broj   = (int) $farmaceut_narudzba->get_item_count() - (int) $farmaceut_narudzba->get_item_count_refunded();
					?>
					<article class="racun-kartica">
						<a class="racun-kartica__broj" href="<?php echo esc_url( $farmaceut_narudzba->get_view_order_url() ); ?>">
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
			<a class="racun-veza" href="<?php echo esc_url( wc_get_account_endpoint_url( 'orders' ) ); ?>"><?php esc_html_e( 'Sve narudžbe', 'farmaceut' ); ?></a>
		<?php else : ?>
			<p class="racun-prazno"><?php esc_html_e( 'Još nemaš narudžbi.', 'farmaceut' ); ?></p>
		<?php endif; ?>
	</section>
</div>
<?php
do_action( 'woocommerce_account_dashboard' );
