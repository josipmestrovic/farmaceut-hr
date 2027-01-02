<?php
/**
 * Uzorci proizvoda za razvojnu stranicu i staging.
 *
 * Pokreće se s:
 *   wp eval-file alati/seed-dev-stranicu.php
 *   wp eval-file alati/seed-dev-stranicu.php dodaj
 *   wp eval-file alati/seed-dev-stranicu.php ukloni
 *   wp eval-file alati/seed-dev-stranicu.php dodaj staging
 *
 * Briše ranije seedane proizvode (SKU počinje s FARM-DEV-) i, u načinu dodaj,
 * ponovno ih stvara. Način ukloni briše samo taj seed sadržaj.
 *
 * Staging (drugi argument staging) ne mijenja WooCommerce postavke, stranice,
 * postojeće brendove ni prave proizvode. Produkcijski host se uvijek odbija.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	fwrite( STDERR, "Ovu datoteku pokreni kroz WP-CLI.\n" );
	exit( 1 );
}

if ( ! defined( 'FARMACEUT_DEV_SKU_PREFIKS' ) ) {
	define( 'FARMACEUT_DEV_SKU_PREFIKS', 'FARM-DEV-' );
}

/**
 * Prekini seed s porukom.
 *
 * @param string $poruka Error message.
 */
function farmaceut_dev_prekini( string $poruka ): void {
	fwrite( STDERR, $poruka . "\n" );
	exit( 1 );
}

/**
 * SKU pripada seed sadržaju.
 *
 * @param string $sku Product SKU.
 */
function farmaceut_dev_sku_pripada_seedu( string $sku ): bool {
	return '' !== $sku && 0 === strpos( $sku, FARMACEUT_DEV_SKU_PREFIKS );
}

/**
 * Host iz URL-a, mala slova.
 *
 * @param string $url Site URL.
 */
function farmaceut_dev_host_iz_urla( string $url ): string {
	$host = wp_parse_url( $url, PHP_URL_HOST );
	return is_string( $host ) ? strtolower( $host ) : '';
}

/**
 * Hostovi trenutne stranice.
 *
 * @return string[]
 */
function farmaceut_dev_hostovi_stranice(): array {
	$hostovi = array();
	foreach ( array( home_url(), site_url() ) as $url ) {
		$host = farmaceut_dev_host_iz_urla( (string) $url );
		if ( '' !== $host ) {
			$hostovi[] = $host;
		}
	}

	return array_values( array_unique( $hostovi ) );
}

/**
 * Produkcijski host trgovine.
 *
 * @param string $host Hostname.
 */
function farmaceut_dev_host_je_produkcija( string $host ): bool {
	return in_array( strtolower( $host ), array( 'farmaceut.hr', 'www.farmaceut.hr' ), true );
}

/**
 * Staging host.
 *
 * @param string $host Hostname.
 */
function farmaceut_dev_host_je_staging( string $host ): bool {
	return 'staging.farmaceut.hr' === strtolower( $host );
}

/**
 * Lokalni razvojni host.
 *
 * @param string $host Hostname.
 */
function farmaceut_dev_host_je_lokalan( string $host ): bool {
	return in_array( strtolower( $host ), array( 'localhost', '127.0.0.1' ), true );
}

/**
 * Provjeri smije li se seed pokrenuti u zadanoj okolini.
 *
 * @param string $okolina Empty, lokalno or staging.
 * @return string Empty on success, otherwise error message.
 */
function farmaceut_dev_provjeri_okolinu( string $okolina ): string {
	$hostovi = farmaceut_dev_hostovi_stranice();
	if ( ! $hostovi ) {
		return 'Zaštita: nije moguće pročitati host stranice.';
	}

	foreach ( $hostovi as $host ) {
		if ( farmaceut_dev_host_je_produkcija( $host ) ) {
			return 'Zaštita: seed se ne smije pokretati na produkciji.';
		}
	}

	if ( 'staging' === $okolina ) {
		foreach ( $hostovi as $host ) {
			if ( ! farmaceut_dev_host_je_staging( $host ) ) {
				return 'Zaštita: staging seed zahtijeva host staging.farmaceut.hr.';
			}
		}
		return '';
	}

	if ( '' !== $okolina && 'lokalno' !== $okolina ) {
		return 'Nepoznata okolina seeda.';
	}

	return '';
}

/**
 * Smiju li se mijenjati lokalne WooCommerce postavke.
 *
 * @param string $okolina Requested environment.
 */
function farmaceut_dev_smije_lokalne_postavke( string $okolina ): bool {
	if ( 'staging' === $okolina ) {
		return false;
	}

	foreach ( farmaceut_dev_hostovi_stranice() as $host ) {
		if ( farmaceut_dev_host_je_staging( $host ) || farmaceut_dev_host_je_produkcija( $host ) ) {
			return false;
		}
		if ( ! farmaceut_dev_host_je_lokalan( $host ) ) {
			return false;
		}
	}

	return true;
}

/**
 * Pronađi ili stvori kategoriju proizvoda. Postojeću ne mijenja.
 *
 * @param string $naziv Category name.
 * @param string $slug  Category slug.
 * @return int
 */
function farmaceut_dev_kategorija( string $naziv, string $slug, int $roditelj = 0 ): int {
	$postojeca = get_term_by( 'slug', $slug, 'product_cat' );
	if ( $postojeca && ! is_wp_error( $postojeca ) ) {
		return (int) $postojeca->term_id;
	}

	$rezultat = wp_insert_term(
		$naziv,
		'product_cat',
		array(
			'slug'   => $slug,
			'parent' => $roditelj,
		)
	);
	if ( is_wp_error( $rezultat ) ) {
		farmaceut_dev_prekini( $rezultat->get_error_message() );
	}

	return (int) $rezultat['term_id'];
}

/**
 * Spremi podatke koje plugin farmaceut-cjenik čita.
 *
 * @param WC_Product $proizvod Product.
 * @param string     $bazna    Base price.
 * @param string     $kolicina Net quantity.
 * @param string     $jedinica Unit.
 */
