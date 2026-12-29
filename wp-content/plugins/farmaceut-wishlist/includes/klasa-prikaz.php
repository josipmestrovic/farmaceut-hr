<?php
/**
 * Stranica, srce, AJAX i badge liste želja.
 *
 * @package Farmaceut_Wishlist
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prikaz liste želja.
 */
class Farmaceut_Wishlist_Prikaz {

	/**
	 * Slug stranice.
	 */
	const SLUG = 'lista-zelja';

	/**
	 * Registrira prikaz i AJAX.
	 */
	public static function pokreni(): void {
		add_action( 'init', array( __CLASS__, 'osiguraj_stranicu' ) );
		add_filter( 'template_include', array( __CLASS__, 'predlozak' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'ucitaj' ) );
		add_action( 'wp_footer', array( __CLASS__, 'popupi' ) );
		add_action( 'farmaceut_kartica_zelja', array( __CLASS__, 'gumb_kartice' ) );
		add_filter( 'body_class', array( __CLASS__, 'klasa_tijela' ) );

		add_action( 'wp_ajax_farmaceut_wishlist', array( __CLASS__, 'ajax' ) );
		add_action( 'wp_ajax_nopriv_farmaceut_wishlist', array( __CLASS__, 'ajax' ) );
	}

	/**
	 * Stvara stranicu ako je nema.
	 */
	public static function osiguraj_stranicu(): void {
		$stranica = get_page_by_path( self::SLUG );
		if ( $stranica instanceof WP_Post ) {
			return;
		}

		wp_insert_post(
			array(
				'post_title'   => __( 'Lista želja', 'farmaceut-wishlist' ),
				'post_name'    => self::SLUG,
				'post_status'  => 'publish',
				'post_type'    => 'page',
				'post_content' => '',
			)
		);
	}

	/**
	 * Predložak stranice liste želja.
	 *
	 * @param string $predlozak Current template.
	 * @return string
	 */
	public static function predlozak( string $predlozak ): string {
		if ( ! is_page( self::SLUG ) ) {
			return $predlozak;
		}

		$vlastiti = FARMACEUT_WISHLIST_PUTANJA . 'templates/stranica.php';
		return file_exists( $vlastiti ) ? $vlastiti : $predlozak;
	}

	/**
	 * Klasa tijela na stranici liste.
	 *
	 * @param string[] $klase Body classes.
	 * @return string[]
	 */
	public static function klasa_tijela( array $klase ): array {
		if ( is_page( self::SLUG ) ) {
			$klase[] = 'farmaceut-lista-zelja';
		}
		return $klase;
	}

	/**
	 * Učitava stil i skriptu.
	 */
	public static function ucitaj(): void {
		$verzija = FARMACEUT_WISHLIST_VERZIJA;
		$css     = FARMACEUT_WISHLIST_PUTANJA . 'assets/css/lista-zelja.css';
		$js      = FARMACEUT_WISHLIST_PUTANJA . 'assets/js/lista-zelja.js';

		wp_enqueue_style(
			'farmaceut-wishlist',
			FARMACEUT_WISHLIST_URL . 'assets/css/lista-zelja.css',
			array( 'farmaceut-komponente' ),
			file_exists( $css ) ? (string) filemtime( $css ) : $verzija
		);

		wp_enqueue_script(
			'farmaceut-wishlist',
			FARMACEUT_WISHLIST_URL . 'assets/js/lista-zelja.js',
			array( 'farmaceut-preklop' ),
			file_exists( $js ) ? (string) filemtime( $js ) : $verzija,
			true
		);

		wp_localize_script(
			'farmaceut-wishlist',
			'farmaceutWishlist',
			array(
				'ajax'         => admin_url( 'admin-ajax.php' ),
				'nonce'        => wp_create_nonce( 'farmaceut-wishlist' ),
				'idovi'        => Farmaceut_Wishlist_Spremiste::idovi(),
				'broj'         => Farmaceut_Wishlist_Spremiste::broj(),
				'prijavljen'   => is_user_logged_in(),
				'dodano'       => __( 'Dodano na listu želja', 'farmaceut-wishlist' ),
				'uklonjeno'    => __( 'Uklonjeno s liste želja', 'farmaceut-wishlist' ),
				'sveDodano'    => __( 'Dostupni proizvodi s liste želja dodani su u košaricu.', 'farmaceut-wishlist' ),
				'nema'         => __( 'Nema dostupnih proizvoda na listi želja za dodavanje u košaricu.', 'farmaceut-wishlist' ),
				'greska'       => __( 'Lista želja trenutno nije dostupna.', 'farmaceut-wishlist' ),
				'dodaj'        => __( 'Dodaj u košaricu', 'farmaceut-wishlist' ),
				'josJedan'     => __( 'Dodaj još jedan', 'farmaceut-wishlist' ),
				'nedostupno'   => __( 'Trenutno nedostupno', 'farmaceut-wishlist' ),
				'dodajOznaka'  => __( 'Dodaj na listu želja', 'farmaceut-wishlist' ),
				'ukloniOznaka' => __( 'Ukloni s liste želja', 'farmaceut-wishlist' ),
			)
		);
	}

