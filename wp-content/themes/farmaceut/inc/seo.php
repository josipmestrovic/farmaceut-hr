<?php
/**
 * SEO, krušne mrvice i osnovne meta oznake.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Stavke krušnih mrvica tekstualne stranice.
 *
 * @return array<int, array{naziv: string, url: string}>
 */
function farmaceut_stranica_mrvice(): array {
	$stavke = array(
		array(
			'naziv' => __( 'Početna', 'farmaceut' ),
			'url'   => home_url( '/' ),
		),
	);

	if ( is_page() ) {
		$stranica = get_queried_object();
		if ( $stranica instanceof WP_Post ) {
			$preci = array_reverse( get_post_ancestors( $stranica ) );
			foreach ( $preci as $predak_id ) {
				$stavke[] = array(
					'naziv' => get_the_title( $predak_id ),
					'url'   => get_permalink( $predak_id ),
				);
			}
			$stavke[] = array(
				'naziv' => get_the_title( $stranica ),
				'url'   => '',
			);
		}
	}

	return $stavke;
}

/**
 * Trenutne krušne mrvice za JSON-LD.
 *
 * @return array<int, array{naziv: string, url: string}>
 */
function farmaceut_trenutne_mrvice(): array {
	if ( function_exists( 'is_product' ) && is_product() ) {
		$proizvod = wc_get_product( get_queried_object_id() );
		if ( $proizvod instanceof WC_Product ) {
			return farmaceut_pdp_mrvice( $proizvod );
		}
	}

	if ( function_exists( 'is_shop' ) && ( is_shop() || is_product_taxonomy() ) ) {
		return farmaceut_katalog_mrvice();
	}

	if ( is_page() && ! is_front_page() ) {
		return farmaceut_stranica_mrvice();
	}

	return array();
}

/**
 * Ispisuje BreadcrumbList JSON-LD.
 */
function farmaceut_ispisi_mrvice_jsonld(): void {
	$stavke = farmaceut_trenutne_mrvice();
	if ( count( $stavke ) < 2 ) {
		return;
	}

	$elementi = array();
	foreach ( $stavke as $i => $stavka ) {
		$url = $stavka['url'];
		if ( '' === $url ) {
			$url = get_permalink();
			if ( ! is_string( $url ) || '' === $url ) {
				$url = home_url( add_query_arg( array() ) );
			}
		}
		$elementi[] = array(
			'@type'    => 'ListItem',
			'position' => $i + 1,
			'name'     => $stavka['naziv'],
			'item'     => $url,
		);
	}

	$podaci = array(
		'@context'        => 'https://schema.org',
		'@type'           => 'BreadcrumbList',
		'itemListElement' => $elementi,
	);

	echo '<script type="application/ld+json">' . wp_json_encode( $podaci, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON je enkodiran.
}
add_action( 'wp_head', 'farmaceut_ispisi_mrvice_jsonld', 20 );

/**
 * Meta opis stranice.
 */
function farmaceut_meta_opis(): void {
	$opis = '';

	if ( is_singular() ) {
		$opis = get_the_excerpt();
		if ( '' === trim( (string) $opis ) ) {
			$opis = wp_strip_all_tags( (string) get_post_field( 'post_content', get_queried_object_id() ) );
		}
	} elseif ( is_front_page() ) {
		$opis = (string) get_bloginfo( 'description' );
	} elseif ( function_exists( 'is_shop' ) && is_shop() ) {
		$opis = __( 'Dodaci prehrani i proizvodi za zdravlje.', 'farmaceut' );
	}

	$opis = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $opis ) ) );
	if ( '' === $opis ) {
		return;
	}

	if ( function_exists( 'mb_strlen' ) && mb_strlen( $opis ) > 160 ) {
		$opis = rtrim( mb_substr( $opis, 0, 157 ) ) . '...';
	} elseif ( strlen( $opis ) > 160 ) {
		$opis = rtrim( substr( $opis, 0, 157 ) ) . '...';
	}

	echo '<meta name="description" content="' . esc_attr( $opis ) . '">' . "\n";
}
add_action( 'wp_head', 'farmaceut_meta_opis', 2 );

/**
 * Dopuni WooCommerce Product schema cijenom i dostupnošću ako nedostaju.
 *
 * @param array<string, mixed> $markup  Structured data.
 * @param WC_Product           $proizvod Product.
 * @return array<string, mixed>
 */
function farmaceut_schema_proizvoda( array $markup, $proizvod ): array {
	if ( ! $proizvod instanceof WC_Product ) {
		return $markup;
	}

	if ( empty( $markup['offers'] ) || ! is_array( $markup['offers'] ) ) {
		$markup['offers'] = array();
	}

	$ponude = isset( $markup['offers'][0] ) && is_array( $markup['offers'][0] ) ? $markup['offers'] : array( $markup['offers'] );
	foreach ( $ponude as $i => $ponuda ) {
		if ( ! is_array( $ponuda ) ) {
			continue;
		}
		if ( empty( $ponuda['price'] ) && '' !== (string) $proizvod->get_price() ) {
			$ponuda['price'] = wc_format_decimal( $proizvod->get_price(), wc_get_price_decimals() );
		}
		if ( empty( $ponuda['priceCurrency'] ) ) {
			$ponuda['priceCurrency'] = get_woocommerce_currency();
		}
		if ( empty( $ponuda['availability'] ) ) {
			$ponuda['availability'] = $proizvod->is_in_stock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock';
		}
		$ponude[ $i ] = $ponuda;
	}

	$markup['offers'] = isset( $markup['offers'][0] ) ? $ponude : $ponude[0];

	return $markup;
}
add_filter( 'woocommerce_structured_data_product', 'farmaceut_schema_proizvoda', 20, 2 );

