<?php
/**
 * Kanonski URL filtera, upit kataloga, brojač i facet brojevi.
 *
 * @package Farmaceut_Shop
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * MVP filteri popisa proizvoda.
 */
class Farmaceut_Shop_Filter_Upit {

	/**
	 * Verzija keša faceta.
	 */
	const OPCIJA_VERZIJA = 'farmaceut_shop_facet_verzija';

	/**
	 * Pojam pretrage za facet brojeve na stranici rezultata.
	 *
	 * @var string
	 */
	private static $pojam_pretrage = '';

	/**
	 * Registrira kuke.
	 */
	public static function pokreni(): void {
		add_action( 'woocommerce_product_query', array( __CLASS__, 'primijeni_na_upit' ) );
		add_filter( 'posts_clauses', array( __CLASS__, 'klauzule_cijene' ), 20, 2 );
		add_action( 'rest_api_init', array( __CLASS__, 'registriraj_rutu' ) );
		add_action( 'woocommerce_update_product', array( __CLASS__, 'ponisti_kes' ) );
		add_action( 'woocommerce_new_product', array( __CLASS__, 'ponisti_kes' ) );
		add_action( 'before_delete_post', array( __CLASS__, 'ponisti_kes_ako_proizvod' ) );
		add_action( 'edited_product_cat', array( __CLASS__, 'ponisti_kes' ) );
		add_action( 'edited_product_brand', array( __CLASS__, 'ponisti_kes' ) );
		add_action( 'woocommerce_attribute_updated', array( __CLASS__, 'ponisti_kes' ) );
		add_action( 'woocommerce_attribute_deleted', array( __CLASS__, 'ponisti_kes' ) );
		add_action( 'created_term', array( __CLASS__, 'ponisti_kes_ako_atribut' ), 10, 3 );
		add_action( 'edited_term', array( __CLASS__, 'ponisti_kes_ako_atribut' ), 10, 3 );
		add_action( 'delete_term', array( __CLASS__, 'ponisti_kes_ako_atribut' ), 10, 3 );
	}

	/**
	 * Brzi rasponi cijene iz Figme.
	 *
	 * @return array<string, array{oznaka: string, od: float|null, do: float|null}>
	 */
	public static function rasponi_cijene(): array {
		return array(
			'0-5'     => array(
				'oznaka' => '0 - 5 €',
				'od'     => 0.0,
				'do'     => 5.0,
			),
			'5-10'    => array(
				'oznaka' => '5 - 10 €',
				'od'     => 5.0,
				'do'     => 10.0,
			),
			'10-20'   => array(
				'oznaka' => '10 - 20 €',
				'od'     => 10.0,
				'do'     => 20.0,
			),
			'20-40'   => array(
				'oznaka' => '20 - 40 €',
				'od'     => 20.0,
				'do'     => 40.0,
			),
			'40-plus' => array(
				'oznaka' => '40 € +',
				'od'     => 40.0,
				'do'     => null,
			),
		);
	}

	/**
	 * Čita i sanitizira filtere iz niza zahtjeva.
	 *
	 * @param array<string, mixed> $izvor Request values.
	 * @return array<string, mixed>
	 */
	public static function iz_zahtjeva( array $izvor ): array {
		$filteri = array(
			'na_zalihi'     => ! empty( $izvor['na_zalihi'] ) && '1' === (string) $izvor['na_zalihi'],
			'na_akciji'     => ! empty( $izvor['na_akciji'] ) && '1' === (string) $izvor['na_akciji'],
			'kategorija'    => self::slugovi( $izvor['kategorija'] ?? array(), 'product_cat' ),
			'brend'         => self::slugovi( $izvor['brend'] ?? array(), 'product_brand' ),
			'cijena_od'     => self::cijena( $izvor['cijena_od'] ?? null ),
			'cijena_do'     => self::cijena( $izvor['cijena_do'] ?? null ),
			'cijena_raspon' => self::rasponi( $izvor['cijena_raspon'] ?? array() ),
			'atribut'       => self::atributi_iz_zahtjeva( $izvor['atribut'] ?? array() ),
			'ocjena'        => self::ocjena( $izvor['ocjena'] ?? null ),
			'orderby'       => isset( $izvor['orderby'] ) ? sanitize_key( (string) $izvor['orderby'] ) : '',
		);

		if ( null !== $filteri['cijena_od'] && null !== $filteri['cijena_do'] && $filteri['cijena_od'] > $filteri['cijena_do'] ) {
			$zamjena              = $filteri['cijena_od'];
			$filteri['cijena_od'] = $filteri['cijena_do'];
			$filteri['cijena_do'] = $zamjena;
		}

		return $filteri;
	}

	/**
	 * Trenutni filteri iz GET zahtjeva.
	 *
	 * @return array<string, mixed>
	 */
	public static function trenutni(): array {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- javni filtar kataloga.
		return self::iz_zahtjeva( wp_unslash( $_GET ) );
	}

	/**
	 * Query argumenti za poveznice, bez praznih vrijednosti.
	 *
	 * @param array<string, mixed>|null $filteri Filters.
	 * @return array<string, mixed>
	 */
	public static function query_args( ?array $filteri = null ): array {
		$filteri = wp_parse_args( $filteri ?? self::trenutni(), self::iz_zahtjeva( array() ) );
		$args    = array();

		if ( ! empty( $filteri['na_zalihi'] ) ) {
			$args['na_zalihi'] = '1';
		}
		if ( ! empty( $filteri['na_akciji'] ) ) {
			$args['na_akciji'] = '1';
		}
		if ( ! empty( $filteri['kategorija'] ) ) {
			$args['kategorija'] = array_values( $filteri['kategorija'] );
		}
		if ( ! empty( $filteri['brend'] ) ) {
			$args['brend'] = array_values( $filteri['brend'] );
		}
		if ( null !== $filteri['cijena_od'] ) {
			$args['cijena_od'] = self::format_cijene( (float) $filteri['cijena_od'] );
		}
		if ( null !== $filteri['cijena_do'] ) {
			$args['cijena_do'] = self::format_cijene( (float) $filteri['cijena_do'] );
		}
		if ( ! empty( $filteri['cijena_raspon'] ) ) {
			$args['cijena_raspon'] = array_values( $filteri['cijena_raspon'] );
		}
		if ( ! empty( $filteri['atribut'] ) && is_array( $filteri['atribut'] ) ) {
			$args['atribut'] = array();
			foreach ( $filteri['atribut'] as $slug => $pojmovi ) {
				if ( $pojmovi ) {
					$args['atribut'][ $slug ] = array_values( $pojmovi );
				}
			}
			if ( ! $args['atribut'] ) {
				unset( $args['atribut'] );
			}
		}
		if ( ! empty( $filteri['ocjena'] ) ) {
			$args['ocjena'] = (string) (int) $filteri['ocjena'];
		}
		$zadani = ( function_exists( 'is_search' ) && is_search() ) ? 'relevance' : 'popularity';
		if ( ! empty( $filteri['orderby'] ) && $zadani !== $filteri['orderby'] ) {
			$args['orderby'] = $filteri['orderby'];
		}

		return $args;
	}

