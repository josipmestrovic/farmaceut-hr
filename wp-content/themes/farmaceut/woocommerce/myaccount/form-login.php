<?php
/**
 * Prijava i registracija.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package Farmaceut
 * @version 9.9.0
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_customer_login_form' );

$farmaceut_registracija = 'yes' === get_option( 'woocommerce_enable_myaccount_registration' );
$farmaceut_uvjeti       = home_url( '/uvjeti-koristenja/' );
$farmaceut_privatnost   = home_url( '/pravila-privatnosti/' );
$farmaceut_povratak     = farmaceut_racun_povratak();
woocommerce_output_all_notices();
?>
<div class="racun-prijava" id="customer_login">
	<section class="racun-prijava__stupac">
		<h2 class="racun-prijava__naslov" id="prijava"><?php esc_html_e( 'Prijava', 'farmaceut' ); ?></h2>
		<form class="woocommerce-form woocommerce-form-login login racun-obrazac" method="post" novalidate data-racun-obrazac>
			<?php do_action( 'woocommerce_login_form_start' ); ?>
			<p class="polje">
				<label class="polje__natpis" for="username"><?php esc_html_e( 'E-mail ili korisničko ime', 'farmaceut' ); ?></label>
				<input class="polje__unos" type="text" name="username" id="username" autocomplete="username" value="<?php echo ( ! empty( $_POST['username'] ) && is_string( $_POST['username'] ) ) ? esc_attr( sanitize_text_field( wp_unslash( $_POST['username'] ) ) ) : ''; ?>" required><?php // phpcs:ignore WordPress.Security.NonceVerification.Missing ?>
			</p>
			<p class="polje">
				<label class="polje__natpis" for="password"><?php esc_html_e( 'Lozinka', 'farmaceut' ); ?></label>
				<span class="polje__okvir racun-lozinka">
					<input class="polje__unos" type="password" name="password" id="password" autocomplete="current-password" required>
					<?php farmaceut_racun_gumb_lozinke( 'password' ); ?>
				</span>
			</p>
			<?php do_action( 'woocommerce_login_form' ); ?>
			<button class="gumb racun-obrazac__gumb" type="submit" name="login" value="1">
				<?php esc_html_e( 'Prijavi se', 'farmaceut' ); ?>
				<?php farmaceut_ikona( 'chevron-right.svg', 18, 18 ); ?>
			</button>
			<div class="racun-prijava__opcije">
				<label class="racun-kvacica">
					<input type="checkbox" name="rememberme" id="rememberme" value="forever" checked>
					<span><?php esc_html_e( 'Ostani prijavljen/a', 'farmaceut' ); ?></span>
				</label>
				<a class="racun-veza" href="<?php echo esc_url( wp_lostpassword_url() ); ?>"><?php esc_html_e( 'Zaboravljena lozinka?', 'farmaceut' ); ?></a>
			</div>
			<input type="hidden" name="redirect" value="<?php echo esc_url( $farmaceut_povratak ); ?>">
			<?php wp_nonce_field( 'woocommerce-login', 'woocommerce-login-nonce' ); ?>
			<?php do_action( 'woocommerce_login_form_end' ); ?>
		</form>
	</section>

	<?php if ( $farmaceut_registracija ) : ?>
		<section class="racun-prijava__stupac">
			<h2 class="racun-prijava__naslov"><?php esc_html_e( 'Registracija', 'farmaceut' ); ?></h2>
			<form method="post" class="woocommerce-form woocommerce-form-register register racun-obrazac" novalidate data-racun-obrazac <?php do_action( 'woocommerce_register_form_tag' ); ?>>
				<?php do_action( 'woocommerce_register_form_start' ); ?>
				<p class="polje">
					<label class="polje__natpis" for="reg_username"><?php esc_html_e( 'Korisničko ime', 'farmaceut' ); ?></label>
					<input class="polje__unos" type="text" name="username" id="reg_username" autocomplete="username" value="<?php echo ( ! empty( $_POST['username'] ) && is_string( $_POST['username'] ) ) ? esc_attr( sanitize_text_field( wp_unslash( $_POST['username'] ) ) ) : ''; ?>" required><?php // phpcs:ignore WordPress.Security.NonceVerification.Missing ?>
				</p>
				<p class="polje">
					<label class="polje__natpis" for="reg_email"><?php esc_html_e( 'E-mail', 'farmaceut' ); ?></label>
					<input class="polje__unos" type="email" name="email" id="reg_email" autocomplete="email" value="<?php echo ( ! empty( $_POST['email'] ) && is_string( $_POST['email'] ) ) ? esc_attr( sanitize_email( wp_unslash( $_POST['email'] ) ) ) : ''; ?>" required><?php // phpcs:ignore WordPress.Security.NonceVerification.Missing ?>
				</p>
				<p class="polje">
					<label class="polje__natpis" for="reg_password"><?php esc_html_e( 'Lozinka', 'farmaceut' ); ?></label>
					<span class="polje__okvir racun-lozinka">
						<input class="polje__unos" type="password" name="password" id="reg_password" autocomplete="new-password" required>
						<?php farmaceut_racun_gumb_lozinke( 'reg_password' ); ?>
					</span>
				</p>
				<label class="racun-kvacica racun-kvacica--blok">
					<input type="checkbox" name="farmaceut_uvjeti" value="1" required>
					<span>
						<?php esc_html_e( 'Prihvaćam', 'farmaceut' ); ?>
						<a href="<?php echo esc_url( $farmaceut_uvjeti ); ?>"><?php esc_html_e( 'Uvjete korištenja', 'farmaceut' ); ?></a>
						<?php esc_html_e( 'i', 'farmaceut' ); ?>
						<a href="<?php echo esc_url( $farmaceut_privatnost ); ?>"><?php esc_html_e( 'Politiku privatnosti', 'farmaceut' ); ?></a>.
					</span>
				</label>
				<label class="racun-kvacica racun-kvacica--blok">
					<input type="checkbox" name="farmaceut_newsletter" value="1">
					<span><?php esc_html_e( 'Šalji mi novosti i popuste putem e-maila', 'farmaceut' ); ?></span>
				</label>
				<?php // WooCommerce ovdje ispisuje engleski tekst privatnosti. Uvjeti su već u obrascu. ?>
				<input type="hidden" name="redirect" value="<?php echo esc_url( $farmaceut_povratak ); ?>">
				<?php wp_nonce_field( 'woocommerce-register', 'woocommerce-register-nonce' ); ?>
				<button class="gumb racun-obrazac__gumb" type="submit" name="register" value="1">
					<?php esc_html_e( 'Registriraj se', 'farmaceut' ); ?>
					<?php farmaceut_ikona( 'chevron-right.svg', 18, 18 ); ?>
				</button>
				<?php do_action( 'woocommerce_register_form_end' ); ?>
			</form>
		</section>
	<?php endif; ?>
</div>
<?php
do_action( 'woocommerce_after_customer_login_form' );
