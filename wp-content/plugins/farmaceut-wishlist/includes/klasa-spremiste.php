<?php
/**
 * Spremanje liste želja: user meta za prijavljene, kolačić za goste.
 *
 * @package Farmaceut_Wishlist
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lista ID-eva proizvoda bez duplikata.
 */
class Farmaceut_Wishlist_Spremiste {

	/**
	 * Ključ user meta.
	 */
	const META = '_farmaceut_lista_zelja';

	/**
	 * Ime kolačića gosta.
	 */
	const KOLACIC = 'farmaceut_lista_zelja';

	/**
	 * Najviše proizvoda na listi.
	 */
	const NAJVISE = 100;

	/**
	 * Registrira spajanje pri prijavi.
	 */
	public static function pokreni(): void {
		add_action( 'wp_login', array( __CLASS__, 'spoji_pri_prijavi' ), 10, 2 );
	}

	/**
	 * ID-evi na listi trenutnog posjetitelja.
	 *
	 * @return int[]
	 */
	public static function idovi(): array {
		$sirovi = is_user_logged_in() ? self::procitaj_meta( get_current_user_id() ) : self::procitaj_kolacic();
		$cisti  = self::samo_postojece( $sirovi );

		if ( $cisti !== $sirovi ) {
			self::spremi( $cisti );
		}

		return $cisti;
	}

	/**
	 * Broj objavljenih proizvoda na listi.
	 *
	 * @return int
	 */
	public static function broj(): int {
		return count( self::samo_objavljeni( self::idovi() ) );
	}

	/**
	 * Je li proizvod na listi.
	 *
	 * @param int $proizvod_id Product id.
	 * @return bool
	 */
	public static function ima( int $proizvod_id ): bool {
		return in_array( $proizvod_id, self::idovi(), true );
	}

	/**
	 * Dodaje proizvod ako već nije na listi.
	 *
	 * @param int $proizvod_id Product id.
	 * @return bool True kad je lista promijenjena.
	 */
	public static function dodaj( int $proizvod_id ): bool {
		$proizvod_id = self::normaliziraj_id( $proizvod_id );
		if ( $proizvod_id < 1 ) {
			return false;
		}

		$idovi = self::idovi();
		if ( in_array( $proizvod_id, $idovi, true ) || count( $idovi ) >= self::NAJVISE ) {
			return false;
		}

		$idovi[] = $proizvod_id;
		self::spremi( $idovi );

		return in_array( $proizvod_id, self::idovi(), true );
	}

	/**
	 * Uklanja jedan proizvod.
	 *
	 * @param int $proizvod_id Product id.
	 * @return bool True kad je proizvod bio na listi.
	 */
	public static function ukloni( int $proizvod_id ): bool {
		$proizvod_id = self::normaliziraj_id( $proizvod_id );
		$idovi       = self::idovi();
		$novo        = array_values( array_diff( $idovi, array( $proizvod_id ) ) );

		if ( $novo === $idovi ) {
			return false;
		}

		self::spremi( $novo );

		return true;
	}

	/**
	 * Briše cijelu listu.
	 */
	public static function isprazni(): void {
		self::spremi( array() );
	}

	/**
	 * Spaja kolačić gosta u račun bez duplikata i briše kolačić.
	 *
	 * @param string  $prijava Username. Ne koristi se.
	 * @param WP_User $korisnik Logged-in user.
	 */
	public static function spoji_pri_prijavi( $prijava, $korisnik ): void {
		unset( $prijava );
		if ( ! $korisnik instanceof WP_User ) {
			return;
		}

		self::spoji_gosta( (int) $korisnik->ID );
	}

	/**
	 * Spaja gostujuću listu u user meta.
	 *
	 * @param int $korisnik_id User id.
	 * @return int[] Spojena lista.
	 */
	public static function spoji_gosta( int $korisnik_id ): array {
		$racun = self::procitaj_meta( $korisnik_id );
		$gost  = self::procitaj_kolacic();
		$spoj  = self::ocisti( array_merge( $racun, $gost ) );

		update_user_meta( $korisnik_id, self::META, $spoj );
		self::obrisi_kolacic();

		return $spoj;
	}

	/**
	 * Sprema listu na pravo mjesto.
	 *
	 * @param int[] $idovi Product ids.
	 */
	public static function spremi( array $idovi ): void {
		$idovi = self::ocisti( $idovi );

		if ( is_user_logged_in() ) {
			update_user_meta( get_current_user_id(), self::META, $idovi );
			return;
		}

		self::zapisi_kolacic( $idovi );
	}

	/**
	 * Čita user meta.
	 *
	 * @param int $korisnik_id User id.
	 * @return int[]
	 */
	public static function procitaj_meta( int $korisnik_id ): array {
		$sirovo = get_user_meta( $korisnik_id, self::META, true );
		if ( ! is_array( $sirovo ) ) {
			return array();
		}

		return self::ocisti( $sirovo );
	}

