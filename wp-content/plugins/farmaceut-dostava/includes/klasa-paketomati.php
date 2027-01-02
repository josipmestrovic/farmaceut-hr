<?php
/**
 * Popis GLS paketomata i ParcelShopova.
 *
 * @package Farmaceut_Dostava
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Učitava, pretražuje i formatira mjesta preuzimanja.
 */
class Farmaceut_Dostava_Paketomati {

	public const PREDZAPIS = 'farmaceut_gls_paketomati';

	/**
	 * Sva mjesta iz mocka ili živog popisa.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function svi(): array {
		if ( self::koristi_mock() ) {
			return self::iz_mocka();
		}

		$spremljeno = get_transient( self::PREDZAPIS );
		if ( is_array( $spremljeno ) ) {
			return $spremljeno;
		}

		$zivo = self::iz_mreze();
		if ( $zivo ) {
			set_transient( self::PREDZAPIS, $zivo, 12 * HOUR_IN_SECONDS );
			return $zivo;
		}

		return self::iz_mocka();
	}

	/**
	 * Jedno mjesto po identifikatoru.
	 *
	 * @param string $id Locker id.
	 * @return array<string,mixed>|null
	 */
	public static function jedan( string $id ): ?array {
		$id = trim( $id );
		if ( '' === $id ) {
			return null;
		}
		foreach ( self::svi() as $mjesto ) {
			if ( isset( $mjesto['id'] ) && $id === (string) $mjesto['id'] ) {
				return $mjesto;
			}
		}
		return null;
	}

	/**
	 * Pretraga po nazivu, adresi, gradu, poštanskom broju i identifikatoru.
	 *
	 * @param string $upit Search text.
	 * @param int    $granica Max results.
	 * @return array<int,array<string,mixed>>
	 */
	public static function trazi( string $upit, int $granica = 20 ): array {
		$upit     = self::normaliziraj( $upit );
		$rezultat = array();
		foreach ( self::svi() as $mjesto ) {
			if ( '' !== $upit && ! str_contains( self::normaliziraj( self::tekst_pretrage( $mjesto ) ), $upit ) ) {
				continue;
			}
			$rezultat[] = $mjesto;
			if ( count( $rezultat ) >= $granica ) {
				break;
			}
		}
		return $rezultat;
	}

	/**
	 * Prikaz odabranog mjesta, isti redoslijed kao u Figmi.
	 *
	 * @param array<string,mixed> $mjesto Place.
	 * @return string
	 */
	public static function prikaz( array $mjesto ): string {
		$posta = isset( $mjesto['posta'] ) ? (string) $mjesto['posta'] : '';
		if ( 5 === strlen( $posta ) ) {
			$posta = substr( $posta, 0, 2 ) . ' ' . substr( $posta, 2 );
		}
		$dijelovi = array_filter(
			array(
				isset( $mjesto['id'] ) ? (string) $mjesto['id'] : '',
				isset( $mjesto['naziv'] ) ? (string) $mjesto['naziv'] : '',
				isset( $mjesto['adresa'] ) ? (string) $mjesto['adresa'] : '',
				isset( $mjesto['grad'] ) ? (string) $mjesto['grad'] : '',
				$posta,
				isset( $mjesto['drzava'] ) ? (string) $mjesto['drzava'] : '',
			),
			static function ( $dio ) {
				return '' !== $dio;
			}
		);
		return implode( ', ', $dijelovi );
	}

	/**
	 * Javni zapis za birač.
	 *
	 * @param array<string,mixed> $mjesto Place.
	 * @return array<string,string>
	 */
	public static function za_prikaz( array $mjesto ): array {
		return array(
			'id'     => isset( $mjesto['id'] ) ? (string) $mjesto['id'] : '',
			'naziv'  => isset( $mjesto['naziv'] ) ? (string) $mjesto['naziv'] : '',
			'adresa' => isset( $mjesto['adresa'] ) ? (string) $mjesto['adresa'] : '',
			'grad'   => isset( $mjesto['grad'] ) ? (string) $mjesto['grad'] : '',
			'posta'  => isset( $mjesto['posta'] ) ? (string) $mjesto['posta'] : '',
			'vrsta'  => isset( $mjesto['vrsta'] ) ? (string) $mjesto['vrsta'] : '',
			'prikaz' => self::prikaz( $mjesto ),
		);
	}

	/**
	 * Mock u razvoju, CI-ju i dok izvor nije postavljen na živi popis.
	 *
	 * @return bool
	 */
	public static function koristi_mock(): bool {
		if ( defined( 'FARMACEUT_GLS_MOCK' ) && FARMACEUT_GLS_MOCK ) {
			return true;
		}
		$izvor = (string) get_option( 'farmaceut_gls_izvor', 'mock' );
		return 'uzivo' !== $izvor;
	}

