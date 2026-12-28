<?php
/**
 * Podaci naslovnice: hero slajdovi, redovi proizvoda i poveznice.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Najviše slajdova u hero karuselu.
 */
function farmaceut_home_limit_slajdova(): int {
	return 5;
}

/**
 * Najviše proizvoda u vodoravnom redu.
 */
function farmaceut_home_limit_reda(): int {
	return 10;
}

/**
 * Zadani hero slajdovi dok urednik ne spremi vlastite.
 *
 * @return array<int, array<string, string>>
 */
function farmaceut_home_zadani_slajdovi(): array {
	$ponuda   = farmaceut_home_url_najprodavanije();
	$slajdovi = array();
	$limit    = farmaceut_home_limit_slajdova();

	for ( $i = 0; $i < $limit; $i++ ) {
		$slajdovi[] = array(
			'naslov'         => __( '50% popusta na prirodnu kozmetiku', 'farmaceut' ),
			'istaknuto'      => '50%',
			'ostatak'        => __( 'popusta na prirodnu kozmetiku', 'farmaceut' ),
			'cta'            => __( 'Vidi ponudu', 'farmaceut' ),
			'url'            => $ponuda,
			'slika_mobile'   => 'hero-mobile.webp',
			'slika_desktop'  => 'hero-desktop.webp',
			'slika_sporedna' => 'hero-solgar.webp',
		);
	}

	return $slajdovi;
}

/**
 * Hero slajdovi iz opcije, najviše pet.
 *
 * @return array<int, array<string, string>>
 */
function farmaceut_home_slajdovi(): array {
	$spremljeni = get_option( 'farmaceut_hero_slajdovi', array() );
	$izvor      = is_array( $spremljeni ) && $spremljeni ? $spremljeni : farmaceut_home_zadani_slajdovi();
	$slajdovi   = array();

	foreach ( $izvor as $slajd ) {
		if ( ! is_array( $slajd ) ) {
			continue;
		}

		$url = isset( $slajd['url'] ) ? esc_url_raw( (string) $slajd['url'] ) : '';
		if ( '' === $url ) {
			$url = farmaceut_home_url_najprodavanije();
		}

		$slajdovi[] = array(
			'naslov'         => isset( $slajd['naslov'] ) ? sanitize_text_field( (string) $slajd['naslov'] ) : '',
			'istaknuto'      => isset( $slajd['istaknuto'] ) ? sanitize_text_field( (string) $slajd['istaknuto'] ) : '',
			'ostatak'        => isset( $slajd['ostatak'] ) ? sanitize_text_field( (string) $slajd['ostatak'] ) : '',
			'cta'            => isset( $slajd['cta'] ) ? sanitize_text_field( (string) $slajd['cta'] ) : __( 'Vidi ponudu', 'farmaceut' ),
			'url'            => $url,
			'slika_mobile'   => isset( $slajd['slika_mobile'] ) ? basename( (string) $slajd['slika_mobile'] ) : 'hero-mobile.webp',
			'slika_desktop'  => isset( $slajd['slika_desktop'] ) ? basename( (string) $slajd['slika_desktop'] ) : 'hero-desktop.webp',
			'slika_sporedna' => isset( $slajd['slika_sporedna'] ) ? basename( (string) $slajd['slika_sporedna'] ) : 'hero-solgar.webp',
		);

		if ( count( $slajdovi ) >= farmaceut_home_limit_slajdova() ) {
			break;
		}
	}

	return $slajdovi;
}

/**
 * Pretvara ID-eve u vidljive proizvode.
 *
 * @param array<int, int|string> $ids Product IDs.
 * @return WC_Product[]
 */
function farmaceut_home_proizvodi_iz_idova( array $ids ): array {
	$proizvodi = array();

	foreach ( $ids as $id ) {
		$proizvod = wc_get_product( (int) $id );
		if ( $proizvod instanceof WC_Product && $proizvod->is_visible() ) {
			$proizvodi[] = $proizvod;
		}
	}

	return $proizvodi;
}

/**
 * ID-evi najprodavanijih proizvoda, najviše 10.
 *
 * @return int[]
 */
function farmaceut_home_najprodavaniji_ids(): array {
	if ( ! function_exists( 'wc_get_products' ) ) {
		return array();
	}

	$kes = get_transient( 'farmaceut_home_najprodavanije' );
	if ( is_array( $kes ) ) {
		return array_map( 'intval', $kes );
	}

	$ids = wc_get_products(
		array(
			'status'     => 'publish',
			'limit'      => farmaceut_home_limit_reda(),
			'orderby'    => 'popularity',
			'order'      => 'DESC',
			'return'     => 'ids',
			'visibility' => 'catalog',
		)
	);

	$ids = is_array( $ids ) ? array_map( 'intval', $ids ) : array();
	set_transient( 'farmaceut_home_najprodavanije', $ids, 15 * MINUTE_IN_SECONDS );

	return $ids;
}

/**
 * Svi ID-evi roditeljskih proizvoda na akciji.
 *
 * @return int[]
 */
