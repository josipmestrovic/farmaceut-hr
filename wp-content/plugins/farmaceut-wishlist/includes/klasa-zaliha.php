<?php
/**
 * Obavijest kad se proizvod vrati na zalihu.
 *
 * @package Farmaceut_Wishlist
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prijava, potvrda, red slanja i prikaz.
 */
class Farmaceut_Zaliha {

	/**
	 * Hook za slanje potvrde.
	 */
	const HOOK_POTVRDA = 'farmaceut_zaliha_posalji_potvrdu';

	/**
	 * Hook za slanje obavijesti o zalihi.
	 */
	const HOOK_OBAVIJEST = 'farmaceut_zaliha_posalji_obavijesti';

	/**
	 * Hook dnevnog čišćenja.
	 */
	const HOOK_CISCENJE = 'farmaceut_zaliha_ocisti';

	/**
	 * Grupa Action Schedulera.
	 */
	const GRUPA = 'farmaceut-zaliha';

	/**
	 * Meta ključ obavijesti na nadzornoj ploči.
	 */
	const META_OBAVIJESTI = '_farmaceut_zaliha_obavijesti';

	/**
	 * Stanje zalihe prije spremanja proizvoda.
	 *
	 * @var array<int, array{status:string, kolicina:int|null}>
	 */
	private static array $prije = array();

