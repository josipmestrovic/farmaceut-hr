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

$kat_vitamini  = farmaceut_dev_kategorija( 'Vitamini', 'vitamini' );
$kat_minerali  = farmaceut_dev_kategorija( 'Minerali', 'minerali' );
$kat_imunitet  = farmaceut_dev_kategorija( 'Imunitet', 'imunitet' );
$kat_probava   = farmaceut_dev_kategorija( 'Probava', 'probava' );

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
			'sku'     => $sku . '-60',
			'opc'     => '60 kapsula',
			'cijena'  => '16.00',
			'akcija'  => '13.50',
			'zaliha'  => 10,
			'kolicina'=> '60',
		),
		array(
			'sku'     => $sku . '-120',
			'opc'     => '120 kapsula',
			'cijena'  => '28.00',
			'akcija'  => '23.90',
			'zaliha'  => 6,
			'kolicina'=> '120',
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

echo "Seed je gotov: 4 kategorije, jednostavni i varijabilni proizvodi, akcija, bez zalihe i niska zaliha.\n";
