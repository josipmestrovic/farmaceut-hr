<?php
/**
 * Dodavanje s liste želja u košaricu. Postojeće stavke ostaju.
 *
 * @package Farmaceut_Wishlist
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Košarica i lista želja.
 */
class Farmaceut_Wishlist_Kosarica {

	/**
	 * Nema dodatnih kuka. Metode se zovu iz prikaza.
	 */
	public static function pokreni(): void {}

	/**
	 * Količina proizvoda u košarici, uključujući varijacije.
	 *
	 * @param int $proizvod_id Product id.
	 * @return int
	 */
	public static function kolicina_u_kosarici( int $proizvod_id ): int {
		if ( ! function_exists( 'WC' ) || ! WC() || ! WC()->cart ) {
			return 0;
		}

		$kolicina = 0;
		foreach ( WC()->cart->get_cart() as $stavka ) {
			$u_kosarici = isset( $stavka['product_id'] ) ? (int) $stavka['product_id'] : 0;
			$varijacija = isset( $stavka['variation_id'] ) ? (int) $stavka['variation_id'] : 0;
			if ( $u_kosarici === $proizvod_id || $varijacija === $proizvod_id ) {
				$kolicina += isset( $stavka['quantity'] ) ? (int) $stavka['quantity'] : 0;
			}
		}

		return $kolicina;
	}

	/**
	 * Može li proizvod u košaricu.
	 *
	 * @param WC_Product $proizvod Product.
	 * @return bool
	 */
	public static function dostupan( WC_Product $proizvod ): bool {
		if ( $proizvod->is_type( 'variable' ) ) {
			return null !== self::varijacija_za_dodavanje( $proizvod );
		}

		if ( ! $proizvod->is_purchasable() || ! $proizvod->is_in_stock() ) {
			return false;
		}

		$u_kosarici = self::kolicina_za_zalihu( $proizvod );
		if ( $proizvod->is_sold_individually() && $u_kosarici > 0 ) {
			return false;
		}

		return $proizvod->has_enough_stock( $u_kosarici + 1 );
	}

	/**
	 * Je li proizvod na zalihi, neovisno o količini već u košarici.
	 *
	 * @param WC_Product $proizvod Product.
	 * @return bool
	 */
	public static function na_zalihi( WC_Product $proizvod ): bool {
		if ( $proizvod->is_type( 'variable' ) ) {
			return null !== self::varijacija_na_zalihi( $proizvod );
		}

		return $proizvod->is_purchasable() && $proizvod->is_in_stock();
	}

	/**
	 * Varijacija koju lista dodaje u košaricu. Ista se koristi za cijenu i zalihu.
	 *
	 * @param WC_Product $proizvod Variable product.
	 * @return WC_Product_Variation|null
	 */
	public static function varijacija_za_dodavanje( WC_Product $proizvod ): ?WC_Product_Variation {
		if ( ! $proizvod instanceof WC_Product_Variable ) {
			return null;
		}

		foreach ( $proizvod->get_children() as $id ) {
			$varijacija = wc_get_product( $id );
			if ( ! $varijacija instanceof WC_Product_Variation ) {
				continue;
			}
			if ( ! $varijacija->variation_is_visible() || ! $varijacija->is_purchasable() || ! $varijacija->is_in_stock() ) {
				continue;
			}
			$u_kosarici = self::kolicina_za_zalihu( $varijacija );
			if ( $varijacija->is_sold_individually() && self::kolicina_varijacije( $varijacija->get_id() ) > 0 ) {
				continue;
			}
			if ( $varijacija->has_enough_stock( $u_kosarici + 1 ) ) {
				return $varijacija;
			}
		}

		return null;
	}

	/**
	 * Prva vidljiva varijacija na zalihi, i kad je preostala količina već u košarici.
	 *
	 * @param WC_Product $proizvod Variable product.
	 * @return WC_Product_Variation|null
	 */
	public static function varijacija_na_zalihi( WC_Product $proizvod ): ?WC_Product_Variation {
		if ( ! $proizvod instanceof WC_Product_Variable ) {
			return null;
		}

		foreach ( $proizvod->get_children() as $id ) {
			$varijacija = wc_get_product( $id );
			if ( ! $varijacija instanceof WC_Product_Variation ) {
				continue;
			}
			if ( $varijacija->variation_is_visible() && $varijacija->is_purchasable() && $varijacija->is_in_stock() ) {
				return $varijacija;
			}
		}

		return null;
	}

