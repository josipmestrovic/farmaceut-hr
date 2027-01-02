<?php
/**
 * Postavke GLS izvora i pravila pouzeća.
 *
 * @package Farmaceut_Dostava
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Administratorska stranica ispod WooCommercea.
 */
class Farmaceut_Dostava_Postavke {

	/**
	 * Registrira izbornik i spremanje.
	 */
	public static function pokreni(): void {
		add_action( 'admin_menu', array( self::class, 'izbornik' ) );
		add_action( 'admin_init', array( self::class, 'spremi' ) );
	}

	/**
	 * Zadane vrijednosti. Mock je zadani izvor dok se živi popis ne uključi.
	 */
	public static function zadano(): void {
		add_option( 'farmaceut_gls_izvor', 'mock' );
		add_option( 'farmaceut_gls_url', 'https://map.gls-croatia.com/data/deliveryPoints/hr.json' );
		add_option( 'farmaceut_pouzece_naknada', '1.50' );
		add_option( 'farmaceut_pouzece_najvise', '' );
		add_option( 'farmaceut_pouzece_porez', 'yes' );
	}

	/**
	 * Stavka izbornika.
	 */
	public static function izbornik(): void {
		add_submenu_page(
			'woocommerce',
			__( 'Dostava i pouzeće', 'farmaceut-dostava' ),
			__( 'Dostava i pouzeće', 'farmaceut-dostava' ),
			'manage_woocommerce',
			'farmaceut-dostava',
			array( self::class, 'stranica' )
		);
	}

	/**
	 * Sprema postavke.
	 */
	public static function spremi(): void {
		if ( ! isset( $_POST['farmaceut_dostava_postavke'] ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		check_admin_referer( 'farmaceut_dostava_postavke' );

		$izvor = isset( $_POST['farmaceut_gls_izvor'] ) ? sanitize_key( wp_unslash( $_POST['farmaceut_gls_izvor'] ) ) : 'mock';
		update_option( 'farmaceut_gls_izvor', 'uzivo' === $izvor ? 'uzivo' : 'mock' );

		$url = isset( $_POST['farmaceut_gls_url'] ) ? esc_url_raw( wp_unslash( $_POST['farmaceut_gls_url'] ) ) : '';
		update_option( 'farmaceut_gls_url', $url );

		if ( isset( $_POST['farmaceut_gls_kljuc'] ) ) {
			$kljuc = sanitize_text_field( wp_unslash( $_POST['farmaceut_gls_kljuc'] ) );
			if ( '' !== $kljuc ) {
				update_option( 'farmaceut_gls_kljuc', $kljuc, false );
			}
		}

		$naknada = isset( $_POST['farmaceut_pouzece_naknada'] ) ? wc_format_decimal( wp_unslash( $_POST['farmaceut_pouzece_naknada'] ) ) : '0'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		update_option( 'farmaceut_pouzece_naknada', $naknada );

		$najvise = isset( $_POST['farmaceut_pouzece_najvise'] ) ? wc_format_decimal( wp_unslash( $_POST['farmaceut_pouzece_najvise'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		update_option( 'farmaceut_pouzece_najvise', $najvise );

		update_option( 'farmaceut_pouzece_porez', isset( $_POST['farmaceut_pouzece_porez'] ) ? 'yes' : 'no' );
		delete_transient( Farmaceut_Dostava_Paketomati::PREDZAPIS );

		add_settings_error( 'farmaceut_dostava', 'spremljeno', __( 'Postavke su spremljene.', 'farmaceut-dostava' ), 'success' );
	}

	/**
	 * Obrazac postavki.
	 */
	public static function stranica(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$ima_kljuc = '' !== (string) get_option( 'farmaceut_gls_kljuc', '' ) || ( is_string( getenv( 'FARMACEUT_GLS_KLJUC' ) ) && '' !== getenv( 'FARMACEUT_GLS_KLJUC' ) );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Dostava i pouzeće', 'farmaceut-dostava' ); ?></h1>
			<?php settings_errors( 'farmaceut_dostava' ); ?>
			<form method="post">
				<?php wp_nonce_field( 'farmaceut_dostava_postavke' ); ?>
				<input type="hidden" name="farmaceut_dostava_postavke" value="1">
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="farmaceut_gls_izvor"><?php esc_html_e( 'Izvor paketomata', 'farmaceut-dostava' ); ?></label></th>
						<td>
							<select name="farmaceut_gls_izvor" id="farmaceut_gls_izvor">
								<option value="mock" <?php selected( get_option( 'farmaceut_gls_izvor', 'mock' ), 'mock' ); ?>><?php esc_html_e( 'Mock popis', 'farmaceut-dostava' ); ?></option>
								<option value="uzivo" <?php selected( get_option( 'farmaceut_gls_izvor', 'mock' ), 'uzivo' ); ?>><?php esc_html_e( 'Živi GLS popis', 'farmaceut-dostava' ); ?></option>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="farmaceut_gls_url"><?php esc_html_e( 'URL popisa', 'farmaceut-dostava' ); ?></label></th>
						<td><input class="regular-text" type="url" name="farmaceut_gls_url" id="farmaceut_gls_url" value="<?php echo esc_attr( (string) get_option( 'farmaceut_gls_url', '' ) ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><label for="farmaceut_gls_kljuc"><?php esc_html_e( 'API ključ', 'farmaceut-dostava' ); ?></label></th>
						<td>
							<input class="regular-text" type="password" name="farmaceut_gls_kljuc" id="farmaceut_gls_kljuc" value="" autocomplete="new-password">
							<p class="description">
								<?php
								echo $ima_kljuc
									? esc_html__( 'Ključ je spremljen. Prazno polje ga ne mijenja. Može se zadati i varijablom FARMACEUT_GLS_KLJUC.', 'farmaceut-dostava' )
									: esc_html__( 'Javni popis paketomata ne traži ključ. Ključ se može zadati ovdje ili varijablom FARMACEUT_GLS_KLJUC.', 'farmaceut-dostava' );
								?>
							</p>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="farmaceut_pouzece_naknada"><?php esc_html_e( 'Naknada za pouzeće', 'farmaceut-dostava' ); ?></label></th>
						<td><input type="text" name="farmaceut_pouzece_naknada" id="farmaceut_pouzece_naknada" value="<?php echo esc_attr( (string) get_option( 'farmaceut_pouzece_naknada', '1.50' ) ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><label for="farmaceut_pouzece_najvise"><?php esc_html_e( 'Najviši iznos za pouzeće', 'farmaceut-dostava' ); ?></label></th>
						<td>
							<input type="text" name="farmaceut_pouzece_najvise" id="farmaceut_pouzece_najvise" value="<?php echo esc_attr( (string) get_option( 'farmaceut_pouzece_najvise', '' ) ); ?>">
							<p class="description"><?php esc_html_e( 'Prazno znači da iznos narudžbe ne ograničava pouzeće.', 'farmaceut-dostava' ); ?></p>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'PDV na naknadu', 'farmaceut-dostava' ); ?></th>
						<td>
							<label>
								<input type="checkbox" name="farmaceut_pouzece_porez" value="1" <?php checked( get_option( 'farmaceut_pouzece_porez', 'yes' ), 'yes' ); ?>>
								<?php esc_html_e( 'Naknada je oporeziva', 'farmaceut-dostava' ); ?>
							</label>
						</td>
					</tr>
				</table>
				<?php submit_button( __( 'Spremi', 'farmaceut-dostava' ) ); ?>
			</form>
		</div>
		<?php
	}
}