function farmaceut_dev_podaci_cjene( WC_Product $proizvod, string $bazna, string $kolicina, string $jedinica ): void {
	$proizvod->update_meta_data( '_farmaceut_bazna_cijena', $bazna );
	$proizvod->update_meta_data( '_farmaceut_bazna_datum', '2025-05-02' );
	$proizvod->update_meta_data( '_farmaceut_bazna_osnova', 'osnova_2025' );
	$proizvod->update_meta_data( '_farmaceut_bazna_izvor', 'dev-seed' );
	$proizvod->update_meta_data( '_farmaceut_bazna_potvrdeno', 'yes' );
	$proizvod->update_meta_data( '_farmaceut_neto_kolicina', $kolicina );
	$proizvod->update_meta_data( '_farmaceut_neto_jedinica', $jedinica );
}

/**
 * ID-evi proizvoda i varijacija čiji SKU počinje s FARM-DEV-.
 *
 * @return int[]
 */
function farmaceut_dev_pronadji_seed_sku_ids(): array {
	global $wpdb;

	$like = $wpdb->esc_like( FARMACEUT_DEV_SKU_PREFIKS ) . '%';
	$ids  = $wpdb->get_col(
		$wpdb->prepare(
			"SELECT pm.post_id
			FROM {$wpdb->postmeta} pm
			INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
			WHERE pm.meta_key = '_sku'
			AND pm.meta_value LIKE %s
			AND p.post_type IN ('product', 'product_variation')",
			$like
		)
	);

	return array_map( 'intval', $ids ? $ids : array() );
}

/**
 * Obriši samo seed proizvode, njihove seed slike i seed kupone.
 *
 * @return array{proizvodi:int,varijacije:int,slike:int,kuponi:int}
 */
function farmaceut_dev_ukloni(): array {
	$roditelji  = array();
	$varijacije = array();

	foreach ( farmaceut_dev_pronadji_seed_sku_ids() as $id ) {
		$proizvod = wc_get_product( $id );
		if ( ! $proizvod ) {
			continue;
		}
		if ( ! farmaceut_dev_sku_pripada_seedu( (string) $proizvod->get_sku() ) ) {
			continue;
		}
		if ( $proizvod->is_type( 'variation' ) ) {
			$varijacije[] = $proizvod;
		} else {
			$roditelji[] = $proizvod;
		}
	}

	$roditelj_ids         = array();
	$uklonjeno_proizvoda  = 0;
	$uklonjeno_varijacija = 0;

	foreach ( $roditelji as $roditelj ) {
		$roditelj_ids[] = $roditelj->get_id();
	}

	foreach ( $varijacije as $varijacija ) {
		if ( in_array( $varijacija->get_parent_id(), $roditelj_ids, true ) ) {
			continue;
		}
		$svjeza = wc_get_product( $varijacija->get_id() );
		if ( ! $svjeza || ! farmaceut_dev_sku_pripada_seedu( (string) $svjeza->get_sku() ) ) {
			continue;
		}
		$svjeza->delete( true );
		++$uklonjeno_varijacija;
	}

	foreach ( $roditelji as $roditelj ) {
		$svjezi = wc_get_product( $roditelj->get_id() );
		if ( ! $svjezi || ! farmaceut_dev_sku_pripada_seedu( (string) $svjezi->get_sku() ) ) {
			continue;
		}
		if ( $svjezi->is_type( 'variable' ) ) {
			$uklonjeno_varijacija += count( $svjezi->get_children() );
		}
		$svjezi->delete( true );
		++$uklonjeno_proizvoda;
	}

	return array(
		'proizvodi'  => $uklonjeno_proizvoda,
		'varijacije' => $uklonjeno_varijacija,
		'slike'      => farmaceut_dev_ukloni_slike(),
		'kuponi'     => farmaceut_dev_ukloni_kupone(),
	);
}

/**
 * Koristi li neki preostali proizvod ovu sliku.
 *
 * @param int $slika_id Attachment ID.
 */
function farmaceut_dev_slika_se_koristi( int $slika_id ): bool {
	global $wpdb;

	$vrijednost = (string) $slika_id;
	$kao_thumb  = $wpdb->get_var(
		$wpdb->prepare(
			"SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_thumbnail_id' AND meta_value = %s LIMIT 1",
			$vrijednost
		)
	);
	if ( $kao_thumb ) {
		return true;
	}

	$u_galeriji = $wpdb->get_var(
		$wpdb->prepare(
			"SELECT post_id FROM {$wpdb->postmeta}
			WHERE meta_key = '_product_image_gallery'
			AND (
				meta_value = %s
				OR meta_value LIKE %s
				OR meta_value LIKE %s
				OR meta_value LIKE %s
			)
			LIMIT 1",
			$vrijednost,
			$wpdb->esc_like( $vrijednost . ',' ) . '%',
			'%' . $wpdb->esc_like( ',' . $vrijednost ),
			'%' . $wpdb->esc_like( ',' . $vrijednost . ',' ) . '%'
		)
	);

	return (bool) $u_galeriji;
}

/**
 * Obriši seed slike koje više nijedan proizvod ne koristi.
 *
 * @return int
 */
function farmaceut_dev_ukloni_slike(): int {
	$ids = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => -1,
			'meta_key'       => '_farmaceut_dev_slika',
			'fields'         => 'ids',
		)
	);

	$obrisano = 0;
	foreach ( $ids as $id ) {
		$id = (int) $id;
		if ( farmaceut_dev_slika_se_koristi( $id ) ) {
			continue;
		}
		if ( wp_delete_attachment( $id, true ) ) {
			++$obrisano;
		}
	}

	return $obrisano;
}

/**
 * Obriši kupone koje je seed označio. Prave kupone ne dira.
 *
 * @return int
 */
