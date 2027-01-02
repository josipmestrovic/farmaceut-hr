<?php
/**
 * Rok narudžbe za slanje isti dan: postavke, blagdani i odbrojavanje.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Zadani cutoff.
 *
 * @return string
 */
function farmaceut_dostava_cutoff(): string {
	$vrijednost = (string) get_option( 'farmaceut_dostava_cutoff', '14:00' );
	if ( ! preg_match( '/^(?:[01]\d|2[0-3]):[0-5]\d$/', $vrijednost ) ) {
		return '14:00';
	}

	return $vrijednost;
}

/**
 * Prozor prikaza odbrojavanja u satima.
 *
 * @return int
 */
function farmaceut_dostava_prozor(): int {
	$sati = (int) get_option( 'farmaceut_dostava_prozor', 2 );
	if ( $sati < 1 ) {
		return 2;
	}

	return min( 12, $sati );
}

/**
 * Radni dani, 1 = ponedjeljak.
 *
 * @return int[]
 */
function farmaceut_dostava_dani(): array {
	$dani = get_option( 'farmaceut_dostava_dani', array( 1, 2, 3, 4, 5 ) );
	if ( ! is_array( $dani ) ) {
		return array( 1, 2, 3, 4, 5 );
	}

	$cisti = array();
	foreach ( $dani as $dan ) {
		$broj = (int) $dan;
		if ( $broj >= 1 && $broj <= 7 ) {
			$cisti[] = $broj;
		}
	}

	return $cisti ? array_values( array_unique( $cisti ) ) : array( 1, 2, 3, 4, 5 );
}

/**
 * Dodatni neradni datumi iz postavki.
 *
 * @return string[]
 */
function farmaceut_dostava_praznici(): array {
	$sirovo = (string) get_option( 'farmaceut_dostava_praznici', '' );
	$dani   = array();
	foreach ( preg_split( '/\R/', $sirovo ) as $red ) {
		$red = trim( (string) $red );
		if ( preg_match( '/^\d{4}-\d{2}-\d{2}$/', $red ) ) {
			$dani[] = $red;
		}
	}

	return $dani;
}

/**
 * Cutoff kao sat i minuta.
 *
 * @return array{sat:int,minuta:int}
 */
function farmaceut_dostava_cutoff_dijelovi(): array {
	$dijelovi = explode( ':', farmaceut_dostava_cutoff() );

	return array(
		'sat'    => (int) $dijelovi[0],
		'minuta' => (int) $dijelovi[1],
	);
}

/**
 * Je li datum neradni prema postavkama, vikendu i hrvatskim blagdanima.
 *
 * @param DateTimeImmutable $dan Day.
 * @return bool
 */
function farmaceut_dostava_neradni( DateTimeImmutable $dan ): bool {
	if ( ! in_array( (int) $dan->format( 'N' ), farmaceut_dostava_dani(), true ) ) {
		return true;
	}

	if ( in_array( $dan->format( 'Y-m-d' ), farmaceut_dostava_praznici(), true ) ) {
		return true;
	}

	return farmaceut_pdp_blagdan( $dan );
}

/**
 * Preostalo vrijeme do cutoffa.
 *
 * Prikazuje se samo na radni dan, unutar zadanog prozora i kad su sve stavke na zalihi.
 *
 * @param DateTimeImmutable|null $sada         Fixed time for tests.
 * @param bool                   $sve_na_zalihi All cart items in stock.
 * @return array{sati:int,minute:int,sekunde:int,tekst:string,kraj:int,sada:int}|null
 */
function farmaceut_rok_dostave( $sada = null, bool $sve_na_zalihi = true ) {
	if ( ! $sve_na_zalihi ) {
		return null;
	}

	$zona = new DateTimeZone( 'Europe/Zagreb' );
	if ( ! $sada instanceof DateTimeImmutable ) {
		$sada = new DateTimeImmutable( 'now', $zona );
	} else {
		$sada = $sada->setTimezone( $zona );
	}

	if ( farmaceut_dostava_neradni( $sada ) ) {
		return null;
	}

	$cutoff  = farmaceut_dostava_cutoff_dijelovi();
	$kraj    = $sada->setTime( $cutoff['sat'], $cutoff['minuta'] );
	$sekunde = $kraj->getTimestamp() - $sada->getTimestamp();
	$prozor  = farmaceut_dostava_prozor() * HOUR_IN_SECONDS;
	if ( $sekunde <= 0 || $sekunde > $prozor ) {
		return null;
	}

	$sati   = intdiv( $sekunde, 3600 );
	$minute = intdiv( $sekunde % 3600, 60 );

	return array(
		'sati'    => $sati,
		'minute'  => $minute,
		'sekunde' => $sekunde,
		'tekst'   => farmaceut_rok_tekst( $sati, $minute ),
		'kraj'    => $kraj->getTimestamp(),
		'sada'    => $sada->getTimestamp(),
	);
}

/**
 * Tekst preostalog vremena.
 *
 * @param int $sati    Hours.
 * @param int $minute  Minutes.
 * @return string
 */
function farmaceut_rok_tekst( int $sati, int $minute ): string {
	$dijelovi = array();
	if ( $sati > 0 ) {
		$dijelovi[] = sprintf( '%d h', $sati );
	}
	$dijelovi[] = sprintf( '%d min', $minute );

	return implode( ' ', $dijelovi );
}

/**
 * Sprema postavke roka dostave.
 */
