<?php
/**
 * Pretraga proizvoda: pojam, SKU, kratki opis i hrvatski dijakritici.
 *
 * @package Farmaceut_Shop
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Javna pretraga kataloga.
 */
class Farmaceut_Shop_Pretraga {

	/**
	 * Keš ID-eva po savijenom pojmu.
	 *
	 * @var array<string, int[]>
	 */
	private static $kes_ids = array();

	/**
	 * Registrira kuke.
	 */
	public static function pokreni(): void {
		add_action( 'pre_get_posts', array( __CLASS__, 'pripremi_upit' ), 20 );
		add_filter( 'woocommerce_redirect_single_search_result', '__return_false' );
		add_filter( 'template_include', array( __CLASS__, 'predlozak_rezultata' ), 20 );
		add_filter( 'posts_search', array( __CLASS__, 'bez_wp_pretrage' ), 20, 2 );
		add_action( 'rest_api_init', array( __CLASS__, 'registriraj_rutu' ) );
		add_action( 'save_post_product', array( __CLASS__, 'ponisti_kes_prijedloga' ) );
		add_action( 'deleted_post', array( __CLASS__, 'ponisti_kes_prijedloga' ) );
		add_action( 'woocommerce_update_product', array( __CLASS__, 'ponisti_kes_prijedloga' ) );
	}

	/**
	 * Savija hrvatske dijakritike i mala slova.
	 *
	 * @param string $tekst Input.
	 */
	public static function bez_dijakritika( string $tekst ): string {
		$tekst = function_exists( 'mb_strtolower' ) ? mb_strtolower( $tekst, 'UTF-8' ) : strtolower( $tekst );
		$mapa  = array(
			'č' => 'c',
			'ć' => 'c',
			'š' => 's',
			'ž' => 'z',
			'đ' => 'd',
		);

		return strtr( $tekst, $mapa );
	}

	/**
	 * Trenutni pojam pretrage iz zahtjeva.
	 */
	public static function trenutni_pojam(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- javna pretraga.
		if ( ! isset( $_GET['s'] ) ) {
			return '';
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- javna pretraga.
		return sanitize_text_field( wp_unslash( (string) $_GET['s'] ) );
	}

	/**
	 * ID-evi proizvoda koji odgovaraju pojmu, poredani po relevantnosti.
	 *
	 * @param string $pojam Search term.
	 * @return int[]
	 */
	public static function ids_pojma( string $pojam ): array {
		$pojam = trim( $pojam );
		if ( '' === $pojam ) {
			return array();
		}

		$kljuc = self::bez_dijakritika( $pojam );
		if ( isset( self::$kes_ids[ $kljuc ] ) ) {
			return self::$kes_ids[ $kljuc ];
		}

		$upit = new WP_Query(
			array(
				'post_type'              => 'product',
				'post_status'            => 'publish',
				'posts_per_page'         => -1,
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_meta_cache' => true,
				'update_post_term_cache' => false,
				'tax_query'              => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- vidljivost pretrage.
					self::klauzula_pretrage(),
				),
			)
		);

		$grupe = array(
			0 => array(),
			1 => array(),
			2 => array(),
			3 => array(),
		);
		foreach ( $upit->posts as $id ) {
			$id   = (int) $id;
			$rang = self::rang( $id, $pojam );
			if ( null === $rang ) {
				continue;
			}
			$grupe[ $rang ][ self::bez_dijakritika( get_the_title( $id ) ) . ':' . $id ] = $id;
		}

		$ids = array();
		foreach ( $grupe as $grupa ) {
			ksort( $grupa, SORT_STRING );
			foreach ( $grupa as $id ) {
				$ids[] = (int) $id;
			}
		}

		self::$kes_ids[ $kljuc ] = $ids;

		return $ids;
	}

