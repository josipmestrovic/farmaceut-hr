<?php
/**
 * Nova lozinka.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package Farmaceut
 * @version 9.2.0
 *
 * @var array $args Reset key and login.
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_reset_password_form' );
?>
<form method="post" class="woocommerce-ResetPassword lost_reset_password racun-obrazac racun-izgubljena">
	<h1><?php esc_html_e( 'Nova lozinka', 'farmaceut' ); ?></h1>
	<p><?php esc_html_e( 'Upiši novu lozinku.', 'farmaceut' ); ?></p>
	<p class="polje">
		<label class="polje__natpis" for="password_1"><?php esc_html_e( 'Nova lozinka', 'farmaceut' ); ?></label>
		<input class="polje__unos" type="password" name="password_1" id="password_1" autocomplete="new-password" required>
	</p>
	<p class="polje">
		<label class="polje__natpis" for="password_2"><?php esc_html_e( 'Potvrdi novu lozinku', 'farmaceut' ); ?></label>
		<input class="polje__unos" type="password" name="password_2" id="password_2" autocomplete="new-password" required>
	</p>
	<input type="hidden" name="reset_key" value="<?php echo esc_attr( $args['key'] ); ?>">
	<input type="hidden" name="reset_login" value="<?php echo esc_attr( $args['login'] ); ?>">
	<?php do_action( 'woocommerce_resetpassword_form' ); ?>
	<input type="hidden" name="wc_reset_password" value="true">
	<?php wp_nonce_field( 'reset_password', 'woocommerce-reset-password-nonce' ); ?>
	<button class="gumb racun-obrazac__gumb" type="submit"><?php esc_html_e( 'Spremi lozinku', 'farmaceut' ); ?></button>
</form>
<?php
do_action( 'woocommerce_after_reset_password_form' );
