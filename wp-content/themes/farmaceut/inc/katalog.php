<?php
/**
 * Katalog: popis proizvoda, sortiranje i učitavanje sljedećih.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Broj proizvoda u jednom učitavanju, prema Figmi.
 */
function farmaceut_katalog_po_stranici(): int {
	return 24;
}

/**
 * Je li glavni upit popis trgovine ili taksonomije proizvoda.
 *
 * @param WP_Query $upit Query.
 */
function farmaceut_katalog_je_popis( WP_Query $upit ): bool {
	if ( $upit->is_search() ) {
		return 'product' === $upit->get( 'post_type' ) || ( isset( $_GET['post_type'] ) && 'product' === $_GET['post_type'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- javna pretraga.
	}

	if ( $upit->is_post_type_archive( 'product' ) ) {
		return true;
	}

	$taksonomije = get_object_taxonomies( 'product' );
	return $upit->is_tax( $taksonomije );
}

/**
 * Opcije sortiranja iz Figme, redom iz popupa.
 *
 * @return array<string, string>
 */
function farmaceut_katalog_opcije_sorta(): array {
	$opcije = array(
		'popularity'   => __( 'Najprodavanije', 'farmaceut' ),
		'rating'       => __( 'Najbolje ocjene', 'farmaceut' ),
		'review_count' => __( 'Najveći broj recenzija', 'farmaceut' ),
		'price'        => __( 'Cijena: od najniže', 'farmaceut' ),
		'price-desc'   => __( 'Cijena: od najviše', 'farmaceut' ),
		'date'         => __( 'Najnovije', 'farmaceut' ),
		'discount'     => __( 'Najveći popust', 'farmaceut' ),
	);

	if ( function_exists( 'is_search' ) && is_search() ) {
		return array( 'relevance' => __( 'Relevantnost', 'farmaceut' ) ) + $opcije;
	}

	return $opcije;
}

/**
 * Trenutni ključ sortiranja.
 */
function farmaceut_katalog_trenutni_poredak(): string {
	$opcije = farmaceut_katalog_opcije_sorta();
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- javni parametar kataloga.
	$trazeno = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : '';

	if ( isset( $opcije[ $trazeno ] ) ) {
		return $trazeno;
	}

	return farmaceut_katalog_zadani_poredak();
}

/**
 * Naziv trenutnog sortiranja.
 */
function farmaceut_katalog_naziv_poretka(): string {
	$opcije  = farmaceut_katalog_opcije_sorta();
	$poredak = farmaceut_katalog_trenutni_poredak();

	return $opcije[ $poredak ];
}

/**
 * Hrvatska množina za broj.
 *
 * @param int    $broj  Count.
 * @param string $jedan Form for 1, 21, 31.
 * @param string $malo  Form for 2–4, 22–24.
 * @param string $vise  Form for 5+, 11–14.
 */
function farmaceut_katalog_mnozina( int $broj, string $jedan, string $malo, string $vise ): string {
	$mod10  = $broj % 10;
	$mod100 = $broj % 100;

	if ( 1 === $mod10 && 11 !== $mod100 ) {
		return $jedan;
	}

	if ( $mod10 >= 2 && $mod10 <= 4 && ( $mod100 < 12 || $mod100 > 14 ) ) {
		return $malo;
	}

	return $vise;
}

/**
 * Tekst broja rezultata, npr. „74 rezultata”.
 *
 * @param int $broj Count.
 */
function farmaceut_katalog_tekst_rezultata( int $broj ): string {
	$rijec = farmaceut_katalog_mnozina(
		$broj,
		__( 'rezultat', 'farmaceut' ),
		__( 'rezultata', 'farmaceut' ),
		__( 'rezultata', 'farmaceut' )
	);

	return $broj . ' ' . $rijec;
}

/**
 * Riječ uz broj proizvoda.
 *
 * @param int $broj Count.
 */
function farmaceut_katalog_rijec_proizvoda( int $broj ): string {
	return farmaceut_katalog_mnozina(
		$broj,
		__( 'proizvod', 'farmaceut' ),
		__( 'proizvoda', 'farmaceut' ),
		__( 'proizvoda', 'farmaceut' )
	);
}

/**
 * Osnovni URL trenutnog popisa, bez stranice.
 */
function farmaceut_katalog_osnovni_url(): string {
	if ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) {
		$pojam = get_queried_object();
		if ( $pojam instanceof WP_Term ) {
			$veza = get_term_link( $pojam );
			if ( ! is_wp_error( $veza ) ) {
				return $veza;
			}
		}
	}

	if ( function_exists( 'is_search' ) && is_search() && class_exists( 'Farmaceut_Shop_Pretraga' ) ) {
		return Farmaceut_Shop_Pretraga::url_rezultata( Farmaceut_Shop_Pretraga::trenutni_pojam() );
	}

	if ( function_exists( 'wc_get_page_permalink' ) ) {
		$trgovina = wc_get_page_permalink( 'shop' );
		if ( is_string( $trgovina ) && '' !== $trgovina ) {
			return $trgovina;
		}
	}

	return home_url( '/' );
}

/**
 * URL popisa s poretkom i bez učitanih stranica.
 *
 * @param string $poredak Order key.
 */
function farmaceut_katalog_url_poretka( string $poredak ): string {
	$url = farmaceut_katalog_osnovni_url();

	$args = farmaceut_filteri_query_args();

	if ( farmaceut_katalog_zadani_poredak() !== $poredak ) {
		$args['orderby'] = $poredak;
	}

	if ( $args ) {
		$url = add_query_arg( $args, $url );
	}

	return $url;
}

/**
 * URL sljedećeg kumulativnog učitavanja.
 *
 * @param int $stranica Next page number.
 */
function farmaceut_katalog_url_stranice( int $stranica ): string {
	$url = farmaceut_katalog_url_poretka( farmaceut_katalog_trenutni_poredak() );

	if ( $stranica > 1 ) {
		$url     = get_pagenum_link( $stranica );
		$poredak = farmaceut_katalog_trenutni_poredak();
		$args    = farmaceut_filteri_query_args();
		if ( farmaceut_katalog_zadani_poredak() !== $poredak ) {
			$args['orderby'] = $poredak;
		}
		if ( $args ) {
			$url = add_query_arg( $args, $url );
		}
	}

	return $url;
}

/**
 * Naslov popisa.
 */
function farmaceut_katalog_naslov(): string {
	if ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) {
		$pojam = get_queried_object();
		if ( $pojam instanceof WP_Term ) {
			return $pojam->name;
		}
	}

	if ( function_exists( 'woocommerce_page_title' ) ) {
		$naslov = woocommerce_page_title( false );
		if ( is_string( $naslov ) && '' !== $naslov ) {
			return $naslov;
		}
	}

	return __( 'Trgovina', 'farmaceut' );
}

