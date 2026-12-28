<?php
/**
 * Stranica košarice: stavke, sažetak, kuponi i potvrde.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hrvatska množina za proizvod.
 *
 * @param int $broj Count.
 * @return string
 */
function farmaceut_kosarica_mnozina_proizvoda( int $broj ): string {
	$zadnja  = $broj % 10;
	$zadnje2 = $broj % 100;
	if ( 1 === $zadnja && 11 !== $zadnje2 ) {
		return 'proizvod';
	}

	return 'proizvoda';
}

/**
 * Stanje zalihe na stavci košarice. Prag niske zalihe je 5.
 *
 * @param WC_Product $proizvod Product.
 * @return array{stanje:string,tekst:string,broj:int}
 */
function farmaceut_kosarica_zaliha( WC_Product $proizvod ): array {
	if ( ! $proizvod->is_in_stock() ) {
		return array(
			'stanje' => 'rasprodano',
			'tekst'  => __( 'Rasprodano', 'farmaceut' ),
			'broj'   => 0,
		);
	}

	if ( $proizvod->managing_stock() ) {
		$kolicina = $proizvod->get_stock_quantity();
		if ( null !== $kolicina && (int) $kolicina >= 1 && (int) $kolicina < farmaceut_pdp_prag_zalihe() ) {
			$broj = (int) $kolicina;
			return array(
				'stanje' => 'niska',
				'tekst'  => sprintf(
					/* translators: 1: quantity 2: komad or komada */
					__( 'Zaliha: još %1$d %2$s', 'farmaceut' ),
					$broj,
					farmaceut_pdp_mnozina_komada( $broj )
				),
				'broj'   => $broj,
			);
		}
	}

	return array(
		'stanje' => 'dostupno',
		'tekst'  => __( 'Na zalihi', 'farmaceut' ),
		'broj'   => 0,
	);
}

/**
 * Smije li se varijacija mijenjati iz košarice.
 *
 * @param WC_Product $proizvod Cart product, simple or variation.
 * @return bool
 */
