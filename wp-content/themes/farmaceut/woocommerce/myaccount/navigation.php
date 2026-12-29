<?php
/**
 * Izbornik računa.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package Farmaceut
 * @version 9.3.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! is_user_logged_in() ) {
	return;
}

$farmaceut_korisnik  = wp_get_current_user();
$farmaceut_ime       = $farmaceut_korisnik->first_name ? $farmaceut_korisnik->first_name : $farmaceut_korisnik->display_name;
$farmaceut_endpoint  = farmaceut_racun_endpoint();
$farmaceut_dashboard = 'dashboard' === $farmaceut_endpoint;
?>
<nav class="racun-izbornik<?php echo $farmaceut_dashboard ? ' racun-izbornik--nadzorna' : ''; ?>" aria-label="<?php esc_attr_e( 'Korisnički račun', 'farmaceut' ); ?>">
	<div class="racun-izbornik__zaglavlje">
		<?php if ( $farmaceut_dashboard ) : ?>
			<h1 class="racun-izbornik__naslov">
				<?php esc_html_e( 'Korisnički račun', 'farmaceut' ); ?>
				<?php farmaceut_ikona( 'user-01.svg', 18, 18 ); ?>
			</h1>
		<?php else : ?>
			<p class="racun-izbornik__naslov">
				<?php esc_html_e( 'Korisnički račun', 'farmaceut' ); ?>
				<?php farmaceut_ikona( 'user-01.svg', 18, 18 ); ?>
			</p>
		<?php endif; ?>
		<p class="racun-izbornik__pozdrav">
			<?php esc_html_e( 'Pozdrav,', 'farmaceut' ); ?>
			<strong><?php echo esc_html( $farmaceut_ime ); ?>!</strong>
		</p>
	</div>
	<ul class="racun-izbornik__popis">
		<?php foreach ( farmaceut_racun_stavke() as $farmaceut_stavka ) : ?>
			<?php
			if ( 'ostalo' === $farmaceut_stavka['samo'] && $farmaceut_dashboard ) {
				continue;
			}
			$farmaceut_aktivna = ( 'orders' === $farmaceut_stavka['kljuc'] && in_array( $farmaceut_endpoint, array( 'orders', 'view-order' ), true ) )
				|| ( 'edit-address' === $farmaceut_stavka['kljuc'] && 'edit-address' === $farmaceut_endpoint )
				|| $farmaceut_endpoint === $farmaceut_stavka['kljuc'];
			?>
			<li>
				<a class="racun-izbornik__stavka<?php echo $farmaceut_aktivna ? ' je-aktivna' : ''; ?>" href="<?php echo esc_url( $farmaceut_stavka['url'] ); ?>"<?php echo ! empty( $farmaceut_stavka['zelja'] ) ? ' data-racun-zelja' : ''; ?>>
					<span><?php echo esc_html( $farmaceut_stavka['naziv'] ); ?></span>
					<span class="racun-izbornik__desno">
						<?php if ( ! empty( $farmaceut_stavka['tocka'] ) ) : ?>
							<span class="racun-tocka" aria-hidden="true"></span>
							<span class="screen-reader-text"><?php esc_html_e( 'Podaci nisu potpuni', 'farmaceut' ); ?></span>
						<?php endif; ?>
						<?php if ( ! empty( $farmaceut_stavka['broj'] ) ) : ?>
							<span class="racun-izbornik__broj"><?php echo esc_html( (string) $farmaceut_stavka['broj'] ); ?></span>
						<?php endif; ?>
						<?php if ( ! empty( $farmaceut_stavka['zelja'] ) ) : ?>
							<?php
							$farmaceut_zelja_broj   = function_exists( 'farmaceut_wishlist_broj' ) ? farmaceut_wishlist_broj() : 0;
							$farmaceut_zelja_oznaka = function_exists( 'farmaceut_oznaka_broja' ) ? farmaceut_oznaka_broja( $farmaceut_zelja_broj ) : (string) $farmaceut_zelja_broj;
							?>
							<span class="racun-izbornik__broj" data-racun-zelja-broj<?php echo '' === $farmaceut_zelja_oznaka ? ' hidden' : ''; ?>><?php echo esc_html( $farmaceut_zelja_oznaka ); ?></span>
						<?php endif; ?>
						<?php farmaceut_ikona( 'chevron-right-menu.svg', 18, 18 ); ?>
					</span>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
	<div class="racun-izbornik__odjava">
		<p><?php echo esc_html( $farmaceut_korisnik->user_email ); ?></p>
		<a class="gumb gumb--outline" href="<?php echo esc_url( wc_logout_url() ); ?>"><?php esc_html_e( 'Odjava', 'farmaceut' ); ?></a>
	</div>
</nav>
<?php
do_action( 'woocommerce_after_account_navigation' );