	/**
	 * Mock popis iz datoteke plugina.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	private static function iz_mocka(): array {
		$putanja = FARMACEUT_DOSTAVA_PUTANJA . 'data/paketomati-mock.json';
		if ( ! is_readable( $putanja ) ) {
			return array();
		}
		$sirovo = file_get_contents( $putanja ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- lokalna datoteka plugina.
		if ( ! is_string( $sirovo ) || '' === $sirovo ) {
			return array();
		}
		$podaci = json_decode( $sirovo, true );
		if ( ! is_array( $podaci ) || ! isset( $podaci['items'] ) || ! is_array( $podaci['items'] ) ) {
			return array();
		}
		return self::normaliziraj_popis( $podaci['items'] );
	}

	/**
	 * Živi popis s javnog GLS feeda. Ključ nije potreban; ako postoji, šalje se u zaglavlju.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	private static function iz_mreze(): array {
		$url = (string) get_option( 'farmaceut_gls_url', '' );
		if ( '' === $url ) {
			$url = 'https://map.gls-croatia.com/data/deliveryPoints/hr.json';
		}
		$url = esc_url_raw( $url );
		if ( '' === $url || ! str_starts_with( $url, 'https://' ) ) {
			return array();
		}

		$zaglavlja = array( 'Accept' => 'application/json' );
		$kljuc     = self::kljuc();
		if ( '' !== $kljuc ) {
			$zaglavlja['Authorization'] = 'Bearer ' . $kljuc;
		}

		$odgovor = wp_remote_get(
			$url,
			array(
				'timeout' => 15,
				'headers' => $zaglavlja,
			)
		);
		if ( is_wp_error( $odgovor ) || 200 !== (int) wp_remote_retrieve_response_code( $odgovor ) ) {
			return array();
		}
		$podaci = json_decode( (string) wp_remote_retrieve_body( $odgovor ), true );
		if ( ! is_array( $podaci ) || ! isset( $podaci['items'] ) || ! is_array( $podaci['items'] ) ) {
			return array();
		}
		return self::normaliziraj_popis( $podaci['items'] );
	}

	/**
	 * Ključ iz okoline ili postavki. Nikad se ne ispisuje.
	 *
	 * @return string
	 */
	private static function kljuc(): string {
		$iz_okoline = getenv( 'FARMACEUT_GLS_KLJUC' );
		if ( is_string( $iz_okoline ) && '' !== $iz_okoline ) {
			return $iz_okoline;
		}
		return (string) get_option( 'farmaceut_gls_kljuc', '' );
	}

	/**
	 * Pretvara GLS zapis u unutarnji oblik.
	 *
	 * @param array<int,mixed> $stavke Raw items.
	 * @return array<int,array<string,mixed>>
	 */
	private static function normaliziraj_popis( array $stavke ): array {
		$popis = array();
		foreach ( $stavke as $stavka ) {
			if ( ! is_array( $stavka ) ) {
				continue;
			}
			$kontakt = isset( $stavka['contact'] ) && is_array( $stavka['contact'] ) ? $stavka['contact'] : array();
			$id      = isset( $stavka['id'] ) ? sanitize_text_field( (string) $stavka['id'] ) : '';
			if ( '' === $id ) {
				continue;
			}
			$lokacija = isset( $stavka['location'] ) && is_array( $stavka['location'] ) ? $stavka['location'] : array();
			$popis[]  = array(
				'id'     => $id,
				'naziv'  => isset( $stavka['name'] ) ? sanitize_text_field( (string) $stavka['name'] ) : '',
				'adresa' => isset( $kontakt['address'] ) ? sanitize_text_field( (string) $kontakt['address'] ) : '',
				'grad'   => isset( $kontakt['city'] ) ? sanitize_text_field( (string) $kontakt['city'] ) : '',
				'posta'  => isset( $kontakt['postalCode'] ) ? sanitize_text_field( (string) $kontakt['postalCode'] ) : '',
				'drzava' => isset( $kontakt['countryCode'] ) ? sanitize_text_field( (string) $kontakt['countryCode'] ) : 'HR',
				'vrsta'  => isset( $stavka['type'] ) ? sanitize_key( (string) $stavka['type'] ) : '',
				'lat'    => isset( $lokacija[0] ) ? (float) $lokacija[0] : 0.0,
				'lng'    => isset( $lokacija[1] ) ? (float) $lokacija[1] : 0.0,
			);
		}
		return $popis;
	}

	/**
	 * Tekst po kojem se traži.
	 *
	 * @param array<string,mixed> $mjesto Place.
	 * @return string
	 */
	private static function tekst_pretrage( array $mjesto ): string {
		return implode(
			' ',
			array(
				isset( $mjesto['id'] ) ? (string) $mjesto['id'] : '',
				isset( $mjesto['naziv'] ) ? (string) $mjesto['naziv'] : '',
				isset( $mjesto['adresa'] ) ? (string) $mjesto['adresa'] : '',
				isset( $mjesto['grad'] ) ? (string) $mjesto['grad'] : '',
				isset( $mjesto['posta'] ) ? (string) $mjesto['posta'] : '',
			)
		);
	}

	/**
	 * Mala slova bez oslanjanja na locale.
	 *
	 * @param string $tekst Text.
	 * @return string
	 */
	private static function normaliziraj( string $tekst ): string {
		$tekst = trim( $tekst );
		if ( function_exists( 'mb_strtolower' ) ) {
			return mb_strtolower( $tekst, 'UTF-8' );
		}
		return strtolower( $tekst );
	}
}