function farmaceut_kosarica_moze_promijeniti( WC_Product $proizvod ): bool {
	$roditelj_id = $proizvod->get_parent_id() ? $proizvod->get_parent_id() : $proizvod->get_id();
	$roditelj    = wc_get_product( $roditelj_id );
	if ( ! $roditelj instanceof WC_Product_Variable ) {
		return false;
	}

	foreach ( $roditelj->get_available_variations() as $varijacija ) {
		if ( ! empty( $varijacija['is_in_stock'] ) && ! empty( $varijacija['is_purchasable'] ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Ima li košarica stavku koja nije na zalihi.
 *
 * @return bool
 */
function farmaceut_kosarica_ima_rasprodano(): bool {
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return false;
	}

	foreach ( WC()->cart->get_cart() as $stavka ) {
		$proizvod_id = isset( $stavka['variation_id'] ) && (int) $stavka['variation_id'] > 0 ? (int) $stavka['variation_id'] : (int) $stavka['product_id'];
		$proizvod    = $proizvod_id ? wc_get_product( $proizvod_id ) : null;
		if ( ! $proizvod || ! $proizvod->is_in_stock() ) {
			return true;
		}
	}

	return false;
}

/**
 * Očekivani raspon dostave za košaricu. Prazan kad neka stavka nije na zalihi.
 *
 * @return string
 */
function farmaceut_kosarica_raspon_dostave(): string {
	if ( farmaceut_kosarica_ima_rasprodano() || ! WC()->cart || WC()->cart->is_empty() ) {
		return '';
	}

	foreach ( WC()->cart->get_cart() as $stavka ) {
		$proizvod = isset( $stavka['data'] ) && $stavka['data'] instanceof WC_Product ? $stavka['data'] : null;
		if ( $proizvod ) {
			return farmaceut_pdp_dostava( $proizvod );
		}
	}

	return '';
}

/**
 * Preostalo vrijeme do dnevnog cutoffa dostave.
 *
 * Prikazuje se samo na radni dan, unutar 2 sata prije 14:00, i samo kad su sve stavke na zalihi.
 *
 * @return array{sati:int,minute:int,tekst:string}|null
 */
function farmaceut_kosarica_rok_dostave() {
	if ( farmaceut_kosarica_ima_rasprodano() || ! WC()->cart || WC()->cart->is_empty() ) {
		return null;
	}

	$zona = new DateTimeZone( 'Europe/Zagreb' );
	$sada = new DateTimeImmutable( 'now', $zona );
	if ( farmaceut_pdp_neradni( $sada ) ) {
		return null;
	}

	$sat = (int) $sada->format( 'G' );
	if ( $sat < 12 || $sat >= 14 ) {
		return null;
	}

	$kraj    = $sada->setTime( 14, 0 );
	$sekunde = $kraj->getTimestamp() - $sada->getTimestamp();
	if ( $sekunde <= 0 ) {
		return null;
	}

	$sati     = intdiv( $sekunde, 3600 );
	$minute   = intdiv( $sekunde % 3600, 60 );
	$dijelovi = array();
	if ( $sati > 0 ) {
		$dijelovi[] = sprintf( '%d h', $sati );
	}
	$dijelovi[] = sprintf( '%d min', $minute );

	return array(
		'sati'   => $sati,
		'minute' => $minute,
		'tekst'  => implode( ' ', $dijelovi ),
	);
}

/**
 * Cijena proizvoda u prikazu košarice, s porezom kad ga trgovina tako prikazuje.
 *
 * @param WC_Product $proizvod Product.
 * @param string     $vrsta    regular|sale|current.
 * @return float
 */
function farmaceut_kosarica_cijena( WC_Product $proizvod, string $vrsta = 'current' ): float {
	if ( 'regular' === $vrsta ) {
		$iznos = (float) $proizvod->get_regular_price();
	} elseif ( 'sale' === $vrsta ) {
		$iznos = (float) $proizvod->get_sale_price();
	} else {
		$iznos = (float) $proizvod->get_price();
	}

	if ( WC()->cart && WC()->cart->display_prices_including_tax() ) {
		return (float) wc_get_price_including_tax( $proizvod, array( 'price' => $iznos ) );
	}

	return (float) wc_get_price_excluding_tax( $proizvod, array( 'price' => $iznos ) );
}

/**
 * Iznosi sažetka narudžbe.
 *
 * @return array<string, mixed>
 */
function farmaceut_kosarica_sazetak(): array {
	$prazno = array(
		'broj'             => 0,
		'meduzbroj'        => 0.0,
		'popust_proizvoda' => 0.0,
		'kuponi'           => array(),
		'ukupno'           => 0.0,
	);

	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return $prazno;
	}

	$meduzbroj = 0.0;
	$prodajni  = 0.0;
	foreach ( WC()->cart->get_cart() as $stavka ) {
		$proizvod = isset( $stavka['data'] ) && $stavka['data'] instanceof WC_Product ? $stavka['data'] : null;
		if ( ! $proizvod ) {
			continue;
		}
		$kolicina   = isset( $stavka['quantity'] ) ? (int) $stavka['quantity'] : 0;
		$redovna    = farmaceut_kosarica_cijena( $proizvod, 'regular' );
		$trenutna   = farmaceut_kosarica_cijena( $proizvod, 'current' );
		$meduzbroj += ( $redovna > 0 ? $redovna : $trenutna ) * $kolicina;
		$prodajni  += $trenutna * $kolicina;
	}

	$kuponi = array();
	foreach ( WC()->cart->get_coupons() as $kod => $kupon ) {
		$iznos = (float) WC()->cart->get_coupon_discount_amount( $kod, WC()->cart->display_prices_including_tax() );
		if ( $iznos > 0 ) {
			$kuponi[] = array(
				'kod'   => (string) $kod,
				'iznos' => $iznos,
			);
		}
	}

	$ukupno = (float) WC()->cart->get_cart_contents_total();
	if ( WC()->cart->display_prices_including_tax() ) {
		$ukupno += (float) WC()->cart->get_cart_contents_tax();
	}

	return array(
		'broj'             => (int) WC()->cart->get_cart_contents_count(),
		'meduzbroj'        => $meduzbroj,
		'popust_proizvoda' => max( 0, $meduzbroj - $prodajni ),
		'kuponi'           => $kuponi,
		'ukupno'           => $ukupno,
	);
}

/**
 * Prvi primijenjeni kupon, neovisno o ključevima polja.
 *
 * @return string
 */
function farmaceut_kosarica_primijenjeni_kupon(): string {
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return '';
	}

	$kodovi = array_values( WC()->cart->get_applied_coupons() );

	return $kodovi ? (string) $kodovi[0] : '';
}

/**
 * WooCommerce obavijesti koje stranica košarice mora pokazati.
 *
 * @return array<int, array{tip:string,tekst:string}>
 */
function farmaceut_kosarica_obavijesti_wc(): array {
	if ( ! function_exists( 'wc_get_notices' ) ) {
		return array();
	}

	$poruke = array();
	foreach ( array( 'error', 'notice', 'success' ) as $tip ) {
		foreach ( wc_get_notices( $tip ) as $obavijest ) {
			$sirovo = is_array( $obavijest ) && isset( $obavijest['notice'] ) ? $obavijest['notice'] : $obavijest;
			if ( ! is_string( $sirovo ) ) {
				continue;
			}
			$tekst = html_entity_decode( wp_strip_all_tags( $sirovo ), ENT_QUOTES, 'UTF-8' );
			if ( '' === $tekst ) {
				continue;
			}
			$poruke[] = array(
				'tip'   => $tip,
				'tekst' => $tekst,
			);
		}
	}

	return $poruke;
}

/**
 * Ispis WooCommerce obavijesti na košarici.
 */
function farmaceut_kosarica_ispisi_obavijesti() {
	$poruke = farmaceut_kosarica_obavijesti_wc();
	if ( ! $poruke ) {
		return;
	}
	?>
	<div class="kosarica-obavijesti-wc" data-kosarica-obavijesti-wc>
		<?php foreach ( $poruke as $poruka ) : ?>
			<p class="kosarica-poruka kosarica-poruka--<?php echo esc_attr( 'error' === $poruka['tip'] ? 'greska' : 'obavijest' ); ?>">
				<?php echo esc_html( $poruka['tekst'] ); ?>
			</p>
		<?php endforeach; ?>
	</div>
	<?php
	if ( ! defined( 'WC_DOING_AJAX' ) || ! WC_DOING_AJAX ) {
		wc_clear_notices();
	}
}

/**
 * Postavi količinu stavke. Nula uklanja stavku.
 *
 * @param string $kljuc    Cart item key.
 * @param int    $kolicina Quantity.
 * @return bool
 */
function farmaceut_kosarica_postavi_kolicinu( string $kljuc, int $kolicina ): bool {
	if ( ! WC()->cart || '' === $kljuc || ! isset( WC()->cart->get_cart()[ $kljuc ] ) ) {
		return false;
	}

	if ( $kolicina <= 0 ) {
		return (bool) WC()->cart->remove_cart_item( $kljuc );
	}

	return (bool) WC()->cart->set_quantity( $kljuc, $kolicina, true );
}

/**
 * Primijeni jedan kupon i ukloni prethodne.
 *
 * @param string $kod Coupon code.
 * @return bool
 */
function farmaceut_kosarica_primijeni_kupon( string $kod ): bool {
	if ( ! WC()->cart ) {
		return false;
	}

	$kod = wc_format_coupon_code( $kod );
	if ( '' === $kod ) {
		return false;
	}

	$prethodni = WC()->cart->get_applied_coupons();
	if ( in_array( $kod, $prethodni, true ) ) {
		return true;
	}

	foreach ( $prethodni as $postojeci ) {
		WC()->cart->remove_coupon( $postojeci );
	}

	$uspjeh = WC()->cart->apply_coupon( $kod );
	if ( $uspjeh && in_array( $kod, WC()->cart->get_applied_coupons(), true ) ) {
		WC()->cart->calculate_totals();
		return true;
	}

	$greske = wc_get_notices( 'error' );
	wc_clear_notices();
	foreach ( $prethodni as $postojeci ) {
		WC()->cart->apply_coupon( $postojeci );
	}
	wc_clear_notices();
	foreach ( $greske as $greska ) {
		if ( ! empty( $greska['notice'] ) ) {
			wc_add_notice( (string) $greska['notice'], 'error' );
		}
	}
	WC()->cart->calculate_totals();

	return false;
}

/**
 * Zamijeni varijaciju postojeće stavke.
 *
 * @param string               $kljuc         Cart item key.
 * @param int                  $variation_id  New variation ID.
 * @param int                  $kolicina      Quantity.
 * @param array<string,string> $atributi      Variation attributes.
 * @return bool
 */
function farmaceut_kosarica_zamijeni_varijaciju( string $kljuc, int $variation_id, int $kolicina, array $atributi ): bool {
	if ( ! WC()->cart || ! isset( WC()->cart->get_cart()[ $kljuc ] ) ) {
		return false;
	}

	$stara    = WC()->cart->get_cart()[ $kljuc ];
	$proizvod = wc_get_product( $variation_id );
	if ( ! $proizvod instanceof WC_Product_Variation ) {
		return false;
	}

	$roditelj = $proizvod->get_parent_id();
	WC()->cart->remove_cart_item( $kljuc );
	$novi = WC()->cart->add_to_cart( $roditelj, max( 1, $kolicina ), $variation_id, $atributi );
	if ( $novi ) {
		return true;
	}

	WC()->cart->add_to_cart(
		isset( $stara['product_id'] ) ? (int) $stara['product_id'] : 0,
		isset( $stara['quantity'] ) ? (int) $stara['quantity'] : 1,
		isset( $stara['variation_id'] ) ? (int) $stara['variation_id'] : 0,
		isset( $stara['variation'] ) && is_array( $stara['variation'] ) ? $stara['variation'] : array()
	);

	return false;
}

/**
 * HTML stranice košarice.
 *
 * @return string
 */
function farmaceut_html_stranice_kosarice(): string {
	if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
		return '';
	}

	remove_action( 'woocommerce_before_cart', 'woocommerce_output_all_notices', 10 );

	ob_start();
	if ( WC()->cart->is_empty() ) {
		wc_get_template( 'cart/cart-empty.php' );
	} else {
		wc_get_template( 'cart/cart.php' );
	}

	return (string) ob_get_clean();
}