	/**
	 * Broj aktivnih filtera za natpis Filteri (N).
	 *
	 * @param array<string, mixed>|null $filteri Filters.
	 */
	public static function broj_aktivnih( ?array $filteri = null ): int {
		$filteri = $filteri ?? self::trenutni();
		$broj    = 0;

		if ( ! empty( $filteri['na_zalihi'] ) ) {
			++$broj;
		}
		if ( ! empty( $filteri['na_akciji'] ) ) {
			++$broj;
		}
		$broj += count( $filteri['kategorija'] ?? array() );
		$broj += count( $filteri['brend'] ?? array() );
		if ( null !== $filteri['cijena_od'] || null !== $filteri['cijena_do'] ) {
			++$broj;
		}
		$broj += count( $filteri['cijena_raspon'] ?? array() );
		if ( ! empty( $filteri['atribut'] ) && is_array( $filteri['atribut'] ) ) {
			foreach ( $filteri['atribut'] as $pojmovi ) {
				$broj += count( $pojmovi );
			}
		}
		if ( ! empty( $filteri['ocjena'] ) ) {
			++$broj;
		}

		return $broj;
	}

	/**
	 * Primjenjuje filtere na WooCommerce upit kataloga.
	 *
	 * @param WP_Query $upit Product query.
	 */
	public static function primijeni_na_upit( $upit ): void {
		if ( ! $upit instanceof WP_Query ) {
			return;
		}

		self::primijeni( $upit, self::trenutni() );
	}

	/**
	 * Primjenjuje zadane filtere na upit.
	 *
	 * @param WP_Query             $upit    Query.
	 * @param array<string, mixed> $filteri Filters.
	 * @param string               $bez     Facet to leave unconstrained: kategorija, brend, zaliha, akcija or cijena.
	 */
	public static function primijeni( WP_Query $upit, array $filteri, string $bez = '' ): void {
		$tax = $upit->get( 'tax_query' );
		if ( ! is_array( $tax ) ) {
			$tax = array();
		}

		if ( 'kategorija' !== $bez && ! empty( $filteri['kategorija'] ) ) {
			$tax[] = array(
				'taxonomy'         => 'product_cat',
				'field'            => 'slug',
				'terms'            => $filteri['kategorija'],
				'operator'         => 'IN',
				'include_children' => true,
			);
		}

		if ( 'brend' !== $bez && ! empty( $filteri['brend'] ) && taxonomy_exists( 'product_brand' ) ) {
			$tax[] = array(
				'taxonomy' => 'product_brand',
				'field'    => 'slug',
				'terms'    => $filteri['brend'],
				'operator' => 'IN',
			);
		}

		if ( ! empty( $filteri['atribut'] ) && is_array( $filteri['atribut'] ) ) {
			foreach ( $filteri['atribut'] as $slug => $pojmovi ) {
				if ( 'atribut:' . $slug === $bez || ! $pojmovi ) {
					continue;
				}
				$taksonomija = wc_attribute_taxonomy_name( (string) $slug );
				if ( ! taxonomy_exists( $taksonomija ) ) {
					continue;
				}
				$tax[] = array(
					'taxonomy' => $taksonomija,
					'field'    => 'slug',
					'terms'    => $pojmovi,
					'operator' => 'IN',
				);
			}
		}

		if ( count( $tax ) > 1 && empty( $tax['relation'] ) ) {
			$tax['relation'] = 'AND';
		}
		if ( $tax ) {
			$upit->set( 'tax_query', $tax );
		}

		$meta = $upit->get( 'meta_query' );
		if ( ! is_array( $meta ) ) {
			$meta = array();
		}
		if ( 'zaliha' !== $bez && ! empty( $filteri['na_zalihi'] ) ) {
			$meta[] = array(
				'key'   => '_stock_status',
				'value' => 'instock',
			);
		}
		if ( 'ocjena' !== $bez && ! empty( $filteri['ocjena'] ) ) {
			$meta[] = array(
				'key'     => '_wc_average_rating',
				'value'   => (float) $filteri['ocjena'],
				'compare' => '>=',
				'type'    => 'DECIMAL',
			);
		}
		if ( $meta ) {
			$upit->set( 'meta_query', $meta );
		}

		if ( 'akcija' !== $bez && ! empty( $filteri['na_akciji'] ) ) {
			$ids = self::ids_na_akciji();
			$upit->set( 'post__in', self::presjek_ids( $upit->get( 'post__in' ), $ids ) );
		}

		if ( 'cijena' !== $bez && self::ima_cijenu( $filteri ) ) {
			$upit->set( 'farmaceut_shop_cijena', $filteri );
		}
	}