function farmaceut_dev_ukloni_kupone(): int {
	$ids = get_posts(
		array(
			'post_type'      => 'shop_coupon',
			'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'trash' ),
			'posts_per_page' => -1,
			'meta_key'       => '_farmaceut_dev_kupon',
			'meta_value'     => 'yes',
			'fields'         => 'ids',
		)
	);

	$obrisano = 0;
	foreach ( $ids as $id ) {
		if ( wp_delete_post( (int) $id, true ) ) {
			++$obrisano;
		}
	}

	return $obrisano;
}

/**
 * Mapa s WebP slikama za seed.
 */
function farmaceut_dev_mapa_slika(): string {
	$iz_okoline = getenv( 'FARMACEUT_SEED_SLIKE_DIR' );
	if ( is_string( $iz_okoline ) && '' !== $iz_okoline && is_dir( $iz_okoline ) ) {
		return rtrim( $iz_okoline, '/\\' );
	}

	return get_template_directory() . '/assets/slike';
}

/**
 * Spremi sliku kao privitak i vrati ID.
 *
 * @param string $datoteka File name.
 * @param string $naslov   Attachment title.
 * @return int
 */
function farmaceut_dev_slika( string $datoteka, string $naslov ): int {
	$izvor = farmaceut_dev_mapa_slika() . '/' . $datoteka;
	if ( ! file_exists( $izvor ) ) {
		$izvor = get_template_directory() . '/assets/slike/' . $datoteka;
	}
	if ( ! file_exists( $izvor ) ) {
		return 0;
	}

	$postoji = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => 1,
			'meta_key'       => '_farmaceut_dev_slika',
			'meta_value'     => $datoteka,
			'fields'         => 'ids',
		)
	);
	if ( $postoji ) {
		return (int) $postoji[0];
	}

	$upload = wp_upload_bits( $datoteka, null, (string) file_get_contents( $izvor ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	if ( ! empty( $upload['error'] ) ) {
		return 0;
	}

	$id = wp_insert_attachment(
		array(
			'post_title'     => $naslov,
			'post_mime_type' => wp_check_filetype( $datoteka )['type'] ?? 'image/webp',
			'post_status'    => 'inherit',
		),
		$upload['file']
	);
	if ( ! $id || is_wp_error( $id ) ) {
		return 0;
	}

	require_once ABSPATH . 'wp-admin/includes/image.php';
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $upload['file'] ) );
	update_post_meta( $id, '_farmaceut_dev_slika', $datoteka );

	return (int) $id;
}

/**
 * Stvori varijabilni proizvod s dvije veličine.
 *
 * @param string $naziv      Name.
 * @param string $sku        Parent SKU.
 * @param int[]  $kategorije Category IDs.
 * @param bool   $akcija     Whether variations are on sale.
 */
function farmaceut_dev_varijabilni( string $naziv, string $sku, array $kategorije, bool $akcija ): void {
	$atribut = new WC_Product_Attribute();
	$atribut->set_name( 'Veličina' );
	$atribut->set_options( array( '60 kapsula', '120 kapsula' ) );
	$atribut->set_visible( true );
	$atribut->set_variation( true );

	$roditelj = new WC_Product_Variable();
	$roditelj->set_name( $naziv );
	$roditelj->set_sku( $sku );
	$roditelj->set_status( 'publish' );
	$roditelj->set_catalog_visibility( 'visible' );
	$roditelj->set_category_ids( $kategorije );
	$roditelj->set_attributes( array( $atribut ) );
	$roditelj->set_short_description( $akcija ? 'Varijabilni proizvod na akciji.' : 'Varijabilni proizvod.' );
	$roditelj_id = $roditelj->save();

	$varijante = array(
		array(
			'sku'      => $sku . '-60',
			'opc'      => '60 kapsula',
			'cijena'   => '16.00',
			'akcija'   => '13.50',
			'zaliha'   => 10,
			'kolicina' => '60',
		),
		array(
			'sku'      => $sku . '-120',
			'opc'      => '120 kapsula',
			'cijena'   => '28.00',
			'akcija'   => '23.90',
			'zaliha'   => 6,
			'kolicina' => '120',
		),
	);

	foreach ( $varijante as $podaci ) {
		$v = new WC_Product_Variation();
		$v->set_parent_id( $roditelj_id );
		$v->set_sku( $podaci['sku'] );
		$v->set_attributes( array( sanitize_title( 'Veličina' ) => $podaci['opc'] ) );
		$v->set_regular_price( $podaci['cijena'] );
		if ( $akcija ) {
			$v->set_sale_price( $podaci['akcija'] );
		}
		$v->set_manage_stock( true );
		$v->set_stock_quantity( $podaci['zaliha'] );
		$v->set_stock_status( 'instock' );
		farmaceut_dev_podaci_cjene( $v, $podaci['cijena'], $podaci['kolicina'], 'kom' );
		$v->save();
	}

	WC_Product_Variable::sync( $roditelj_id );
}

/**
 * Dodijeli brend ako taksonomija postoji.
 *
 * @param string $sku            Product SKU.
 * @param string $naziv          Brand name.
 * @param string $slug           Brand slug.
 * @param bool   $azuriraj_opis  Whether existing brand text may be updated.
 */
function farmaceut_dev_brend( string $sku, string $naziv, string $slug, bool $azuriraj_opis ): void {
	if ( ! taxonomy_exists( 'product_brand' ) ) {
		return;
	}

	$id = wc_get_product_id_by_sku( $sku );
	if ( ! $id ) {
		return;
	}

	$pojam      = get_term_by( 'slug', $slug, 'product_brand' );
	$novi_brend = false;
	if ( ! $pojam ) {
		$stvoren = wp_insert_term( $naziv, 'product_brand', array( 'slug' => $slug ) );
		if ( is_wp_error( $stvoren ) ) {
			return;
		}
		$novi_brend = true;
		$pojam      = get_term_by( 'slug', $slug, 'product_brand' );
	}

	wp_set_object_terms( $id, $slug, 'product_brand' );

	if ( ! $pojam || is_wp_error( $pojam ) ) {
		return;
	}

	if ( ! $azuriraj_opis && ! $novi_brend ) {
		return;
	}

	$opis = 'solgar' === $slug ? 'Solgar proizvodi dodatke prehrani.' : 'Dietpharm proizvodi dodatke prehrani.';
	wp_update_term(
		$pojam->term_id,
		'product_brand',
		array(
			'description' => $opis,
		)
	);
	update_term_meta( $pojam->term_id, 'farmaceut_brend_web', 'https://www.farmaceut.hr/' );
}