	/**
	 * Proizvod čija se cijena prikazuje na listi. Za varijabilni je to varijacija koja ide u košaricu.
	 *
	 * @param WC_Product $proizvod Product.
	 * @return WC_Product
	 */
	public static function proizvod_za_prikaz( WC_Product $proizvod ): WC_Product {
		$varijacija = self::varijacija_za_dodavanje( $proizvod );
		if ( ! $varijacija instanceof WC_Product_Variation ) {
			$varijacija = self::varijacija_na_zalihi( $proizvod );
		}
		if ( $varijacija instanceof WC_Product_Variation ) {
			return $varijacija;
		}

		if ( function_exists( 'farmaceut_kartica_proizvod_cijene' ) ) {
			return farmaceut_kartica_proizvod_cijene( $proizvod );
		}

		return $proizvod;
	}

	/**
	 * Dodaje jedan komad. Ne dira ostale stavke košarice.
	 *
	 * @param int $proizvod_id Product id.
	 * @return true|WP_Error
	 */
	public static function dodaj_jedan( int $proizvod_id ) {
		if ( ! function_exists( 'WC' ) || ! WC() || ! WC()->cart ) {
			return new WP_Error( 'nema_kosarice', __( 'Košarica trenutno nije dostupna.', 'farmaceut-wishlist' ) );
		}

		$proizvod_id = Farmaceut_Wishlist_Spremiste::normaliziraj_id( $proizvod_id );
		$proizvod    = $proizvod_id ? wc_get_product( $proizvod_id ) : false;
		if ( ! $proizvod instanceof WC_Product || ! self::dostupan( $proizvod ) ) {
			return new WP_Error( 'nedostupan', __( 'Proizvod trenutno nije dostupan.', 'farmaceut-wishlist' ) );
		}

		$prije = function_exists( 'wc_get_notices' ) ? wc_get_notices() : array();

		if ( $proizvod->is_type( 'variable' ) ) {
			$varijacija = self::varijacija_za_dodavanje( $proizvod );
			if ( ! $varijacija instanceof WC_Product_Variation ) {
				return new WP_Error( 'nedostupan', __( 'Proizvod trenutno nije dostupan.', 'farmaceut-wishlist' ) );
			}
			$dodano = WC()->cart->add_to_cart( $proizvod->get_id(), 1, $varijacija->get_id(), $varijacija->get_variation_attributes() );
		} else {
			$dodano = WC()->cart->add_to_cart( $proizvod->get_id(), 1 );
		}

		if ( ! $dodano ) {
			if ( function_exists( 'wc_set_notices' ) && is_array( $prije ) ) {
				wc_set_notices( $prije );
			}
			return new WP_Error( 'nije_dodano', __( 'Proizvod nije dodan u košaricu.', 'farmaceut-wishlist' ) );
		}

		return true;
	}

	/**
	 * Dodaje po jedan komad svakog dostupnog proizvoda. Košaricu ne prazni i listu ne briše.
	 *
	 * @return array{dodano:int,preskoceno:int}
	 */
	public static function dodaj_sve_dostupne(): array {
		$dodano     = 0;
		$preskoceno = 0;

		foreach ( Farmaceut_Wishlist_Spremiste::idovi() as $proizvod_id ) {
			$proizvod = wc_get_product( $proizvod_id );
			if ( ! $proizvod instanceof WC_Product || ! self::dostupan( $proizvod ) ) {
				++$preskoceno;
				continue;
			}

			$ishod = self::dodaj_jedan( $proizvod_id );
			if ( true === $ishod ) {
				++$dodano;
			} else {
				++$preskoceno;
			}
		}

		return array(
			'dodano'     => $dodano,
			'preskoceno' => $preskoceno,
		);
	}

	/**
	 * Količina u košarici koja troši istu zalihu kao ovaj proizvod.
	 *
	 * @param WC_Product $proizvod Product or variation.
	 * @return int
	 */
	private static function kolicina_za_zalihu( WC_Product $proizvod ): int {
		if ( ! function_exists( 'WC' ) || ! WC() || ! WC()->cart ) {
			return 0;
		}

		$kolicine = WC()->cart->get_cart_item_quantities();
		$kljuc    = $proizvod->get_stock_managed_by_id();

		return isset( $kolicine[ $kljuc ] ) ? (int) $kolicine[ $kljuc ] : 0;
	}

	/**
	 * Količina jedne varijacije u košarici.
	 *
	 * @param int $varijacija_id Variation id.
	 * @return int
	 */
	private static function kolicina_varijacije( int $varijacija_id ): int {
		if ( ! function_exists( 'WC' ) || ! WC() || ! WC()->cart ) {
			return 0;
		}

		$kolicina = 0;
		foreach ( WC()->cart->get_cart() as $stavka ) {
			$varijacija = isset( $stavka['variation_id'] ) ? (int) $stavka['variation_id'] : 0;
			if ( $varijacija === $varijacija_id ) {
				$kolicina += isset( $stavka['quantity'] ) ? (int) $stavka['quantity'] : 0;
			}
		}

		return $kolicina;
	}
}