function farmaceut_home_akcija_svi_ids(): array {
	if ( ! function_exists( 'wc_get_product_ids_on_sale' ) ) {
		return array();
	}

	$kes = get_transient( 'farmaceut_home_akcija' );
	if ( is_array( $kes ) ) {
		return array_map( 'intval', $kes );
	}

	$ids = array();
	foreach ( wc_get_product_ids_on_sale() as $id ) {
		$proizvod = wc_get_product( (int) $id );
		if ( ! $proizvod instanceof WC_Product ) {
			continue;
		}
		$roditelj = $proizvod->get_parent_id() ? $proizvod->get_parent_id() : $proizvod->get_id();
		$ids[]    = (int) $roditelj;
	}

	$ids = array_values( array_unique( $ids ) );
	set_transient( 'farmaceut_home_akcija', $ids, 15 * MINUTE_IN_SECONDS );

	return $ids;
}

/**
 * ID-evi proizvoda na akciji za red naslovnice, najviše 10.
 *
 * @return int[]
 */
function farmaceut_home_akcija_ids(): array {
	return array_slice( farmaceut_home_akcija_svi_ids(), 0, farmaceut_home_limit_reda() );
}

/**
 * Briše predmemoriju redova naslovnice.
 */
function farmaceut_home_obrisi_kes(): void {
	delete_transient( 'farmaceut_home_najprodavanije' );
	delete_transient( 'farmaceut_home_akcija' );
}
add_action( 'woocommerce_update_product', 'farmaceut_home_obrisi_kes' );
add_action( 'woocommerce_new_product', 'farmaceut_home_obrisi_kes' );
add_action( 'before_delete_post', 'farmaceut_home_obrisi_kes' );

/**
 * URL najprodavanijih. Namjenska stranica još nije izrađena.
 * Hero gumb zasad vodi ovdje. Kad postoji stranica ponude, hero ide tamo.
 */
function farmaceut_home_url_najprodavanije(): string {
	return add_query_arg( 'orderby', 'popularity', farmaceut_url_trgovine() );
}

/**
 * URL proizvoda na akciji. Namjenska stranica još nije izrađena.
 */
function farmaceut_home_url_akcije(): string {
	return add_query_arg( 'na_akciji', '1', farmaceut_url_trgovine() );
}

/**
 * Na trgovini prikaži samo proizvode na akciji kad je zatražen filtar.
 *
 * @param WP_Query $upit Main query.
 */
function farmaceut_home_filtar_akcije( $upit ): void {
	if ( class_exists( 'Farmaceut_Shop_Filter_Upit' ) ) {
		return;
	}

	if ( is_admin() || ! $upit instanceof WP_Query || ! $upit->is_main_query() ) {
		return;
	}

	if ( ! function_exists( 'is_shop' ) || ! is_shop() ) {
		return;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- javni filtar kataloga.
	if ( empty( $_GET['na_akciji'] ) ) {
		return;
	}

	$ids = farmaceut_home_akcija_svi_ids();
	$upit->set( 'post__in', $ids ? $ids : array( 0 ) );
}
add_action( 'pre_get_posts', 'farmaceut_home_filtar_akcije' );

/**
 * Popularne pretrage s naslovnice.
 *
 * Mobilni frame nabraja šest pojmova, desktop trinaest. Prikazujemo desktop popis
 * jer mobilni red ionako klizi vodoravno.
 *
 * @return string[]
 */
function farmaceut_home_pretrage(): array {
	return array(
		'magnezij',
		'cink',
		'imunitet',
		'vitamini',
		'minerali',
		'kalcij',
		'željezo',
		'antioksidansi',
		'multivitamini',
		'proteini',
		'whey',
		'kreatin',
		'kazein',
	);
}

/**
 * Istaknuti brendovi s naslovnice.
 *
 * @return array<int, array<string, string>>
 */
function farmaceut_home_brendovi(): array {
	$url = farmaceut_url_trgovine();

	return array(
		array(
			'naziv'    => 'Dietpharm',
			'datoteka' => 'brend-dietpharm.svg',
			'klasa'    => 'dietpharm',
			'url'      => $url,
		),
		array(
			'naziv'    => 'Solgar',
			'datoteka' => 'brend-solgar.svg',
			'klasa'    => 'solgar',
			'url'      => $url,
		),
		array(
			'naziv'    => 'Nature’s Finest',
			'datoteka' => 'brend-natures-finest.svg',
			'klasa'    => 'natures',
			'url'      => $url,
		),
		array(
			'naziv'    => 'Thorne',
			'datoteka' => 'brend-thorne.svg',
			'klasa'    => 'thorne',
			'url'      => $url,
		),
		array(
			'naziv'    => 'Life Extension',
			'datoteka' => 'brend-life-extension.webp',
			'klasa'    => 'life',
			'url'      => $url,
		),
		array(
			'naziv'    => 'NOW Foods',
			'datoteka' => 'brend-now-foods.webp',
			'klasa'    => 'now',
			'url'      => $url,
		),
	);
}