/**
 * Registrira pa_* atribut ako još ne postoji.
 *
 * @param string $naziv Label.
 * @param string $slug  Slug without pa_.
 */
function farmaceut_dev_atribut( string $naziv, string $slug ): string {
	$taksonomija = wc_attribute_taxonomy_name( $slug );
	$postoji     = false;
	foreach ( wc_get_attribute_taxonomies() as $atribut ) {
		if ( $slug === $atribut->attribute_name ) {
			$postoji = true;
			break;
		}
	}
	if ( ! $postoji ) {
		wc_create_attribute(
			array(
				'name'         => $naziv,
				'slug'         => $slug,
				'type'         => 'select',
				'order_by'     => 'menu_order',
				'has_archives' => false,
			)
		);
		delete_transient( 'wc_attribute_taxonomies' );
	}
	if ( ! taxonomy_exists( $taksonomija ) ) {
		register_taxonomy( $taksonomija, array( 'product' ), array( 'hierarchical' => false ) );
	}

	return $taksonomija;
}

/**
 * Dodijeli pojmove atributa FARM-DEV proizvodu.
 *
 * @param string   $sku         Product SKU.
 * @param string   $taksonomija Taxonomy.
 * @param string[] $nazivi      Term names.
 */
function farmaceut_dev_dodijeli_atribut( string $sku, string $taksonomija, array $nazivi ): void {
	$id       = wc_get_product_id_by_sku( $sku );
	$proizvod = $id ? wc_get_product( $id ) : null;
	if ( ! $proizvod ) {
		return;
	}

	$ids = array();
	foreach ( $nazivi as $naziv ) {
		$slug  = sanitize_title( $naziv );
		$pojam = get_term_by( 'slug', $slug, $taksonomija );
		if ( ! $pojam ) {
			$stvoren = wp_insert_term( $naziv, $taksonomija, array( 'slug' => $slug ) );
			if ( is_wp_error( $stvoren ) ) {
				continue;
			}
			$ids[] = (int) $stvoren['term_id'];
		} else {
			$ids[] = (int) $pojam->term_id;
		}
	}

	wp_set_object_terms( $id, $ids, $taksonomija );
	$atribut = new WC_Product_Attribute();
	$atribut->set_id( wc_attribute_taxonomy_id_by_name( $taksonomija ) );
	$atribut->set_name( $taksonomija );
	$atribut->set_options( $ids );
	$atribut->set_visible( true );
	$atribut->set_variation( false );
	$postojeci                 = $proizvod->get_attributes();
	$postojeci[ $taksonomija ] = $atribut;
	$proizvod->set_attributes( $postojeci );
	$proizvod->save();
}

/**
 * FARM-DEV atributi za napredne filtere. Ne dira proizvode izvan seeda.
 */
