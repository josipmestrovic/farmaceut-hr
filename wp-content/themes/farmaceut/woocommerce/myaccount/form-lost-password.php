<?php
/**
 * Zaboravljena lozinka.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package Farmaceut
 * @version 9.2.0
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_lost_password_form' );
woocommerce_output_all_notices();
?>
<form method="post" class="woocommerce-ResetPassword lost_reset_password racun-obrazac racun-izgubljena">
	<h1><?php esc_html_e( 'Zaboravljena lozinka', 'farmaceut' ); ?></h1>
	<p><?php esc_html_e( 'Upiši korisničko ime ili e-mail. Poslat ćemo poveznicu za novu lozinku.', 'farmaceut' ); ?></p>
	<p class="polje">
		<label class="polje__natpis" for="user_login"><?php esc_html_e( 'E-mail ili korisničko ime', 'farmaceut' ); ?></label>
		<input class="polje__unos" type="text" name="user_login" id="user_login" autocomplete="username" required>
	</p>
	<?php do_action( 'woocommerce_lostpassword_form' ); ?>
	<input type="hidden" name="wc_reset_password" value="true">
	<?php wp_nonce_field( 'lost_password', 'woocommerce-lost-password-nonce' ); ?>
	<button class="gumb racun-obrazac__gumb" type="submit"><?php esc_html_e( 'Pošalji poveznicu', 'farmaceut' ); ?></button>
</form>
<?php
do_action( 'woocommerce_after_lost_password_form' );
