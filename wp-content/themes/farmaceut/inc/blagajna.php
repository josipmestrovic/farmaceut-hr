<?php
/**
 * Blagajna: obrazac, sažetak, dostava i prijava.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Je li način dostave paketomat.
 *
 * @param string $id    Method id.
 * @param string $naziv Method label.
 * @return bool
 */
function farmaceut_blagajna_je_paketomat( string $id, string $naziv = '' ): bool {
	if ( function_exists( 'farmaceut_dostava_je_paketomat' ) ) {
		return farmaceut_dostava_je_paketomat( $id, $naziv );
	}
	$tekst = strtolower( $id . ' ' . $naziv );
	return str_contains( $tekst, 'paketomat' ) || str_contains( $tekst, 'locker' ) || str_contains( $tekst, 'parcel' );
}

/**
 * Je li način plaćanja kartica.
 *
 * @param string $id    Gateway id.
 * @param string $naziv Gateway title.
 * @return bool
 */
function farmaceut_blagajna_je_kartica( string $id, string $naziv = '' ): bool {
	$tekst = strtolower( $id . ' ' . $naziv );
	foreach ( array( 'card', 'kartica', 'stripe', 'credit' ) as $rijec ) {
		if ( str_contains( $tekst, $rijec ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Je li način plaćanja digitalni novčanik.
 *
 * @param string $id Gateway id.
 * @return string google|apple|paypal|keks|''
 */
function farmaceut_blagajna_novcanik( string $id ): string {
	$tekst = strtolower( $id );
	if ( str_contains( $tekst, 'google' ) ) {
		return 'google';
	}
	if ( str_contains( $tekst, 'apple' ) ) {
		return 'apple';
	}
	if ( str_contains( $tekst, 'paypal' ) ) {
		return 'paypal';
	}
	if ( str_contains( $tekst, 'keks' ) ) {
		return 'keks';
	}
	return '';
}

/**
 * Odabrani način dostave.
 *
 * @return string
 */
function farmaceut_blagajna_odabrana_dostava(): string {
	if ( isset( $_POST['shipping_method'][0] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		return sanitize_text_field( wp_unslash( $_POST['shipping_method'][0] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing
	}
	if ( ! function_exists( 'WC' ) || ! WC()->session ) {
		return '';
	}
	$odabrano = WC()->session->get( 'chosen_shipping_methods' );
	if ( is_array( $odabrano ) && isset( $odabrano[0] ) ) {
		return (string) $odabrano[0];
	}
	return '';
}

/**
 * Naziv odabrane metode dostave.
 *
 * @return string
 */
function farmaceut_blagajna_naziv_odabrane_dostave(): string {
	$id = farmaceut_blagajna_odabrana_dostava();
	if ( '' === $id || ! function_exists( 'WC' ) || ! WC()->shipping() ) {
		return '';
	}
	if ( WC()->cart ) {
		WC()->cart->calculate_shipping();
	}
	foreach ( WC()->shipping()->get_packages() as $paket ) {
		if ( isset( $paket['rates'][ $id ] ) && $paket['rates'][ $id ] instanceof WC_Shipping_Rate ) {
			return (string) $paket['rates'][ $id ]->get_label();
		}
	}
	return '';
}

/**
 * Je li odabrana dostava paketomat.
 *
 * @return bool
 */
function farmaceut_blagajna_odabran_paketomat(): bool {
	$id = farmaceut_blagajna_odabrana_dostava();
	return '' !== $id && farmaceut_blagajna_je_paketomat( $id, farmaceut_blagajna_naziv_odabrane_dostave() );
}

/**
 * Spremljeni paketomat iz sesije.
 *
 * @return string
 */
function farmaceut_blagajna_paketomat(): string {
	if ( ! function_exists( 'WC' ) || ! WC()->session ) {
		return '';
	}
	if ( function_exists( 'farmaceut_dostava_odabrani_paketomat' ) ) {
		$mjesto = farmaceut_dostava_odabrani_paketomat();
		if ( is_array( $mjesto ) && class_exists( 'Farmaceut_Dostava_Paketomati' ) ) {
			return Farmaceut_Dostava_Paketomati::prikaz( $mjesto );
		}
	}
	$vrijednost = WC()->session->get( 'farmaceut_paketomat' );
	return is_string( $vrijednost ) ? $vrijednost : '';
}

/**
 * Identifikator odabranog paketomata.
 *
 * @return string
 */
function farmaceut_blagajna_paketomat_id(): string {
	if ( ! function_exists( 'WC' ) || ! WC()->session ) {
		return '';
	}
	$vrijednost = WC()->session->get( 'farmaceut_paketomat_id' );
	return is_string( $vrijednost ) ? $vrijednost : '';
}

/**
 * Sažetak blagajne, uključujući dostavu.
 *
 * @return array<string,mixed>
 */
function farmaceut_blagajna_sazetak(): array {
	$sazetak = farmaceut_kosarica_sazetak();
	$dostava = 0.0;
	$ukupno  = (float) $sazetak['ukupno'];

	if ( function_exists( 'WC' ) && WC()->cart ) {
		WC()->cart->calculate_shipping();
		WC()->cart->calculate_totals();
		$dostava = (float) WC()->cart->get_shipping_total();
		if ( WC()->cart->display_prices_including_tax() ) {
			$dostava += (float) WC()->cart->get_shipping_tax();
		}
		$ukupno = (float) WC()->cart->get_total( 'edit' );
	}

	$sazetak['dostava'] = $dostava;
	$sazetak['ukupno']  = $ukupno;
	$sazetak['naknada'] = 0.0;

	if ( function_exists( 'WC' ) && WC()->cart ) {
		foreach ( WC()->cart->get_fees() as $naknada ) {
			$iznos = isset( $naknada->total ) ? (float) $naknada->total : 0.0;
			if ( isset( $naknada->tax ) ) {
				$iznos += (float) $naknada->tax;
			}
			$sazetak['naknada'] += $iznos;
		}
	}

	return $sazetak;
}

/**
 * URL uvjeta poslovanja.
 *
 * @return string
 */
function farmaceut_blagajna_url_uvjeta(): string {
	$id = (int) get_option( 'woocommerce_terms_page_id' );
	if ( $id > 0 ) {
		$url = get_permalink( $id );
		if ( is_string( $url ) && '' !== $url ) {
			return $url;
		}
	}
	return home_url( '/uvjeti-poslovanja/' );
}

/**
 * HTML jednog polja obrasca.
 *
 * @param string               $kljuc Field key.
 * @param array<string,mixed>  $polje Field config.
 * @param string               $vrijednost Current value.
 */
function farmaceut_blagajna_polje( string $kljuc, array $polje, string $vrijednost = '' ): void {
	$tip          = isset( $polje['type'] ) ? (string) $polje['type'] : 'text';
	$natpis       = isset( $polje['label'] ) ? (string) $polje['label'] : '';
	$pomoc        = isset( $polje['pomoc'] ) ? (string) $polje['pomoc'] : '';
	$placeholder  = isset( $polje['placeholder'] ) ? (string) $polje['placeholder'] : '';
	$obavezno     = ! empty( $polje['required'] );
	$autocomplete = isset( $polje['autocomplete'] ) ? (string) $polje['autocomplete'] : '';
	$id           = $kljuc;
	?>
	<p class="polje blagajna-polje" id="<?php echo esc_attr( $kljuc ); ?>_field">
		<label class="polje__natpis" for="<?php echo esc_attr( $id ); ?>">
			<?php echo esc_html( $natpis ); ?>
			<?php if ( '' !== $pomoc ) : ?>
				<span class="blagajna-polje__pomoc"><?php echo esc_html( $pomoc ); ?></span>
			<?php endif; ?>
		</label>
		<?php if ( 'select' === $tip ) : ?>
			<select class="polje__unos" name="<?php echo esc_attr( $kljuc ); ?>" id="<?php echo esc_attr( $id ); ?>" <?php echo $obavezno ? 'required' : ''; ?> <?php echo '' !== $autocomplete ? 'autocomplete="' . esc_attr( $autocomplete ) . '"' : ''; ?>>
				<option value=""><?php esc_html_e( 'Odaberi županiju...', 'farmaceut' ); ?></option>
				<?php
				$opcije = isset( $polje['options'] ) && is_array( $polje['options'] ) ? $polje['options'] : array();
				foreach ( $opcije as $vrijednost_opcije => $natpis_opcije ) {
					printf(
						'<option value="%1$s" %2$s>%3$s</option>',
						esc_attr( (string) $vrijednost_opcije ),
						selected( $vrijednost, (string) $vrijednost_opcije, false ),
						esc_html( (string) $natpis_opcije )
					);
				}
				?>
			</select>
		<?php elseif ( 'textarea' === $tip ) : ?>
			<textarea class="polje__unos" name="<?php echo esc_attr( $kljuc ); ?>" id="<?php echo esc_attr( $id ); ?>" rows="3"><?php echo esc_textarea( $vrijednost ); ?></textarea>
		<?php else : ?>
			<input class="polje__unos input-text" type="<?php echo esc_attr( $tip ); ?>" name="<?php echo esc_attr( $kljuc ); ?>" id="<?php echo esc_attr( $id ); ?>" value="<?php echo esc_attr( $vrijednost ); ?>" placeholder="<?php echo esc_attr( $placeholder ); ?>" <?php echo $obavezno ? 'required' : ''; ?> <?php echo '' !== $autocomplete ? 'autocomplete="' . esc_attr( $autocomplete ) . '"' : ''; ?>>
		<?php endif; ?>
	</p>
	<?php
}

/**
 * Vrijednost polja iz kupca ili poslanog obrasca.
 *
 * @param string $kljuc Field key.
 * @return string
 */
function farmaceut_blagajna_vrijednost( string $kljuc ): string {
	$checkout   = WC()->checkout();
	$vrijednost = $checkout ? $checkout->get_value( $kljuc ) : '';
	return is_string( $vrijednost ) ? $vrijednost : '';
}

/**
 * Županije za Hrvatsku.
 *
 * @return array<string,string>
 */
function farmaceut_blagajna_zupanije(): array {
	if ( ! function_exists( 'WC' ) || ! WC()->countries ) {
		return array();
	}
	$stanja = WC()->countries->get_states( 'HR' );
	return is_array( $stanja ) ? $stanja : array();
}

/**
 * Kopira adresu dostave u naplatu kad je označena ista adresa.
 *
 * @param array<string,mixed> $podaci Posted checkout data.
 * @return array<string,mixed>
 */
function farmaceut_blagajna_ista_adresa( array $podaci ): array {
	$ista = isset( $_POST['farmaceut_ista_naplata'] ) ? sanitize_text_field( wp_unslash( $_POST['farmaceut_ista_naplata'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	if ( '1' !== $ista ) {
		return $podaci;
	}

	$mapa = array(
		'billing_first_name' => 'shipping_first_name',
		'billing_last_name'  => 'shipping_last_name',
		'billing_address_1'  => 'shipping_address_1',
		'billing_address_2'  => 'shipping_address_2',
		'billing_city'       => 'shipping_city',
		'billing_postcode'   => 'shipping_postcode',
		'billing_state'      => 'shipping_state',
		'billing_country'    => 'shipping_country',
	);
	foreach ( $mapa as $naplata => $dostava ) {
		if ( isset( $podaci[ $dostava ] ) ) {
			$podaci[ $naplata ] = $podaci[ $dostava ];
		}
	}
	$podaci['billing_country']  = 'HR';
	$podaci['shipping_country'] = 'HR';
	return $podaci;
}
add_filter( 'woocommerce_checkout_posted_data', 'farmaceut_blagajna_ista_adresa' );

/**
 * Sprema napomenu paketomata i newsletter.
 *
 * @param int $narudzba_id Order id.
 */
function farmaceut_blagajna_spremi_dodatke( int $narudzba_id ): void {
	$narudzba = wc_get_order( $narudzba_id );
	if ( ! $narudzba ) {
		return;
	}

	if ( farmaceut_blagajna_odabran_paketomat() ) {
		$id = isset( $_POST['farmaceut_paketomat_id'] ) ? sanitize_text_field( wp_unslash( $_POST['farmaceut_paketomat_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( '' === $id ) {
			$id = farmaceut_blagajna_paketomat_id();
		}
		$mjesto = function_exists( 'farmaceut_dostava_spremi_odabir' ) ? farmaceut_dostava_spremi_odabir( $id ) : null;
		if ( is_array( $mjesto ) && class_exists( 'Farmaceut_Dostava_Narudzba' ) ) {
			Farmaceut_Dostava_Narudzba::spremi( $narudzba, $mjesto );
		}
	} elseif ( class_exists( 'Farmaceut_Dostava_Narudzba' ) ) {
		Farmaceut_Dostava_Narudzba::obrisi( $narudzba );
	}

	if ( isset( $_POST['farmaceut_newsletter'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$narudzba->update_meta_data( '_farmaceut_newsletter', '1' );
	}

	$narudzba->save();
}
add_action( 'woocommerce_checkout_update_order_meta', 'farmaceut_blagajna_spremi_dodatke' );

/**
 * Paketomat mora biti odabran, a pouzeće uz njega nije dopušteno.
 */
function farmaceut_blagajna_provjeri_paketomat(): void {
	if ( ! farmaceut_blagajna_odabran_paketomat() ) {
		if ( WC()->session ) {
			WC()->session->set( 'farmaceut_paketomat', '' );
			WC()->session->set( 'farmaceut_paketomat_id', '' );
		}
		return;
	}

	$id = isset( $_POST['farmaceut_paketomat_id'] ) ? sanitize_text_field( wp_unslash( $_POST['farmaceut_paketomat_id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	if ( '' === $id ) {
		$id = farmaceut_blagajna_paketomat_id();
	}
	$mjesto = function_exists( 'farmaceut_dostava_spremi_odabir' ) ? farmaceut_dostava_spremi_odabir( $id ) : null;
	if ( ! is_array( $mjesto ) ) {
		wc_add_notice( __( 'Odaberi paketomat.', 'farmaceut' ), 'error' );
	}
}
add_action( 'woocommerce_checkout_process', 'farmaceut_blagajna_provjeri_paketomat' );

/**
 * Natpisi polja prema Figmi.
 *
 * @param array<string,array<string,mixed>> $polja Checkout fields.
 * @return array<string,array<string,mixed>>
 */
function farmaceut_blagajna_polja( array $polja ): array {
	if ( isset( $polja['billing']['billing_email'] ) ) {
		$polja['billing']['billing_email']['label'] = __( 'E-mail', 'farmaceut' );
	}
	if ( isset( $polja['billing']['billing_phone'] ) ) {
		$polja['billing']['billing_phone']['label']       = __( 'Broj telefona', 'farmaceut' );
		$polja['billing']['billing_phone']['placeholder'] = '+385 98 123 4567';
	}
	if ( isset( $polja['shipping']['shipping_country'] ) ) {
		$polja['shipping']['shipping_country']['default'] = 'HR';
	}
	if ( isset( $polja['billing']['billing_country'] ) ) {
		$polja['billing']['billing_country']['default'] = 'HR';
	}
	return $polja;
}
add_filter( 'woocommerce_checkout_fields', 'farmaceut_blagajna_polja' );

/**
 * Blagajna koristi klasični predložak teme.
 *
 * @param string $sadrzaj Page content.
 * @return string
 */
function farmaceut_blagajna_sadrzaj( $sadrzaj ) {
	if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || is_order_received_page() || ! in_the_loop() || ! is_main_query() ) {
		return $sadrzaj;
	}
	return do_shortcode( '[woocommerce_checkout]' );
}
add_filter( 'the_content', 'farmaceut_blagajna_sadrzaj' );

/**
 * Sakrij zadani WooCommerce unos kupona jer ga zamjenjuje obrazac teme.
 */
function farmaceut_blagajna_makni_kupon_obrazac(): void {
	if ( function_exists( 'is_checkout' ) && is_checkout() && ! is_order_received_page() ) {
		remove_action( 'woocommerce_before_checkout_form', 'woocommerce_checkout_coupon_form', 10 );
	}
}
add_action( 'wp', 'farmaceut_blagajna_makni_kupon_obrazac' );

/**
 * AJAX prijava s blagajne.
 */
function farmaceut_ajax_blagajna_prijava(): void {
	check_ajax_referer( 'farmaceut-blagajna', 'nonce' );

	$korisnik = isset( $_POST['korisnik'] ) ? sanitize_text_field( wp_unslash( $_POST['korisnik'] ) ) : '';
	$lozinka  = isset( $_POST['lozinka'] ) ? (string) wp_unslash( $_POST['lozinka'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized

	$prijava = wp_signon(
		array(
			'user_login'    => $korisnik,
			'user_password' => $lozinka,
			'remember'      => true,
		),
		is_ssl()
	);

	if ( is_wp_error( $prijava ) ) {
		wp_send_json_error( array( 'poruka' => __( 'Prijava nije uspjela. Provjeri podatke.', 'farmaceut' ) ) );
	}

	wp_send_json_success( array( 'poruka' => __( 'Uspješna prijava', 'farmaceut' ) ) );
}
add_action( 'wc_ajax_farmaceut_blagajna_prijava', 'farmaceut_ajax_blagajna_prijava' );
add_action( 'wc_ajax_nopriv_farmaceut_blagajna_prijava', 'farmaceut_ajax_blagajna_prijava' );

/**
 * AJAX: spremi odabrani paketomat u sesiju.
 */
function farmaceut_ajax_blagajna_paketomat(): void {
	check_ajax_referer( 'farmaceut-blagajna', 'nonce' );
	$id     = isset( $_POST['paketomat'] ) ? sanitize_text_field( wp_unslash( $_POST['paketomat'] ) ) : '';
	$mjesto = function_exists( 'farmaceut_dostava_spremi_odabir' ) ? farmaceut_dostava_spremi_odabir( $id ) : null;
	if ( ! is_array( $mjesto ) ) {
		wp_send_json_error( array( 'poruka' => __( 'Odaberi paketomat s popisa.', 'farmaceut' ) ) );
	}
	wp_send_json_success(
		array(
			'paketomat' => Farmaceut_Dostava_Paketomati::prikaz( $mjesto ),
			'id'        => (string) $mjesto['id'],
		)
	);
}
add_action( 'wc_ajax_farmaceut_blagajna_paketomat', 'farmaceut_ajax_blagajna_paketomat' );
add_action( 'wc_ajax_nopriv_farmaceut_blagajna_paketomat', 'farmaceut_ajax_blagajna_paketomat' );

/**
 * Učitava stil i skriptu blagajne.
 */
function farmaceut_ucitaj_blagajnu(): void {
	if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || is_order_received_page() ) {
		return;
	}

	$uri = get_template_directory_uri();
	wp_enqueue_style(
		'farmaceut-blagajna',
		$uri . '/assets/css/blagajna.css',
		array( 'farmaceut-komponente', 'farmaceut-preklop' ),
		farmaceut_verzija_datoteke( '/assets/css/blagajna.css' )
	);
	wp_enqueue_script( 'wc-checkout' );
	wp_enqueue_script(
		'farmaceut-blagajna',
		$uri . '/assets/js/blagajna.js',
		array( 'farmaceut-preklop', 'wc-checkout', 'jquery' ),
		farmaceut_verzija_datoteke( '/assets/js/blagajna.js' ),
		true
	);
	wp_localize_script(
		'farmaceut-blagajna',
		'farmaceutBlagajna',
		array(
			'nonce'         => wp_create_nonce( 'farmaceut-blagajna' ),
			'prijava'       => home_url( '/?wc-ajax=farmaceut_blagajna_prijava' ),
			'paketomat'     => home_url( '/?wc-ajax=farmaceut_blagajna_paketomat' ),
			'paketomati'    => home_url( '/?wc-ajax=farmaceut_dostava_paketomati' ),
			'kupon'         => home_url( '/?wc-ajax=farmaceut_kosarica_kupon' ),
			'bezKupona'     => home_url( '/?wc-ajax=farmaceut_kosarica_ukloni_kupon' ),
			'kolicina'      => home_url( '/?wc-ajax=farmaceut_kosarica_kolicina' ),
			'nonceKosarica' => wp_create_nonce( 'farmaceut-kosarica' ),
			'kosarica'      => farmaceut_url_kosarice(),
			'greska'        => __( 'Blagajna nije ažurirana.', 'farmaceut' ),
			'rokPaketomat'  => __( '2 – 5 radnih dana', 'farmaceut' ),
			'rokOdabran'    => __( '1 – 5 radnih dana', 'farmaceut' ),
			'odaberi'       => __( 'Odaberi paketomat', 'farmaceut' ),
			'promijeni'     => __( 'Promijeni paketomat', 'farmaceut' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'farmaceut_ucitaj_blagajnu', 30 );

/**
 * Sadržaj popupa detalja narudžbe.
 *
 * @return string
 */
function farmaceut_blagajna_detalji_html(): string {
	$farmaceut_sazetak = farmaceut_blagajna_sazetak();
	$farmaceut_broj    = (int) $farmaceut_sazetak['broj'];

	ob_start();
	?>
	<div class="preklop__sadrzaj blagajna-popup" data-blagajna-detalji-sadrzaj>
		<p class="blagajna-sazetak__red">
			<span><?php echo esc_html( sprintf( 'Međuzbroj (%1$d %2$s)', $farmaceut_broj, farmaceut_kosarica_mnozina_proizvoda( $farmaceut_broj ) ) ); ?></span>
			<strong><?php echo wp_kses_post( wc_price( (float) $farmaceut_sazetak['meduzbroj'] ) ); ?></strong>
		</p>
		<?php if ( (float) $farmaceut_sazetak['popust_proizvoda'] > 0 ) : ?>
			<p class="blagajna-sazetak__red blagajna-sazetak__red--popust">
				<span><?php esc_html_e( 'Popust na proizvode', 'farmaceut' ); ?></span>
				<strong><?php echo wp_kses_post( wc_price( -1 * (float) $farmaceut_sazetak['popust_proizvoda'] ) ); ?></strong>
			</p>
		<?php endif; ?>
		<?php foreach ( $farmaceut_sazetak['kuponi'] as $farmaceut_kupon ) : ?>
			<p class="blagajna-sazetak__red blagajna-sazetak__red--popust">
				<span>
					<?php
					echo esc_html(
						sprintf(
							/* translators: %s: coupon code */
							__( 'Popust (kod %s)', 'farmaceut' ),
							strtoupper( (string) $farmaceut_kupon['kod'] )
						)
					);
					?>
				</span>
				<strong><?php echo wp_kses_post( wc_price( -1 * (float) $farmaceut_kupon['iznos'] ) ); ?></strong>
			</p>
		<?php endforeach; ?>
		<p class="blagajna-sazetak__red">
			<span><?php esc_html_e( 'Dostava', 'farmaceut' ); ?></span>
			<strong>
				<?php
				if ( (float) $farmaceut_sazetak['dostava'] <= 0 ) {
					esc_html_e( 'Besplatno', 'farmaceut' );
				} else {
					echo wp_kses_post( wc_price( (float) $farmaceut_sazetak['dostava'] ) );
				}
				?>
			</strong>
		</p>
		<?php if ( (float) $farmaceut_sazetak['naknada'] > 0 ) : ?>
			<p class="blagajna-sazetak__red">
				<span><?php esc_html_e( 'Naknada za pouzeće', 'farmaceut' ); ?></span>
				<strong><?php echo wp_kses_post( wc_price( (float) $farmaceut_sazetak['naknada'] ) ); ?></strong>
			</p>
		<?php endif; ?>
		<p class="blagajna-sazetak__red">
			<span><?php esc_html_e( 'PDV', 'farmaceut' ); ?></span>
			<span><?php esc_html_e( 'uključen u cijenu', 'farmaceut' ); ?></span>
		</p>
		<p class="blagajna-sazetak__ukupno">
			<span><?php esc_html_e( 'Ukupna cijena:', 'farmaceut' ); ?></span>
			<strong data-blagajna-ukupno><?php echo wp_kses_post( wc_price( (float) $farmaceut_sazetak['ukupno'] ) ); ?></strong>
		</p>
		<button class="gumb" type="button" data-preklop-zatvori><?php esc_html_e( 'Nastavi s narudžbom', 'farmaceut' ); ?></button>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * Sadržaj popupa proizvoda na blagajni.
 *
 * @return string
 */
function farmaceut_blagajna_proizvodi_html(): string {
	$farmaceut_sazetak = farmaceut_blagajna_sazetak();

	ob_start();
	?>
	<div class="preklop__sadrzaj blagajna-popup" data-blagajna-proizvodi-sadrzaj>
		<?php
		if ( WC()->cart ) {
			foreach ( WC()->cart->get_cart() as $farmaceut_kljuc => $farmaceut_stavka ) {
				$farmaceut_proizvod = isset( $farmaceut_stavka['data'] ) && $farmaceut_stavka['data'] instanceof WC_Product ? $farmaceut_stavka['data'] : null;
				if ( ! $farmaceut_proizvod ) {
					continue;
				}
				$farmaceut_kolicina = isset( $farmaceut_stavka['quantity'] ) ? (int) $farmaceut_stavka['quantity'] : 1;
				$farmaceut_cijena   = farmaceut_kosarica_cijena( $farmaceut_proizvod, 'current' );
				?>
				<article class="blagajna-stavka" data-kljuc="<?php echo esc_attr( (string) $farmaceut_kljuc ); ?>">
					<span class="blagajna-stavka__slika"><?php echo wp_kses_post( $farmaceut_proizvod->get_image( 'woocommerce_gallery_thumbnail' ) ); ?></span>
					<div class="blagajna-stavka__podaci">
						<p class="blagajna-stavka__naziv"><?php echo esc_html( $farmaceut_proizvod->get_name() ); ?></p>
						<p class="blagajna-stavka__jedinicna"><?php echo esc_html( (string) $farmaceut_kolicina ); ?> × <?php echo wp_kses_post( wc_price( $farmaceut_cijena ) ); ?></p>
						<p class="blagajna-stavka__cijena"><?php echo wp_kses_post( wc_price( $farmaceut_cijena * $farmaceut_kolicina ) ); ?></p>
					</div>
					<div class="blagajna-stavka__kolicina">
						<button type="button" data-blagajna-manje aria-label="<?php esc_attr_e( 'Smanji količinu', 'farmaceut' ); ?>"><?php farmaceut_ikona( 'minus.svg', 18, 18 ); ?></button>
						<span><?php echo esc_html( (string) $farmaceut_kolicina ); ?></span>
						<button type="button" data-blagajna-vise aria-label="<?php esc_attr_e( 'Povećaj količinu', 'farmaceut' ); ?>"><?php farmaceut_ikona( 'plus.svg', 18, 18 ); ?></button>
					</div>
				</article>
				<?php
			}
		}
		?>
		<p class="blagajna-sazetak__ukupno">
			<span><?php esc_html_e( 'Ukupna cijena:', 'farmaceut' ); ?></span>
			<strong data-blagajna-ukupno><?php echo wp_kses_post( wc_price( (float) $farmaceut_sazetak['ukupno'] ) ); ?></strong>
		</p>
		<button class="gumb" type="button" data-preklop-zatvori><?php esc_html_e( 'Nastavi s narudžbom', 'farmaceut' ); ?></button>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * Nakon ažuriranja blagajne zamijeni sadržaj popupa svježim iznosima.
 *
 * @param array<string,string> $fragmenti Checkout fragments.
 * @return array<string,string>
 */
function farmaceut_blagajna_fragmenti( array $fragmenti ): array {
	$fragmenti['[data-blagajna-detalji-sadrzaj]']   = farmaceut_blagajna_detalji_html();
	$fragmenti['[data-blagajna-proizvodi-sadrzaj]'] = farmaceut_blagajna_proizvodi_html();
	return $fragmenti;
}
add_filter( 'woocommerce_update_order_review_fragments', 'farmaceut_blagajna_fragmenti' );

/**
 * HTML stranice blagajne za testove.
 *
 * @return string
 */
function farmaceut_html_blagajne(): string {
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return '';
	}
	ob_start();
	wc_get_template( 'checkout/form-checkout.php', array( 'checkout' => WC()->checkout() ) );
	return (string) ob_get_clean();
}