	/**
	 * WooCommerce na `post_type=product` učitava arhivu trgovine. Rezultati ostaju na search.php.
	 *
	 * @param string $predlozak Template path.
	 */
	public static function predlozak_rezultata( $predlozak ): string {
		if ( ! is_search() ) {
			return (string) $predlozak;
		}

		$trazeni = locate_template( 'search.php' );
		return $trazeni ? $trazeni : (string) $predlozak;
	}

	/**
	 * Ograničava glavni upit pretrage na proizvode i primjenjuje filtere.
	 *
	 * @param WP_Query $upit Query.
	 */
	public static function pripremi_upit( WP_Query $upit ): void {
		if ( is_admin() || ! $upit->is_main_query() || ! $upit->is_search() ) {
			return;
		}

		$pojam = (string) $upit->get( 's' );
		$ids   = self::ids_pojma( $pojam );

		$upit->set( 'post_type', 'product' );
		$upit->set( 'post_status', 'publish' );
		$upit->set( 'farmaceut_pretraga', '1' );
		$upit->set( 'post__in', $ids ? $ids : array( 0 ) );
		$upit->set( 'posts_per_page', 24 );

		$poredak = self::trazeni_poredak();
		if ( 'relevance' === $poredak ) {
			$upit->set( 'orderby', 'post__in' );
		} elseif ( function_exists( 'WC' ) && WC()->query ) {
			$poredak_args = WC()->query->get_catalog_ordering_args();
			$upit->set( 'orderby', $poredak_args['orderby'] );
			$upit->set( 'order', $poredak_args['order'] );
			if ( ! empty( $poredak_args['meta_key'] ) ) {
				$upit->set( 'meta_key', $poredak_args['meta_key'] );
			}
		}

		if ( class_exists( 'Farmaceut_Shop_Filter_Upit' ) ) {
			Farmaceut_Shop_Filter_Upit::primijeni( $upit, Farmaceut_Shop_Filter_Upit::trenutni() );
			self::zadrzi_poredak_relevantnosti( $upit, $poredak );
		}
	}

	/**
	 * Makni zadanu WP pretragu jer podudaranje radi vlastiti popis ID-eva.
	 *
	 * @param string   $sql  Search SQL.
	 * @param WP_Query $upit Query.
	 */
	public static function bez_wp_pretrage( $sql, $upit ): string {
		if ( $upit instanceof WP_Query && '1' === (string) $upit->get( 'farmaceut_pretraga' ) ) {
			return '';
		}

		return (string) $sql;
	}

	/**
	 * Prijedlozi dok kupac tipka.
	 */
	public static function registriraj_rutu(): void {
		$args = array(
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'callback'            => array( __CLASS__, 'rest_prijedlozi' ),
			'args'                => array(
				'q'     => array(
					'type'              => 'string',
					'required'          => false,
					'sanitize_callback' => array( __CLASS__, 'sanitiziraj_pojam' ),
				),
				'limit' => array(
					'type'              => 'integer',
					'required'          => false,
					'default'           => 6,
					'sanitize_callback' => array( __CLASS__, 'sanitiziraj_limit' ),
				),
			),
		);

		register_rest_route( 'farmaceut/v1', '/prijedlozi', $args );
		register_rest_route( 'farmaceut/v1', '/pretraga', $args );
	}

	/**
	 * Očisti pojam prijedloga.
	 *
	 * @param mixed $vrijednost Raw query.
	 */
	public static function sanitiziraj_pojam( $vrijednost ): string {
		$pojam = sanitize_text_field( (string) $vrijednost );
		$pojam = trim( $pojam );
		if ( function_exists( 'mb_substr' ) ) {
			return mb_substr( $pojam, 0, 80 );
		}

		return substr( $pojam, 0, 80 );
	}

	/**
	 * Ograniči broj proizvoda u prijedlozima.
	 *
	 * @param mixed $vrijednost Raw limit.
	 */
	public static function sanitiziraj_limit( $vrijednost ): int {
		$limit = absint( $vrijednost );
		if ( $limit < 1 ) {
			return 6;
		}

		return min( 9, $limit );
	}