	/**
	 * SQL raspona cijene preko lookup tablice.
	 *
	 * @param array<string, string> $klauzule Clauses.
	 * @param WP_Query              $upit     Query.
	 * @return array<string, string>
	 */
	public static function klauzule_cijene( $klauzule, $upit ) {
		if ( ! $upit instanceof WP_Query ) {
			return $klauzule;
		}

		$filteri = $upit->get( 'farmaceut_shop_cijena' );
		if ( ! is_array( $filteri ) ) {
			return $klauzule;
		}

		global $wpdb;
		$tablica = $wpdb->prefix . 'wc_product_meta_lookup';
		if ( false === strpos( $klauzule['join'], 'farmaceut_shop_lookup' ) ) {
			$klauzule['join'] .= " INNER JOIN {$tablica} farmaceut_shop_lookup ON {$wpdb->posts}.ID = farmaceut_shop_lookup.product_id ";
		}

		$uvjeti = array();
		if ( null !== $filteri['cijena_od'] ) {
			$uvjeti[] = $wpdb->prepare( 'farmaceut_shop_lookup.max_price >= %f', (float) $filteri['cijena_od'] );
		}
		if ( null !== $filteri['cijena_do'] ) {
			$uvjeti[] = $wpdb->prepare( 'farmaceut_shop_lookup.min_price <= %f', (float) $filteri['cijena_do'] );
		}

		$rasponi = array();
		foreach ( $filteri['cijena_raspon'] as $kljuc ) {
			$raspon = self::rasponi_cijene()[ $kljuc ] ?? null;
			if ( ! $raspon ) {
				continue;
			}
			$dio = array();
			if ( null !== $raspon['od'] ) {
				$dio[] = $wpdb->prepare( 'farmaceut_shop_lookup.max_price >= %f', (float) $raspon['od'] );
			}
			if ( null !== $raspon['do'] ) {
				$dio[] = $wpdb->prepare( 'farmaceut_shop_lookup.min_price <= %f', (float) $raspon['do'] );
			}
			if ( $dio ) {
				$rasponi[] = '(' . implode( ' AND ', $dio ) . ')';
			}
		}
		if ( $rasponi ) {
			$uvjeti[] = '(' . implode( ' OR ', $rasponi ) . ')';
		}

		if ( $uvjeti ) {
			$klauzule['where'] .= ' AND ' . implode( ' AND ', $uvjeti );
		}

		return $klauzule;
	}

	/**
	 * Broj proizvoda za zadane filtere i kontekst kategorije.
	 *
	 * @param array<string, mixed> $filteri  Filters.
	 * @param string               $kontekst Category slug of the current archive.
	 * @param string               $bez      Facet left unconstrained.
	 */
	public static function broj( array $filteri, string $kontekst = '', string $bez = '' ): int {
		$upit = self::upit_ids( $filteri, $kontekst, $bez );
		return (int) $upit->found_posts;
	}

	/**
	 * ID-evi proizvoda koji odgovaraju filterima.
	 *
	 * @param array<string, mixed> $filteri  Filters.
	 * @param string               $kontekst Category slug.
	 * @param string               $bez      Facet left unconstrained.
	 * @return int[]
	 */
	public static function ids( array $filteri, string $kontekst = '', string $bez = '' ): array {
		$upit = self::upit_ids( $filteri, $kontekst, $bez );
		return array_map( 'intval', $upit->posts );
	}

	/**
	 * Facet podaci za prikaz: kategorije, brendovi i brojevi.
	 *
	 * @param array<string, mixed> $filteri  Current filters.
	 * @param string               $kontekst Category slug.
	 * @return array<string, mixed>
	 */
	public static function faceti( array $filteri, string $kontekst = '' ): array {
		$verzija = (string) get_option( self::OPCIJA_VERZIJA, '1' );
		$kljuc   = 'farmaceut_shop_f_' . md5( $verzija . wp_json_encode( array( $filteri, $kontekst, self::pojam_pretrage() ) ) );
		$kes     = get_transient( $kljuc );
		if ( is_array( $kes ) ) {
			return $kes;
		}

		$atributi = array();
		foreach ( self::atributi_kataloga() as $slug => $opis ) {
			$pojmovi = self::facet_pojmova( $opis['taksonomija'], self::ids( $filteri, $kontekst, 'atribut:' . $slug ) );
			usort(
				$pojmovi,
				static function ( $a, $b ) {
					if ( (int) $a['broj'] === (int) $b['broj'] ) {
						return strcasecmp( (string) $a['naziv'], (string) $b['naziv'] );
					}
					return (int) $b['broj'] <=> (int) $a['broj'];
				}
			);
			if ( $pojmovi ) {
				$atributi[ $slug ] = array(
					'slug'        => $slug,
					'taksonomija' => $opis['taksonomija'],
					'naziv'       => $opis['naziv'],
					'pojmovi'     => $pojmovi,
				);
			}
		}

		$podaci = array(
			'kategorije' => self::facet_pojmova( 'product_cat', self::ids( $filteri, $kontekst, 'kategorija' ) ),
			'brendovi'   => taxonomy_exists( 'product_brand' ) ? self::facet_pojmova( 'product_brand', self::ids( $filteri, $kontekst, 'brend' ) ) : array(),
			'atributi'   => $atributi,
			'zaliha'     => self::broj( $filteri, $kontekst, 'zaliha' ),
			'akcija'     => self::broj( array_merge( $filteri, array( 'na_akciji' => true ) ), $kontekst ),
			'ocjene'     => self::brojevi_ocjena( $filteri, $kontekst ),
			'rasponi'    => self::brojevi_raspona( $filteri, $kontekst ),
			'cijena_min' => self::granica_cijene( $kontekst, 'min' ),
			'cijena_max' => self::granica_cijene( $kontekst, 'max' ),
			'histogram'  => self::histogram( $filteri, $kontekst ),
		);

		set_transient( $kljuc, $podaci, 5 * MINUTE_IN_SECONDS );

		return $podaci;
	}