	/**
	 * Čita kolačić gosta.
	 *
	 * @return int[]
	 */
	public static function procitaj_kolacic(): array {
		if ( empty( $_COOKIE[ self::KOLACIC ] ) || ! is_string( $_COOKIE[ self::KOLACIC ] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- vrijednost se odmah čisti.
			return array();
		}

		$sirovo = sanitize_text_field( wp_unslash( $_COOKIE[ self::KOLACIC ] ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( '' === $sirovo ) {
			return array();
		}

		return self::ocisti( explode( ',', $sirovo ) );
	}

	/**
	 * Putanja kolačića.
	 *
	 * @return string
	 */
	private static function putanja_kolacica(): string {
		if ( defined( 'COOKIEPATH' ) && is_string( COOKIEPATH ) && '' !== COOKIEPATH ) {
			return COOKIEPATH;
		}

		return '/';
	}

	/**
	 * Domena kolačića.
	 *
	 * @return string
	 */
	private static function domena_kolacica(): string {
		if ( defined( 'COOKIE_DOMAIN' ) && is_string( COOKIE_DOMAIN ) && '' !== COOKIE_DOMAIN ) {
			return COOKIE_DOMAIN;
		}

		return '';
	}

	/**
	 * Zapisuje kolačić i lokalnu kopiju za isti zahtjev.
	 *
	 * @param int[] $idovi Product ids.
	 */
	private static function zapisi_kolacic( array $idovi ): void {
		$vrijednost               = implode( ',', $idovi );
		$_COOKIE[ self::KOLACIC ] = $vrijednost;

		if ( headers_sent() ) {
			return;
		}

		setcookie(
			self::KOLACIC,
			$vrijednost,
			array(
				'expires'  => time() + MONTH_IN_SECONDS,
				'path'     => self::putanja_kolacica(),
				'domain'   => self::domena_kolacica(),
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);
	}

	/**
	 * Briše kolačić gosta.
	 */
	private static function obrisi_kolacic(): void {
		unset( $_COOKIE[ self::KOLACIC ] );

		if ( headers_sent() ) {
			return;
		}

		setcookie(
			self::KOLACIC,
			'',
			array(
				'expires'  => time() - YEAR_IN_SECONDS,
				'path'     => self::putanja_kolacica(),
				'domain'   => self::domena_kolacica(),
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);
	}

	/**
	 * Varijaciju svodi na roditelja, ostalo ostavlja.
	 *
	 * @param int $proizvod_id Product or variation id.
	 * @return int
	 */
	public static function normaliziraj_id( int $proizvod_id ): int {
		if ( $proizvod_id < 1 || ! function_exists( 'wc_get_product' ) ) {
			return 0;
		}

		$proizvod = wc_get_product( $proizvod_id );
		if ( ! $proizvod instanceof WC_Product ) {
			return 0;
		}

		if ( $proizvod->is_type( 'variation' ) ) {
			return (int) $proizvod->get_parent_id();
		}

		if ( 'publish' !== $proizvod->get_status() ) {
			return 0;
		}

		return (int) $proizvod->get_id();
	}

	/**
	 * Miče samo ID-eve čiji proizvod više ne postoji. Skica i privatni ostaju spremljeni.
	 *
	 * @param int[] $idovi Product ids.
	 * @return int[]
	 */
	private static function samo_postojece( array $idovi ): array {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return $idovi;
		}

		$cisti = array();
		foreach ( $idovi as $id ) {
			$proizvod = wc_get_product( $id );
			if ( $proizvod instanceof WC_Product && ! $proizvod->is_type( 'variation' ) ) {
				$cisti[] = $id;
			}
		}

		return $cisti;
	}

	/**
	 * Zadržava samo objavljene proizvode. Skriveni ne ulaze u broj.
	 *
	 * @param int[] $idovi Product ids.
	 * @return int[]
	 */
	private static function samo_objavljeni( array $idovi ): array {
		if ( ! function_exists( 'wc_get_product' ) ) {
			return $idovi;
		}

		$cisti = array();
		foreach ( $idovi as $id ) {
			$proizvod = wc_get_product( $id );
			if ( $proizvod instanceof WC_Product && 'publish' === $proizvod->get_status() && ! $proizvod->is_type( 'variation' ) ) {
				$cisti[] = $id;
			}
		}

		return $cisti;
	}

	/**
	 * Jedinstveni pozitivni ID-evi, najviše NAJVISE.
	 *
	 * @param array<int|string,mixed> $sirovo Raw ids.
	 * @return int[]
	 */
	private static function ocisti( array $sirovo ): array {
		$idovi = array();
		foreach ( $sirovo as $vrijednost ) {
			$id = absint( $vrijednost );
			if ( $id < 1 || in_array( $id, $idovi, true ) ) {
				continue;
			}
			$idovi[] = $id;
			if ( count( $idovi ) >= self::NAJVISE ) {
				break;
			}
		}

		return $idovi;
	}
}