	/**
	 * Srce na kartici proizvoda.
	 *
	 * @param WC_Product $proizvod Product.
	 */
	public static function gumb_kartice( $proizvod ): void {
		if ( ! $proizvod instanceof WC_Product ) {
			return;
		}

		$id  = (int) $proizvod->get_id();
		$ima = Farmaceut_Wishlist_Spremiste::ima( $id );
		?>
		<button
			class="kartica-proizvoda__zelja<?php echo $ima ? ' je-spremljeno' : ''; ?>"
			type="button"
			data-zelja-gumb
			data-proizvod="<?php echo esc_attr( (string) $id ); ?>"
			aria-pressed="<?php echo $ima ? 'true' : 'false'; ?>"
			aria-label="<?php echo esc_attr( $ima ? __( 'Ukloni s liste želja', 'farmaceut-wishlist' ) : __( 'Dodaj na listu želja', 'farmaceut-wishlist' ) ); ?>"
		>
			<?php
			if ( function_exists( 'farmaceut_ikona' ) ) {
				farmaceut_ikona( 'heart-18.svg', 18, 18 );
			}
			?>
		</button>
		<?php
	}

	/**
	 * Popupi liste želja.
	 */
	public static function popupi(): void {
		if ( ! is_user_logged_in() ) {
			include FARMACEUT_WISHLIST_PUTANJA . 'templates/popup-callout.php';
		}
		if ( is_page( self::SLUG ) ) {
			include FARMACEUT_WISHLIST_PUTANJA . 'templates/popup-ukloni.php';
		}
	}