	/**
	 * Poništi kratki keš prijedloga.
	 */
	public static function ponisti_kes_prijedloga(): void {
		self::$kes_ids = array();
		$verzija       = (int) get_option( 'farmaceut_prijedlozi_verzija', 1 );
		update_option( 'farmaceut_prijedlozi_verzija', $verzija + 1, false );
	}

	/**
	 * Vraća prijedloge pojmova, kategorija i proizvoda.
	 *
	 * @param WP_REST_Request $zahtjev Request.
	 * @return WP_REST_Response
	 */
	public static function rest_prijedlozi( WP_REST_Request $zahtjev ) {
		$pojam  = self::sanitiziraj_pojam( $zahtjev->get_param( 'q' ) );
		$limit  = self::sanitiziraj_limit( $zahtjev->get_param( 'limit' ) );
		$prazno = array(
			'pojmovi'   => array(),
			'proizvodi' => array(),
			'sve'       => '',
			'broj'      => 0,
		);

		if ( '' === $pojam || self::duljina( $pojam ) < 2 ) {
			return rest_ensure_response( $prazno );
		}

		$kljuc = 'farmaceut_prijedlozi_v2_' . md5( (string) get_option( 'farmaceut_prijedlozi_verzija', 1 ) . '|' . self::bez_dijakritika( $pojam ) . '|' . (string) $limit );
		$kes   = get_transient( $kljuc );
		if ( is_array( $kes ) ) {
			return rest_ensure_response( $kes );
		}

		$ids       = self::ids_pojma( $pojam );
		$pojmovi   = array();
		$vidjeni   = array();
		$proizvodi = array();

		foreach ( $ids as $id ) {
			$naziv  = get_the_title( $id );
			$kratki = self::kratki_pojam( $naziv, $pojam );
			$puni   = self::mali_pojam( $naziv );
			foreach ( array( $kratki, $puni ) as $tekst ) {
				$kljuc_naziva = self::bez_dijakritika( $tekst );
				if ( '' !== $tekst && ! isset( $vidjeni[ $kljuc_naziva ] ) && count( $pojmovi ) < 6 ) {
					$pojmovi[]                = array(
						'tekst'           => $tekst,
						'kategorija'      => '',
						'kategorija_slug' => '',
						'url'             => self::url_rezultata( $tekst ),
					);
					$vidjeni[ $kljuc_naziva ] = true;
				}
			}

			$kategorija = self::prva_kategorija( $id );
			if ( $kategorija && count( $pojmovi ) < 6 ) {
				$kat_kljuc = self::bez_dijakritika( $pojam ) . '|' . $kategorija['slug'];
				if ( ! isset( $vidjeni[ $kat_kljuc ] ) ) {
					$tekst_kategorije      = '' !== $kratki ? $kratki : $pojam;
					$pojmovi[]             = array(
						'tekst'           => $tekst_kategorije,
						'kategorija'      => $kategorija['naziv'],
						'kategorija_slug' => $kategorija['slug'],
						'url'             => self::url_rezultata( $tekst_kategorije, $kategorija['slug'] ),
					);
					$vidjeni[ $kat_kljuc ] = true;
				}
			}

			if ( count( $proizvodi ) < $limit ) {
				$kartica = self::kartica( $id );
				if ( $kartica ) {
					/**
					 * Kartica prijedloga proizvoda.
					 *
					 * @param array<string, mixed> $kartica Card data.
					 * @param int                  $id      Product ID.
					 */
					$kartica     = apply_filters( 'farmaceut_prijedlog_proizvoda', $kartica, $id );
					$proizvodi[] = $kartica;
				}
			}

			if ( count( $pojmovi ) >= 6 && count( $proizvodi ) >= $limit ) {
				break;
			}
		}

		$odgovor = array(
			'pojmovi'   => $pojmovi,
			'proizvodi' => $proizvodi,
			'sve'       => $ids ? self::url_rezultata( $pojam ) : '',
			'broj'      => count( $ids ),
		);
		set_transient( $kljuc, $odgovor, MINUTE_IN_SECONDS );

		return rest_ensure_response( $odgovor );
	}