/**
 * HTML potvrde pražnjenja košarice.
 *
 * @return string
 */
function farmaceut_html_ukloni_kosaricu(): string {
	ob_start();
	get_template_part( 'template-parts/popup-ukloni-kosaricu' );
	return (string) ob_get_clean();
}

/**
 * Fragmenti za osvježavanje stranice košarice.
 *
 * @return array<string, string>
 */
function farmaceut_kosarica_fragmenti(): array {
	return array(
		'[data-kosarica]' => farmaceut_html_stranice_kosarice(),
	);
}

/**
 * JSON odgovor nakon izmjene košarice.
 *
 * @param bool   $uspjeh Success.
 * @param string $poruka Message.
 */
function farmaceut_kosarica_odgovor( bool $uspjeh, string $poruka = '' ) {
	if ( WC()->cart ) {
		WC()->cart->calculate_totals();
		WC()->cart->check_cart_items();
		WC()->cart->check_cart_coupons();
	}

	$obavijesti = farmaceut_kosarica_obavijesti_wc();
	$fragmenti  = farmaceut_fragment_badgea( farmaceut_kosarica_fragmenti() );
	wc_clear_notices();

	wp_send_json(
		array(
			'uspjeh'     => $uspjeh,
			'poruka'     => $poruka,
			'obavijesti' => $obavijesti,
			'prazna'     => ! WC()->cart || WC()->cart->is_empty(),
			'kupon'      => farmaceut_kosarica_primijenjeni_kupon(),
			'fragments'  => $fragmenti,
		)
	);
}