/**
 * Podkategorije jednu razinu ispod trenutne. Na trgovini su to glavne kategorije.
 *
 * @return WP_Term[]
 */
function farmaceut_katalog_podkategorije(): array {
	if ( ! taxonomy_exists( 'product_cat' ) ) {
		return array();
	}

	$roditelj = 0;
	if ( function_exists( 'is_product_category' ) && is_product_category() ) {
		$pojam = get_queried_object();
		if ( $pojam instanceof WP_Term ) {
			$roditelj = (int) $pojam->term_id;
		}
	} elseif ( function_exists( 'is_shop' ) && ! is_shop() ) {
		return array();
	}

	$pojmovi = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'parent'     => $roditelj,
			'hide_empty' => true,
		)
	);

	if ( ! is_array( $pojmovi ) ) {
		return array();
	}

	$cisti = array();
	foreach ( $pojmovi as $pojam ) {
		if ( $pojam instanceof WP_Term ) {
			$cisti[] = $pojam;
		}
	}

	return $cisti;
}

/**
 * Stavke krušnih mrvica, od početne do trenutne kategorije.
 *
 * @return array<int, array{naziv: string, url: string}>
 */
function farmaceut_katalog_mrvice(): array {
	$stavke = array(
		array(
			'naziv' => __( 'Početna', 'farmaceut' ),
			'url'   => home_url( '/' ),
		),
	);

	if ( function_exists( 'is_product_category' ) && is_product_category() ) {
		$pojam = get_queried_object();
		if ( $pojam instanceof WP_Term ) {
			$lanac = array_reverse( get_ancestors( $pojam->term_id, 'product_cat' ) );
			foreach ( $lanac as $predak_id ) {
				$predak = get_term( (int) $predak_id, 'product_cat' );
				if ( ! $predak instanceof WP_Term ) {
					continue;
				}
				$veza = get_term_link( $predak );
				if ( is_wp_error( $veza ) ) {
					continue;
				}
				$stavke[] = array(
					'naziv' => $predak->name,
					'url'   => $veza,
				);
			}
			$veza     = get_term_link( $pojam );
			$stavke[] = array(
				'naziv' => $pojam->name,
				'url'   => is_wp_error( $veza ) ? '' : $veza,
			);
		}
	} else {
		$stavke[] = array(
			'naziv' => farmaceut_katalog_naslov(),
			'url'   => farmaceut_katalog_osnovni_url(),
		);
	}

	return $stavke;
}

