<?php
/**
 * Overlay pretrage u zaglavlju i popularne pretrage.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Zadane popularne pretrage.
 *
 * @return string[]
 */
function farmaceut_pretraga_popularne_zadano(): array {
	return array(
		'magnezij',
		'cink',
		'vitamini',
		'probava',
		'multivitamin',
		'dijabetes',
		'imunitet',
	);
}

/**
 * Popularne pretrage iz admin postavke.
 *
 * @return string[]
 */
function farmaceut_pretraga_popularne(): array {
	$spremljeno = get_option( 'farmaceut_popularne_pretrage', null );
	if ( ! is_string( $spremljeno ) || '' === trim( $spremljeno ) ) {
		return farmaceut_pretraga_popularne_zadano();
	}

	$pojmovi = array();
	foreach ( preg_split( '/\r\n|\r|\n/', $spremljeno ) as $red ) {
		$pojam = sanitize_text_field( (string) $red );
		if ( '' === $pojam ) {
			continue;
		}
		$pojmovi[] = $pojam;
		if ( count( $pojmovi ) >= 8 ) {
			break;
		}
	}

	return $pojmovi ? $pojmovi : farmaceut_pretraga_popularne_zadano();
}

/**
 * Spremi popis popularnih pretraga.
 *
 * @param mixed $ulaz Raw option.
 */
function farmaceut_pretraga_sanitiziraj_popularne( $ulaz ): string {
	$redovi = preg_split( '/\r\n|\r|\n/', (string) $ulaz );
	$cisti  = array();
	if ( is_array( $redovi ) ) {
		foreach ( $redovi as $red ) {
			$pojam = sanitize_text_field( (string) $red );
			if ( '' === $pojam ) {
				continue;
			}
			$cisti[] = $pojam;
			if ( count( $cisti ) >= 8 ) {
				break;
			}
		}
	}

	return implode( "\n", $cisti );
}

/**
 * Admin izbornik za popularne pretrage.
 */
function farmaceut_pretraga_admin_izbornik(): void {
	add_options_page(
		__( 'Popularne pretrage', 'farmaceut' ),
		__( 'Popularne pretrage', 'farmaceut' ),
		'manage_options',
		'farmaceut-popularne-pretrage',
		'farmaceut_pretraga_admin_stranica'
	);
}
add_action( 'admin_menu', 'farmaceut_pretraga_admin_izbornik' );

/**
 * Registrira postavku.
 */
function farmaceut_pretraga_admin_postavke(): void {
	register_setting(
		'farmaceut_pretraga_grupa',
		'farmaceut_popularne_pretrage',
		array(
			'type'              => 'string',
			'sanitize_callback' => 'farmaceut_pretraga_sanitiziraj_popularne',
			'default'           => implode( "\n", farmaceut_pretraga_popularne_zadano() ),
		)
	);
}
add_action( 'admin_init', 'farmaceut_pretraga_admin_postavke' );

/**
 * Admin stranica.
 */
function farmaceut_pretraga_admin_stranica(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Popularne pretrage', 'farmaceut' ); ?></h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'farmaceut_pretraga_grupa' ); ?>
			<p><?php esc_html_e( 'Jedan pojam po retku, najviše 8. Prikazuju se u overlayu pretrage i na naslovnici.', 'farmaceut' ); ?></p>
			<textarea class="large-text" rows="10" name="farmaceut_popularne_pretrage"><?php echo esc_textarea( implode( "\n", farmaceut_pretraga_popularne() ) ); ?></textarea>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

/**
 * HTML kartice za prijedlog proizvoda.
 *
 * @param array<string, mixed> $kartica Card data.
 * @param int                  $id      Product ID.
 * @return array<string, mixed>
 */
function farmaceut_pretraga_kartica_html( array $kartica, int $id ): array {
	$proizvod = function_exists( 'wc_get_product' ) ? wc_get_product( $id ) : null;
	if ( ! $proizvod instanceof WC_Product ) {
		return $kartica;
	}

	ob_start();
	get_template_part(
		'template-parts/kartica-proizvoda',
		null,
		array(
			'proizvod'      => $proizvod,
			'naslov_razina' => 3,
		)
	);
	$kartica['html'] = (string) ob_get_clean();
	$kartica['id']   = $id;

	return $kartica;
}
add_filter( 'farmaceut_prijedlog_proizvoda', 'farmaceut_pretraga_kartica_html', 10, 2 );

/**
 * Učitava stil i skriptu overlaya na svakoj stranici sa zaglavljem.
 */
function farmaceut_ucitaj_pretragu(): void {
	$uri = get_template_directory_uri();

	if ( function_exists( 'WC' ) ) {
		wp_enqueue_style(
			'farmaceut-kartica',
			$uri . '/assets/css/kartica.css',
			array( 'farmaceut-header-footer' ),
			farmaceut_verzija_datoteke( '/assets/css/kartica.css' )
		);
	}

	wp_enqueue_style(
		'farmaceut-pretraga',
		$uri . '/assets/css/pretraga.css',
		array( 'farmaceut-header-footer' ),
		farmaceut_verzija_datoteke( '/assets/css/pretraga.css' )
	);

	wp_enqueue_script(
		'farmaceut-pretraga',
		$uri . '/assets/js/pretraga.js',
		array(),
		farmaceut_verzija_datoteke( '/assets/js/pretraga.js' ),
		true
	);

	wp_localize_script(
		'farmaceut-pretraga',
		'farmaceutPretraga',
		array(
			'prijedlozi' => rest_url( 'farmaceut/v1/prijedlozi' ),
			'rezultati'  => home_url( '/' ),
			'popularne'  => farmaceut_pretraga_popularne(),
			/* translators: %s: search query. */
			'nema'       => __( 'Nema rezultata za \'%s\'. Pokušaj s drugim pojmom.', 'farmaceut' ),
			/* translators: %d: number of matching products. */
			'broj'       => __( 'Pronađeno %d rezultata.', 'farmaceut' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'farmaceut_ucitaj_pretragu', 20 );
