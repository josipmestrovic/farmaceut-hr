<?php
/**
 * Uzorci za lokalnu razvojnu stranicu.
 * Pokreće se s: wp eval-file alati/seed-dev-stranicu.php
 *
 * Briše ranije seedane proizvode (SKU počinje s FARM-DEV-) i ponovno ih stvara.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	fwrite( STDERR, "Ovu datoteku pokreni kroz WP-CLI.\n" );
	exit( 1 );
}

if ( ! class_exists( 'WooCommerce' ) ) {
	fwrite( STDERR, "WooCommerce nije aktivan.\n" );
	exit( 1 );
}

/**
 * Pronađi ili stvori kategoriju proizvoda.
 *
 * @param string $naziv Category name.
 * @param string $slug  Category slug.
 * @return int
 */
function farmaceut_dev_kategorija( string $naziv, string $slug ): int {
	$postojeca = get_term_by( 'slug', $slug, 'product_cat' );
	if ( $postojeca && ! is_wp_error( $postojeca ) ) {
		return (int) $postojeca->term_id;
	}

	$rezultat = wp_insert_term(
		$naziv,
		'product_cat',
		array(
			'slug' => $slug,
		)
	);
	if ( is_wp_error( $rezultat ) ) {
		fwrite( STDERR, $rezultat->get_error_message() . "\n" );
		exit( 1 );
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

// Ukloni raniji seed da skripta bude ponovljiva.
$stari = wc_get_products(
	array(
		'limit'  => -1,
		'return' => 'objects',
		'status' => array( 'publish', 'draft', 'private', 'pending', 'future', 'trash' ),
	)
);
foreach ( $stari as $proizvod ) {
	$sku = (string) $proizvod->get_sku();
	if ( 0 === strpos( $sku, 'FARM-DEV-' ) ) {
		$proizvod->delete( true );
	}
}

$kat_vitamini = farmaceut_dev_kategorija( 'Vitamini', 'vitamini' );
$kat_minerali = farmaceut_dev_kategorija( 'Minerali', 'minerali' );
$kat_imunitet = farmaceut_dev_kategorija( 'Imunitet', 'imunitet' );
$kat_probava  = farmaceut_dev_kategorija( 'Probava', 'probava' );

// Jednostavan proizvod na zalihi.
$c = new WC_Product_Simple();
$c->set_name( 'Vitamin C 1000 mg' );
$c->set_sku( 'FARM-DEV-VITC' );
$c->set_status( 'publish' );
$c->set_catalog_visibility( 'visible' );
$c->set_regular_price( '12.90' );
$c->set_manage_stock( true );
$c->set_stock_quantity( 24 );
$c->set_stock_status( 'instock' );
$c->set_category_ids( array( $kat_vitamini, $kat_imunitet ) );
$c->set_featured( true );
$c->set_short_description( 'Jednostavan proizvod na zalihi.' );
farmaceut_dev_podaci_cjene( $c, '12.90', '60', 'kom' );
$c->save();

// Jednostavan proizvod na akciji.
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
$c->set_category_ids( array( $kat_minerali ) );
$c->set_short_description( 'Proizvod na akciji.' );
farmaceut_dev_podaci_cjene( $c, '18.50', '80', 'g' );
$c->save();

// Nema na zalihi.
$c = new WC_Product_Simple();
$c->set_name( 'Cink 15 mg' );
$c->set_sku( 'FARM-DEV-CINK' );
$c->set_status( 'publish' );
$c->set_catalog_visibility( 'visible' );
$c->set_regular_price( '9.40' );
$c->set_manage_stock( true );
$c->set_stock_quantity( 0 );
$c->set_stock_status( 'outofstock' );
$c->set_category_ids( array( $kat_imunitet ) );
$c->set_short_description( 'Proizvod bez zalihe.' );
farmaceut_dev_podaci_cjene( $c, '9.40', '60', 'kom' );
$c->save();

// Niska zaliha (prag 5, odluka vlasnika za kasniji rad).
$c = new WC_Product_Simple();
$c->set_name( 'Probiotik' );
$c->set_sku( 'FARM-DEV-PROBIO' );
$c->set_status( 'publish' );
$c->set_catalog_visibility( 'visible' );
$c->set_regular_price( '21.00' );
$c->set_manage_stock( true );
$c->set_stock_quantity( 3 );
$c->set_stock_status( 'instock' );
$c->set_category_ids( array( $kat_probava ) );
$c->set_short_description( 'Niska zaliha, 3 komada.' );
farmaceut_dev_podaci_cjene( $c, '21.00', '30', 'kom' );
$c->save();
wp_set_object_terms( $c->get_id(), 'novo', 'product_tag' );

/**
 * Stvori varijabilni proizvod s dvije veličine.
 *
 * @param string $naziv     Name.
 * @param string $sku       Parent SKU.
 * @param int[]  $kategorije Category IDs.
 * @param bool   $akcija    Whether variations are on sale.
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

farmaceut_dev_varijabilni( 'Omega-3', 'FARM-DEV-OMEGA', array( $kat_probava ), false );
farmaceut_dev_varijabilni( 'Multivitamin', 'FARM-DEV-MULTI', array( $kat_vitamini ), true );

/**
 * Dodijeli brend ako taksonomija postoji.
 *
 * @param string $sku   Product SKU.
 * @param string $naziv Brand name.
 * @param string $slug  Brand slug.
 */
function farmaceut_dev_brend( string $sku, string $naziv, string $slug ): void {
	if ( ! taxonomy_exists( 'product_brand' ) ) {
		return;
	}

	$id = wc_get_product_id_by_sku( $sku );
	if ( ! $id ) {
		return;
	}

	$pojam = get_term_by( 'slug', $slug, 'product_brand' );
	if ( ! $pojam ) {
		$stvoren = wp_insert_term( $naziv, 'product_brand', array( 'slug' => $slug ) );
		if ( is_wp_error( $stvoren ) ) {
			return;
		}
	}

	wp_set_object_terms( $id, $slug, 'product_brand' );
}

farmaceut_dev_brend( 'FARM-DEV-VITC', 'Solgar', 'solgar' );
farmaceut_dev_brend( 'FARM-DEV-MAG', 'Dietpharm', 'dietpharm' );
farmaceut_dev_brend( 'FARM-DEV-CINK', 'Solgar', 'solgar' );
farmaceut_dev_brend( 'FARM-DEV-PROBIO', 'Dietpharm', 'dietpharm' );
farmaceut_dev_brend( 'FARM-DEV-OMEGA', 'Solgar', 'solgar' );
farmaceut_dev_brend( 'FARM-DEV-MULTI', 'Dietpharm', 'dietpharm' );

/**
 * Spremi sliku iz teme kao privitak i vrati ID.
 *
 * @param string $datoteka File name under theme assets/slike.
 * @param string $naslov   Attachment title.
 * @return int
 */
function farmaceut_dev_slika( string $datoteka, string $naslov ): int {
	$izvor = get_template_directory() . '/assets/slike/' . $datoteka;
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

foreach ( array(
	'solgar'    => 'Solgar proizvodi dodatke prehrani.',
	'dietpharm' => 'Dietpharm proizvodi dodatke prehrani.',
) as $farmaceut_dev_slug => $farmaceut_dev_opis ) {
	$farmaceut_dev_pojam = get_term_by( 'slug', $farmaceut_dev_slug, 'product_brand' );
	if ( $farmaceut_dev_pojam && ! is_wp_error( $farmaceut_dev_pojam ) ) {
		wp_update_term(
			$farmaceut_dev_pojam->term_id,
			'product_brand',
			array(
				'description' => $farmaceut_dev_opis,
			)
		);
		update_term_meta( $farmaceut_dev_pojam->term_id, 'farmaceut_brend_web', 'https://www.farmaceut.hr/' );
	}
}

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
		'GLS paketomat'         => '2.50',
	);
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

echo "Seed je gotov: 4 kategorije, jednostavni i varijabilni proizvodi, akcija, bez zalihe i niska zaliha.\n";