/**
 * Zadani poredak popisa je Najprodavanije.
 */
function farmaceut_katalog_zadani_poredak(): string {
	if ( function_exists( 'is_search' ) && is_search() ) {
		return 'relevance';
	}

	return 'popularity';
}
add_filter( 'woocommerce_default_catalog_orderby', 'farmaceut_katalog_zadani_poredak' );

/**
 * Zamijeni WooCommerce opcije sortiranja opcijama iz Figme.
 *
 * @param array<string, string> $opcije Existing options.
 * @return array<string, string>
 */
function farmaceut_katalog_zamijeni_opcije( array $opcije ): array {
	unset( $opcije );
	return farmaceut_katalog_opcije_sorta();
}
add_filter( 'woocommerce_catalog_orderby', 'farmaceut_katalog_zamijeni_opcije' );

/**
 * Broj proizvoda po stranici kataloga.
 */
function farmaceut_katalog_limit_petlje(): int {
	return farmaceut_katalog_po_stranici();
}
add_filter( 'loop_shop_per_page', 'farmaceut_katalog_limit_petlje' );

/**
 * Argumenti poretka za recenzije i popust.
 *
 * @param array<string, string> $args    Ordering args.
 * @param string                $orderby Order key.
 * @param string                $order   Order direction.
 * @return array<string, string>
 */
function farmaceut_katalog_argumenti_poretka( array $args, string $orderby, string $order ): array {
	unset( $order );

	if ( 'review_count' === $orderby ) {
		$args['orderby']  = 'comment_count';
		$args['order']    = 'DESC';
		$args['meta_key'] = '';
	}

	if ( 'discount' === $orderby ) {
		$args['orderby'] = 'farmaceut_popust';
		$args['order']   = 'DESC';
	}

	return $args;
}
add_filter( 'woocommerce_get_catalog_ordering_args', 'farmaceut_katalog_argumenti_poretka', 10, 3 );

/**
 * SQL poredak po postotku popusta.
 *
 * @param array<string, string> $dijelovi Query clauses.
 * @param WP_Query              $upit     Query.
 * @return array<string, string>
 */
function farmaceut_katalog_poredak_popusta( array $dijelovi, WP_Query $upit ): array {
	if ( 'farmaceut_popust' !== $upit->get( 'orderby' ) ) {
		return $dijelovi;
	}

	global $wpdb;

	$dijelovi['orderby'] = "( SELECT MAX( CASE WHEN CAST(farmaceut_popust_redovna.meta_value AS DECIMAL(20,6)) > 0 AND CAST(farmaceut_popust_cijena.meta_value AS DECIMAL(20,6)) < CAST(farmaceut_popust_redovna.meta_value AS DECIMAL(20,6)) THEN ( CAST(farmaceut_popust_redovna.meta_value AS DECIMAL(20,6)) - CAST(farmaceut_popust_cijena.meta_value AS DECIMAL(20,6)) ) / CAST(farmaceut_popust_redovna.meta_value AS DECIMAL(20,6)) ELSE 0 END ) FROM {$wpdb->posts} AS farmaceut_popust_kandidat LEFT JOIN {$wpdb->postmeta} AS farmaceut_popust_cijena ON (farmaceut_popust_cijena.post_id = farmaceut_popust_kandidat.ID AND farmaceut_popust_cijena.meta_key = '_price') LEFT JOIN {$wpdb->postmeta} AS farmaceut_popust_redovna ON (farmaceut_popust_redovna.post_id = farmaceut_popust_kandidat.ID AND farmaceut_popust_redovna.meta_key = '_regular_price') WHERE farmaceut_popust_kandidat.ID = {$wpdb->posts}.ID OR ( farmaceut_popust_kandidat.post_parent = {$wpdb->posts}.ID AND farmaceut_popust_kandidat.post_type = 'product_variation' AND farmaceut_popust_kandidat.post_status = 'publish' ) ) DESC, {$wpdb->posts}.ID DESC";

	return $dijelovi;
}
add_filter( 'posts_clauses', 'farmaceut_katalog_poredak_popusta', 20, 2 );