/**
 * Provjeri nonce zahtjeva košarice.
 */
function farmaceut_kosarica_provjeri_nonce() {
	$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
	if ( ! wp_verify_nonce( $nonce, 'farmaceut-kosarica' ) ) {
		farmaceut_kosarica_odgovor( false, __( 'Košarica nije ažurirana.', 'farmaceut' ) );
	}
}

/**
 * AJAX: količina stavke.
 */
function farmaceut_ajax_kosarica_kolicina() {
	farmaceut_kosarica_provjeri_nonce();
	$kljuc    = isset( $_POST['kljuc'] ) ? sanitize_text_field( wp_unslash( $_POST['kljuc'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$kolicina = isset( $_POST['kolicina'] ) ? wc_stock_amount( wp_unslash( $_POST['kolicina'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$uspjeh   = farmaceut_kosarica_postavi_kolicinu( $kljuc, (int) $kolicina );
	farmaceut_kosarica_odgovor( $uspjeh, $uspjeh ? '' : __( 'Količina nije ažurirana.', 'farmaceut' ) );
}
add_action( 'wc_ajax_farmaceut_kosarica_kolicina', 'farmaceut_ajax_kosarica_kolicina' );
add_action( 'wc_ajax_nopriv_farmaceut_kosarica_kolicina', 'farmaceut_ajax_kosarica_kolicina' );

/**
 * AJAX: ukloni jednu stavku.
 */
function farmaceut_ajax_kosarica_ukloni() {
	farmaceut_kosarica_provjeri_nonce();
	$kljuc  = isset( $_POST['kljuc'] ) ? sanitize_text_field( wp_unslash( $_POST['kljuc'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$uspjeh = farmaceut_kosarica_postavi_kolicinu( $kljuc, 0 );
	farmaceut_kosarica_odgovor( $uspjeh, $uspjeh ? __( 'Proizvod je uklonjen iz košarice.', 'farmaceut' ) : __( 'Proizvod nije uklonjen.', 'farmaceut' ) );
}
add_action( 'wc_ajax_farmaceut_kosarica_ukloni', 'farmaceut_ajax_kosarica_ukloni' );
add_action( 'wc_ajax_nopriv_farmaceut_kosarica_ukloni', 'farmaceut_ajax_kosarica_ukloni' );

/**
 * AJAX: isprazni košaricu.
 */
function farmaceut_ajax_kosarica_isprazni() {
	farmaceut_kosarica_provjeri_nonce();
	if ( WC()->cart ) {
		WC()->cart->empty_cart();
	}
	farmaceut_kosarica_odgovor( true, __( 'Košarica je ispražnjena.', 'farmaceut' ) );
}
add_action( 'wc_ajax_farmaceut_kosarica_isprazni', 'farmaceut_ajax_kosarica_isprazni' );
add_action( 'wc_ajax_nopriv_farmaceut_kosarica_isprazni', 'farmaceut_ajax_kosarica_isprazni' );

/**
 * AJAX: primijeni kupon.
 */
function farmaceut_ajax_kosarica_kupon() {
	farmaceut_kosarica_provjeri_nonce();
	$kod    = isset( $_POST['kupon'] ) ? wc_format_coupon_code( wp_unslash( $_POST['kupon'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$uspjeh = farmaceut_kosarica_primijeni_kupon( $kod );
	$poruka = $uspjeh ? '' : __( 'Kod za popust nije prihvaćen.', 'farmaceut' );
	if ( ! $uspjeh ) {
		$obavijesti = array_values( wc_get_notices( 'error' ) );
		wc_clear_notices();
		if ( isset( $obavijesti[0]['notice'] ) && is_string( $obavijesti[0]['notice'] ) ) {
			$poruka = html_entity_decode( wp_strip_all_tags( $obavijesti[0]['notice'] ), ENT_QUOTES, 'UTF-8' );
		}
	}
	farmaceut_kosarica_odgovor( $uspjeh, $poruka );
}
add_action( 'wc_ajax_farmaceut_kosarica_kupon', 'farmaceut_ajax_kosarica_kupon' );
add_action( 'wc_ajax_nopriv_farmaceut_kosarica_kupon', 'farmaceut_ajax_kosarica_kupon' );

/**
 * AJAX: ukloni kupon.
 */
function farmaceut_ajax_kosarica_ukloni_kupon() {
	farmaceut_kosarica_provjeri_nonce();
	$kod = isset( $_POST['kupon'] ) ? wc_format_coupon_code( wp_unslash( $_POST['kupon'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	if ( WC()->cart && '' !== $kod ) {
		WC()->cart->remove_coupon( $kod );
	}
	farmaceut_kosarica_odgovor( true, __( 'Kod za popust je uklonjen.', 'farmaceut' ) );
}
add_action( 'wc_ajax_farmaceut_kosarica_ukloni_kupon', 'farmaceut_ajax_kosarica_ukloni_kupon' );
add_action( 'wc_ajax_nopriv_farmaceut_kosarica_ukloni_kupon', 'farmaceut_ajax_kosarica_ukloni_kupon' );

/**
 * AJAX: zamijeni varijaciju.
 */
function farmaceut_ajax_kosarica_varijacija() {
	farmaceut_kosarica_provjeri_nonce();
	$kljuc        = isset( $_POST['kljuc'] ) ? sanitize_text_field( wp_unslash( $_POST['kljuc'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$variation_id = isset( $_POST['variation_id'] ) ? absint( wp_unslash( $_POST['variation_id'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
	$kolicina     = isset( $_POST['kolicina'] ) ? wc_stock_amount( wp_unslash( $_POST['kolicina'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	$atributi     = array();
	foreach ( $_POST as $kljuc_polja => $vrijednost ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( ! is_string( $kljuc_polja ) || ! str_starts_with( $kljuc_polja, 'attribute_' ) || ! is_string( $vrijednost ) ) {
			continue;
		}
		$atributi[ $kljuc_polja ] = wc_clean( wp_unslash( $vrijednost ) );
	}

	$uspjeh = farmaceut_kosarica_zamijeni_varijaciju( $kljuc, $variation_id, (int) $kolicina, $atributi );
	farmaceut_kosarica_odgovor( $uspjeh, $uspjeh ? __( 'Varijacija je promijenjena.', 'farmaceut' ) : __( 'Varijacija nije promijenjena.', 'farmaceut' ) );
}
add_action( 'wc_ajax_farmaceut_kosarica_varijacija', 'farmaceut_ajax_kosarica_varijacija' );
add_action( 'wc_ajax_nopriv_farmaceut_kosarica_varijacija', 'farmaceut_ajax_kosarica_varijacija' );

/**
 * Učitava stil i skriptu stranice košarice.
 */
function farmaceut_ucitaj_stranicu_kosarice() {
	if ( ! function_exists( 'is_cart' ) || ! is_cart() ) {
		return;
	}

	$uri = get_template_directory_uri();
	wp_enqueue_style(
		'farmaceut-kosarica-stranica',
		$uri . '/assets/css/kosarica-stranica.css',
		array( 'farmaceut-kosarica' ),
		farmaceut_verzija_datoteke( '/assets/css/kosarica-stranica.css' )
	);
	wp_enqueue_script(
		'farmaceut-kosarica-stranica',
		$uri . '/assets/js/kosarica-stranica.js',
		array( 'farmaceut-kosarica' ),
		farmaceut_verzija_datoteke( '/assets/js/kosarica-stranica.js' ),
		true
	);
	wp_localize_script(
		'farmaceut-kosarica-stranica',
		'farmaceutKosaricaStranica',
		array(
			'nonce'      => wp_create_nonce( 'farmaceut-kosarica' ),
			'kolicina'   => home_url( '/?wc-ajax=farmaceut_kosarica_kolicina' ),
			'ukloni'     => home_url( '/?wc-ajax=farmaceut_kosarica_ukloni' ),
			'isprazni'   => home_url( '/?wc-ajax=farmaceut_kosarica_isprazni' ),
			'kupon'      => home_url( '/?wc-ajax=farmaceut_kosarica_kupon' ),
			'bezKupona'  => home_url( '/?wc-ajax=farmaceut_kosarica_ukloni_kupon' ),
			'varijacija' => home_url( '/?wc-ajax=farmaceut_kosarica_varijacija' ),
			'greska'     => __( 'Košarica nije ažurirana.', 'farmaceut' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'farmaceut_ucitaj_stranicu_kosarice', 25 );

/**
 * Košarica koristi klasični predložak teme, ne WooCommerce blok.
 *
 * @param string $sadrzaj Page content.
 * @return string
 */
function farmaceut_kosarica_sadrzaj( $sadrzaj ) {
	if ( ! function_exists( 'is_cart' ) || ! is_cart() || ! in_the_loop() || ! is_main_query() ) {
		return $sadrzaj;
	}

	return do_shortcode( '[woocommerce_cart]' );
}
add_filter( 'the_content', 'farmaceut_kosarica_sadrzaj' );

/**
 * Sakrij zadani WooCommerce sažetak jer ga zamjenjuje predložak teme.
 */
function farmaceut_kosarica_makni_zadani_sazetak() {
	remove_action( 'woocommerce_cart_collaterals', 'woocommerce_cross_sell_display' );
	remove_action( 'woocommerce_cart_collaterals', 'woocommerce_cart_totals', 10 );
	if ( function_exists( 'is_cart' ) && is_cart() ) {
		remove_action( 'woocommerce_before_cart', 'woocommerce_output_all_notices', 10 );
	}
}
add_action( 'wp', 'farmaceut_kosarica_makni_zadani_sazetak' );