	/**
	 * Pojam prijedloga malim slovima.
	 *
	 * @param string $tekst Source text.
	 */
	private static function mali_pojam( string $tekst ): string {
		$tekst = trim( $tekst );
		if ( function_exists( 'mb_strtolower' ) ) {
			return mb_strtolower( $tekst, 'UTF-8' );
		}

		return strtolower( $tekst );
	}

	/**
	 * Kratki pojam prijedloga: prva riječ ako dovršava upit, inače cijeli naziv.
	 *
	 * @param string $naziv Product title.
	 * @param string $pojam Typed query.
	 */
	private static function kratki_pojam( string $naziv, string $pojam ): string {
		$mali     = self::mali_pojam( $naziv );
		$dijelovi = preg_split( '/\s+/', $mali, -1, PREG_SPLIT_NO_EMPTY );
		$rijec    = is_array( $dijelovi ) && isset( $dijelovi[0] ) ? (string) $dijelovi[0] : $mali;
		if ( '' !== $rijec && str_starts_with( self::bez_dijakritika( $rijec ), self::bez_dijakritika( $pojam ) ) ) {
			return $rijec;
		}

		return $mali;
	}

	/**
	 * Duljina pojma.
	 *
	 * @param string $pojam Search term.
	 */
	private static function duljina( string $pojam ): int {
		return function_exists( 'mb_strlen' ) ? mb_strlen( $pojam ) : strlen( $pojam );
	}

	/**
	 * URL stranice rezultata.
	 *
	 * @param string $pojam     Search term.
	 * @param string $kategorija Optional category slug.
	 */
	public static function url_rezultata( string $pojam, string $kategorija = '' ): string {
		$args = array(
			's'         => $pojam,
			'post_type' => 'product',
		);
		if ( '' !== $kategorija ) {
			$args['kategorija'] = $kategorija;
		}

		return add_query_arg( $args, home_url( '/' ) );
	}

	/**
	 * Sakrij proizvode isključene iz pretrage.
	 *
	 * @return array<string, mixed>
	 */
	private static function klauzula_pretrage(): array {
		$pojam   = get_term_by( 'slug', 'exclude-from-search', 'product_visibility' );
		$skriven = $pojam && ! is_wp_error( $pojam ) ? (int) $pojam->term_id : 0;

		return array(
			'taxonomy' => 'product_visibility',
			'field'    => 'term_id',
			'terms'    => $skriven ? array( $skriven ) : array( 0 ),
			'operator' => 'NOT IN',
		);
	}

	/**
	 * Rang podudaranja ili null ako proizvod ne odgovara.
	 *
	 * @param int    $id    Product ID.
	 * @param string $pojam Search term.
	 */
	private static function rang( int $id, string $pojam ): ?int {
		$trazeno = self::bez_dijakritika( $pojam );
		$naziv   = self::bez_dijakritika( get_the_title( $id ) );
		$opis    = self::bez_dijakritika( (string) get_post_field( 'post_excerpt', $id ) );
		$sku     = self::bez_dijakritika( (string) get_post_meta( $id, '_sku', true ) );

		if ( '' !== $naziv && str_starts_with( $naziv, $trazeno ) ) {
			return 0;
		}
		if ( '' !== $naziv && str_contains( $naziv, $trazeno ) ) {
			return 1;
		}
		if ( self::sku_odgovara( $id, $pojam ) ) {
			return 2;
		}
		if ( '' !== $opis && str_contains( $opis, $trazeno ) ) {
			return 3;
		}

		$rijeci = preg_split( '/\s+/', $trazeno, -1, PREG_SPLIT_NO_EMPTY );
		if ( ! is_array( $rijeci ) || count( $rijeci ) < 2 ) {
			return null;
		}

		$tekst = trim( $naziv . ' ' . $sku . ' ' . $opis );
		foreach ( $rijeci as $rijec ) {
			if ( ! str_contains( $tekst, $rijec ) && ! self::sku_odgovara( $id, $rijec ) ) {
				return null;
			}
		}

		return 4;
	}