/**
 * PDP predložak ne zove woocommerce_single_product_summary, pa Product schema treba ručno.
 */
function farmaceut_schema_pdp(): void {
	if ( ! function_exists( 'is_product' ) || ! is_product() || ! function_exists( 'WC' ) || ! WC() ) {
		return;
	}

	$proizvod = wc_get_product( get_queried_object_id() );
	if ( ! $proizvod instanceof WC_Product || ! WC()->structured_data instanceof WC_Structured_Data ) {
		return;
	}

	WC()->structured_data->generate_product_data( $proizvod );
}
add_action( 'wp', 'farmaceut_schema_pdp' );

/**
 * Preload fonta Google Sans Flex.
 */
function farmaceut_preload_fonta(): void {
	$uri = get_template_directory_uri();
	printf(
		'<link rel="preload" href="%1$s" as="font" type="font/woff2" crossorigin>' . "\n",
		esc_url( $uri . '/assets/fonts/google-sans-flex-latin.woff2' )
	);
	printf(
		'<link rel="preload" href="%1$s" as="font" type="font/woff2" crossorigin>' . "\n",
		esc_url( $uri . '/assets/fonts/google-sans-flex-latin-ext.woff2' )
	);
}
add_action( 'wp_head', 'farmaceut_preload_fonta', 1 );

/**
 * Kanonski URL popisa bez filtera.
 *
 * @param string $url Canonical URL.
 */
function farmaceut_kanonski_katalog( string $url ): string {
	if ( ! function_exists( 'farmaceut_filteri_aktivni' ) || ! farmaceut_filteri_aktivni() ) {
		return $url;
	}
	if ( ! function_exists( 'is_shop' ) || ( ! is_shop() && ! is_product_taxonomy() && ! is_search() ) ) {
		return $url;
	}
	if ( 0 === Farmaceut_Shop_Filter_Upit::broj_aktivnih() ) {
		return $url;
	}

	return Farmaceut_Shop_Filter_Upit::kanonski_url( farmaceut_katalog_osnovni_url(), farmaceut_filteri_trenutni() );
}
add_filter( 'get_canonical_url', 'farmaceut_kanonski_katalog' );
add_filter( 'wpseo_canonical', 'farmaceut_kanonski_katalog' );

/**
 * Duboke kombinacije filtera ne idu u indeks.
 *
 * @param array<string, bool|string> $robots Robots directives.
 * @return array<string, bool|string>
 */
function farmaceut_robots_filtera( array $robots ): array {
	if ( ! function_exists( 'farmaceut_filteri_aktivni' ) || ! farmaceut_filteri_aktivni() ) {
		return $robots;
	}
	if ( ! function_exists( 'is_shop' ) || ( ! is_shop() && ! is_product_taxonomy() && ! is_search() ) ) {
		return $robots;
	}
	if ( Farmaceut_Shop_Filter_Upit::duboka_kombinacija( farmaceut_filteri_trenutni() ) ) {
		$robots['noindex'] = true;
		$robots['follow']  = true;
	}

	return $robots;
}
add_filter( 'wp_robots', 'farmaceut_robots_filtera' );

/**
 * Kanonska poveznica kad WordPress ne ispisuje rel=canonical za arhiv.
 */
function farmaceut_kanonska_poveznica_kataloga(): void {
	if ( ! function_exists( 'farmaceut_filteri_aktivni' ) || ! farmaceut_filteri_aktivni() ) {
		return;
	}
	if ( ! function_exists( 'is_shop' ) || ( ! is_shop() && ! is_product_taxonomy() && ! is_search() ) ) {
		return;
	}
	if ( 0 === Farmaceut_Shop_Filter_Upit::broj_aktivnih() ) {
		return;
	}
	printf(
		'<link rel="canonical" href="%s">' . "\n",
		esc_url( Farmaceut_Shop_Filter_Upit::kanonski_url( farmaceut_katalog_osnovni_url(), farmaceut_filteri_trenutni() ) )
	);
}
add_action( 'wp_head', 'farmaceut_kanonska_poveznica_kataloga', 1 );

/**
 * Odgodi skripte teme.
 *
 * @param string $tag    Script tag.
 * @param string $handle Handle.
 * @param string $src    Source.
 */
function farmaceut_odgodi_skripte( string $tag, string $handle, string $src ): string {
	unset( $src );
	if ( 0 !== strpos( $handle, 'farmaceut-' ) ) {
		return $tag;
	}
	if ( false !== strpos( $tag, ' defer' ) || false !== strpos( $tag, ' async' ) ) {
		return $tag;
	}

	return str_replace( ' src', ' defer src', $tag );
}
add_filter( 'script_loader_tag', 'farmaceut_odgodi_skripte', 10, 3 );

/**
 * Veličine responzivnih slika proizvoda.
 *
 * @param array<string, string> $attr       Attributes.
 * @param WP_Post               $attachment Attachment.
 * @param string|int[]          $size       Size.
 * @return array<string, string>
 */
function farmaceut_srcset_slike( array $attr, $attachment, $size ): array {
	unset( $attachment );
	if ( empty( $attr['srcset'] ) ) {
		return $attr;
	}

	if ( 'woocommerce_thumbnail' === $size || 'woocommerce_gallery_thumbnail' === $size ) {
		$attr['sizes'] = '(min-width: 1024px) 25vw, 50vw';
	} elseif ( 'woocommerce_single' === $size ) {
		$attr['sizes'] = '(min-width: 1024px) 50vw, 100vw';
	}

	return $attr;
}
add_filter( 'wp_get_attachment_image_attributes', 'farmaceut_srcset_slike', 10, 3 );
