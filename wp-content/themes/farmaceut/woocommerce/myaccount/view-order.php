<?php
/**
 * Detalj narudžbe.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package Farmaceut
 * @version 10.6.0
 *
 * @var WC_Order $order Order.
 */

defined( 'ABSPATH' ) || exit;

if ( ! $order instanceof WC_Order ) {
	return;
}

$farmaceut_status = farmaceut_racun_status( $order->get_status() );
$farmaceut_iste   = farmaceut_racun_narudzba_adrese_iste( $order );
?>
<div class="racun-detalj">
	<section class="racun-detalj__blok">
		<h2><?php esc_html_e( 'Proizvodi', 'farmaceut' ); ?></h2>
		<div class="racun-tablica">
			<p class="racun-tablica__zaglavlje">
				<span><?php esc_html_e( 'Proizvod', 'farmaceut' ); ?></span>
				<span><?php esc_html_e( 'Cijena', 'farmaceut' ); ?></span>
			</p>
			<?php foreach ( $order->get_items() as $farmaceut_stavka ) : ?>
				<?php
				$farmaceut_proizvod = $farmaceut_stavka instanceof WC_Order_Item_Product ? $farmaceut_stavka->get_product() : false;
				$farmaceut_url      = $farmaceut_proizvod ? $farmaceut_proizvod->get_permalink() : '';
				$farmaceut_kolicina = ' x ' . $farmaceut_stavka->get_quantity();
				?>
				<p class="racun-tablica__red">
					<?php if ( $farmaceut_url ) : ?>
						<a href="<?php echo esc_url( $farmaceut_url ); ?>"><span class="racun-tablica__naziv"><?php echo esc_html( $farmaceut_stavka->get_name() ); ?></span><?php echo esc_html( $farmaceut_kolicina ); ?></a>
					<?php else : ?>
						<span><span class="racun-tablica__naziv"><?php echo esc_html( $farmaceut_stavka->get_name() ); ?></span><?php echo esc_html( $farmaceut_kolicina ); ?></span>
					<?php endif; ?>
					<span><?php echo wp_kses_post( $order->get_formatted_line_subtotal( $farmaceut_stavka ) ); ?></span>
				</p>
			<?php endforeach; ?>
			<p class="racun-tablica__red">
				<span><?php esc_html_e( 'Međuzbroj', 'farmaceut' ); ?></span>
				<span><?php echo wp_kses_post( wc_price( $order->get_subtotal() ) ); ?></span>
			</p>
			<?php if ( (float) $order->get_shipping_total() > 0 ) : ?>
				<p class="racun-tablica__red">
					<span><?php esc_html_e( 'Dostava', 'farmaceut' ); ?></span>
					<span><?php echo wp_kses_post( wc_price( (float) $order->get_shipping_total() ) ); ?></span>
				</p>
			<?php endif; ?>
			<?php foreach ( $order->get_fees() as $farmaceut_naknada ) : ?>
				<p class="racun-tablica__red">
					<span><?php echo esc_html( $farmaceut_naknada->get_name() ); ?></span>
					<span><?php echo wp_kses_post( wc_price( (float) $farmaceut_naknada->get_total() + (float) $farmaceut_naknada->get_total_tax() ) ); ?></span>
				</p>
			<?php endforeach; ?>
			<p class="racun-tablica__red racun-tablica__red--ukupno">
				<span><?php esc_html_e( 'Ukupno', 'farmaceut' ); ?></span>
				<span><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></span>
			</p>
		</div>
	</section>

	<section class="racun-detalj__blok">
		<h2><?php esc_html_e( 'Detalji', 'farmaceut' ); ?></h2>
		<div class="racun-tablica">
			<p class="racun-tablica__red">
				<span><?php esc_html_e( 'Način dostave', 'farmaceut' ); ?></span>
				<span><?php echo esc_html( $order->get_shipping_method() ); ?></span>
			</p>
			<?php
			$farmaceut_paketomat = function_exists( 'farmaceut_dostava_paketomat_narudzbe' ) ? farmaceut_dostava_paketomat_narudzbe( $order ) : (string) $order->get_meta( '_farmaceut_paketomat' );
			if ( '' !== $farmaceut_paketomat ) :
				?>
				<p class="racun-tablica__red">
					<span><?php esc_html_e( 'Paketomat', 'farmaceut' ); ?></span>
					<span><?php echo esc_html( $farmaceut_paketomat ); ?></span>
				</p>
			<?php endif; ?>
			<p class="racun-tablica__red">
				<span><?php esc_html_e( 'Način plaćanja', 'farmaceut' ); ?></span>
				<span><?php echo esc_html( $order->get_payment_method_title() ); ?></span>
			</p>
			<p class="racun-tablica__red">
				<span><?php esc_html_e( 'Datum', 'farmaceut' ); ?></span>
				<span><?php echo esc_html( farmaceut_racun_datum( $order ) ); ?></span>
			</p>
			<p class="racun-tablica__red">
				<span><?php esc_html_e( 'Status', 'farmaceut' ); ?></span>
				<span class="racun-status racun-status--<?php echo esc_attr( $farmaceut_status['klasa'] ); ?>">
					<span class="racun-status__tocka" aria-hidden="true"></span>
					<?php echo esc_html( $farmaceut_status['naziv'] ); ?>
				</span>
			</p>
		</div>
	</section>

	<section class="racun-detalj__blok">
		<h2><?php esc_html_e( 'Adresa za dostavu', 'farmaceut' ); ?></h2>
		<address class="racun-adresa">
			<?php
			$farmaceut_dostava = $order->get_address( 'shipping' );
			if ( empty( $farmaceut_dostava['address_1'] ) ) {
				$farmaceut_dostava = $order->get_address( 'billing' );
			}
			foreach ( farmaceut_racun_adresa_narudzbe( $farmaceut_dostava ) as $farmaceut_red ) {
				echo '<span>' . esc_html( $farmaceut_red ) . '</span>';
			}
			?>
			<?php if ( $order->get_billing_phone() ) : ?>
				<span><?php echo esc_html( $order->get_billing_phone() ); ?></span>
			<?php endif; ?>
			<?php if ( $order->get_billing_email() ) : ?>
				<span><?php echo esc_html( $order->get_billing_email() ); ?></span>
			<?php endif; ?>
		</address>
		<?php if ( $farmaceut_iste ) : ?>
			<p class="racun-adrese__ista"><?php esc_html_e( 'Adresa za naplatu ista je kao adresa za dostavu.', 'farmaceut' ); ?></p>
		<?php endif; ?>
	</section>

	<?php if ( ! $farmaceut_iste ) : ?>
		<section class="racun-detalj__blok">
			<h2><?php esc_html_e( 'Adresa za naplatu', 'farmaceut' ); ?></h2>
			<address class="racun-adresa">
				<?php
				foreach ( farmaceut_racun_adresa_narudzbe( $order->get_address( 'billing' ) ) as $farmaceut_red ) {
					echo '<span>' . esc_html( $farmaceut_red ) . '</span>';
				}
				?>
				<?php if ( $order->get_billing_phone() ) : ?>
					<span><?php echo esc_html( $order->get_billing_phone() ); ?></span>
				<?php endif; ?>
				<?php if ( $order->get_billing_email() ) : ?>
					<span><?php echo esc_html( $order->get_billing_email() ); ?></span>
				<?php endif; ?>
			</address>
		</section>
	<?php endif; ?>
</div>