	/**
	 * Aktivni chipovi s URL-om koji uklanja taj filter.
	 *
	 * @param array<string, mixed> $filteri Filters.
	 * @param string               $osnova  Base catalog URL.
	 * @return array<int, array{oznaka: string, url: string}>
	 */
	public static function cipovi( array $filteri, string $osnova ): array {
		$cipovi = array();

		if ( ! empty( $filteri['na_zalihi'] ) ) {
			$kopija              = $filteri;
			$kopija['na_zalihi'] = false;
			$cipovi[]            = array(
				'oznaka' => __( 'Samo na zalihi', 'farmaceut-shop' ),
				'url'    => self::url( $osnova, $kopija ),
			);
		}
		if ( ! empty( $filteri['na_akciji'] ) ) {
			$kopija              = $filteri;
			$kopija['na_akciji'] = false;
			$cipovi[]            = array(
				'oznaka' => __( 'Samo na popustu', 'farmaceut-shop' ),
				'url'    => self::url( $osnova, $kopija ),
			);
		}
		foreach ( $filteri['kategorija'] as $slug ) {
			$pojam                = get_term_by( 'slug', $slug, 'product_cat' );
			$kopija               = $filteri;
			$kopija['kategorija'] = array_values( array_diff( $filteri['kategorija'], array( $slug ) ) );
			$cipovi[]             = array(
				'oznaka' => $pojam && ! is_wp_error( $pojam ) ? $pojam->name : $slug,
				'url'    => self::url( $osnova, $kopija ),
			);
		}
		foreach ( $filteri['brend'] as $slug ) {
			$pojam           = taxonomy_exists( 'product_brand' ) ? get_term_by( 'slug', $slug, 'product_brand' ) : false;
			$kopija          = $filteri;
			$kopija['brend'] = array_values( array_diff( $filteri['brend'], array( $slug ) ) );
			$cipovi[]        = array(
				'oznaka' => $pojam && ! is_wp_error( $pojam ) ? $pojam->name : $slug,
				'url'    => self::url( $osnova, $kopija ),
			);
		}
		if ( null !== $filteri['cijena_od'] || null !== $filteri['cijena_do'] ) {
			$kopija              = $filteri;
			$kopija['cijena_od'] = null;
			$kopija['cijena_do'] = null;
			$od                  = null !== $filteri['cijena_od'] ? self::format_cijene( (float) $filteri['cijena_od'] ) : '';
			$do                  = null !== $filteri['cijena_do'] ? self::format_cijene( (float) $filteri['cijena_do'] ) : '';
			$cipovi[]            = array(
				'oznaka' => trim( $od . ' - ' . $do ) . ' €',
				'url'    => self::url( $osnova, $kopija ),
			);
		}
		foreach ( $filteri['cijena_raspon'] as $kljuc ) {
			$kopija                  = $filteri;
			$kopija['cijena_raspon'] = array_values( array_diff( $filteri['cijena_raspon'], array( $kljuc ) ) );
			$cipovi[]                = array(
				'oznaka' => self::rasponi_cijene()[ $kljuc ]['oznaka'],
				'url'    => self::url( $osnova, $kopija ),
			);
		}
		if ( ! empty( $filteri['atribut'] ) && is_array( $filteri['atribut'] ) ) {
			foreach ( $filteri['atribut'] as $slug => $pojmovi ) {
				$taksonomija = wc_attribute_taxonomy_name( (string) $slug );
				foreach ( $pojmovi as $pojam_slug ) {
					$pojam                      = taxonomy_exists( $taksonomija ) ? get_term_by( 'slug', $pojam_slug, $taksonomija ) : false;
					$kopija                     = $filteri;
					$kopija['atribut'][ $slug ] = array_values( array_diff( $pojmovi, array( $pojam_slug ) ) );
					if ( ! $kopija['atribut'][ $slug ] ) {
						unset( $kopija['atribut'][ $slug ] );
					}
					$cipovi[] = array(
						'oznaka' => $pojam && ! is_wp_error( $pojam ) ? $pojam->name : $pojam_slug,
						'url'    => self::url( $osnova, $kopija ),
					);
				}
			}
		}
		if ( ! empty( $filteri['ocjena'] ) ) {
			$kopija           = $filteri;
			$kopija['ocjena'] = 0;
			$cipovi[]         = array(
				'oznaka' => self::oznaka_ocjene( (int) $filteri['ocjena'] ),
				'url'    => self::url( $osnova, $kopija ),
			);
		}

		return $cipovi;
	}

	/**
	 * URL s filterima.
	 *
	 * @param string               $osnova  Base URL.
	 * @param array<string, mixed> $filteri Filters.
	 */
	public static function url( string $osnova, array $filteri ): string {
		$args = self::query_args( $filteri );
		return $args ? add_query_arg( $args, $osnova ) : $osnova;
	}