function farmaceut_dostava_spremi_postavke(): void {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}

	check_admin_referer( 'farmaceut_dostava_rok' );

	$cutoff   = isset( $_POST['farmaceut_dostava_cutoff'] ) ? sanitize_text_field( wp_unslash( $_POST['farmaceut_dostava_cutoff'] ) ) : '14:00';
	$prozor   = isset( $_POST['farmaceut_dostava_prozor'] ) ? absint( wp_unslash( $_POST['farmaceut_dostava_prozor'] ) ) : 2;
	$dani     = isset( $_POST['farmaceut_dostava_dani'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['farmaceut_dostava_dani'] ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$praznici = isset( $_POST['farmaceut_dostava_praznici'] ) ? sanitize_textarea_field( wp_unslash( $_POST['farmaceut_dostava_praznici'] ) ) : '';

	update_option( 'farmaceut_dostava_cutoff', $cutoff, false );
	update_option( 'farmaceut_dostava_prozor', $prozor, false );
	update_option( 'farmaceut_dostava_dani', $dani, false );
	update_option( 'farmaceut_dostava_praznici', $praznici, false );

	// Ponovno spremi očišćene vrijednosti.
	update_option( 'farmaceut_dostava_cutoff', farmaceut_dostava_cutoff(), false );
	update_option( 'farmaceut_dostava_prozor', farmaceut_dostava_prozor(), false );
	update_option( 'farmaceut_dostava_dani', farmaceut_dostava_dani(), false );
	update_option( 'farmaceut_dostava_praznici', implode( "\n", farmaceut_dostava_praznici() ), false );

	add_settings_error( 'farmaceut_dostava', 'spremljeno', __( 'Postavke roka dostave su spremljene.', 'farmaceut' ), 'success' );
}

/**
 * Stranica postavki u WooCommerce izborniku.
 */
function farmaceut_dostava_izbornik(): void {
	add_submenu_page(
		'woocommerce',
		__( 'Rok dostave', 'farmaceut' ),
		__( 'Rok dostave', 'farmaceut' ),
		'manage_woocommerce',
		'farmaceut-dostava',
		'farmaceut_dostava_stranica'
	);
}
add_action( 'admin_menu', 'farmaceut_dostava_izbornik', 60 );

/**
 * Ispis postavki.
 */
function farmaceut_dostava_stranica(): void {
	if ( ! current_user_can( 'manage_woocommerce' ) ) {
		return;
	}

	if ( isset( $_POST['farmaceut_dostava_rok'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		farmaceut_dostava_spremi_postavke();
	}

	$dani  = farmaceut_dostava_dani();
	$imena = array(
		1 => __( 'Ponedjeljak', 'farmaceut' ),
		2 => __( 'Utorak', 'farmaceut' ),
		3 => __( 'Srijeda', 'farmaceut' ),
		4 => __( 'Četvrtak', 'farmaceut' ),
		5 => __( 'Petak', 'farmaceut' ),
		6 => __( 'Subota', 'farmaceut' ),
		7 => __( 'Nedjelja', 'farmaceut' ),
	);
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Rok dostave', 'farmaceut' ); ?></h1>
		<?php settings_errors( 'farmaceut_dostava' ); ?>
		<form method="post">
			<?php wp_nonce_field( 'farmaceut_dostava_rok' ); ?>
			<input type="hidden" name="farmaceut_dostava_rok" value="1">
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="farmaceut_dostava_cutoff"><?php esc_html_e( 'Zadnje preuzimanje', 'farmaceut' ); ?></label></th>
					<td><input id="farmaceut_dostava_cutoff" name="farmaceut_dostava_cutoff" type="time" value="<?php echo esc_attr( farmaceut_dostava_cutoff() ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><label for="farmaceut_dostava_prozor"><?php esc_html_e( 'Prozor odbrojavanja (sati)', 'farmaceut' ); ?></label></th>
					<td><input id="farmaceut_dostava_prozor" name="farmaceut_dostava_prozor" type="number" min="1" max="12" value="<?php echo esc_attr( (string) farmaceut_dostava_prozor() ); ?>"></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Radni dani', 'farmaceut' ); ?></th>
					<td>
						<?php foreach ( $imena as $broj => $ime ) : ?>
							<label>
								<input type="checkbox" name="farmaceut_dostava_dani[]" value="<?php echo esc_attr( (string) $broj ); ?>" <?php checked( in_array( $broj, $dani, true ) ); ?>>
								<?php echo esc_html( $ime ); ?>
							</label><br>
						<?php endforeach; ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="farmaceut_dostava_praznici"><?php esc_html_e( 'Dodatni neradni datumi', 'farmaceut' ); ?></label></th>
					<td>
						<textarea id="farmaceut_dostava_praznici" name="farmaceut_dostava_praznici" rows="6" cols="20"><?php echo esc_textarea( implode( "\n", farmaceut_dostava_praznici() ) ); ?></textarea>
						<p class="description"><?php esc_html_e( 'Jedan datum po retku, oblik GGGG-MM-DD. Hrvatski blagdani vrijede i bez ovog popisa.', 'farmaceut' ); ?></p>
					</td>
				</tr>
			</table>
			<?php submit_button( __( 'Spremi', 'farmaceut' ) ); ?>
		</form>
	</div>
	<?php
}

/**
 * Učitava skriptu odbrojavanja na košarici i blagajni.
 */
function farmaceut_ucitaj_rok_dostave(): void {
	if ( ! function_exists( 'is_cart' ) || ( ! is_cart() && ! is_checkout() ) ) {
		return;
	}

	wp_enqueue_script(
		'farmaceut-rok-dostave',
		get_template_directory_uri() . '/assets/js/rok-dostave.js',
		array(),
		farmaceut_verzija_datoteke( '/assets/js/rok-dostave.js' ),
		true
	);
}
add_action( 'wp_enqueue_scripts', 'farmaceut_ucitaj_rok_dostave', 30 );
