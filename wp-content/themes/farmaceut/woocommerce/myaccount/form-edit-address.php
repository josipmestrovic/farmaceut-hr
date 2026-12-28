<?php
/**
 * Uređivanje adrese.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package Farmaceut
 * @version 9.3.0
 *
 * @var string $load_address Address type.
 * @var array  $address      Address fields.
 */

defined( 'ABSPATH' ) || exit;

if ( ! $load_address ) {
	wc_get_template( 'myaccount/my-address.php' );
	return;
}

$farmaceut_naplata = 'billing' === $load_address;
?>
<form method="post" class="racun-obrazac" novalidate data-racun-obrazac>
	<?php do_action( "woocommerce_before_edit_address_form_{$load_address}" ); ?>
	<div class="racun-red racun-red--par">
		<p class="polje">
			<label class="polje__natpis" for="<?php echo esc_attr( $load_address ); ?>_first_name"><?php esc_html_e( 'Ime', 'farmaceut' ); ?></label>
			<input class="polje__unos" type="text" name="<?php echo esc_attr( $load_address ); ?>_first_name" id="<?php echo esc_attr( $load_address ); ?>_first_name" autocomplete="given-name" value="<?php echo esc_attr( $address[ $load_address . '_first_name' ]['value'] ?? '' ); ?>" required>
		</p>
		<p class="polje">
			<label class="polje__natpis" for="<?php echo esc_attr( $load_address ); ?>_last_name"><?php esc_html_e( 'Prezime', 'farmaceut' ); ?></label>
			<input class="polje__unos" type="text" name="<?php echo esc_attr( $load_address ); ?>_last_name" id="<?php echo esc_attr( $load_address ); ?>_last_name" autocomplete="family-name" value="<?php echo esc_attr( $address[ $load_address . '_last_name' ]['value'] ?? '' ); ?>" required>
		</p>
	</div>
	<div class="racun-red">
		<p class="polje">
			<label class="polje__natpis" for="<?php echo esc_attr( $load_address ); ?>_address_1"><?php esc_html_e( 'Ulica i kućni broj', 'farmaceut' ); ?></label>
			<input class="polje__unos" type="text" name="<?php echo esc_attr( $load_address ); ?>_address_1" id="<?php echo esc_attr( $load_address ); ?>_address_1" autocomplete="address-line1" value="<?php echo esc_attr( $address[ $load_address . '_address_1' ]['value'] ?? '' ); ?>" required>
		</p>
		<p class="polje">
			<label class="polje__natpis" for="<?php echo esc_attr( $load_address ); ?>_address_2">
				<?php esc_html_e( 'Stan, kat, ulaz', 'farmaceut' ); ?>
				<span class="racun-neobavezno"><?php esc_html_e( 'Neobavezno', 'farmaceut' ); ?></span>
			</label>
			<input class="polje__unos" type="text" name="<?php echo esc_attr( $load_address ); ?>_address_2" id="<?php echo esc_attr( $load_address ); ?>_address_2" autocomplete="address-line2" value="<?php echo esc_attr( $address[ $load_address . '_address_2' ]['value'] ?? '' ); ?>">
		</p>
	</div>
	<div class="racun-red racun-red--par">
		<p class="polje">
			<label class="polje__natpis" for="<?php echo esc_attr( $load_address ); ?>_postcode"><?php esc_html_e( 'Poštanski broj', 'farmaceut' ); ?></label>
			<input class="polje__unos" type="text" name="<?php echo esc_attr( $load_address ); ?>_postcode" id="<?php echo esc_attr( $load_address ); ?>_postcode" autocomplete="postal-code" value="<?php echo esc_attr( $address[ $load_address . '_postcode' ]['value'] ?? '' ); ?>" required>
		</p>
		<p class="polje">
			<label class="polje__natpis" for="<?php echo esc_attr( $load_address ); ?>_city"><?php esc_html_e( 'Grad', 'farmaceut' ); ?></label>
			<input class="polje__unos" type="text" name="<?php echo esc_attr( $load_address ); ?>_city" id="<?php echo esc_attr( $load_address ); ?>_city" autocomplete="address-level2" value="<?php echo esc_attr( $address[ $load_address . '_city' ]['value'] ?? '' ); ?>" required>
		</p>
	</div>
	<div class="racun-red">
		<p class="polje">
			<label class="polje__natpis" for="<?php echo esc_attr( $load_address ); ?>_state"><?php esc_html_e( 'Županija', 'farmaceut' ); ?></label>
			<select class="polje__unos" name="<?php echo esc_attr( $load_address ); ?>_state" id="<?php echo esc_attr( $load_address ); ?>_state" required>
				<option value=""><?php esc_html_e( 'Odaberi županiju...', 'farmaceut' ); ?></option>
				<?php
				$farmaceut_stanja = WC()->countries->get_states( 'HR' );
				$farmaceut_odabir = (string) ( $address[ $load_address . '_state' ]['value'] ?? '' );
				if ( is_array( $farmaceut_stanja ) ) {
					foreach ( $farmaceut_stanja as $farmaceut_kljuc => $farmaceut_naziv ) {
						printf(
							'<option value="%1$s" %2$s>%3$s</option>',
							esc_attr( (string) $farmaceut_kljuc ),
							selected( $farmaceut_odabir, (string) $farmaceut_kljuc, false ),
							esc_html( (string) $farmaceut_naziv )
						);
					}
				}
				?>
			</select>
		</p>
		<p class="polje">
			<label class="polje__natpis" for="<?php echo esc_attr( $load_address ); ?>_country"><?php esc_html_e( 'Država', 'farmaceut' ); ?></label>
			<select class="polje__unos" name="<?php echo esc_attr( $load_address ); ?>_country" id="<?php echo esc_attr( $load_address ); ?>_country">
				<option value="HR" selected><?php esc_html_e( 'Hrvatska', 'farmaceut' ); ?></option>
			</select>
		</p>
	</div>
	<?php if ( $farmaceut_naplata ) : ?>
		<div class="racun-red racun-red--kontakt">
			<p class="polje racun-polje--email">
				<label class="polje__natpis" for="billing_email">
					<?php esc_html_e( 'E-mail', 'farmaceut' ); ?>
					<span class="racun-neobavezno"><?php esc_html_e( 'Samo za potrebe naplate', 'farmaceut' ); ?></span>
				</label>
				<input class="polje__unos" type="email" name="billing_email" id="billing_email" autocomplete="email" value="<?php echo esc_attr( $address['billing_email']['value'] ?? '' ); ?>">
			</p>
			<p class="polje racun-polje--telefon">
				<label class="polje__natpis" for="billing_phone">
					<?php esc_html_e( 'Broj telefona', 'farmaceut' ); ?>
					<span class="racun-neobavezno"><?php esc_html_e( 'Samo za potrebe naplate', 'farmaceut' ); ?></span>
				</label>
				<input class="polje__unos" type="tel" name="billing_phone" id="billing_phone" autocomplete="tel" value="<?php echo esc_attr( $address['billing_phone']['value'] ?? '' ); ?>">
			</p>
		</div>
	<?php endif; ?>
	<?php do_action( "woocommerce_after_edit_address_form_{$load_address}" ); ?>
	<button class="gumb racun-obrazac__gumb" type="submit" name="save_address" value="1"><?php esc_html_e( 'Spremi promjene', 'farmaceut' ); ?></button>
	<?php wp_nonce_field( 'woocommerce-edit_address', 'woocommerce-edit-address-nonce' ); ?>
	<input type="hidden" name="action" value="edit_address">
</form>
<?php
do_action( 'woocommerce_after_edit_account_address_form' );