function farmaceut_dev_faceti(): void {
	$cilj     = farmaceut_dev_atribut( 'Zdravstveni cilj', 'zdravstveni-cilj' );
	$sastojak = farmaceut_dev_atribut( 'Aktivni sastojak', 'aktivni-sastojak' );
	$prehrana = farmaceut_dev_atribut( 'Prehrana', 'prehrana' );
	$oblik    = farmaceut_dev_atribut( 'Oblik', 'oblik' );
	$spol     = farmaceut_dev_atribut( 'Spol', 'spol' );
	$dob      = farmaceut_dev_atribut( 'Dob', 'dob' );
	$okus     = farmaceut_dev_atribut( 'Okus', 'okus' );

	$sastojci = array(
		'Magnezij',
		'Vitamin C',
		'Cink',
		'Kolagen',
		'Omega-3',
		'Probiotik',
		'Vitamin D',
		'Željezo',
		'Kalcij',
		'Selen',
		'Biotin',
		'Kurkuma',
		'Ashwagandha',
		'Melatonin',
		'Koenzim Q10',
		'Glukozamin',
		'Hijaluron',
		'Lutein',
		'Krom',
		'Jod',
	);
	foreach ( $sastojci as $i => $naziv ) {
		$sku = 'FARM-DEV-FACET-' . str_pad( (string) ( $i + 1 ), 2, '0', STR_PAD_LEFT );
		$id  = wc_get_product_id_by_sku( $sku );
		if ( ! $id ) {
			$proizvod = new WC_Product_Simple();
			$proizvod->set_name( 'Dev facet ' . $naziv );
			$proizvod->set_sku( $sku );
			$proizvod->set_status( 'publish' );
			$proizvod->set_catalog_visibility( 'visible' );
			$proizvod->set_regular_price( (string) ( 8 + $i ) );
			$proizvod->set_manage_stock( true );
			$proizvod->set_stock_quantity( 10 );
			$proizvod->set_stock_status( 'instock' );
			$kat = get_term_by( 'slug', 'minerali', 'product_cat' );
			if ( $kat && ! is_wp_error( $kat ) ) {
				$proizvod->set_category_ids( array( (int) $kat->term_id ) );
			}
			$proizvod->save();
		}
		farmaceut_dev_dodijeli_atribut( $sku, $sastojak, array( $naziv ) );
		farmaceut_dev_dodijeli_atribut( $sku, $oblik, array( 0 === $i % 3 ? 'Prah' : ( 1 === $i % 3 ? 'Tablete' : 'Kapsule' ) ) );
		farmaceut_dev_dodijeli_atribut( $sku, $okus, array( 0 === $i % 3 ? 'Naranča' : ( 1 === $i % 3 ? 'Limun' : 'Bez okusa' ) ) );
	}

	farmaceut_dev_dodijeli_atribut( 'FARM-DEV-VITC', $cilj, array( 'Imunitet', 'Podrška imunitetu' ) );
	farmaceut_dev_dodijeli_atribut( 'FARM-DEV-VITC', $sastojak, array( 'Vitamin C' ) );
	farmaceut_dev_dodijeli_atribut( 'FARM-DEV-VITC', $prehrana, array( 'Bez glutena' ) );
	farmaceut_dev_dodijeli_atribut( 'FARM-DEV-VITC', $oblik, array( 'Kapsule' ) );
	farmaceut_dev_dodijeli_atribut( 'FARM-DEV-VITC', $spol, array( 'Žene', 'Muškarci' ) );
	farmaceut_dev_dodijeli_atribut( 'FARM-DEV-VITC', $dob, array( 'Odrasli' ) );
	farmaceut_dev_dodijeli_atribut( 'FARM-DEV-MAG', $cilj, array( 'Nesanica', 'Umor i energija' ) );
	farmaceut_dev_dodijeli_atribut( 'FARM-DEV-MAG', $sastojak, array( 'Magnezij' ) );
	farmaceut_dev_dodijeli_atribut( 'FARM-DEV-MAG', $prehrana, array( 'Veganski', 'Bez glutena' ) );
	farmaceut_dev_dodijeli_atribut( 'FARM-DEV-MAG', $oblik, array( 'Kapsule' ) );
	farmaceut_dev_dodijeli_atribut( 'FARM-DEV-CINK', $cilj, array( 'Imunitet' ) );
	farmaceut_dev_dodijeli_atribut( 'FARM-DEV-CINK', $sastojak, array( 'Cink' ) );
	farmaceut_dev_dodijeli_atribut( 'FARM-DEV-PROBIO', $cilj, array( 'Probava' ) );
	farmaceut_dev_dodijeli_atribut( 'FARM-DEV-PROBIO', $sastojak, array( 'Probiotik' ) );
	farmaceut_dev_dodijeli_atribut( 'FARM-DEV-OMEGA', $cilj, array( 'Srce' ) );
	farmaceut_dev_dodijeli_atribut( 'FARM-DEV-OMEGA', $sastojak, array( 'Omega-3' ) );
	farmaceut_dev_dodijeli_atribut( 'FARM-DEV-MULTI', $cilj, array( 'Imunitet', 'Mozak i kognitivne funkcije' ) );
	farmaceut_dev_dodijeli_atribut( 'FARM-DEV-MULTI', $dob, array( 'Djeca', 'Adolescenti' ) );

	foreach ( array(
		'FARM-DEV-VITC'  => '4.6',
		'FARM-DEV-MAG'   => '4.2',
		'FARM-DEV-MULTI' => '5.0',
	) as $sku => $ocjena ) {
		$id = wc_get_product_id_by_sku( $sku );
		if ( $id ) {
			update_post_meta( $id, '_wc_average_rating', $ocjena );
			update_post_meta( $id, '_wc_rating_count', array( 5 => 2 ) );
			update_post_meta( $id, '_wc_review_count', 2 );
		}
	}
}

/**
 * Lokalne WooCommerce postavke za razvojnu stranicu. Staging ovo ne zove.
 */
function farmaceut_dev_lokalne_postavke(): void {
	$farmaceut_dev_zona = WC_Shipping_Zones::get_zone( 0 );
	if ( $farmaceut_dev_zona ) {
		$farmaceut_dev_ima_besplatnu = false;
		foreach ( $farmaceut_dev_zona->get_shipping_methods( true ) as $farmaceut_dev_metoda ) {
			if ( $farmaceut_dev_metoda instanceof WC_Shipping_Free_Shipping ) {
				$farmaceut_dev_ima_besplatnu = true;
				break;
			}
		}
		if ( ! $farmaceut_dev_ima_besplatnu ) {
			$farmaceut_dev_instanca = $farmaceut_dev_zona->add_shipping_method( 'free_shipping' );
			update_option(
				'woocommerce_free_shipping_' . $farmaceut_dev_instanca . '_settings',
				array(
					'title'            => 'Besplatna dostava',
					'requires'         => 'min_amount',
					'min_amount'       => '40',
					'ignore_discounts' => 'no',
				)
			);
		}

		$farmaceut_dev_naslovi = array();
		foreach ( $farmaceut_dev_zona->get_shipping_methods( true ) as $farmaceut_dev_metoda ) {
			$farmaceut_dev_naslovi[] = $farmaceut_dev_metoda->get_title();
		}
		$farmaceut_dev_stope = array(
			'GLS dostava na adresu' => '5.50',
		);
		foreach ( $farmaceut_dev_zona->get_shipping_methods( true ) as $farmaceut_dev_metoda ) {
			if ( 'flat_rate' === $farmaceut_dev_metoda->id && 'GLS paketomat' === $farmaceut_dev_metoda->get_title() ) {
				$farmaceut_dev_zona->delete_shipping_method( $farmaceut_dev_metoda->get_instance_id() );
			}
		}
		if ( function_exists( 'farmaceut_dostava_dodaj_u_zonu' ) ) {
			farmaceut_dostava_dodaj_u_zonu();
		}
		foreach ( $farmaceut_dev_stope as $farmaceut_dev_naslov => $farmaceut_dev_cijena ) {
			if ( in_array( $farmaceut_dev_naslov, $farmaceut_dev_naslovi, true ) ) {
				continue;
			}
			$farmaceut_dev_instanca = $farmaceut_dev_zona->add_shipping_method( 'flat_rate' );
			update_option(
				'woocommerce_flat_rate_' . $farmaceut_dev_instanca . '_settings',
				array(
					'title'      => $farmaceut_dev_naslov,
					'tax_status' => 'taxable',
					'cost'       => $farmaceut_dev_cijena,
				)
			);
		}
	}

	update_option(
		'woocommerce_bacs_accounts',
		array(
			array(
				'account_name'   => 'Farmaceut d.o.o.',
				'account_number' => '',
				'bank_name'      => '',
				'sort_code'      => '',
				'iban'           => 'HR1234567890123456789',
				'bic'            => '',
			),
		)
	);

	foreach ( array( 'cod', 'bacs' ) as $farmaceut_dev_placanje ) {
		$farmaceut_dev_opcija = get_option( 'woocommerce_' . $farmaceut_dev_placanje . '_settings', array() );
		if ( ! is_array( $farmaceut_dev_opcija ) ) {
			$farmaceut_dev_opcija = array();
		}
		$farmaceut_dev_opcija['enabled'] = 'yes';
		update_option( 'woocommerce_' . $farmaceut_dev_placanje . '_settings', $farmaceut_dev_opcija );
	}
}