/**
 * Učitaj još prikazuje i prethodno učitane proizvode.
 *
 * @param WP_Query $upit Main query.
 */
function farmaceut_katalog_kumulativni_upit( WP_Query $upit ): void {
	if ( is_admin() || ! $upit->is_main_query() || ! farmaceut_katalog_je_popis( $upit ) ) {
		return;
	}

	$stranica = max( 1, (int) $upit->get( 'paged' ) );
	if ( $stranica < 2 ) {
		$stranica = max( 1, (int) get_query_var( 'paged' ) );
	}

	if ( $stranica < 2 ) {
		return;
	}

	$upit->set( 'posts_per_page', farmaceut_katalog_po_stranici() * $stranica );
	$upit->set( 'offset', 0 );
}
add_action( 'pre_get_posts', 'farmaceut_katalog_kumulativni_upit', 30 );

/**
 * Klasa tijela za stilove kataloga.
 *
 * @param string[] $klase Body classes.
 * @return string[]
 */
function farmaceut_katalog_klasa_tijela( array $klase ): array {
	if ( function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() || is_search() ) ) {
		$klase[] = 'katalog-stranica';
	}

	if ( function_exists( 'is_search' ) && is_search() ) {
		$klase[] = 'pretraga-stranica';
	}

	return $klase;
}
add_filter( 'body_class', 'farmaceut_katalog_klasa_tijela' );

/**
 * Stil i skripta kataloga na popisu proizvoda.
 */
function farmaceut_ucitaj_katalog(): void {
	if ( ! function_exists( 'is_shop' ) || ( ! is_shop() && ! is_product_taxonomy() && ! is_search() ) ) {
		return;
	}

	$uri = get_template_directory_uri();

	wp_enqueue_style(
		'farmaceut-katalog',
		$uri . '/assets/css/katalog.css',
		array( 'farmaceut-kartica' ),
		farmaceut_verzija_datoteke( '/assets/css/katalog.css' )
	);

	wp_enqueue_script(
		'farmaceut-katalog',
		$uri . '/assets/js/katalog.js',
		array(),
		farmaceut_verzija_datoteke( '/assets/js/katalog.js' ),
		true
	);

	if ( farmaceut_filteri_aktivni() ) {
		wp_enqueue_style(
			'farmaceut-filteri',
			$uri . '/assets/css/filteri.css',
			array( 'farmaceut-katalog' ),
			farmaceut_verzija_datoteke( '/assets/css/filteri.css' )
		);
		wp_enqueue_script(
			'farmaceut-filteri',
			$uri . '/assets/js/plp-filteri.js',
			array(),
			farmaceut_verzija_datoteke( '/assets/js/plp-filteri.js' ),
			true
		);
		wp_localize_script(
			'farmaceut-filteri',
			'farmaceutFilteri',
			array(
				'brojac'   => rest_url( 'farmaceut/v1/filteri/brojac' ),
				'kontekst' => farmaceut_filteri_kontekst(),
				'pretraga' => ( function_exists( 'is_search' ) && is_search() && class_exists( 'Farmaceut_Shop_Pretraga' ) ) ? Farmaceut_Shop_Pretraga::trenutni_pojam() : '',
			)
		);
	}
}
add_action( 'wp_enqueue_scripts', 'farmaceut_ucitaj_katalog', 20 );
