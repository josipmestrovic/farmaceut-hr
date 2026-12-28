<?php
/**
 * Podaci računa.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package Farmaceut
 * @version 11.0.0
 *
 * @var WP_User $user Current user.
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_edit_account_form' );
$farmaceut_telefon = (string) get_user_meta( $user->ID, 'billing_phone', true );
$farmaceut_news    = '1' === (string) get_user_meta( $user->ID, '_farmaceut_newsletter', true );
?>
<form class="woocommerce-EditAccountForm edit-account racun-obrazac racun-podaci" action="" method="post" novalidate data-racun-obrazac <?php do_action( 'woocommerce_edit_account_form_tag' ); ?>>
	<?php do_action( 'woocommerce_edit_account_form_start' ); ?>
	<div class="racun-podaci__stupac">
		<div class="racun-red racun-red--par">
			<p class="polje">
				<label class="polje__natpis" for="account_first_name"><?php esc_html_e( 'Ime', 'farmaceut' ); ?></label>
				<input class="polje__unos" type="text" name="account_first_name" id="account_first_name" autocomplete="given-name" value="<?php echo esc_attr( $user->first_name ); ?>" required>
			</p>
			<p class="polje">
				<label class="polje__natpis" for="account_last_name"><?php esc_html_e( 'Prezime', 'farmaceut' ); ?></label>
				<input class="polje__unos" type="text" name="account_last_name" id="account_last_name" autocomplete="family-name" value="<?php echo esc_attr( $user->last_name ); ?>" required>
			</p>
		</div>
		<p class="polje">
			<label class="polje__natpis" for="account_display_name"><?php esc_html_e( 'Ime za prikaz', 'farmaceut' ); ?></label>
			<input class="polje__unos" type="text" name="account_display_name" id="account_display_name" value="<?php echo esc_attr( $user->display_name ); ?>" required>
			<span class="racun-pomoc"><?php esc_html_e( 'Ovako će tvoje ime biti prikazano uz recenzije proizvoda i forumu.', 'farmaceut' ); ?></span>
		</p>
		<p class="polje polje--onemoguceno">
			<label class="polje__natpis" for="account_email_prikaz"><?php esc_html_e( 'E-mail', 'farmaceut' ); ?></label>
			<input class="polje__unos" type="email" id="account_email_prikaz" value="<?php echo esc_attr( $user->user_email ); ?>" disabled>
			<input type="hidden" name="account_email" value="<?php echo esc_attr( $user->user_email ); ?>">
		</p>
		<p class="polje">
			<label class="polje__natpis" for="account_phone"><?php esc_html_e( 'Broj telefona', 'farmaceut' ); ?></label>
			<input class="polje__unos" type="tel" name="account_phone" id="account_phone" autocomplete="tel" value="<?php echo esc_attr( $farmaceut_telefon ); ?>">
		</p>
		<label class="racun-kvacica racun-kvacica--blok">
			<input type="checkbox" name="farmaceut_newsletter" value="1" <?php checked( $farmaceut_news ); ?>>
			<span><?php esc_html_e( 'Šalji mi novosti i popuste putem e-maila', 'farmaceut' ); ?></span>
		</label>
		<?php do_action( 'woocommerce_edit_account_form_fields' ); ?>
	</div>

	<fieldset class="racun-lozinke racun-podaci__stupac">
		<legend>
			<h2><?php esc_html_e( 'Izmjena lozinke', 'farmaceut' ); ?></h2>
			<span><?php esc_html_e( 'Ostavi prazno ako ne želiš mijenjati lozinku.', 'farmaceut' ); ?></span>
		</legend>
		<p class="polje">
			<label class="polje__natpis" for="password_current"><?php esc_html_e( 'Trenutna lozinka', 'farmaceut' ); ?></label>
			<span class="polje__okvir racun-lozinka">
				<input class="polje__unos" type="password" name="password_current" id="password_current" autocomplete="current-password">
				<?php farmaceut_racun_gumb_lozinke( 'password_current' ); ?>
			</span>
		</p>
		<p class="polje">
			<label class="polje__natpis" for="password_1"><?php esc_html_e( 'Nova lozinka', 'farmaceut' ); ?></label>
			<span class="polje__okvir racun-lozinka">
				<input class="polje__unos" type="password" name="password_1" id="password_1" autocomplete="new-password">
				<?php farmaceut_racun_gumb_lozinke( 'password_1' ); ?>
			</span>
		</p>
		<p class="polje">
			<label class="polje__natpis" for="password_2"><?php esc_html_e( 'Potvrdi novu lozinku', 'farmaceut' ); ?></label>
			<span class="polje__okvir racun-lozinka">
				<input class="polje__unos" type="password" name="password_2" id="password_2" autocomplete="new-password">
				<?php farmaceut_racun_gumb_lozinke( 'password_2' ); ?>
			</span>
		</p>
		<?php do_action( 'woocommerce_edit_account_form' ); ?>
		<?php wp_nonce_field( 'save_account_details', 'save-account-details-nonce' ); ?>
		<button class="gumb racun-obrazac__gumb" type="submit" name="save_account_details" value="1"><?php esc_html_e( 'Spremi sve promjene', 'farmaceut' ); ?></button>
		<input type="hidden" name="action" value="save_account_details">
	</fieldset>
	<?php do_action( 'woocommerce_edit_account_form_end' ); ?>
</form>
<?php
do_action( 'woocommerce_after_edit_account_form' );