/**
 * Stvori seed proizvode. Prvo ukloni raniji seed.
 *
 * @param bool $lokalne_postavke Whether local WC settings may be changed.
 * @return array{proizvodi:int,varijacije:int}
 */
function farmaceut_dev_dodaj( bool $lokalne_postavke ): array {
	farmaceut_dev_ukloni();

	$kat_vitamini  = farmaceut_dev_kategorija( 'Vitamini', 'vitamini' );
	$kat_minerali  = farmaceut_dev_kategorija( 'Minerali', 'minerali' );
	$kat_imunitet  = farmaceut_dev_kategorija( 'Imunitet', 'imunitet' );
	$kat_probava   = farmaceut_dev_kategorija( 'Probava', 'probava' );
	$kat_vitamin_c = farmaceut_dev_kategorija( 'Vitamin C', 'vitamin-c', $kat_vitamini );
	$kat_magnezij  = farmaceut_dev_kategorija( 'Magnezij', 'magnezij', $kat_minerali );
	$kat_cink      = farmaceut_dev_kategorija( 'Cink', 'cink', $kat_imunitet );
	$kat_probiotik = farmaceut_dev_kategorija( 'Probiotici', 'probiotici', $kat_probava );

	$c = new WC_Product_Simple();
	$c->set_name( 'Vitamin C 1000 mg' );
	$c->set_sku( 'FARM-DEV-VITC' );
	$c->set_status( 'publish' );
	$c->set_catalog_visibility( 'visible' );
	$c->set_regular_price( '12.90' );
	$c->set_manage_stock( true );
	$c->set_stock_quantity( 24 );
	$c->set_stock_status( 'instock' );
	$c->set_category_ids( array( $kat_vitamini, $kat_vitamin_c, $kat_imunitet ) );
	$c->set_featured( true );
	$c->set_short_description( 'Jednostavan proizvod na zalihi.' );
	farmaceut_dev_podaci_cjene( $c, '12.90', '60', 'kom' );
	$c->save();

	$c = new WC_Product_Simple();
	$c->set_name( 'Magnezij citrat' );
	$c->set_sku( 'FARM-DEV-MAG' );
	$c->set_status( 'publish' );
	$c->set_catalog_visibility( 'visible' );
	$c->set_regular_price( '18.50' );
	$c->set_sale_price( '14.80' );
	$c->set_manage_stock( true );
	$c->set_stock_quantity( 12 );
	$c->set_stock_status( 'instock' );
	$c->set_category_ids( array( $kat_minerali, $kat_magnezij ) );
	$c->set_short_description( 'Proizvod na akciji.' );
	farmaceut_dev_podaci_cjene( $c, '18.50', '80', 'g' );
	$c->save();

	$c = new WC_Product_Simple();
	$c->set_name( 'Cink 15 mg' );
	$c->set_sku( 'FARM-DEV-CINK' );
	$c->set_status( 'publish' );
	$c->set_catalog_visibility( 'visible' );
	$c->set_regular_price( '9.40' );
	$c->set_manage_stock( true );
	$c->set_stock_quantity( 0 );
	$c->set_stock_status( 'outofstock' );
	$c->set_category_ids( array( $kat_imunitet, $kat_cink ) );
	$c->set_short_description( 'Proizvod bez zalihe.' );
	farmaceut_dev_podaci_cjene( $c, '9.40', '60', 'kom' );
	$c->save();

	$c = new WC_Product_Simple();
	$c->set_name( 'Probiotik' );
	$c->set_sku( 'FARM-DEV-PROBIO' );
	$c->set_status( 'publish' );
	$c->set_catalog_visibility( 'visible' );
	$c->set_regular_price( '21.00' );
	$c->set_manage_stock( true );
	$c->set_stock_quantity( 3 );
	$c->set_stock_status( 'instock' );
	$c->set_category_ids( array( $kat_probava, $kat_probiotik ) );
	$c->set_short_description( 'Niska zaliha, 3 komada.' );
	farmaceut_dev_podaci_cjene( $c, '21.00', '30', 'kom' );
	$c->save();
	wp_set_object_terms( $c->get_id(), 'novo', 'product_tag' );

	farmaceut_dev_varijabilni( 'Omega-3', 'FARM-DEV-OMEGA', array( $kat_probava ), false );
	farmaceut_dev_varijabilni( 'Multivitamin', 'FARM-DEV-MULTI', array( $kat_vitamini ), true );

	farmaceut_dev_brend( 'FARM-DEV-VITC', 'Solgar', 'solgar', $lokalne_postavke );
	farmaceut_dev_brend( 'FARM-DEV-MAG', 'Dietpharm', 'dietpharm', $lokalne_postavke );
	farmaceut_dev_brend( 'FARM-DEV-CINK', 'Solgar', 'solgar', $lokalne_postavke );
	farmaceut_dev_brend( 'FARM-DEV-PROBIO', 'Dietpharm', 'dietpharm', $lokalne_postavke );
	farmaceut_dev_brend( 'FARM-DEV-OMEGA', 'Solgar', 'solgar', $lokalne_postavke );
	farmaceut_dev_brend( 'FARM-DEV-MULTI', 'Dietpharm', 'dietpharm', $lokalne_postavke );
	farmaceut_dev_faceti();

	$farmaceut_dev_glavna = farmaceut_dev_slika( 'hero-solgar.webp', 'Dev slika proizvoda' );
	$farmaceut_dev_druga  = farmaceut_dev_slika( 'brend-now-foods.webp', 'Dev slika galerije' );

	foreach ( array( 'FARM-DEV-VITC', 'FARM-DEV-MAG', 'FARM-DEV-CINK', 'FARM-DEV-PROBIO', 'FARM-DEV-OMEGA', 'FARM-DEV-MULTI' ) as $farmaceut_dev_sku ) {
		$farmaceut_dev_id = wc_get_product_id_by_sku( $farmaceut_dev_sku );
		$farmaceut_dev_p  = $farmaceut_dev_id ? wc_get_product( $farmaceut_dev_id ) : null;
		if ( ! $farmaceut_dev_p ) {
			continue;
		}
		if ( $farmaceut_dev_glavna ) {
			$farmaceut_dev_p->set_image_id( $farmaceut_dev_glavna );
		}
		if ( $farmaceut_dev_druga ) {
			$farmaceut_dev_p->set_gallery_image_ids( array( $farmaceut_dev_druga ) );
		}
		$farmaceut_dev_p->set_description( 'Opis proizvoda za razvojnu stranicu.' );
		$farmaceut_dev_p->update_meta_data( '_farmaceut_kolicina_pakiranja', '60 kom' );
		$farmaceut_dev_p->update_meta_data( '_farmaceut_rok_trajanja', '02.2027' );
		$farmaceut_dev_p->update_meta_data( '_farmaceut_velicina_doze', '1 kapsula' );
		$farmaceut_dev_p->update_meta_data( '_farmaceut_ponavljanja_dnevno', '1 puta' );
		$farmaceut_dev_p->update_meta_data( '_farmaceut_trajanje_dana', '60 dana' );
		$farmaceut_dev_p->update_meta_data( '_farmaceut_upute', 'Uzimati jednu kapsulu dnevno.' );
		$farmaceut_dev_p->update_meta_data( '_farmaceut_certifikati', 'Bez glutena, Bez sintetičkih boja' );
		$farmaceut_dev_p->save();
	}

	if ( $lokalne_postavke ) {
		farmaceut_dev_lokalne_postavke();
		farmaceut_dev_kupac_pregled();
	}

	$proizvodi  = 0;
	$varijacije = 0;
	foreach ( farmaceut_dev_pronadji_seed_sku_ids() as $id ) {
		$proizvod = wc_get_product( $id );
		if ( ! $proizvod || ! farmaceut_dev_sku_pripada_seedu( (string) $proizvod->get_sku() ) ) {
			continue;
		}
		if ( $proizvod->is_type( 'variation' ) ) {
			++$varijacije;
		} else {
			++$proizvodi;
		}
	}

	return array(
		'proizvodi'  => $proizvodi,
		'varijacije' => $varijacije,
	);
}