	/**
	 * Odgovara li SKU proizvoda ili varijacije.
	 *
	 * @param int    $id    Product ID.
	 * @param string $pojam Search term.
	 */
	private static function sku_odgovara( int $id, string $pojam ): bool {
		$trazeno = self::bez_dijakritika( $pojam );
		$sku     = self::bez_dijakritika( (string) get_post_meta( $id, '_sku', true ) );
		if ( '' !== $sku && str_contains( $sku, $trazeno ) ) {
			return true;
		}

		$proizvod = function_exists( 'wc_get_product' ) ? wc_get_product( $id ) : null;
		if ( ! $proizvod || ! $proizvod->is_type( 'variable' ) ) {
			return false;
		}

		foreach ( $proizvod->get_children() as $dijete ) {
			$sku_djeteta = self::bez_dijakritika( (string) get_post_meta( (int) $dijete, '_sku', true ) );
			if ( '' !== $sku_djeteta && str_contains( $sku_djeteta, $trazeno ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Traženi poredak na stranici rezultata.
	 */
	private static function trazeni_poredak(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- javni parametar kataloga.
		$trazeno   = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( (string) $_GET['orderby'] ) ) : '';
		$dopusteni = array( 'relevance', 'popularity', 'rating', 'review_count', 'price', 'price-desc', 'date', 'discount' );

		if ( in_array( $trazeno, $dopusteni, true ) ) {
			return $trazeno;
		}

		return 'relevance';
	}

	/**
	 * Nakon filtra akcije zadrži redoslijed relevantnosti.
	 *
	 * @param WP_Query $upit    Query.
	 * @param string   $poredak Order key.
	 */
	private static function zadrzi_poredak_relevantnosti( WP_Query $upit, string $poredak ): void {
		if ( 'relevance' !== $poredak ) {
			return;
		}

		$ids = $upit->get( 'post__in' );
		if ( is_array( $ids ) && $ids ) {
			$upit->set( 'orderby', 'post__in' );
		}
	}

	/**
	 * Prva kategorija proizvoda.
	 *
	 * @param int $id Product ID.
	 * @return array{naziv: string, slug: string, url: string}|null
	 */
	private static function prva_kategorija( int $id ): ?array {
		$pojmovi = get_the_terms( $id, 'product_cat' );
		if ( ! is_array( $pojmovi ) || ! $pojmovi ) {
			return null;
		}

		$pojam = $pojmovi[0];
		if ( ! $pojam instanceof WP_Term ) {
			return null;
		}

		$veza = get_term_link( $pojam );
		if ( is_wp_error( $veza ) ) {
			return null;
		}

		return array(
			'naziv' => $pojam->name,
			'slug'  => $pojam->slug,
			'url'   => $veza,
		);
	}

	/**
	 * Podaci kartice za prijedlog.
	 *
	 * @param int $id Product ID.
	 * @return array<string, string>|null
	 */
	private static function kartica( int $id ): ?array {
		$proizvod = function_exists( 'wc_get_product' ) ? wc_get_product( $id ) : null;
		if ( ! $proizvod ) {
			return null;
		}

		$slika = wp_get_attachment_image_url( (int) $proizvod->get_image_id(), 'woocommerce_thumbnail' );

		return array(
			'naziv'  => $proizvod->get_name(),
			'url'    => get_permalink( $id ),
			'slika'  => $slika ? $slika : '',
			'cijena' => html_entity_decode( wp_strip_all_tags( wc_price( (float) $proizvod->get_price() ) ), ENT_QUOTES, 'UTF-8' ),
		);
	}
}
