<?php
/**
 * Tablica pretplata na obavijest o povratku na zalihu.
 *
 * @package Farmaceut_Wishlist
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Spremanje pretplata po proizvodu, varijaciji i e-mailu.
 */
class Farmaceut_Zaliha_Spremiste {

	/**
	 * Verzija sheme.
	 */
	const VERZIJA = '1';

	/**
	 * Opcija verzije sheme.
	 */
	const OPCIJA = 'farmaceut_zaliha_shema';

	/**
	 * Naziv tablice s prefiksom.
	 *
	 * @return string
	 */
	public static function tablica(): string {
		global $wpdb;
		return $wpdb->prefix . 'farmaceut_zaliha_pretplate';
	}

	/**
	 * Stvara ili ažurira tablicu.
	 */
	public static function instaliraj(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$tablica = self::tablica();
		$collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$tablica} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			product_id bigint(20) unsigned NOT NULL,
			variation_id bigint(20) unsigned NOT NULL DEFAULT 0,
			user_id bigint(20) unsigned NOT NULL DEFAULT 0,
			email varchar(190) NOT NULL,
			status varchar(20) NOT NULL DEFAULT 'pending',
			confirm_hash char(64) NOT NULL DEFAULT '',
			unsub_hash char(64) NOT NULL DEFAULT '',
			consent_at datetime NOT NULL,
			created_at datetime NOT NULL,
			confirmed_at datetime NULL,
			notified_at datetime NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY proizvod_email (product_id, variation_id, email),
			KEY status_proizvod (status, product_id, variation_id),
			KEY user_id (user_id),
			KEY confirm_hash (confirm_hash),
			KEY unsub_hash (unsub_hash)
		) {$collate};";

		dbDelta( $sql );
		update_option( self::OPCIJA, self::VERZIJA, false );
	}

	/**
	 * Osigurava tablicu kad shema nedostaje.
	 */
	public static function osiguraj(): void {
		if ( self::VERZIJA !== (string) get_option( self::OPCIJA, '' ) ) {
			self::instaliraj();
		}
	}

	/**
	 * Hash tokena. Sirovi token živi samo u poveznici.
	 *
	 * @param string $token Raw token.
	 * @return string
	 */
	public static function hash( string $token ): string {
		return hash_hmac( 'sha256', $token, wp_salt( 'auth' ) );
	}

	/**
	 * Novi token za poveznicu.
	 *
	 * @return string
	 */
	public static function token(): string {
		return wp_generate_password( 32, false, false );
	}

	/**
	 * Pretplata po proizvodu, varijaciji i e-mailu.
	 *
	 * @param int    $product_id   Product id.
	 * @param int    $variation_id Variation id.
	 * @param string $email        Email.
	 * @return object|null
	 */
	public static function nadji( int $product_id, int $variation_id, string $email ): ?object {
		global $wpdb;

		$tablica = self::tablica();
		$red     = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"SELECT * FROM {$tablica} WHERE product_id = %d AND variation_id = %d AND email = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$product_id,
				$variation_id,
				$email
			)
		);

		return $red instanceof stdClass ? $red : null;
	}

	/**
	 * Pretplata po hashu potvrde.
	 *
	 * @param string $hash Token hash.
	 * @return object|null
	 */
	public static function po_potvrdi( string $hash ): ?object {
		return self::po_hashu( 'confirm_hash', $hash );
	}

	/**
	 * Pretplata po hashu odjave.
	 *
	 * @param string $hash Token hash.
	 * @return object|null
	 */
	public static function po_odjavi( string $hash ): ?object {
		return self::po_hashu( 'unsub_hash', $hash );
	}

	/**
	 * Red po hash stupcu.
	 *
	 * @param string $stupac Column.
	 * @param string $hash   Hash.
	 * @return object|null
	 */
	private static function po_hashu( string $stupac, string $hash ): ?object {
		global $wpdb;

		if ( '' === $hash || ! in_array( $stupac, array( 'confirm_hash', 'unsub_hash' ), true ) ) {
			return null;
		}

		$tablica = self::tablica();
		$red     = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"SELECT * FROM {$tablica} WHERE {$stupac} = %s LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$hash
			)
		);

		return $red instanceof stdClass ? $red : null;
	}

	/**
	 * Upisuje ili obnavlja pretplatu koja čeka potvrdu.
	 *
	 * @param array<string, mixed> $podaci Row data.
	 * @return int Row id.
	 */
	public static function spremi_prijavu( array $podaci ): int {
		global $wpdb;

		$postojeca = self::nadji( (int) $podaci['product_id'], (int) $podaci['variation_id'], (string) $podaci['email'] );
		$sada      = current_time( 'mysql', true );

		$red = array(
			'product_id'   => (int) $podaci['product_id'],
			'variation_id' => (int) $podaci['variation_id'],
			'user_id'      => (int) $podaci['user_id'],
			'email'        => (string) $podaci['email'],
			'status'       => (string) $podaci['status'],
			'confirm_hash' => (string) $podaci['confirm_hash'],
			'unsub_hash'   => (string) ( $podaci['unsub_hash'] ?? '' ),
			'consent_at'   => $sada,
			'created_at'   => $sada,
			'confirmed_at' => $podaci['confirmed_at'] ?? null,
			'notified_at'  => null,
		);

		if ( $postojeca ) {
			$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				self::tablica(),
				$red,
				array( 'id' => (int) $postojeca->id ),
				array( '%d', '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' ),
				array( '%d' )
			);
			return (int) $postojeca->id;
		}

		$wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			self::tablica(),
			$red,
			array( '%d', '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);

		return (int) $wpdb->insert_id;
	}

	/**
	 * Aktivira pretplatu nakon potvrde e-maila.
	 *
	 * @param int    $id         Row id.
	 * @param string $unsub_hash Unsubscribe hash.
	 */
	public static function potvrdi( int $id, string $unsub_hash ): void {
		global $wpdb;

		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			self::tablica(),
			array(
				'status'       => 'active',
				'confirm_hash' => '',
				'unsub_hash'   => $unsub_hash,
				'confirmed_at' => current_time( 'mysql', true ),
			),
			array( 'id' => $id ),
			array( '%s', '%s', '%s', '%s' ),
			array( '%d' )
		);
	}

	/**
	 * Aktivne pretplate za proizvod ili varijaciju.
	 *
	 * @param int $product_id   Product id.
	 * @param int $variation_id Variation id. 0 znači pretplate na roditelja.
	 * @return object[]
	 */
	public static function aktivne( int $product_id, int $variation_id ): array {
		global $wpdb;

		$tablica = self::tablica();
		$redovi  = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"SELECT * FROM {$tablica} WHERE status = %s AND product_id = %d AND variation_id = %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				'active',
				$product_id,
				$variation_id
			)
		);

		return is_array( $redovi ) ? $redovi : array();
	}

	/**
	 * Zauzima pretplatu za slanje. Vraća false ako ju je drugi proces već uzeo.
	 *
	 * @param int    $id         Row id.
	 * @param string $unsub_hash New unsubscribe hash.
	 * @return bool
	 */
	public static function zauzmi( int $id, string $unsub_hash ): bool {
		global $wpdb;

		$tablica   = self::tablica();
		$azurirano = $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"UPDATE {$tablica} SET status = %s, unsub_hash = %s, notified_at = %s WHERE id = %d AND status = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				'sending',
				$unsub_hash,
				current_time( 'mysql', true ),
				$id,
				'active'
			)
		);

		return 1 === (int) $azurirano;
	}

	/**
	 * Vraća pretplatu u aktivno stanje ako slanje nije uspjelo.
	 *
	 * @param int $id Row id.
	 */
	public static function vrati_aktivnu( int $id ): void {
		global $wpdb;

		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			self::tablica(),
			array( 'status' => 'active' ),
			array(
				'id'     => $id,
				'status' => 'sending',
			),
			array( '%s' ),
			array( '%d', '%s' )
		);
	}

	/**
	 * Označava pretplatu poslanom i ostavlja hash za odjavu.
	 *
	 * @param int $id Row id.
	 */
	public static function oznaci_poslano( int $id ): void {
		global $wpdb;

		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			self::tablica(),
			array(
				'status'      => 'notified',
				'notified_at' => current_time( 'mysql', true ),
			),
			array( 'id' => $id ),
			array( '%s', '%s' ),
			array( '%d' )
		);
	}

	/**
	 * Briše pretplatu nakon odjave.
	 *
	 * @param int $id Row id.
	 */
	public static function obrisi( int $id ): void {
		global $wpdb;

		$wpdb->delete( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			self::tablica(),
			array( 'id' => $id ),
			array( '%d' )
		);
	}

	/**
	 * Aktivne pretplate prijavljenog kupca.
	 *
	 * @param int $user_id User id.
	 * @return object[]
	 */
	public static function za_korisnika( int $user_id ): array {
		global $wpdb;

		if ( $user_id < 1 ) {
			return array();
		}

		$tablica = self::tablica();
		$redovi  = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"SELECT * FROM {$tablica} WHERE user_id = %d AND status = %s ORDER BY confirmed_at DESC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$user_id,
				'active'
			)
		);

		return is_array( $redovi ) ? $redovi : array();
	}

	/**
	 * Briše nepotvrđene prijave starije od 7 dana i zaglavljena slanja.
	 *
	 * @return int Deleted rows.
	 */
	public static function ocisti(): int {
		global $wpdb;

		$tablica  = self::tablica();
		$granica  = gmdate( 'Y-m-d H:i:s', time() - ( 7 * DAY_IN_SECONDS ) );
		$obrisano = $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"DELETE FROM {$tablica} WHERE status = %s AND created_at < %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				'pending',
				$granica
			)
		);

		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"UPDATE {$tablica} SET status = %s, notified_at = NULL WHERE status = %s AND notified_at < %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				'active',
				'sending',
				gmdate( 'Y-m-d H:i:s', time() - HOUR_IN_SECONDS )
			)
		);

		return (int) $obrisano;
	}
}