/**
 * Pokreni seed i vrati poruku za log.
 *
 * @param string $nacin   dodaj or ukloni.
 * @param string $okolina Empty, lokalno or staging.
 * @return array{ok:bool,poruka:string}
 */
function farmaceut_dev_pokreni( string $nacin, string $okolina ): array {
	$greska = farmaceut_dev_provjeri_okolinu( $okolina );
	if ( '' !== $greska ) {
		return array(
			'ok'     => false,
			'poruka' => $greska,
		);
	}

	if ( 'ukloni' === $nacin ) {
		$broj = farmaceut_dev_ukloni();
		return array(
			'ok'     => true,
			'poruka' => sprintf(
				'Uklonjeno proizvoda: %d. Uklonjeno varijacija: %d. Uklonjeno slika: %d. Uklonjeno kupona: %d.',
				$broj['proizvodi'],
				$broj['varijacije'],
				$broj['slike'],
				$broj['kuponi']
			),
		);
	}

	if ( 'dodaj' !== $nacin ) {
		return array(
			'ok'     => false,
			'poruka' => 'Nepoznat način seeda. Koristi dodaj ili ukloni.',
		);
	}

	$broj = farmaceut_dev_dodaj( farmaceut_dev_smije_lokalne_postavke( $okolina ) );

	return array(
		'ok'     => true,
		'poruka' => sprintf(
			'Dodano proizvoda: %d. Dodano varijacija: %d.',
			$broj['proizvodi'],
			$broj['varijacije']
		),
	);
}

/**
 * Lokalni kupac za pregled računa. Na stagingu i produkciji se ne stvara.
 */
