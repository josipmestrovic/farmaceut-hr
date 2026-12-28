<?php
/**
 * Okvir stranice računa.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package Farmaceut
 * @version 3.5.0
 */

defined( 'ABSPATH' ) || exit;

$farmaceut_endpoint = farmaceut_racun_endpoint();
$farmaceut_pod      = 'dashboard' !== $farmaceut_endpoint;
?>
<div class="racun<?php echo $farmaceut_pod ? ' racun--pod' : ''; ?>">
	<?php do_action( 'woocommerce_account_navigation' ); ?>
	<div class="woocommerce-MyAccount-content racun__sadrzaj">
		<?php if ( $farmaceut_pod && is_user_logged_in() ) : ?>
			<div class="racun-stranica">
				<a class="racun-stranica__natrag" href="<?php echo esc_url( farmaceut_racun_natrag_racuna() ); ?>" data-racun-natrag>
					<span class="racun-stranica__krug"><?php farmaceut_ikona( 'chevron-left.svg', 18, 18 ); ?></span>
					<span class="screen-reader-text"><?php esc_html_e( 'Natrag', 'farmaceut' ); ?></span>
				</a>
				<h1 class="racun-stranica__naslov"><?php echo esc_html( farmaceut_racun_naslov() ); ?></h1>
				<?php if ( in_array( $farmaceut_endpoint, array( 'edit-address', 'edit-account' ), true ) && '' === (string) get_query_var( 'edit-address' ) ) : ?>
					<?php
					$farmaceut_korisnik   = wp_get_current_user();
					$farmaceut_adrese     = '' === (string) get_user_meta( $farmaceut_korisnik->ID, 'billing_address_1', true ) || '' === (string) get_user_meta( $farmaceut_korisnik->ID, 'shipping_address_1', true );
					$farmaceut_podaci     = '' === (string) $farmaceut_korisnik->first_name || '' === (string) $farmaceut_korisnik->last_name;
					$farmaceut_upozorenje = 'edit-account' === $farmaceut_endpoint ? $farmaceut_podaci : $farmaceut_adrese;
					?>
					<button class="racun-stranica__info" type="button" data-racun-info="<?php echo esc_attr( 'edit-account' === $farmaceut_endpoint ? 'racun-podaci-info' : 'racun-adrese-info' ); ?>" aria-haspopup="dialog">
						<?php farmaceut_ikona( 'info-circle.svg', 18, 18 ); ?>
						<span class="screen-reader-text"><?php esc_html_e( 'Napomene', 'farmaceut' ); ?></span>
					</button>
					<?php if ( $farmaceut_upozorenje ) : ?>
						<p class="racun-stranica__upozorenje">
							<?php farmaceut_ikona( 'info-circle.svg', 18, 18 ); ?>
							<?php
							echo 'edit-account' === $farmaceut_endpoint
								? esc_html__( 'Tvoji podaci o korisničkom računu nisu potpuni.', 'farmaceut' )
								: esc_html__( 'Tvoji podaci o adresi nisu potpuni.', 'farmaceut' );
							?>
						</p>
					<?php endif; ?>
				<?php endif; ?>
			</div>
		<?php endif; ?>
		<?php do_action( 'woocommerce_account_content' ); ?>
	</div>
</div>
