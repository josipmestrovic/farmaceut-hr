<?php
/**
 * Podaci i predložak mega izbornika.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

const FARMACEUT_MEGA_KES = 'farmaceut_mega_izbornik';

/**
 * Obriši keš izbornika.
 */
function farmaceut_mega_obrisi_kes(): void {
	delete_transient( FARMACEUT_MEGA_KES );
}
add_action( 'created_product_cat', 'farmaceut_mega_obrisi_kes' );
add_action( 'edited_product_cat', 'farmaceut_mega_obrisi_kes' );
add_action( 'delete_product_cat', 'farmaceut_mega_obrisi_kes' );
add_action( 'created_product_brand', 'farmaceut_mega_obrisi_kes' );
add_action( 'edited_product_brand', 'farmaceut_mega_obrisi_kes' );
add_action( 'delete_product_brand', 'farmaceut_mega_obrisi_kes' );
add_action( 'save_post_product', 'farmaceut_mega_obrisi_kes' );

/**
 * Obriši keš nakon brisanja proizvoda.
 *
 * @param int          $post_id ID objave.
 * @param WP_Post|null $post    Objava.
 */
function farmaceut_mega_obrisi_kes_obrisanog_proizvoda( $post_id, $post = null ): void {
	unset( $post_id );
	if ( $post instanceof WP_Post && in_array( $post->post_type, array( 'product', 'product_variation' ), true ) ) {
		farmaceut_mega_obrisi_kes();
	}
}
add_action( 'deleted_post', 'farmaceut_mega_obrisi_kes_obrisanog_proizvoda', 10, 2 );

/**
 * Obriši keš kad se proizvodu dodijele kategorija ili brend.
 *
 * @param int    $object_id ID objekta.
 * @param array  $terms     Pojmovi.
 * @param array  $tt_ids    ID-jevi veza.
 * @param string $taxonomy  Taksonomija.
 */
function farmaceut_mega_obrisi_kes_odnosa( $object_id, $terms, $tt_ids, $taxonomy ): void {
	unset( $object_id, $terms, $tt_ids );
	if ( in_array( $taxonomy, array( 'product_cat', 'product_brand' ), true ) ) {
		farmaceut_mega_obrisi_kes();
	}
}
add_action( 'set_object_terms', 'farmaceut_mega_obrisi_kes_odnosa', 10, 4 );

/**
 * Taksonomija ili atribut zdravstvenog cilja, ako postoji.
 */
function farmaceut_mega_ciljevi_taksonomija(): string {
	$kandidati = array( 'pa_zdravstveni-cilj', 'pa_zdravstveni_cilj', 'pa_cilj', 'product_goal' );
	foreach ( $kandidati as $taksonomija ) {
		if ( taxonomy_exists( $taksonomija ) ) {
			return $taksonomija;
		}
	}

	if ( function_exists( 'wc_get_attribute_taxonomies' ) ) {
		foreach ( wc_get_attribute_taxonomies() as $atribut ) {
			$slug = isset( $atribut->attribute_name ) ? (string) $atribut->attribute_name : '';
			if ( '' === $slug ) {
				continue;
			}
			if ( false !== strpos( $slug, 'cilj' ) || false !== strpos( $slug, 'tegobe' ) ) {
				$taksonomija = function_exists( 'wc_attribute_taxonomy_name' ) ? wc_attribute_taxonomy_name( $slug ) : 'pa_' . $slug;
				if ( taxonomy_exists( $taksonomija ) ) {
					return $taksonomija;
				}
			}
		}
	}

	return '';
}

/**
 * Djeca jednog pojma.
 *
 * @param string $taksonomija Taxonomy.
 * @param int    $roditelj    Parent term id.
 * @return array<int, array{id:int,naziv:string,url:string,djeca:array}>
 */
function farmaceut_mega_djeca( string $taksonomija, int $roditelj ): array {
	$pojmovi = get_terms(
		array(
			'taxonomy'   => $taksonomija,
			'parent'     => $roditelj,
			'hide_empty' => false,
			'orderby'    => 'name',
			'order'      => 'ASC',
		)
	);
	if ( ! is_array( $pojmovi ) ) {
		return array();
	}

	$stavke = array();
	foreach ( $pojmovi as $pojam ) {
		if ( ! $pojam instanceof WP_Term || 'uncategorized' === $pojam->slug ) {
			continue;
		}
		$url = get_term_link( $pojam );
		if ( is_wp_error( $url ) ) {
			continue;
		}
		$stavke[] = array(
			'id'    => (int) $pojam->term_id,
			'naziv' => $pojam->name,
			'url'   => $url,
			'djeca' => farmaceut_mega_djeca( $taksonomija, (int) $pojam->term_id ),
		);
	}

	return $stavke;
}