function farmaceut_dev_kupac_pregled(): void {
	$farmaceut_dev_kupac = get_user_by( 'login', 'pregled' );
	if ( ! $farmaceut_dev_kupac ) {
		return;
	}

	$farmaceut_dev_adresa       = array(
		'first_name' => 'Pero',
		'last_name'  => 'Peric',
		'address_1'  => 'Ilica 1',
		'city'       => 'Zagreb',
		'postcode'   => '10000',
		'state'      => 'HR-21',
		'country'    => 'HR',
		'phone'      => '0911234567',
		'email'      => 'pregled@example.test',
	);
	$farmaceut_dev_verifikacija = '\Automattic\WooCommerce\Internal\CustomerEmailVerification\EmailVerificationService';
	if ( class_exists( $farmaceut_dev_verifikacija ) ) {
		wc_get_container()->get( $farmaceut_dev_verifikacija )->mark_verified( (int) $farmaceut_dev_kupac->ID, 'pregled@example.test' );
	}
	foreach ( array( 'billing', 'shipping' ) as $farmaceut_dev_vrsta ) {
		foreach ( $farmaceut_dev_adresa as $farmaceut_dev_kljuc => $farmaceut_dev_vrijednost ) {
			if ( 'email' === $farmaceut_dev_kljuc && 'shipping' === $farmaceut_dev_vrsta ) {
				continue;
			}
			update_user_meta( $farmaceut_dev_kupac->ID, $farmaceut_dev_vrsta . '_' . $farmaceut_dev_kljuc, $farmaceut_dev_vrijednost );
		}
	}

	$farmaceut_dev_narudzbe = wc_get_orders(
		array(
			'customer_id' => $farmaceut_dev_kupac->ID,
			'limit'       => 1,
			'return'      => 'ids',
		)
	);
	if ( ! $farmaceut_dev_narudzbe ) {
		$farmaceut_dev_proizvod = wc_get_product_id_by_sku( 'FARM-DEV-VITC' );
		if ( ! $farmaceut_dev_proizvod ) {
			$farmaceut_dev_proizvodi = wc_get_products(
				array(
					'limit'  => 1,
					'status' => 'publish',
					'return' => 'ids',
				)
			);
			$farmaceut_dev_proizvod  = $farmaceut_dev_proizvodi ? (int) $farmaceut_dev_proizvodi[0] : 0;
		}
		if ( $farmaceut_dev_proizvod ) {
			$farmaceut_dev_proizvod_obj = wc_get_product( $farmaceut_dev_proizvod );
			if ( ! $farmaceut_dev_proizvod_obj ) {
				return;
			}
			$farmaceut_dev_narudzba = wc_create_order( array( 'customer_id' => $farmaceut_dev_kupac->ID ) );
			$farmaceut_dev_narudzba->add_product( $farmaceut_dev_proizvod_obj, 1 );
			$farmaceut_dev_narudzba->set_address( $farmaceut_dev_adresa, 'billing' );
			$farmaceut_dev_narudzba->set_address( $farmaceut_dev_adresa, 'shipping' );
			$farmaceut_dev_narudzba->set_payment_method( 'cod' );
			$farmaceut_dev_narudzba->set_payment_method_title( 'Pouzećem' );
			$farmaceut_dev_stavka = new WC_Order_Item_Shipping();
			$farmaceut_dev_stavka->set_method_title( 'GLS dostava na adresu' );
			$farmaceut_dev_stavka->set_method_id( 'flat_rate' );
			$farmaceut_dev_stavka->set_total( '5.50' );
			$farmaceut_dev_narudzba->add_item( $farmaceut_dev_stavka );
			$farmaceut_dev_narudzba->calculate_totals();
			$farmaceut_dev_narudzba->set_status( 'completed' );
			$farmaceut_dev_narudzba->save();
		}
		return;
	}

	$farmaceut_dev_postojeca = wc_get_order( (int) $farmaceut_dev_narudzbe[0] );
	if ( $farmaceut_dev_postojeca && '' === (string) $farmaceut_dev_postojeca->get_billing_address_1() ) {
		$farmaceut_dev_postojeca->set_address( $farmaceut_dev_adresa, 'billing' );
		$farmaceut_dev_postojeca->set_address( $farmaceut_dev_adresa, 'shipping' );
		if ( '' === (string) $farmaceut_dev_postojeca->get_payment_method_title() ) {
			$farmaceut_dev_postojeca->set_payment_method( 'cod' );
			$farmaceut_dev_postojeca->set_payment_method_title( 'Pouzećem' );
		}
		if ( '' === (string) $farmaceut_dev_postojeca->get_shipping_method() ) {
			$farmaceut_dev_stavka = new WC_Order_Item_Shipping();
			$farmaceut_dev_stavka->set_method_title( 'GLS dostava na adresu' );
			$farmaceut_dev_stavka->set_method_id( 'flat_rate' );
			$farmaceut_dev_stavka->set_total( '5.50' );
			$farmaceut_dev_postojeca->add_item( $farmaceut_dev_stavka );
			$farmaceut_dev_postojeca->calculate_totals();
		}
		$farmaceut_dev_postojeca->save();
	}
}

if ( defined( 'FARMACEUT_SEED_SAMO_UCITAJ' ) && FARMACEUT_SEED_SAMO_UCITAJ ) {
	return;
}

if ( ! class_exists( 'WooCommerce' ) ) {
	farmaceut_dev_prekini( 'WooCommerce nije aktivan.' );
}

$farmaceut_dev_args    = ( isset( $args ) && is_array( $args ) ) ? $args : array();
$farmaceut_dev_nacin   = isset( $farmaceut_dev_args[0] ) && '' !== (string) $farmaceut_dev_args[0] ? (string) $farmaceut_dev_args[0] : 'dodaj';
$farmaceut_dev_okolina = isset( $farmaceut_dev_args[1] ) ? (string) $farmaceut_dev_args[1] : '';
$farmaceut_dev_ishod   = farmaceut_dev_pokreni( $farmaceut_dev_nacin, $farmaceut_dev_okolina );

if ( ! $farmaceut_dev_ishod['ok'] ) {
	farmaceut_dev_prekini( $farmaceut_dev_ishod['poruka'] );
}

if ( farmaceut_dev_smije_lokalne_postavke( $farmaceut_dev_okolina ) ) {
	$farmaceut_dev_plugin = WP_PLUGIN_DIR . '/farmaceut-wishlist/farmaceut-wishlist.php';
	if ( file_exists( $farmaceut_dev_plugin ) ) {
		if ( ! function_exists( 'activate_plugin' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		if ( ! is_plugin_active( 'farmaceut-wishlist/farmaceut-wishlist.php' ) ) {
			activate_plugin( 'farmaceut-wishlist/farmaceut-wishlist.php' );
		}
	}
	$farmaceut_dev_dostava = WP_PLUGIN_DIR . '/farmaceut-dostava/farmaceut-dostava.php';
	if ( file_exists( $farmaceut_dev_dostava ) ) {
		if ( ! function_exists( 'activate_plugin' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		if ( ! is_plugin_active( 'farmaceut-dostava/farmaceut-dostava.php' ) ) {
			activate_plugin( 'farmaceut-dostava/farmaceut-dostava.php' );
		}
	}
}

echo $farmaceut_dev_ishod['poruka'] . "\n";