	/**
	 * AJAX radnje liste želja.
	 */
	public static function ajax(): void {
		$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'farmaceut-wishlist' ) ) {
			wp_send_json_error( array( 'poruka' => __( 'Zahtjev nije valjan.', 'farmaceut-wishlist' ) ), 403 );
		}

		$radnja = isset( $_POST['radnja'] ) ? sanitize_key( wp_unslash( $_POST['radnja'] ) ) : '';
		$id     = isset( $_POST['proizvod'] ) ? absint( $_POST['proizvod'] ) : 0;

		if ( 'prebaci' === $radnja ) {
			self::ajax_prebaci( $id );
		}
		if ( 'ukloni' === $radnja ) {
			Farmaceut_Wishlist_Spremiste::ukloni( $id );
			wp_send_json_success( self::stanje( __( 'Uklonjeno s liste želja', 'farmaceut-wishlist' ) ) );
		}
		if ( 'isprazni' === $radnja ) {
			Farmaceut_Wishlist_Spremiste::isprazni();
			wp_send_json_success( self::stanje( __( 'Lista želja je ispražnjena.', 'farmaceut-wishlist' ) ) );
		}
		if ( 'kosarica' === $radnja ) {
			self::ajax_kosarica( $id );
		}
		if ( 'sve' === $radnja ) {
			self::ajax_sve();
		}

		wp_send_json_error( array( 'poruka' => __( 'Nepoznata radnja.', 'farmaceut-wishlist' ) ), 400 );
	}

	/**
	 * Dodaje ili uklanja proizvod.
	 *
	 * @param int $id Product id.
	 */
	private static function ajax_prebaci( int $id ): void {
		$id = Farmaceut_Wishlist_Spremiste::normaliziraj_id( $id );
		if ( $id < 1 ) {
			wp_send_json_error( array( 'poruka' => __( 'Proizvod nije pronađen.', 'farmaceut-wishlist' ) ), 404 );
		}

		if ( Farmaceut_Wishlist_Spremiste::ima( $id ) ) {
			Farmaceut_Wishlist_Spremiste::ukloni( $id );
			$poruka = __( 'Uklonjeno s liste želja', 'farmaceut-wishlist' );
			$ima    = false;
		} elseif ( ! Farmaceut_Wishlist_Spremiste::dodaj( $id ) ) {
			wp_send_json_error( array( 'poruka' => __( 'Lista želja je puna.', 'farmaceut-wishlist' ) ), 400 );
		} else {
			$poruka = __( 'Dodano na listu želja', 'farmaceut-wishlist' );
			$ima    = true;
		}

		$stanje        = self::stanje( $poruka );
		$stanje['ima'] = $ima;
		$stanje['id']  = $id;
		wp_send_json_success( $stanje );
	}

	/**
	 * Dodaje jedan proizvod u košaricu.
	 *
	 * @param int $id Product id.
	 */
	private static function ajax_kosarica( int $id ): void {
		$ishod = Farmaceut_Wishlist_Kosarica::dodaj_jedan( $id );
		if ( is_wp_error( $ishod ) ) {
			wp_send_json_error( array( 'poruka' => $ishod->get_error_message() ), 400 );
		}

		$stanje              = self::stanje( '' );
		$stanje['fragmenti'] = self::fragmenti();
		wp_send_json_success( $stanje );
	}

	/**
	 * Dodaje sve dostupne proizvode.
	 */
	private static function ajax_sve(): void {
		$ishod  = Farmaceut_Wishlist_Kosarica::dodaj_sve_dostupne();
		$poruka = $ishod['dodano'] > 0
			? __( 'Dostupni proizvodi s liste želja dodani su u košaricu.', 'farmaceut-wishlist' )
			: __( 'Nema dostupnih proizvoda na listi želja za dodavanje u košaricu.', 'farmaceut-wishlist' );

		$stanje              = self::stanje( $poruka );
		$stanje['dodano']    = $ishod['dodano'];
		$stanje['fragmenti'] = self::fragmenti();
		wp_send_json_success( $stanje );
	}

	/**
	 * Trenutno stanje za skriptu.
	 *
	 * @param string $poruka Toast message.
	 * @return array<string,mixed>
	 */
	private static function stanje( string $poruka ): array {
		return array(
			'poruka' => $poruka,
			'broj'   => Farmaceut_Wishlist_Spremiste::broj(),
			'idovi'  => Farmaceut_Wishlist_Spremiste::idovi(),
			'html'   => self::html_sadrzaja(),
		);
	}

	/**
	 * Fragmenti košarice, uključujući badge iz koraka 02.
	 *
	 * @return array<string,string>
	 */
	private static function fragmenti(): array {
		$fragmenti = array();

		if ( function_exists( 'farmaceut_badge_kosarice' ) ) {
			$fragmenti['span.zaglavlje-badge'] = farmaceut_badge_kosarice();
		}

		if ( function_exists( 'farmaceut_html_dodano' ) ) {
			$fragmenti['[data-dodano-sadrzaj]'] = '<div class="dodano__sadrzaj" data-dodano-sadrzaj>' . farmaceut_html_dodano() . '</div>';
		}

		return $fragmenti;
	}

	/**
	 * HTML popisa za osvježavanje stranice.
	 *
	 * @return string
	 */
	public static function html_sadrzaja(): string {
		ob_start();
		include FARMACEUT_WISHLIST_PUTANJA . 'templates/sadrzaj.php';
		return (string) ob_get_clean();
	}

	/**
	 * Proizvodi na listi koji još postoje.
	 *
	 * @return WC_Product[]
	 */
	public static function proizvodi(): array {
		$proizvodi = array();
		foreach ( Farmaceut_Wishlist_Spremiste::idovi() as $id ) {
			$proizvod = wc_get_product( $id );
			if ( $proizvod instanceof WC_Product && 'publish' === $proizvod->get_status() ) {
				$proizvodi[] = $proizvod;
			}
		}
		return $proizvodi;
	}

	/**
	 * Zbroj cijena dostupnih proizvoda, jedan komad svakog.
	 *
	 * @param WC_Product[] $proizvodi Products.
	 * @return float
	 */
	public static function ukupno_dostupnih( array $proizvodi ): float {
		$ukupno = 0.0;
		foreach ( $proizvodi as $proizvod ) {
			if ( ! Farmaceut_Wishlist_Kosarica::na_zalihi( $proizvod ) ) {
				continue;
			}
			$izvor   = Farmaceut_Wishlist_Kosarica::proizvod_za_prikaz( $proizvod );
			$ukupno += (float) wc_get_price_to_display( $izvor );
		}
		return $ukupno;
	}

	/**
	 * Oznaka zalihe.
	 *
	 * @param WC_Product $proizvod Product.
	 * @return array{kljuc:string,tekst:string,broj:string}
	 */
	public static function zaliha( WC_Product $proizvod ): array {
		if ( ! Farmaceut_Wishlist_Kosarica::na_zalihi( $proizvod ) ) {
			return array(
				'kljuc' => 'nema',
				'tekst' => __( 'Rasprodano', 'farmaceut-wishlist' ),
				'broj'  => '',
			);
		}

		$izvor    = Farmaceut_Wishlist_Kosarica::proizvod_za_prikaz( $proizvod );
		$kolicina = $izvor->managing_stock() ? $izvor->get_stock_quantity() : null;
		if ( null !== $kolicina && $kolicina > 0 && $kolicina < 5 ) {
			return array(
				'kljuc' => 'niska',
				'tekst' => __( 'Zaliha: još', 'farmaceut-wishlist' ),
				'broj'  => sprintf(
					/* translators: %d: stock quantity */
					_n( '%d komad', '%d komada', (int) $kolicina, 'farmaceut-wishlist' ),
					(int) $kolicina
				),
			);
		}

		return array(
			'kljuc' => 'ima',
			'tekst' => __( 'Na zalihi', 'farmaceut-wishlist' ),
			'broj'  => '',
		);
	}
}