	/**
	 * Registrira kuke.
	 */
	public static function pokreni(): void {
		Farmaceut_Zaliha_Spremiste::osiguraj();

		add_action( 'woocommerce_before_product_object_save', array( __CLASS__, 'zapamti_zalihu' ), 10, 1 );
		add_action( 'woocommerce_after_product_object_save', array( __CLASS__, 'nakon_spremanja' ), 20, 1 );
		add_action( 'woocommerce_product_set_stock_status', array( __CLASS__, 'na_status' ), 20, 3 );
		add_action( 'woocommerce_variation_set_stock_status', array( __CLASS__, 'na_status' ), 20, 3 );

		add_action( self::HOOK_POTVRDA, array( __CLASS__, 'posalji_potvrdu' ), 10, 2 );
		add_action( self::HOOK_OBAVIJEST, array( __CLASS__, 'obradi_obavijesti' ), 10, 3 );
		add_action( self::HOOK_CISCENJE, array( __CLASS__, 'ocisti' ) );
		add_action( 'init', array( __CLASS__, 'rasporedi_ciscenje' ) );

		add_action( 'wp_ajax_farmaceut_zaliha', array( __CLASS__, 'ajax' ) );
		add_action( 'wp_ajax_nopriv_farmaceut_zaliha', array( __CLASS__, 'ajax' ) );
		add_action( 'admin_post_farmaceut_zaliha', array( __CLASS__, 'obrazac' ) );
		add_action( 'admin_post_nopriv_farmaceut_zaliha', array( __CLASS__, 'obrazac' ) );
		add_action( 'template_redirect', array( __CLASS__, 'poveznica' ) );

		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'ucitaj' ) );
		add_action( 'farmaceut_zaliha_obrazac', array( __CLASS__, 'obrazac_jednostavni_proizvod' ) );
		add_action( 'woocommerce_after_add_to_cart_form', array( __CLASS__, 'obrazac_varijabilni' ) );
	}

	/**
	 * Dnevno čišćenje nepotvrđenih prijava.
	 */
	public static function rasporedi_ciscenje(): void {
		if ( function_exists( 'as_schedule_recurring_action' ) ) {
			if ( ! as_next_scheduled_action( self::HOOK_CISCENJE, array(), self::GRUPA ) ) {
				as_schedule_recurring_action( time() + HOUR_IN_SECONDS, DAY_IN_SECONDS, self::HOOK_CISCENJE, array(), self::GRUPA );
			}
			return;
		}
		if ( ! wp_next_scheduled( self::HOOK_CISCENJE ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::HOOK_CISCENJE );
		}
	}

	/**
	 * Pamti zalihu iz baze prije spremanja.
	 *
	 * @param WC_Product $proizvod Product.
	 */
	public static function zapamti_zalihu( $proizvod ): void {
		if ( ! $proizvod instanceof WC_Product || $proizvod->get_id() < 1 ) {
			return;
		}

		self::$prije[ $proizvod->get_id() ] = self::zaliha_iz_baze( $proizvod->get_id() );
	}

	/**
	 * Nakon spremanja zakazuje obavijest ako je zaliha prešla s nule.
	 *
	 * @param WC_Product $proizvod Product.
	 */
	public static function nakon_spremanja( $proizvod ): void {
		if ( ! $proizvod instanceof WC_Product ) {
			return;
		}

		$id    = $proizvod->get_id();
		$prije = self::$prije[ $id ] ?? null;
		unset( self::$prije[ $id ] );

		if ( null === $prije ) {
			return;
		}

		if ( self::bio_nedostupan( $prije ) && self::sada_dostupan( $proizvod ) ) {
			self::zakazi_obavijesti( $proizvod );
		}
	}

	/**
	 * Status zalihe postao je dostupan.
	 *
	 * @param int        $product_id Product id.
	 * @param string     $status     New status.
	 * @param WC_Product $proizvod   Product.
	 */
	public static function na_status( $product_id, $status, $proizvod = null ): void {
		if ( 'instock' !== $status ) {
			return;
		}
		if ( ! $proizvod instanceof WC_Product ) {
			$proizvod = wc_get_product( (int) $product_id );
		}
		if ( ! $proizvod instanceof WC_Product || ! self::sada_dostupan( $proizvod ) ) {
			return;
		}

		$prije = self::$prije[ $proizvod->get_id() ] ?? null;
		if ( null !== $prije && ! self::bio_nedostupan( $prije ) ) {
			return;
		}

		self::zakazi_obavijesti( $proizvod );
	}

	/**
	 * Zakazuje jedno slanje po proizvodu i varijaciji.
	 *
	 * @param WC_Product $proizvod Product that became available.
	 */
	public static function zakazi_obavijesti( WC_Product $proizvod ): void {
		$product_id   = $proizvod->is_type( 'variation' ) ? $proizvod->get_parent_id() : $proizvod->get_id();
		$variation_id = $proizvod->is_type( 'variation' ) ? $proizvod->get_id() : 0;

		self::zakazi( self::HOOK_OBAVIJEST, array( $product_id, $variation_id ) );

		if ( $variation_id > 0 ) {
			self::zakazi( self::HOOK_OBAVIJEST, array( $product_id, 0 ) );
		}
	}

	/**
	 * Hook za slanje obavijesti.
	 *
	 * @param int $product_id   Product id.
	 * @param int $variation_id Variation id.
	 * @param int $pokusaj      Retry attempt.
	 */
	public static function obradi_obavijesti( $product_id, $variation_id = 0, $pokusaj = 0 ): void {
		self::posalji_obavijesti( $product_id, $variation_id, $pokusaj );
	}

	/**
	 * Hook za čišćenje.
	 */
	public static function ocisti(): void {
		Farmaceut_Zaliha_Spremiste::ocisti();
	}

	/**
	 * Šalje obavijesti za aktivne pretplate. Ponovni poziv ne šalje drugi put.
	 *
	 * @param int $product_id   Product id.
	 * @param int $variation_id Variation id.
	 * @param int $pokusaj      Retry attempt.
	 * @return int Sent count.
	 */
	public static function posalji_obavijesti( $product_id, $variation_id = 0, $pokusaj = 0 ): int {
		$product_id   = (int) $product_id;
		$variation_id = (int) $variation_id;
		$pokusaj      = (int) $pokusaj;
		$cilj         = wc_get_product( $variation_id > 0 ? $variation_id : $product_id );

		if ( ! $cilj instanceof WC_Product || ! self::sada_dostupan( $cilj ) ) {
			return 0;
		}

		$poslano = 0;
		foreach ( Farmaceut_Zaliha_Spremiste::aktivne( $product_id, $variation_id ) as $red ) {
			$token = Farmaceut_Zaliha_Spremiste::token();
			if ( ! Farmaceut_Zaliha_Spremiste::zauzmi( (int) $red->id, Farmaceut_Zaliha_Spremiste::hash( $token ) ) ) {
				continue;
			}

			$ok = Farmaceut_Zaliha_Mail::dostupno( (string) $red->email, $cilj, $token );
			if ( ! $ok ) {
				Farmaceut_Zaliha_Spremiste::vrati_aktivnu( (int) $red->id );
				if ( $pokusaj < 5 ) {
					self::zakazi( self::HOOK_OBAVIJEST, array( $product_id, $variation_id, $pokusaj + 1 ), self::odgoda_ponavljanja( $pokusaj + 1 ) );
				}
				continue;
			}

			self::zapisi_obavijest( (int) $red->user_id, $product_id, (string) $cilj->get_name() );
			Farmaceut_Zaliha_Spremiste::oznaci_poslano( (int) $red->id );
			++$poslano;
		}

		if ( 0 === $variation_id ) {
			self::obavijesti_listu_zelja( $product_id, (string) $cilj->get_name() );
		}

		return $poslano;
	}

	/**
	 * Šalje e-mail za potvrdu prijave.
	 *
	 * @param int $id Subscription id.
	 */
	public static function posalji_potvrdu( $id, $hash = '' ): void {
		global $wpdb;

		$tablica = Farmaceut_Zaliha_Spremiste::tablica();
		$red     = $wpdb->get_row( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"SELECT * FROM {$tablica} WHERE id = %d AND status = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				(int) $id,
				'pending'
			)
		);
		if ( ! $red instanceof stdClass ) {
			return;
		}
		if ( is_string( $hash ) && '' !== $hash && ! hash_equals( (string) $red->confirm_hash, $hash ) ) {
			return;
		}

		$proizvod = wc_get_product( (int) $red->variation_id > 0 ? (int) $red->variation_id : (int) $red->product_id );
		if ( ! $proizvod instanceof WC_Product ) {
			return;
		}

		$token = Farmaceut_Zaliha_Spremiste::token();
		$wpdb->update( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$tablica,
			array( 'confirm_hash' => Farmaceut_Zaliha_Spremiste::hash( $token ) ),
			array( 'id' => (int) $red->id ),
			array( '%s' ),
			array( '%d' )
		);

		Farmaceut_Zaliha_Mail::potvrda( (string) $red->email, $proizvod, $token );
	}

	/**
	 * AJAX prijava.
	 */
	public static function ajax(): void {
		$ishod = self::obradi_prijavu( wp_unslash( $_POST ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( is_wp_error( $ishod ) ) {
			wp_send_json_error( array( 'poruka' => $ishod->get_error_message() ), 400 );
		}
		wp_send_json_success( array( 'poruka' => $ishod ) );
	}

	/**
	 * Prijava bez JavaScripta.
	 */
	public static function obrazac(): void {
		$ishod  = self::obradi_prijavu( wp_unslash( $_POST ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$natrag = wp_get_referer() ? wp_get_referer() : home_url( '/' );
		$natrag = add_query_arg(
			'farmaceut_zaliha_poruka',
			is_wp_error( $ishod ) ? 'greska' : 'ceka',
			$natrag
		);
		wp_safe_redirect( $natrag );
		exit;
	}

	/**
	 * Potvrda i odjava iz poveznice u e-mailu.
	 */
	public static function poveznica(): void {
		$radnja = isset( $_GET['farmaceut_zaliha'] ) ? sanitize_key( wp_unslash( (string) $_GET['farmaceut_zaliha'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$token  = isset( $_GET['token'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['token'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		if ( '' === $radnja || '' === $token ) {
			return;
		}

		$hash = Farmaceut_Zaliha_Spremiste::hash( $token );
		if ( 'potvrda' === $radnja ) {
			$red = Farmaceut_Zaliha_Spremiste::po_potvrdi( $hash );
			if ( ! $red ) {
				self::stranica_poruke( __( 'Poveznica za potvrdu nije valjana ili je istekla.', 'farmaceut-wishlist' ) );
			}
			$odjava = Farmaceut_Zaliha_Spremiste::token();
			Farmaceut_Zaliha_Spremiste::potvrdi( (int) $red->id, Farmaceut_Zaliha_Spremiste::hash( $odjava ) );
			$cilj = wc_get_product( (int) $red->variation_id > 0 ? (int) $red->variation_id : (int) $red->product_id );
			if ( $cilj instanceof WC_Product && self::sada_dostupan( $cilj ) ) {
				self::zakazi_obavijesti( $cilj );
				self::stranica_poruke( __( 'Prijava je potvrđena. Proizvod je već na zalihi, pa ti šaljemo obavijest.', 'farmaceut-wishlist' ) );
			}
			self::stranica_poruke( __( 'Prijava je potvrđena. Javit ćemo ti kad proizvod ponovno bude na zalihi.', 'farmaceut-wishlist' ) );
		}

		if ( 'odjava' === $radnja ) {
			$red = Farmaceut_Zaliha_Spremiste::po_odjavi( $hash );
			if ( ! $red ) {
				self::stranica_poruke( __( 'Poveznica za odjavu nije valjana.', 'farmaceut-wishlist' ) );
			}
			Farmaceut_Zaliha_Spremiste::obrisi( (int) $red->id );
			self::stranica_poruke( __( 'Odjavljen si s obavijesti o zalihi. Adresa je obrisana.', 'farmaceut-wishlist' ) );
		}
	}

	/**
	 * Obrazac na jednostavnom proizvodu bez zalihe.
	 *
	 * @param WC_Product $product Product.
	 */
	public static function obrazac_jednostavni_proizvod( $product ): void {
		if ( ! $product instanceof WC_Product || $product->is_in_stock() ) {
			return;
		}
		self::ispisi_obrazac( $product, 0, false );
	}

	/**
	 * Obrazac na varijabilnom proizvodu. Skriva se dok odabrana varijacija ima zalihu.
	 */
	public static function obrazac_varijabilni(): void {
		global $product;
		if ( ! $product instanceof WC_Product || ! $product->is_type( 'variable' ) ) {
			return;
		}

		$skriven = $product->is_in_stock();
		self::ispisi_obrazac( $product, 0, $skriven, $product->is_in_stock() );
	}

	/**
	 * Učitava stil i skriptu na proizvodu, listi želja i računu.
	 */
	public static function ucitaj(): void {
		if ( ! is_product() && ! is_account_page() && ! is_page( Farmaceut_Wishlist_Prikaz::SLUG ) ) {
			return;
		}

		$css = FARMACEUT_WISHLIST_PUTANJA . 'assets/css/zaliha.css';
		$js  = FARMACEUT_WISHLIST_PUTANJA . 'assets/js/zaliha.js';

		wp_enqueue_style(
			'farmaceut-zaliha',
			FARMACEUT_WISHLIST_URL . 'assets/css/zaliha.css',
			array( 'farmaceut-komponente' ),
			file_exists( $css ) ? (string) filemtime( $css ) : FARMACEUT_WISHLIST_VERZIJA
		);

		$ovisnosti = array( 'farmaceut-preklop' );
		if ( wp_script_is( 'jquery', 'registered' ) ) {
			$ovisnosti[] = 'jquery';
		}

		wp_enqueue_script(
			'farmaceut-zaliha',
			FARMACEUT_WISHLIST_URL . 'assets/js/zaliha.js',
			$ovisnosti,
			file_exists( $js ) ? (string) filemtime( $js ) : FARMACEUT_WISHLIST_VERZIJA,
			true
		);

		$korisnik = wp_get_current_user();
		wp_localize_script(
			'farmaceut-zaliha',
			'farmaceutZaliha',
			array(
				'ajax'       => admin_url( 'admin-ajax.php' ),
				'nonce'      => wp_create_nonce( 'farmaceut-zaliha' ),
				'email'      => $korisnik instanceof WP_User ? (string) $korisnik->user_email : '',
				'greska'     => __( 'Prijava nije uspjela. Pokušaj ponovno.', 'farmaceut-wishlist' ),
				'obavijesti' => __( 'Obavijesti me', 'farmaceut-wishlist' ),
			)
		);
	}

	/**
	 * Obavijesti i popis praćenja na nadzornoj ploči.
	 */
	public static function dashboard(): void {
		if ( ! is_user_logged_in() ) {
			return;
		}

		$obavijesti = self::obavijesti( get_current_user_id() );
		$pracenja   = Farmaceut_Zaliha_Spremiste::za_korisnika( get_current_user_id() );

		if ( ! $obavijesti && ! $pracenja ) {
			return;
		}

		include FARMACEUT_WISHLIST_PUTANJA . 'templates/zaliha-racun.php';
	}

	/**
	 * Spremljene obavijesti kupca.
	 *
	 * @param int $user_id User id.
	 * @return array<int, array{proizvod:int, naziv:string, url:string, zelja:bool}>
	 */
	public static function obavijesti( int $user_id ): array {
		$sirove = get_user_meta( $user_id, self::META_OBAVIJESTI, true );
		if ( ! is_array( $sirove ) ) {
			return array();
		}

		$ciste = array();
		foreach ( $sirove as $stavka ) {
			if ( ! is_array( $stavka ) || empty( $stavka['proizvod'] ) ) {
				continue;
			}
			$proizvod = wc_get_product( (int) $stavka['proizvod'] );
			if ( ! $proizvod instanceof WC_Product ) {
				continue;
			}
			$ciste[] = array(
				'proizvod' => (int) $stavka['proizvod'],
				'naziv'    => $proizvod->get_name(),
				'url'      => $proizvod->get_permalink(),
				'zelja'    => class_exists( 'Farmaceut_Wishlist_Spremiste' ) && Farmaceut_Wishlist_Spremiste::ima( (int) $stavka['proizvod'] ),
			);
		}

		return $ciste;
	}

	/**
	 * Obrađuje prijavu iz obrasca.
	 *
	 * @param array<string, mixed> $ulaz Request.
	 * @return string|WP_Error Success message.
	 */
	public static function obradi_prijavu( array $ulaz ) {
		$nonce = isset( $ulaz['nonce'] ) ? (string) $ulaz['nonce'] : '';
		if ( ! wp_verify_nonce( $nonce, 'farmaceut-zaliha' ) ) {
			$nonce = isset( $ulaz['farmaceut_zaliha_nonce'] ) ? (string) $ulaz['farmaceut_zaliha_nonce'] : '';
		}
		if ( ! wp_verify_nonce( $nonce, 'farmaceut-zaliha' ) ) {
			return new WP_Error( 'nonce', __( 'Zahtjev nije valjan.', 'farmaceut-wishlist' ) );
		}

		if ( ! empty( $ulaz['website'] ) ) {
			return __( 'Provjeri e-mail i potvrdi prijavu.', 'farmaceut-wishlist' );
		}

		$email = isset( $ulaz['email'] ) ? sanitize_email( (string) $ulaz['email'] ) : '';
		if ( ! is_email( $email ) ) {
			return new WP_Error( 'email', __( 'Upiši ispravnu e-mail adresu.', 'farmaceut-wishlist' ) );
		}

		if ( empty( $ulaz['privola'] ) ) {
			return new WP_Error( 'privola', __( 'Za obavijest treba privola za obradu e-mail adrese.', 'farmaceut-wishlist' ) );
		}

		$product_id   = isset( $ulaz['proizvod'] ) ? absint( $ulaz['proizvod'] ) : 0;
		$variation_id = isset( $ulaz['varijacija'] ) ? absint( $ulaz['varijacija'] ) : 0;
		$cilj         = self::cilj_prijave( $product_id, $variation_id );
		if ( is_wp_error( $cilj ) ) {
			return $cilj;
		}

		if ( self::ogranicen( $email ) ) {
			return new WP_Error( 'limit', __( 'Previše pokušaja. Pričekaj nekoliko minuta.', 'farmaceut-wishlist' ) );
		}

		$postojeca = Farmaceut_Zaliha_Spremiste::nadji( $product_id, $variation_id, $email );
		if ( $postojeca && 'active' === $postojeca->status ) {
			return __( 'Već si prijavljen. Javit ćemo ti kad proizvod ponovno bude na zalihi.', 'farmaceut-wishlist' );
		}

		$token = Farmaceut_Zaliha_Spremiste::token();
		$id    = Farmaceut_Zaliha_Spremiste::spremi_prijavu(
			array(
				'product_id'   => $product_id,
				'variation_id' => $variation_id,
				'user_id'      => get_current_user_id(),
				'email'        => $email,
				'status'       => 'pending',
				'confirm_hash' => Farmaceut_Zaliha_Spremiste::hash( $token ),
			)
		);

		$cilj_proizvod = wc_get_product( $variation_id > 0 ? $variation_id : $product_id );
		$poslano       = $cilj_proizvod instanceof WC_Product && Farmaceut_Zaliha_Mail::potvrda( $email, $cilj_proizvod, $token );
		if ( ! $poslano ) {
			self::zakazi( self::HOOK_POTVRDA, array( $id, Farmaceut_Zaliha_Spremiste::hash( $token ) ) );
			return new WP_Error( 'mail', __( 'Potvrda nije poslana. Pokušaj ponovno.', 'farmaceut-wishlist' ) );
		}

		return __( 'Provjeri e-mail i potvrdi prijavu.', 'farmaceut-wishlist' );
	}

	/**
	 * Ispis obrasca.
	 *
	 * @param WC_Product $proizvod     Product.
	 * @param int        $variation_id Variation id.
	 * @param bool       $skriven      Hidden until variation is unavailable.
	 */
	public static function ispisi_obrazac( WC_Product $proizvod, int $variation_id, bool $skriven, bool $roditelj_dostupan = false ): void {
		$farmaceut_zaliha_proizvod   = $proizvod;
		$farmaceut_zaliha_varijacija = $variation_id;
		$farmaceut_zaliha_skriven    = $skriven;
		$farmaceut_zaliha_dostupan   = $roditelj_dostupan;
		include FARMACEUT_WISHLIST_PUTANJA . 'templates/zaliha-obrazac.php';
	}

	/**
	 * Proizvod ili varijacija za prijavu.
	 *
	 * @param int $product_id   Product id.
	 * @param int $variation_id Variation id.
	 * @return WC_Product|WP_Error
	 */
	private static function cilj_prijave( int $product_id, int $variation_id ) {
		$proizvod = wc_get_product( $product_id );
		if ( ! $proizvod instanceof WC_Product || 'publish' !== $proizvod->get_status() ) {
			return new WP_Error( 'proizvod', __( 'Proizvod nije pronađen.', 'farmaceut-wishlist' ) );
		}

		if ( $variation_id > 0 ) {
			$varijacija = wc_get_product( $variation_id );
			if ( ! $varijacija instanceof WC_Product || $varijacija->get_parent_id() !== $product_id ) {
				return new WP_Error( 'varijacija', __( 'Odabrana varijanta nije pronađena.', 'farmaceut-wishlist' ) );
			}
			if ( $varijacija->is_in_stock() ) {
				return new WP_Error( 'zaliha', __( 'Proizvod je trenutno na zalihi.', 'farmaceut-wishlist' ) );
			}
			return $varijacija;
		}

		if ( $proizvod->is_in_stock() ) {
			return new WP_Error( 'zaliha', __( 'Proizvod je trenutno na zalihi.', 'farmaceut-wishlist' ) );
		}

		return $proizvod;
	}

	/**
	 * Rate limit po IP-u i e-mailu.
	 *
	 * @param string $email Email.
	 * @return bool
	 */
	private static function ogranicen( string $email ): bool {
		$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['REMOTE_ADDR'] ) ) : '';
		$kljuc = 'farmaceut_zaliha_' . md5( $ip . '|' . strtolower( $email ) );
		$broj  = (int) get_transient( $kljuc );
		if ( $broj >= 5 ) {
			return true;
		}
		set_transient( $kljuc, $broj + 1, 15 * MINUTE_IN_SECONDS );
		return false;
	}

	/**
	 * Zakazuje posao jednom.
	 *
	 * @param string $hook   Hook.
	 * @param array  $args   Args.
	 * @param int    $odgoda Delay in seconds.
	 */
	private static function zakazi( string $hook, array $args, int $odgoda = 5 ): void {
		if ( function_exists( 'as_schedule_single_action' ) ) {
			if ( ! as_next_scheduled_action( $hook, $args, self::GRUPA ) ) {
				as_schedule_single_action( time() + $odgoda, $hook, $args, self::GRUPA );
			}
			return;
		}
		if ( ! wp_next_scheduled( $hook, $args ) ) {
			wp_schedule_single_event( time() + $odgoda, $hook, $args );
		}
	}

	/**
	 * Razmak prije sljedećeg pokušaja slanja obavijesti.
	 *
	 * @param int $pokusaj Attempt number, starting at 1.
	 * @return int Seconds.
	 */
	private static function odgoda_ponavljanja( int $pokusaj ): int {
		$koraci = array(
			1 => 30,
			2 => 120,
			3 => 600,
			4 => 1800,
			5 => 3600,
		);

		return $koraci[ $pokusaj ] ?? 3600;
	}

	/**
	 * Zaliha iz postmeta, prije nego objekt spremi novo stanje.
	 *
	 * @param int $product_id Product id.
	 * @return array{status:string, kolicina:int|null}
	 */
	private static function zaliha_iz_baze( int $product_id ): array {
		$status   = (string) get_post_meta( $product_id, '_stock_status', true );
		$kolicina = get_post_meta( $product_id, '_stock', true );
		$vodi     = 'yes' === (string) get_post_meta( $product_id, '_manage_stock', true );

		return array(
			'status'   => $status,
			'kolicina' => $vodi && '' !== $kolicina && null !== $kolicina ? (int) $kolicina : null,
		);
	}

	/**
	 * Je li prethodno stanje bilo bez zalihe.
	 *
	 * @param array{status:string, kolicina:int|null} $prije Previous stock.
	 * @return bool
	 */
	private static function bio_nedostupan( array $prije ): bool {
		if ( 'outofstock' === $prije['status'] ) {
			return true;
		}
		return null !== $prije['kolicina'] && $prije['kolicina'] <= 0;
	}

	/**
	 * Je li proizvod sada dostupan za kupnju.
	 *
	 * @param WC_Product $proizvod Product.
	 * @return bool
	 */
	private static function sada_dostupan( WC_Product $proizvod ): bool {
		if ( ! $proizvod->is_in_stock() ) {
			return false;
		}
		if ( $proizvod->managing_stock() ) {
			$kolicina = $proizvod->get_stock_quantity();
			if ( null !== $kolicina && $kolicina <= 0 && ! $proizvod->backorders_allowed() ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Sprema obavijest za prijavljenog kupca.
	 *
	 * @param int    $user_id    User id.
	 * @param int    $product_id Product id.
	 * @param string $naziv      Product name.
	 */
	private static function zapisi_obavijest( int $user_id, int $product_id, string $naziv ): void {
		if ( $user_id < 1 ) {
			return;
		}

		$popis = get_user_meta( $user_id, self::META_OBAVIJESTI, true );
		$popis = is_array( $popis ) ? $popis : array();
		foreach ( $popis as $stavka ) {
			if ( is_array( $stavka ) && (int) ( $stavka['proizvod'] ?? 0 ) === $product_id ) {
				return;
			}
		}
		array_unshift(
			$popis,
			array(
				'proizvod' => $product_id,
				'naziv'    => $naziv,
			)
		);
		update_user_meta( $user_id, self::META_OBAVIJESTI, array_slice( $popis, 0, 10 ) );
	}

	/**
	 * Obavijest na nadzornoj ploči za kupce koji proizvod imaju na listi želja.
	 *
	 * @param int    $product_id Product id.
	 * @param string $naziv      Product name.
	 */
	private static function obavijesti_listu_zelja( int $product_id, string $naziv ): void {
		$stranica = 1;
		do {
			$korisnici = get_users(
				array(
					'meta_key'     => Farmaceut_Wishlist_Spremiste::META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'meta_compare' => 'EXISTS',
					'fields'       => 'ID',
					'number'       => 200,
					'paged'        => $stranica,
				)
			);

			foreach ( $korisnici as $user_id ) {
				$lista = get_user_meta( (int) $user_id, Farmaceut_Wishlist_Spremiste::META, true );
				if ( ! is_array( $lista ) || ! in_array( $product_id, array_map( 'intval', $lista ), true ) ) {
					continue;
				}
				self::zapisi_obavijest( (int) $user_id, $product_id, $naziv );
			}
			++$stranica;
			$broj_korisnika = count( $korisnici );
		} while ( 200 === $broj_korisnika );
	}

	/**
	 * Jednostavna stranica potvrde ili odjave.
	 *
	 * @param string $poruka Message.
	 */
	private static function stranica_poruke( string $poruka ): void {
		status_header( 200 );
		nocache_headers();
		get_header();
		echo '<main id="main" class="zaliha-poruka"><p>' . esc_html( $poruka ) . '</p></main>';
		get_footer();
		exit;
	}
}