	/**
	 * REST brojač za mobilni gumb.
	 */
	public static function registriraj_rutu(): void {
		register_rest_route(
			'farmaceut/v1',
			'/filteri/brojac',
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => array( __CLASS__, 'rest_brojac' ),
			)
		);
	}

	/**
	 * Vraća broj rezultata za filtere iz zahtjeva.
	 *
	 * @param WP_REST_Request $zahtjev Request.
	 * @return WP_REST_Response
	 */
	public static function rest_brojac( WP_REST_Request $zahtjev ) {
		$filteri              = self::iz_zahtjeva( $zahtjev->get_params() );
		$kontekst             = self::sanitiziraj_kontekst( (string) $zahtjev->get_param( 'kontekst' ) );
		self::$pojam_pretrage = sanitize_text_field( (string) $zahtjev->get_param( 's' ) );

		return rest_ensure_response(
			array(
				'broj' => self::broj( $filteri, $kontekst ),
			)
		);
	}

	/**
	 * Poništava keš faceta.
	 */
	public static function ponisti_kes(): void {
		update_option( self::OPCIJA_VERZIJA, (string) time(), false );
	}

	/**
	 * Poništava keš kad se briše proizvod.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function ponisti_kes_ako_proizvod( $post_id ): void {
		if ( 'product' === get_post_type( $post_id ) ) {
			self::ponisti_kes();
		}
	}

	/**
	 * Poništava keš kad se mijenja pojam atributa.
	 *
	 * @param int    $term_id  Term ID.
	 * @param int    $tt_id    Term taxonomy ID.
	 * @param string $taxonomy Taxonomy.
	 */
	public static function ponisti_kes_ako_atribut( $term_id, $tt_id, $taxonomy ): void {
		unset( $term_id, $tt_id );
		if ( is_string( $taxonomy ) && 0 === strpos( $taxonomy, 'pa_' ) ) {
			self::ponisti_kes();
		}
	}

	/**
	 * Duboka kombinacija: dvije ili više skupina filtera.
	 *
	 * @param array<string, mixed> $filteri Filters.
	 */
	public static function duboka_kombinacija( array $filteri ): bool {
		$skupine = 0;
		if ( ! empty( $filteri['na_zalihi'] ) ) {
			++$skupine;
		}
		if ( ! empty( $filteri['na_akciji'] ) ) {
			++$skupine;
		}
		if ( ! empty( $filteri['kategorija'] ) ) {
			++$skupine;
		}
		if ( ! empty( $filteri['brend'] ) ) {
			++$skupine;
		}
		if ( self::ima_cijenu( $filteri ) ) {
			++$skupine;
		}
		if ( ! empty( $filteri['ocjena'] ) ) {
			++$skupine;
		}
		if ( ! empty( $filteri['atribut'] ) && is_array( $filteri['atribut'] ) ) {
			foreach ( $filteri['atribut'] as $pojmovi ) {
				if ( $pojmovi ) {
					++$skupine;
				}
			}
		}

		return $skupine >= 2;
	}

	/**
	 * Kanonski URL popisa bez filtera.
	 *
	 * @param string               $osnova  Base URL.
	 * @param array<string, mixed> $filteri Filters, unused.
	 */
	public static function kanonski_url( string $osnova, array $filteri ): string {
		unset( $filteri );
		return $osnova;
	}

	/**
	 * Postojeći pa_* atributi kataloga, poredani kao u Figmi.
	 *
	 * @return array<string, array{slug: string, taksonomija: string, naziv: string}>
	 */
	public static function atributi_kataloga(): array {
		if ( ! function_exists( 'wc_get_attribute_taxonomies' ) ) {
			return array();
		}

		$redoslijed = array(
			'zdravstveni-cilj',
			'zdravstveni_cilj',
			'cilj',
			'aktivni-sastojak',
			'sastojak',
			'prehrana',
			'certifikat',
			'oblik',
			'spol',
			'dob',
			'okus',
		);
		$nadjeni    = array();
		foreach ( wc_get_attribute_taxonomies() as $atribut ) {
			$slug        = (string) $atribut->attribute_name;
			$taksonomija = wc_attribute_taxonomy_name( $slug );
			if ( ! taxonomy_exists( $taksonomija ) ) {
				register_taxonomy( $taksonomija, array( 'product' ), array( 'hierarchical' => false ) );
			}
			$nadjeni[ $slug ] = array(
				'slug'        => $slug,
				'taksonomija' => $taksonomija,
				'naziv'       => self::naziv_atributa( $slug, (string) $atribut->attribute_label ),
			);
		}

		$izlaz = array();
		foreach ( $redoslijed as $slug ) {
			if ( isset( $nadjeni[ $slug ] ) ) {
				$izlaz[ $slug ] = $nadjeni[ $slug ];
				unset( $nadjeni[ $slug ] );
			}
		}

		return $izlaz + $nadjeni;
	}

	/**
	 * Upit ID-eva.
	 *
	 * @param array<string, mixed> $filteri  Filters.
	 * @param string               $kontekst Category slug.
	 * @param string               $bez      Facet left unconstrained.
	 */
	private static function upit_ids( array $filteri, string $kontekst, string $bez ): WP_Query {
		$args = array(
			'post_type'              => 'product',
			'post_status'            => 'publish',
			'posts_per_page'         => -1,
			'fields'                 => 'ids',
			'no_found_rows'          => false,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		);

		$pojam_pretrage = self::pojam_pretrage();
		if ( '' !== $pojam_pretrage && class_exists( 'Farmaceut_Shop_Pretraga' ) ) {
			$ids_pretrage     = Farmaceut_Shop_Pretraga::ids_pojma( $pojam_pretrage );
			$args['post__in'] = $ids_pretrage ? $ids_pretrage : array( 0 );
		}

		$args['tax_query'] = array(
			self::klauzula_vidljivosti(),
		);

		$kontekst_klauzula = self::klauzula_konteksta( $kontekst );
		if ( $kontekst_klauzula ) {
			$args['tax_query'][]           = $kontekst_klauzula;
			$args['tax_query']['relation'] = 'AND';
		}

		$upit = new WP_Query();
		foreach ( $args as $kljuc => $vrijednost ) {
			$upit->set( $kljuc, $vrijednost );
		}
		self::primijeni( $upit, $filteri, $bez );
		$upit->get_posts();

		return $upit;
	}

	/**
	 * Brojevi po pojmu za zadane ID-eve proizvoda.
	 *
	 * @param string $taksonomija Taxonomy.
	 * @param int[]  $ids         Product IDs.
	 * @return array<int, array<string, mixed>>
	 */
	private static function facet_pojmova( string $taksonomija, array $ids ): array {
		$pojmovi = get_terms(
			array(
				'taxonomy'   => $taksonomija,
				'hide_empty' => true,
			)
		);
		if ( is_wp_error( $pojmovi ) || ! $pojmovi ) {
			return array();
		}

		$brojevi = array();
		if ( $ids ) {
			$brojevi = self::brojevi_iz_lookup( $taksonomija, $ids );
			if ( null === $brojevi ) {
				global $wpdb;
				$mjesta = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
				// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- mjesta su samo %d.
				$upit = $wpdb->prepare(
					"SELECT tt.term_id, COUNT(DISTINCT tr.object_id) AS broj
					FROM {$wpdb->term_relationships} tr
					INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
					WHERE tt.taxonomy = %s AND tr.object_id IN ({$mjesta})
					GROUP BY tt.term_id",
					array_merge( array( $taksonomija ), $ids )
				);
				// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$redovi  = $wpdb->get_results( $upit ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- upit je pripremljen iznad.
				$brojevi = array();
				foreach ( $redovi as $red ) {
					$brojevi[ (int) $red->term_id ] = (int) $red->broj;
				}
			}
		}

		if ( 'product_cat' === $taksonomija ) {
			$brojevi = self::brojevi_s_djecom( $pojmovi, $ids, $brojevi );
		}

		$izlaz = array();
		foreach ( $pojmovi as $pojam ) {
			$izlaz[] = array(
				'id'       => (int) $pojam->term_id,
				'slug'     => $pojam->slug,
				'naziv'    => $pojam->name,
				'roditelj' => (int) $pojam->parent,
				'broj'     => $brojevi[ (int) $pojam->term_id ] ?? 0,
			);
		}

		return $izlaz;
	}

	/**
	 * Roditelj broji i proizvode iz djece, bez dvostrukog brojanja.
	 *
	 * @param WP_Term[]       $pojmovi Terms.
	 * @param int[]           $ids     Product IDs.
	 * @param array<int, int> $izravni Direct counts, unused but kept for empty catalogs.
	 * @return array<int, int>
	 */
	private static function brojevi_s_djecom( array $pojmovi, array $ids, array $izravni ): array {
		if ( ! $ids ) {
			return $izravni;
		}

		$roditelji = array();
		foreach ( $pojmovi as $pojam ) {
			$roditelji[ (int) $pojam->term_id ] = (int) $pojam->parent;
		}

		global $wpdb;
		$mjesta = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- mjesta su samo %d.
		$upit = $wpdb->prepare(
			"SELECT tr.object_id, tt.term_id
			FROM {$wpdb->term_relationships} tr
			INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
			WHERE tt.taxonomy = 'product_cat' AND tr.object_id IN ({$mjesta})",
			$ids
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
		$redovi = $wpdb->get_results( $upit ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- upit je pripremljen iznad.

		$skupovi = array();
		foreach ( $redovi as $red ) {
			$term_id  = (int) $red->term_id;
			$proizvod = (int) $red->object_id;
			$vidjeni  = array();
			while ( $term_id && empty( $vidjeni[ $term_id ] ) ) {
				$vidjeni[ $term_id ]              = true;
				$skupovi[ $term_id ][ $proizvod ] = true;
				$term_id                          = $roditelji[ $term_id ] ?? 0;
			}
		}

		$brojevi = array();
		foreach ( $skupovi as $term_id => $proizvodi ) {
			$brojevi[ (int) $term_id ] = count( $proizvodi );
		}

		return $brojevi;
	}

	/**
	 * Brojevi iz WooCommerce lookup tablice atributa, ili null ako tablica nije dostupna.
	 *
	 * @param string $taksonomija Taxonomy.
	 * @param int[]  $ids         Product IDs.
	 * @return array<int, int>|null
	 */
	private static function brojevi_iz_lookup( string $taksonomija, array $ids ): ?array {
		if ( 0 !== strpos( $taksonomija, 'pa_' ) || ! $ids ) {
			return null;
		}

		global $wpdb;
		$tablica = $wpdb->prefix . 'wc_product_attributes_lookup';
		$ima     = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $tablica ) );
		if ( $ima !== $tablica ) {
			return null;
		}

		$mjesta = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- mjesta su samo %d, tablica je prefiks.
		$upit = $wpdb->prepare(
			"SELECT term_id, COUNT(DISTINCT product_or_parent_id) AS broj
			FROM {$tablica}
			WHERE taxonomy = %s AND product_or_parent_id IN ({$mjesta})
			GROUP BY term_id",
			array_merge( array( $taksonomija ), $ids )
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$redovi = $wpdb->get_results( $upit ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- upit je pripremljen iznad.
		if ( ! is_array( $redovi ) ) {
			return null;
		}

		$brojevi = array();
		foreach ( $redovi as $red ) {
			$brojevi[ (int) $red->term_id ] = (int) $red->broj;
		}

		if ( ! $brojevi ) {
			return null;
		}

		return $brojevi;
	}

	/**
	 * Kontekst arhiva: taksonomija:slug.
	 *
	 * @param string $kontekst Raw context.
	 */
	public static function sanitiziraj_kontekst( string $kontekst ): string {
		$kontekst = trim( $kontekst );
		if ( '' === $kontekst ) {
			return '';
		}

		$dijelovi = explode( ':', $kontekst, 2 );
		if ( 1 === count( $dijelovi ) ) {
			$taksonomija = 'product_cat';
			$slug        = sanitize_title( $dijelovi[0] );
		} else {
			$taksonomija = sanitize_key( $dijelovi[0] );
			$slug        = sanitize_title( $dijelovi[1] );
		}

		if ( ! taxonomy_exists( $taksonomija ) || ! is_object_in_taxonomy( 'product', $taksonomija ) ) {
			return '';
		}
		if ( '' === $slug || ! get_term_by( 'slug', $slug, $taksonomija ) ) {
			return '';
		}

		return $taksonomija . ':' . $slug;
	}

	/**
	 * Tax klauzula trenutnog arhiva.
	 *
	 * @param string $kontekst Sanitized or raw context.
	 * @return array<string, mixed>|null
	 */
	private static function klauzula_konteksta( string $kontekst ): ?array {
		$kontekst = self::sanitiziraj_kontekst( $kontekst );
		if ( '' === $kontekst ) {
			return null;
		}

		list( $taksonomija, $slug ) = explode( ':', $kontekst, 2 );
		$objekt                     = get_taxonomy( $taksonomija );

		return array(
			'taxonomy'         => $taksonomija,
			'field'            => 'slug',
			'terms'            => array( $slug ),
			'include_children' => $objekt && ! empty( $objekt->hierarchical ),
		);
	}

	/**
	 * Pojam pretrage za trenutni zahtjev.
	 */
	private static function pojam_pretrage(): string {
		if ( '' !== self::$pojam_pretrage ) {
			return self::$pojam_pretrage;
		}

		if ( function_exists( 'is_search' ) && is_search() && class_exists( 'Farmaceut_Shop_Pretraga' ) ) {
			return Farmaceut_Shop_Pretraga::trenutni_pojam();
		}

		return '';
	}

	/**
	 * Sakrij proizvode koji nisu u katalogu, a na pretrazi one skrivene iz pretrage.
	 *
	 * @return array<string, mixed>
	 */
	private static function klauzula_vidljivosti(): array {
		$slug    = '' !== self::pojam_pretrage() ? 'exclude-from-search' : 'exclude-from-catalog';
		$pojam   = get_term_by( 'slug', $slug, 'product_visibility' );
		$skriven = $pojam && ! is_wp_error( $pojam ) ? (int) $pojam->term_id : 0;

		return array(
			'taxonomy' => 'product_visibility',
			'field'    => 'term_id',
			'terms'    => $skriven ? array( $skriven ) : array( 0 ),
			'operator' => 'NOT IN',
		);
	}

	/**
	 * Broj proizvoda po brzom rasponu, bez trenutnog filtra cijene.
	 *
	 * @param array<string, mixed> $filteri  Filters.
	 * @param string               $kontekst Category slug.
	 * @return array<string, int>
	 */
	private static function brojevi_raspona( array $filteri, string $kontekst ): array {
		$ids    = self::ids( $filteri, $kontekst, 'cijena' );
		$izlaz  = array();
		$cijene = self::cijene_proizvoda( $ids );

		foreach ( self::rasponi_cijene() as $kljuc => $raspon ) {
			$broj = 0;
			foreach ( $cijene as $cijena ) {
				if ( self::cijena_u_rasponu( $cijena['min'], $cijena['max'], $raspon['od'], $raspon['do'] ) ) {
					++$broj;
				}
			}
			$izlaz[ $kljuc ] = $broj;
		}

		return $izlaz;
	}

	/**
	 * Osam stupaca histograma za trenutni kontekst, bez filtra cijene.
	 *
	 * @param array<string, mixed> $filteri  Filters.
	 * @param string               $kontekst Category slug.
	 * @return int[]
	 */
	private static function histogram( array $filteri, string $kontekst ): array {
		$stupci = array_fill( 0, 8, 0 );
		$min    = self::granica_cijene( $kontekst, 'min' );
		$max    = self::granica_cijene( $kontekst, 'max' );
		if ( $max <= $min ) {
			return $stupci;
		}

		$sirina = ( $max - $min ) / 8;
		foreach ( self::cijene_proizvoda( self::ids( $filteri, $kontekst, 'cijena' ) ) as $cijena ) {
			$vrijednost = $cijena['min'];
			$index      = (int) floor( ( $vrijednost - $min ) / $sirina );
			if ( $index > 7 ) {
				$index = 7;
			}
			if ( $index < 0 ) {
				$index = 0;
			}
			++$stupci[ $index ];
		}

		return $stupci;
	}

	/**
	 * Najniža ili najviša cijena u kontekstu.
	 *
	 * @param string $kontekst Category slug.
	 * @param string $smjer    min or max.
	 */
	private static function granica_cijene( string $kontekst, string $smjer ): float {
		$ids    = self::ids( self::iz_zahtjeva( array() ), $kontekst, 'cijena' );
		$cijene = self::cijene_proizvoda( $ids );
		if ( ! $cijene ) {
			return 0.0;
		}

		$vrijednosti = array();
		foreach ( $cijene as $cijena ) {
			$vrijednosti[] = 'max' === $smjer ? $cijena['max'] : $cijena['min'];
		}

		return 'max' === $smjer ? max( $vrijednosti ) : min( $vrijednosti );
	}

	/**
	 * Min i max cijena iz lookup tablice.
	 *
	 * @param int[] $ids Product IDs.
	 * @return array<int, array{min: float, max: float}>
	 */
	private static function cijene_proizvoda( array $ids ): array {
		if ( ! $ids ) {
			return array();
		}

		global $wpdb;
		$mjesta  = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		$tablica = $wpdb->prefix . 'wc_product_meta_lookup';
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare -- tablica je prefiks, mjesta su %d.
		$upit = $wpdb->prepare( "SELECT product_id, min_price, max_price FROM {$tablica} WHERE product_id IN ({$mjesta})", $ids );
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared,WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
		$redovi = $wpdb->get_results( $upit ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- upit je pripremljen iznad.
		$izlaz  = array();
		foreach ( $redovi as $red ) {
			$izlaz[] = array(
				'min' => (float) $red->min_price,
				'max' => (float) $red->max_price,
			);
		}

		return $izlaz;
	}

	/**
	 * Preklapa li se cijena proizvoda s rasponom.
	 *
	 * @param float      $min Product min.
	 * @param float      $max Product max.
	 * @param float|null $od  Range start.
	 * @param float|null $gornja Range end.
	 */
	private static function cijena_u_rasponu( float $min, float $max, ?float $od, ?float $gornja ): bool {
		if ( null !== $od && $max < $od ) {
			return false;
		}
		if ( null !== $gornja && $min > $gornja ) {
			return false;
		}
		return true;
	}

	/**
	 * Ima li upit filtar cijene.
	 *
	 * @param array<string, mixed> $filteri Filters.
	 */
	private static function ima_cijenu( array $filteri ): bool {
		return null !== $filteri['cijena_od'] || null !== $filteri['cijena_do'] || ! empty( $filteri['cijena_raspon'] );
	}

	/**
	 * ID-evi roditeljskih proizvoda na akciji.
	 *
	 * @return int[]
	 */
	private static function ids_na_akciji(): array {
		if ( ! function_exists( 'wc_get_product_ids_on_sale' ) ) {
			return array();
		}

		$ids = array();
		foreach ( wc_get_product_ids_on_sale() as $id ) {
			$proizvod = wc_get_product( (int) $id );
			if ( ! $proizvod instanceof WC_Product ) {
				continue;
			}
			$ids[] = $proizvod->get_parent_id() ? $proizvod->get_parent_id() : $proizvod->get_id();
		}

		return array_values( array_unique( array_map( 'intval', $ids ) ) );
	}

	/**
	 * Presjek postojećeg post__in i novog popisa.
	 *
	 * @param mixed $postojece Existing post__in.
	 * @param int[] $ids       Sale IDs.
	 * @return int[]
	 */
	private static function presjek_ids( $postojece, array $ids ): array {
		if ( ! $ids ) {
			return array( 0 );
		}
		if ( is_array( $postojece ) && $postojece ) {
			$ids = array_values( array_intersect( array_map( 'intval', $postojece ), $ids ) );
			return $ids ? $ids : array( 0 );
		}
		return $ids;
	}

	/**
	 * Sanitizirani atributi iz zahtjeva. Nepostojeći atribut ili pojam se odbacuje.
	 *
	 * @param mixed $vrijednost Raw value.
	 * @return array<string, string[]>
	 */
	private static function atributi_iz_zahtjeva( $vrijednost ): array {
		if ( ! is_array( $vrijednost ) ) {
			return array();
		}

		$izlaz = array();
		foreach ( self::atributi_kataloga() as $slug => $opis ) {
			if ( ! isset( $vrijednost[ $slug ] ) ) {
				continue;
			}
			$pojmovi = self::slugovi( $vrijednost[ $slug ], $opis['taksonomija'] );
			if ( $pojmovi ) {
				$izlaz[ $slug ] = $pojmovi;
			}
		}

		return $izlaz;
	}

	/**
	 * Ocjena 1–5 iz zahtjeva.
	 *
	 * @param mixed $vrijednost Raw value.
	 */
	private static function ocjena( $vrijednost ): int {
		if ( null === $vrijednost || '' === $vrijednost || ! is_numeric( $vrijednost ) ) {
			return 0;
		}
		$broj = (int) $vrijednost;
		if ( $broj < 1 || $broj > 5 ) {
			return 0;
		}
		return $broj;
	}

	/**
	 * Natpis atributa prema Figmi kad je slug poznat.
	 *
	 * @param string $slug  Attribute slug.
	 * @param string $naziv Stored label.
	 */
	private static function naziv_atributa( string $slug, string $naziv ): string {
		$poznati = array(
			'zdravstveni-cilj' => 'Zdravstveni cilj / tegoba',
			'zdravstveni_cilj' => 'Zdravstveni cilj / tegoba',
			'cilj'             => 'Zdravstveni cilj / tegoba',
			'aktivni-sastojak' => 'Aktivni sastojak',
			'sastojak'         => 'Aktivni sastojak',
			'prehrana'         => 'Prehrana / certifikat',
			'certifikat'       => 'Prehrana / certifikat',
			'oblik'            => 'Oblik proizvoda',
			'spol'             => 'Spol',
			'dob'              => 'Dob',
			'okus'             => 'Okus',
		);

		return $poznati[ $slug ] ?? $naziv;
	}

	/**
	 * Natpis chipa ocjene.
	 *
	 * @param int $ocjena Rating.
	 */
	public static function oznaka_ocjene( int $ocjena ): string {
		if ( 5 === $ocjena ) {
			return '5,0';
		}
		return sprintf( '%d,0 i više', $ocjena );
	}

	/**
	 * Brojevi po pragu ocjene, bez trenutnog filtra ocjene.
	 *
	 * @param array<string, mixed> $filteri  Filters.
	 * @param string               $kontekst Category slug.
	 * @return array<int, int>
	 */
	private static function brojevi_ocjena( array $filteri, string $kontekst ): array {
		$ids   = self::ids( $filteri, $kontekst, 'ocjena' );
		$izlaz = array(
			5 => 0,
			4 => 0,
			3 => 0,
			2 => 0,
			1 => 0,
		);
		if ( ! $ids ) {
			return $izlaz;
		}

		foreach ( $ids as $id ) {
			$ocjena = (float) get_post_meta( $id, '_wc_average_rating', true );
			for ( $prag = 1; $prag <= 5; $prag++ ) {
				if ( $ocjena >= (float) $prag ) {
					++$izlaz[ $prag ];
				}
			}
		}

		return $izlaz;
	}

	/**
	 * Sanitizirani slugovi koji postoje u taksonomiji.
	 *
	 * @param mixed  $vrijednost Raw value.
	 * @param string $taksonomija Taxonomy.
	 * @return string[]
	 */
	private static function slugovi( $vrijednost, string $taksonomija ): array {
		if ( ! taxonomy_exists( $taksonomija ) ) {
			return array();
		}
		if ( ! is_array( $vrijednost ) ) {
			$vrijednost = '' === (string) $vrijednost ? array() : array( $vrijednost );
		}

		$slugovi = array();
		foreach ( $vrijednost as $stavka ) {
			$slug = sanitize_title( (string) $stavka );
			if ( '' === $slug ) {
				continue;
			}
			$pojam = get_term_by( 'slug', $slug, $taksonomija );
			if ( $pojam && ! is_wp_error( $pojam ) ) {
				$slugovi[] = $slug;
			}
		}

		return array_values( array_unique( $slugovi ) );
	}

	/**
	 * Cijena iz zahtjeva. Negativna i nebrojčana vrijednost se odbacuje.
	 *
	 * @param mixed $vrijednost Raw value.
	 */
	private static function cijena( $vrijednost ): ?float {
		if ( null === $vrijednost || '' === $vrijednost ) {
			return null;
		}
		if ( ! is_numeric( $vrijednost ) ) {
			return null;
		}
		$broj = (float) $vrijednost;
		if ( $broj < 0 ) {
			return null;
		}
		return $broj;
	}

	/**
	 * Dopušteni ključevi brzih raspona.
	 *
	 * @param mixed $vrijednost Raw value.
	 * @return string[]
	 */
	private static function rasponi( $vrijednost ): array {
		if ( ! is_array( $vrijednost ) ) {
			$vrijednost = '' === (string) $vrijednost ? array() : array( $vrijednost );
		}
		$dopusteni = array_keys( self::rasponi_cijene() );
		$izlaz     = array();
		foreach ( $vrijednost as $stavka ) {
			$kljuc = sanitize_key( (string) $stavka );
			if ( in_array( $kljuc, $dopusteni, true ) ) {
				$izlaz[] = $kljuc;
			}
		}
		return array_values( array_unique( $izlaz ) );
	}

	/**
	 * Cijena za URL, bez suvišnih nula.
	 *
	 * @param float $cijena Price.
	 */
	private static function format_cijene( float $cijena ): string {
		if ( floor( $cijena ) === $cijena ) {
			return (string) (int) $cijena;
		}
		return rtrim( rtrim( number_format( $cijena, 2, '.', '' ), '0' ), '.' );
	}
}