/**
 * Brendovi, abecedno.
 *
 * @return array<int, array{id:int,naziv:string,url:string,broj:int}>
 */
function farmaceut_mega_brendovi(): array {
	if ( ! taxonomy_exists( 'product_brand' ) ) {
		return array();
	}

	$pojmovi = get_terms(
		array(
			'taxonomy'   => 'product_brand',
			'hide_empty' => true,
			'orderby'    => 'name',
			'order'      => 'ASC',
		)
	);
	if ( ! is_array( $pojmovi ) ) {
		return array();
	}

	$stavke = array();
	foreach ( $pojmovi as $pojam ) {
		if ( ! $pojam instanceof WP_Term ) {
			continue;
		}
		$url = get_term_link( $pojam );
		if ( is_wp_error( $url ) ) {
			continue;
		}
		$stavke[] = array(
			'id'    => (int) $pojam->term_id,
			'naziv' => $pojam->name,
			'url'   => $url,
			'broj'  => (int) $pojam->count,
		);
	}

	return $stavke;
}

/**
 * Najzastupljeniji brendovi.
 *
 * @param array<int, array{id:int,naziv:string,url:string,broj:int}> $brendovi Brands.
 * @param int                                                         $koliko  Limit.
 * @return array<int, array{id:int,naziv:string,url:string,broj:int}>
 */
function farmaceut_mega_istaknuti_brendovi( array $brendovi, int $koliko ): array {
	$kopija = $brendovi;
	usort(
		$kopija,
		static function ( array $a, array $b ): int {
			if ( $a['broj'] === $b['broj'] ) {
				return strcasecmp( $a['naziv'], $b['naziv'] );
			}
			return $b['broj'] <=> $a['broj'];
		}
	);

	return array_slice( $kopija, 0, $koliko );
}

/**
 * Podaci izbornika, keširani transientom.
 *
 * @return array<string, mixed>
 */
function farmaceut_mega_podaci(): array {
	$kes = get_transient( FARMACEUT_MEGA_KES );
	if ( is_array( $kes ) ) {
		return $kes;
	}

	$kategorije = taxonomy_exists( 'product_cat' ) ? farmaceut_mega_djeca( 'product_cat', 0 ) : array();
	$brendovi   = farmaceut_mega_brendovi();
	$cilj_tax   = farmaceut_mega_ciljevi_taksonomija();
	$ciljevi    = '' !== $cilj_tax ? farmaceut_mega_djeca( $cilj_tax, 0 ) : array();
	$trgovina   = farmaceut_url_trgovine();

	$podaci = array(
		'kategorije'     => $kategorije,
		'brendovi'       => $brendovi,
		'ciljevi'        => $ciljevi,
		'ima_ciljeve'    => array() !== $ciljevi,
		'trgovina'       => $trgovina,
		'akcija'         => add_query_arg( 'na_akciji', '1', $trgovina ),
		'najprodavanije' => add_query_arg( 'orderby', 'popularity', $trgovina ),
		'istaknuti'      => farmaceut_mega_istaknuti_brendovi( $brendovi, 3 ),
	);

	set_transient( FARMACEUT_MEGA_KES, $podaci, HOUR_IN_SECONDS );

	return $podaci;
}

/**
 * Rasporedi stavke u stupce, odozgo prema dolje.
 *
 * @param array<int, mixed> $stavke Items.
 * @param int               $stupaca Column count.
 * @param int               $redaka  Rows per column.
 * @return array<int, array<int, mixed>>
 */
function farmaceut_mega_stupci( array $stavke, int $stupaca, int $redaka ): array {
	$stupci = array_fill( 0, $stupaca, array() );
	$i      = 0;
	foreach ( $stavke as $stavka ) {
		if ( $i >= $stupaca * $redaka ) {
			break;
		}
		$stupci[ (int) floor( $i / $redaka ) ][] = $stavka;
		++$i;
	}

	return array_values(
		array_filter(
			$stupci,
			static function ( array $stupac ): bool {
				return array() !== $stupac;
			}
		)
	);
}

/**
 * Učitaj stil i skriptu izbornika.
 */
function farmaceut_ucitaj_mega_izbornik(): void {
	$uri = get_template_directory_uri();

	wp_enqueue_style(
		'farmaceut-mega-izbornik',
		$uri . '/assets/css/mega-izbornik.css',
		array( 'farmaceut-header-footer' ),
		farmaceut_verzija_datoteke( '/assets/css/mega-izbornik.css' )
	);

	wp_enqueue_script(
		'farmaceut-mega-izbornik',
		$uri . '/assets/js/mega-izbornik.js',
		array(),
		farmaceut_verzija_datoteke( '/assets/js/mega-izbornik.js' ),
		true
	);
}
add_action( 'wp_enqueue_scripts', 'farmaceut_ucitaj_mega_izbornik', 20 );
