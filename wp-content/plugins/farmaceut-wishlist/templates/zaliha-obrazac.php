<?php
/**
 * Obrazac za obavijest kad proizvod ponovno bude na zalihi.
 *
 * @package Farmaceut_Wishlist
 *
 * @var WC_Product $farmaceut_zaliha_proizvod   Product.
 * @var int        $farmaceut_zaliha_varijacija Variation id.
 * @var bool       $farmaceut_zaliha_skriven    Hidden.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! isset( $farmaceut_zaliha_proizvod ) || ! $farmaceut_zaliha_proizvod instanceof WC_Product ) {
	return;
}

$farmaceut_zaliha_korisnik = wp_get_current_user();
$farmaceut_zaliha_email    = $farmaceut_zaliha_korisnik instanceof WP_User ? (string) $farmaceut_zaliha_korisnik->user_email : '';
$farmaceut_zaliha_id       = 'zaliha-email-' . (int) $farmaceut_zaliha_proizvod->get_id();
?>
<form
	class="zaliha-obrazac"
	method="post"
	action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
	data-zaliha-obrazac
	data-zaliha-roditelj-dostupan="<?php echo ! empty( $farmaceut_zaliha_dostupan ) ? '1' : '0'; ?>"
	<?php echo ! empty( $farmaceut_zaliha_skriven ) ? 'hidden' : ''; ?>
>
	<input type="hidden" name="action" value="farmaceut_zaliha">
	<input type="hidden" name="proizvod" value="<?php echo esc_attr( (string) $farmaceut_zaliha_proizvod->get_id() ); ?>" data-zaliha-proizvod>
	<input type="hidden" name="varijacija" value="<?php echo esc_attr( (string) (int) $farmaceut_zaliha_varijacija ); ?>" data-zaliha-varijacija>
	<?php wp_nonce_field( 'farmaceut-zaliha', 'farmaceut_zaliha_nonce' ); ?>
	<p class="zaliha-obrazac__uvod"><?php esc_html_e( 'Javi mi kad proizvod ponovno bude na zalihi.', 'farmaceut-wishlist' ); ?></p>
	<p class="polje">
		<label class="polje__natpis" for="<?php echo esc_attr( $farmaceut_zaliha_id ); ?>"><?php esc_html_e( 'E-mail', 'farmaceut-wishlist' ); ?></label>
		<input class="polje__unos" id="<?php echo esc_attr( $farmaceut_zaliha_id ); ?>" type="email" name="email" value="<?php echo esc_attr( $farmaceut_zaliha_email ); ?>" autocomplete="email" required>
	</p>
	<p class="zaliha-obrazac__zamka" aria-hidden="true">
		<label for="<?php echo esc_attr( $farmaceut_zaliha_id ); ?>-web"><?php esc_html_e( 'Web', 'farmaceut-wishlist' ); ?></label>
		<input id="<?php echo esc_attr( $farmaceut_zaliha_id ); ?>-web" type="text" name="website" value="" tabindex="-1" autocomplete="off">
	</p>
	<label class="zaliha-obrazac__privola">
		<input type="checkbox" name="privola" value="1" required>
		<span class="zaliha-obrazac__okvir" aria-hidden="true"></span>
		<span class="zaliha-obrazac__privola-tekst">
			<?php esc_html_e( 'Prihvaćam da se e-mail koristi samo za ovu obavijest.', 'farmaceut-wishlist' ); ?>
			<a href="<?php echo esc_url( home_url( '/pravila-privatnosti/' ) ); ?>"><?php esc_html_e( 'Politika privatnosti', 'farmaceut-wishlist' ); ?></a>
		</span>
	</label>
	<button class="gumb zaliha-obrazac__gumb" type="submit"><?php esc_html_e( 'Obavijesti me', 'farmaceut-wishlist' ); ?></button>
	<p class="zaliha-obrazac__poruka" data-zaliha-poruka hidden></p>
</form>
