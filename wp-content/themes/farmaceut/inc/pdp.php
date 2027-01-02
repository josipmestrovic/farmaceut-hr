<?php
/**
 * Pomoćne funkcije stranice proizvoda.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Prag niske zalihe na stranici proizvoda.
 * Josip je 28. 12. 2026. odlučio prag 5 dok dizajner ne potvrdi drukčije. Issue #8.
 */
function farmaceut_pdp_prag_zalihe(): int {
	return 5;
}

/**
 * Hrvatska množina za komad.
 *
 * @param int $broj Quantity.
 * @return string
 */
function farmaceut_pdp_mnozina_komada( int $broj ): string {
	$zadnja  = $broj % 10;
	$zadnje2 = $broj % 100;
	if ( 1 === $zadnja && 11 !== $zadnje2 ) {
		return 'komad';
	}

	return 'komada';
}

/**
 * Tekst niske zalihe. Prazan string kad količina nije u rasponu 1–4.
 *
 * @param int $kolicina Stock quantity.
 * @return string
 */
function farmaceut_formatiraj_nisku_zalihu( int $kolicina ): string {
	if ( $kolicina < 1 || $kolicina >= farmaceut_pdp_prag_zalihe() ) {
		return '';
	}

	return sprintf(
		/* translators: 1: quantity 2: komad or komada */
		__( 'Na zalihi samo %1$d %2$s izabranog proizvoda', 'farmaceut' ),
		$kolicina,
		farmaceut_pdp_mnozina_komada( $kolicina )
	);
}

/**
 * Stanje zalihe za prikaz na PDP-u.
 *
 * @param WC_Product $proizvod Product.
 * @return array{stanje:string,tekst:string}
 */
function farmaceut_pdp_zaliha( WC_Product $proizvod ): array {
	if ( ! $proizvod->is_in_stock() ) {
		return array(
			'stanje' => 'rasprodano',
			'tekst'  => __( 'Rasprodano', 'farmaceut' ),
		);
	}

	$izvor = $proizvod;
	if ( $proizvod->is_type( 'variable' ) ) {
		$izvor = farmaceut_kartica_proizvod_cijene( $proizvod );
	}

	if ( $izvor->managing_stock() ) {
		$kolicina = $izvor->get_stock_quantity();
		if ( null !== $kolicina ) {
			$niska = farmaceut_formatiraj_nisku_zalihu( (int) $kolicina );
			if ( '' !== $niska ) {
				return array(
					'stanje' => 'niska',
					'tekst'  => $niska,
				);
			}
		}
	}

	return array(
		'stanje' => 'dostupno',
		'tekst'  => __( 'Na zalihi', 'farmaceut' ),
	);
}

/**
 * Krušne mrvice proizvoda: početna, kategorije, naziv.
 *
 * @param WC_Product $proizvod Product.
 * @return array<int, array{naziv:string,url:string}>
 */
function farmaceut_pdp_mrvice( WC_Product $proizvod ): array {
	$stavke = array(
		array(
			'naziv' => __( 'Početna', 'farmaceut' ),
			'url'   => home_url( '/' ),
		),
	);

	$pojmovi = get_the_terms( $proizvod->get_id(), 'product_cat' );
	if ( is_array( $pojmovi ) && $pojmovi ) {
		$pojam  = null;
		$dubina = -1;
		foreach ( $pojmovi as $kandidat ) {
			if ( ! $kandidat instanceof WP_Term ) {
				continue;
			}
			$kandidat_dubina = count( get_ancestors( $kandidat->term_id, 'product_cat' ) );
			if ( $kandidat_dubina > $dubina ) {
				$dubina = $kandidat_dubina;
				$pojam  = $kandidat;
			}
		}
		if ( $pojam instanceof WP_Term ) {
			$lanac   = array_reverse( get_ancestors( $pojam->term_id, 'product_cat' ) );
			$lanac[] = $pojam->term_id;
			foreach ( $lanac as $id ) {
				$predak = get_term( (int) $id, 'product_cat' );
				if ( ! $predak instanceof WP_Term ) {
					continue;
				}
				$veza = get_term_link( $predak );
				if ( is_wp_error( $veza ) ) {
					continue;
				}
				$stavke[] = array(
					'naziv' => $predak->name,
					'url'   => $veza,
				);
			}
		}
	}

	$stavke[] = array(
		'naziv' => $proizvod->get_name(),
		'url'   => '',
	);

	return $stavke;
}

/**
 * Dodatni tragovi za popup navigacije: brend.
 *
 * @param WC_Product $proizvod Product.
 * @return array<int, array{naziv:string,url:string}>
 */
function farmaceut_pdp_mrvice_brend( WC_Product $proizvod ): array {
	$brend = farmaceut_pdp_brend( $proizvod );
	if ( ! $brend ) {
		return array();
	}

	return array(
		array(
			'naziv' => __( 'Brendovi', 'farmaceut' ),
			'url'   => '',
		),
		array(
			'naziv' => $brend['naziv'],
			'url'   => $brend['url'],
		),
	);
}

/**
 * Brend proizvoda iz taksonomije product_brand.
 *
 * @param WC_Product $proizvod Product.
 * @return array{naziv:string,url:string,opis:string,logo:string,web:string}|null
 */
function farmaceut_pdp_brend( WC_Product $proizvod ): ?array {
	if ( ! taxonomy_exists( 'product_brand' ) ) {
		return null;
	}

	$pojmovi = get_the_terms( $proizvod->get_id(), 'product_brand' );
	if ( ! is_array( $pojmovi ) || ! $pojmovi || ! $pojmovi[0] instanceof WP_Term ) {
		return null;
	}

	$pojam = $pojmovi[0];
	$veza  = get_term_link( $pojam );
	$logo  = '';
	$thumb = (int) get_term_meta( $pojam->term_id, 'thumbnail_id', true );
	if ( $thumb ) {
		$src  = wp_get_attachment_image_url( $thumb, 'medium' );
		$logo = is_string( $src ) ? $src : '';
	}

	$web = (string) get_term_meta( $pojam->term_id, 'farmaceut_brend_web', true );

	return array(
		'naziv' => $pojam->name,
		'url'   => is_wp_error( $veza ) ? '' : $veza,
		'opis'  => trim( wp_strip_all_tags( (string) $pojam->description ) ),
		'logo'  => $logo,
		'web'   => $web,
	);
}

/**
 * ID-evi slika galerije: glavna pa galerija.
 *
 * @param WC_Product $proizvod Product.
 * @return int[]
 */
function farmaceut_pdp_slike( WC_Product $proizvod ): array {
	$ids    = array();
	$glavna = (int) $proizvod->get_image_id();
	if ( $glavna ) {
		$ids[] = $glavna;
	}
	foreach ( $proizvod->get_gallery_image_ids() as $id ) {
		$id = (int) $id;
		if ( $id && ! in_array( $id, $ids, true ) ) {
			$ids[] = $id;
		}
	}

	return $ids;
}

/**
 * Broj prodanih, zaokružen nadolje na 500. Prazan string ispod 500.
 *
 * @param WC_Product $proizvod Product.
 * @return string
 */
function farmaceut_pdp_prodano( WC_Product $proizvod ): string {
	$broj = (int) $proizvod->get_total_sales();
	if ( $proizvod->is_type( 'variable' ) ) {
		foreach ( $proizvod->get_children() as $id ) {
			$varijacija = wc_get_product( $id );
			if ( $varijacija instanceof WC_Product ) {
				$broj += (int) $varijacija->get_total_sales();
			}
		}
	}
	if ( $broj < 500 ) {
		return '';
	}

	$korak = (int) ( floor( $broj / 500 ) * 500 );

	return '+' . number_format_i18n( $korak ) . ' ' . __( 'prodanih', 'farmaceut' );
}

/**
 * Meta tekst proizvoda.
 *
 * @param WC_Product $proizvod Product.
 * @param string     $kljuc    Meta key.
 * @return string
 */
function farmaceut_pdp_meta( WC_Product $proizvod, string $kljuc ): string {
	return trim( (string) $proizvod->get_meta( $kljuc, true ) );
}

/**
 * Redovi ključnih informacija i doziranja. Prazna polja se ne ispisuju.
 *
 * @param WC_Product $proizvod Product.
 * @return array{kljucne:array<int,array{naziv:string,vrijednost:string}>,doziranje:array<int,array{naziv:string,vrijednost:string}>}
 */
function farmaceut_pdp_cinjenice( WC_Product $proizvod ): array {
	$kljucne = array();
	$parovi  = array(
		__( 'Veličina porcije', 'farmaceut' )     => farmaceut_pdp_meta( $proizvod, '_farmaceut_velicina_porcije' ),
		__( 'Količina u pakiranju', 'farmaceut' ) => farmaceut_pdp_meta( $proizvod, '_farmaceut_kolicina_pakiranja' ),
		__( 'Rok trajanja', 'farmaceut' )         => farmaceut_pdp_meta( $proizvod, '_farmaceut_rok_trajanja' ),
		__( 'Šifra proizvoda', 'farmaceut' )      => (string) $proizvod->get_sku(),
	);
	foreach ( $parovi as $naziv => $vrijednost ) {
		if ( '' !== $vrijednost ) {
			$kljucne[] = array(
				'naziv'      => $naziv,
				'vrijednost' => $vrijednost,
			);
		}
	}

	$doziranje = array();
	$doze      = array(
		__( 'Količina u pakiranju', 'farmaceut' )    => farmaceut_pdp_meta( $proizvod, '_farmaceut_kolicina_pakiranja' ),
		__( 'Veličina doze', 'farmaceut' )           => farmaceut_pdp_meta( $proizvod, '_farmaceut_velicina_doze' ),
		__( 'Broj ponavljanja u danu', 'farmaceut' ) => farmaceut_pdp_meta( $proizvod, '_farmaceut_ponavljanja_dnevno' ),
		__( 'Trajanje pakiranja', 'farmaceut' )      => farmaceut_pdp_meta( $proizvod, '_farmaceut_trajanje_dana' ),
	);
	foreach ( $doze as $naziv => $vrijednost ) {
		if ( '' !== $vrijednost ) {
			$doziranje[] = array(
				'naziv'      => $naziv,
				'vrijednost' => $vrijednost,
			);
		}
	}

	return array(
		'kljucne'   => $kljucne,
		'doziranje' => $doziranje,
	);
}

/**
 * Certifikati iz meta polja, odvojeni zarezom.
 *
 * @param WC_Product $proizvod Product.
 * @return string[]
 */
function farmaceut_pdp_certifikati( WC_Product $proizvod ): array {
	$sirovo = farmaceut_pdp_meta( $proizvod, '_farmaceut_certifikati' );
	if ( '' === $sirovo ) {
		return array();
	}

	$dijelovi = array_map( 'trim', explode( ',', $sirovo ) );

	return array_values( array_filter( $dijelovi ) );
}

/**
 * Je li datum hrvatski blagdan.
 *
 * @param DateTimeImmutable $dan Day.
 * @return bool
 */
function farmaceut_pdp_blagdan( DateTimeImmutable $dan ): bool {
	$godina = (int) $dan->format( 'Y' );
	$fiksni = array( '01-01', '01-06', '05-01', '05-30', '06-22', '08-05', '08-15', '11-01', '11-18', '12-25', '12-26' );
	if ( in_array( $dan->format( 'm-d' ), $fiksni, true ) ) {
		return true;
	}

	$a           = $godina % 19;
	$b           = intdiv( $godina, 100 );
	$c           = $godina % 100;
	$d           = intdiv( $b, 4 );
	$e           = $b % 4;
	$f           = intdiv( $b + 8, 25 );
	$g           = intdiv( $b - $f + 1, 3 );
	$h           = ( 19 * $a + $b - $d - $g + 15 ) % 30;
	$i           = intdiv( $c, 4 );
	$k           = $c % 4;
	$l           = ( 32 + 2 * $e + 2 * $i - $h - $k ) % 7;
	$m           = intdiv( $a + 11 * $h + 22 * $l, 451 );
	$mjesec      = intdiv( $h + $l - 7 * $m + 114, 31 );
	$dan_uskrs   = ( ( $h + $l - 7 * $m + 114 ) % 31 ) + 1;
	$uskrs       = new DateTimeImmutable( sprintf( '%04d-%02d-%02d', $godina, $mjesec, $dan_uskrs ), $dan->getTimezone() );
	$ponedjeljak = $uskrs->modify( '+1 day' );
	$tijelovo    = $uskrs->modify( '+60 days' );
	$datum       = $dan->format( 'Y-m-d' );

	return $datum === $ponedjeljak->format( 'Y-m-d' ) || $datum === $tijelovo->format( 'Y-m-d' );
}

/**
 * Je li datum neradni: izvan radnih dana, vikend ili hrvatski blagdan.
 *
 * @param DateTimeImmutable $dan Day.
 * @return bool
 */
function farmaceut_pdp_neradni( DateTimeImmutable $dan ): bool {
	if ( function_exists( 'farmaceut_dostava_neradni' ) ) {
		return farmaceut_dostava_neradni( $dan );
	}

	$tjedan = (int) $dan->format( 'N' );
	if ( $tjedan >= 6 ) {
		return true;
	}

	return farmaceut_pdp_blagdan( $dan );
}

/**
 * Hrvatska množina za recenziju.
 *
 * @param int $broj Review count.
 * @return string
 */
function farmaceut_pdp_mnozina_recenzija( int $broj ): string {
	$zadnja  = $broj % 10;
	$zadnje2 = $broj % 100;
	if ( $zadnja >= 2 && $zadnja <= 4 && ( $zadnje2 < 12 || $zadnje2 > 14 ) ) {
		return 'recenzije';
	}

	return 'recenzija';
}

/**
 * Sljedeći radni dan, uključujući zadani ako je radni.
 *
 * @param DateTimeImmutable $dan Day.
 * @return DateTimeImmutable
 */
function farmaceut_pdp_radni_dan( DateTimeImmutable $dan ): DateTimeImmutable {
	while ( farmaceut_pdp_neradni( $dan ) ) {
		$dan = $dan->modify( '+1 day' );
	}

	return $dan;
}

/**
 * Dodaje zadani broj radnih dana.
 *
 * @param DateTimeImmutable $dan  Start.
 * @param int               $dana Business days to add.
 * @return DateTimeImmutable
 */
function farmaceut_pdp_dodaj_radne( DateTimeImmutable $dan, int $dana ): DateTimeImmutable {
	$dodano = 0;
	while ( $dodano < $dana ) {
		$dan = $dan->modify( '+1 day' );
		if ( ! farmaceut_pdp_neradni( $dan ) ) {
			++$dodano;
		}
	}

	return $dan;
}

/**
 * Očekivani raspon dostave. Prazan string kad proizvod nije na zalihi.
 *
 * Cutoff dolazi iz postavki roka dostave. Raspon je 2 do 4 radna dana nakon slanja.
 *
 * @param WC_Product $proizvod Product.
 * @return string
 */
function farmaceut_pdp_dostava( WC_Product $proizvod ): string {
	if ( ! $proizvod->is_in_stock() ) {
		return '';
	}

	$zona       = new DateTimeZone( 'Europe/Zagreb' );
	$sada       = new DateTimeImmutable( 'now', $zona );
	$cutoff     = function_exists( 'farmaceut_dostava_cutoff_dijelovi' ) ? farmaceut_dostava_cutoff_dijelovi() : array(
		'sat'    => 14,
		'minuta' => 0,
	);
	$sada_min   = ( (int) $sada->format( 'G' ) * 60 ) + (int) $sada->format( 'i' );
	$cutoff_min = ( $cutoff['sat'] * 60 ) + $cutoff['minuta'];
	$dan        = $sada;
	if ( $sada_min >= $cutoff_min || farmaceut_pdp_neradni( $sada ) ) {
		$dan = farmaceut_pdp_radni_dan( $sada->modify( '+1 day' ) );
	} else {
		$dan = farmaceut_pdp_radni_dan( $sada );
	}

	$od = farmaceut_pdp_dodaj_radne( $dan, 2 );
	$do = farmaceut_pdp_dodaj_radne( $dan, 4 );

	$dani = array(
		1 => __( 'ponedjeljak', 'farmaceut' ),
		2 => __( 'utorak', 'farmaceut' ),
		3 => __( 'srijeda', 'farmaceut' ),
		4 => __( 'četvrtak', 'farmaceut' ),
		5 => __( 'petak', 'farmaceut' ),
		6 => __( 'subota', 'farmaceut' ),
		7 => __( 'nedjelja', 'farmaceut' ),
	);

	if ( $od->format( 'n' ) === $do->format( 'n' ) ) {
		$raspon = sprintf( '%1$d. – %2$d. %3$d.', (int) $od->format( 'j' ), (int) $do->format( 'j' ), (int) $do->format( 'n' ) );
	} else {
		$raspon = sprintf(
			'%1$d. %2$d. – %3$d. %4$d.',
			(int) $od->format( 'j' ),
			(int) $od->format( 'n' ),
			(int) $do->format( 'j' ),
			(int) $do->format( 'n' )
		);
	}

	return sprintf(
		'%1$s (%2$s – %3$s)',
		$raspon,
		$dani[ (int) $od->format( 'N' ) ],
		$dani[ (int) $do->format( 'N' ) ]
	);
}

/**
 * Ikona retka cijene kao HTML.
 *
 * @param string $datoteka Icon file.
 * @return string
 */
function farmaceut_pdp_ikona_html( string $datoteka ): string {
	ob_start();
	farmaceut_ikona( $datoteka, 14, 14 );
	return (string) ob_get_clean();
}

/**
 * HTML retka cijene u izgledu Figme. Zadržava atribute koje čita farmaceut-cjenik.
 *
 * @param WC_Product $proizvod Product.
 * @return string
 */
function farmaceut_pdp_cjenik_html( WC_Product $proizvod ): string {
	$dijelovi = array();
	$izvor    = $proizvod;
	if ( $proizvod->is_type( 'variable' ) ) {
		$izvor = farmaceut_kartica_proizvod_cijene( $proizvod );
	}

	if ( class_exists( 'Farmaceut_Cjenik_Bazna_Cijena_Servis' ) ) {
		$bazna = Farmaceut_Cjenik_Bazna_Cijena_Servis::dohvati( $izvor );
		if ( is_array( $bazna ) ) {
			$datum      = Farmaceut_Cjenik_Bazna_Cijena_Servis::formatiraj_datum_prikaz( $bazna['datum'] );
			$dijelovi[] = sprintf(
				'<div class="farmaceut-cjenik__bazna pdp-cijena-red" data-farmaceut-cjenik-bazna>%3$s<span class="farmaceut-cjenik__bazna-label">%1$s</span> <span class="farmaceut-cjenik__bazna-iznos">%2$s</span></div>',
				esc_html(
					sprintf(
						/* translators: %s: formatted date */
						__( 'Cijena %s:', 'farmaceut' ),
						$datum
					)
				),
				wp_kses_post( wc_price( (float) $bazna['cijena'] ) ),
				farmaceut_pdp_ikona_html( 'tag-01.svg' )
			);
		}
	}

	if ( class_exists( 'Farmaceut_Cjenik_Omnibus' ) && class_exists( 'Farmaceut_Cjenik_Postavke' ) && Farmaceut_Cjenik_Postavke::omnibus_aktivan() ) {
		$referenca = Farmaceut_Cjenik_Omnibus::referenca( $izvor );
		if ( null === $referenca ) {
			$naj       = Farmaceut_Cjenik_Omnibus::najniza_u_razdoblju( $izvor, 30 );
			$referenca = null === $naj ? null : wc_format_decimal( $naj, wc_get_price_decimals() );
		}
		if ( null !== $referenca ) {
			$dijelovi[] = sprintf(
				'<div class="farmaceut-cjenik__omnibus pdp-cijena-red" data-farmaceut-cjenik-omnibus>%3$s<span class="farmaceut-cjenik__omnibus-label">%1$s</span> <span class="farmaceut-cjenik__omnibus-iznos">%2$s</span></div>',
				esc_html__( 'Najniža cijena u zadnjih 30 dana:', 'farmaceut' ),
				wp_kses_post( wc_price( (float) $referenca ) ),
				farmaceut_pdp_ikona_html( 'trend-down-01.svg' )
			);
		}
	}

	if ( class_exists( 'Farmaceut_Cjenik_Jedinicna_Cijena' ) ) {
		$jedinicna = Farmaceut_Cjenik_Jedinicna_Cijena::html( $izvor );
		if ( $jedinicna ) {
			$jedinicna  = str_replace(
				esc_html__( 'Cijena za jedinicu mjere:', 'farmaceut-cjenik' ),
				esc_html__( 'Jedinična cijena:', 'farmaceut' ),
				$jedinicna
			);
			$jedinicna  = preg_replace( '/<div\b([^>]*)>/', '<div$1>' . farmaceut_pdp_ikona_html( 'coins-01.svg' ), $jedinicna, 1 );
			$dijelovi[] = is_string( $jedinicna ) ? $jedinicna : '';
		} else {
			$dijelovi[] = '<div class="farmaceut-cjenik__jedinicna" data-farmaceut-cjenik-jedinicna hidden></div>';
		}
	}

	return '<div class="farmaceut-cjenik farmaceut-cjenik--single pdp-cjenik" data-farmaceut-cjenik-root>' . implode( '', $dijelovi ) . '</div>';
}

/**
 * Cijena po danu ako je poznato trajanje pakiranja.
 *
 * @param WC_Product $proizvod Product.
 * @return string
 */
function farmaceut_pdp_cijena_dana( WC_Product $proizvod ): string {
	$trajanje = farmaceut_pdp_meta( $proizvod, '_farmaceut_trajanje_dana' );
	if ( '' === $trajanje && $proizvod->get_parent_id() ) {
		$roditelj = wc_get_product( $proizvod->get_parent_id() );
		if ( $roditelj instanceof WC_Product ) {
			$trajanje = farmaceut_pdp_meta( $roditelj, '_farmaceut_trajanje_dana' );
		}
	}
	if ( '' === $trajanje || ! preg_match( '/(\d+)/', $trajanje, $pogodak ) ) {
		return '';
	}
	$dana = (int) $pogodak[1];
	if ( $dana < 1 ) {
		return '';
	}

	$izvor = $proizvod->is_type( 'variable' ) ? farmaceut_kartica_proizvod_cijene( $proizvod ) : $proizvod;
	$iznos = (float) $izvor->get_price() / $dana;

	return wp_kses_post( wc_price( $iznos ) ) . ' / ' . esc_html__( 'dan', 'farmaceut' );
}

/**
 * Placeholderi praznih sekcija, točno iz Figma Notea.
 *
 * @return array<string, string>
 */
function farmaceut_pdp_placeholderi(): array {
	return array(
		'opis'       => __( 'Detaljan opis proizvoda trenutno nije dostupan. Sve informacije potražite na otisnutoj deklaraciji proizvoda.', 'farmaceut' ),
		'nutritivna' => __( 'Podaci o sastavu i nutritivnoj vrijednosti nalaze se na otisnutoj deklaraciji proizvoda.', 'farmaceut' ),
		'upute'      => __( 'Upute za primjenu, uključujući dozu, učestalost uzimanja i sve informacije o prikladnosti proizvoda koje navodi proizvođač, potražite na otisnutoj deklaraciji ili uputi o proizvodu.', 'farmaceut' ),
		'ostalo'     => __( 'Sve dodatne informacije o čuvanju, roku trajanja i proizvođaču potražite na deklaraciji proizvoda.', 'farmaceut' ),
	);
}

/**
 * Učitava stil i skripte stranice proizvoda.
 */
function farmaceut_ucitaj_pdp() {
	if ( ! function_exists( 'is_product' ) || ! is_product() ) {
		return;
	}

	$uri = get_template_directory_uri();

	wp_enqueue_style(
		'farmaceut-pdp',
		$uri . '/assets/css/pdp.css',
		array( 'farmaceut-komponente', 'farmaceut-header-footer' ),
		farmaceut_verzija_datoteke( '/assets/css/pdp.css' )
	);

	wp_enqueue_script(
		'farmaceut-pdp-galerija',
		$uri . '/assets/js/pdp-galerija.js',
		array(),
		farmaceut_verzija_datoteke( '/assets/js/pdp-galerija.js' ),
		true
	);

	$ovisnosti = array( 'farmaceut-pdp-galerija', 'jquery' );
	if ( wp_script_is( 'farmaceut-cjenik-varijacije', 'registered' ) || wp_script_is( 'farmaceut-cjenik-varijacije', 'enqueued' ) ) {
		$ovisnosti[] = 'farmaceut-cjenik-varijacije';
	}
	if ( wp_script_is( 'wc-add-to-cart-variation', 'registered' ) ) {
		$ovisnosti[] = 'wc-add-to-cart-variation';
	}

	wp_enqueue_script(
		'farmaceut-pdp',
		$uri . '/assets/js/pdp.js',
		$ovisnosti,
		farmaceut_verzija_datoteke( '/assets/js/pdp.js' ),
		true
	);

	wp_enqueue_script(
		'farmaceut-pdp-varijacije',
		$uri . '/assets/js/pdp-varijacije.js',
		array( 'farmaceut-pdp', 'jquery' ),
		farmaceut_verzija_datoteke( '/assets/js/pdp-varijacije.js' ),
		true
	);

	wp_localize_script(
		'farmaceut-pdp',
		'farmaceutPdp',
		array(
			'kopirano'    => __( 'Poveznica uspješno kopirana', 'farmaceut' ),
			'kopiranjeNe' => __( 'Poveznica nije kopirana', 'farmaceut' ),
			'zeljaDodaj'  => __( 'Dodano na listu želja', 'farmaceut' ),
			'zeljaMakni'  => __( 'Uklonjeno s liste želja', 'farmaceut' ),
			'nedostupno'  => __( 'Trenutno nedostupno', 'farmaceut' ),
			'obavijesti'  => __( 'Obavijesti me', 'farmaceut' ),
			'dodaj'       => __( 'Dodaj u košaricu', 'farmaceut' ),
			'odaberi'     => __( 'Odaberi opcije', 'farmaceut' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'farmaceut_ucitaj_pdp' );

/**
 * U variation JSON dodaje PDP cijene, zalihu i dostavu.
 *
 * @param array                $podaci     Variation data.
 * @param WC_Product           $proizvod   Parent product.
 * @param WC_Product_Variation $varijacija Variation.
 * @return array
 */
function farmaceut_pdp_podaci_varijacije( $podaci, $proizvod, $varijacija ) {
	unset( $proizvod );
	if ( ! $varijacija instanceof WC_Product ) {
		return $podaci;
	}

	$zaliha                                  = farmaceut_pdp_zaliha( $varijacija );
	$podaci['farmaceut_pdp_cjenik']          = farmaceut_pdp_cjenik_html( $varijacija );
	$podaci['farmaceut_pdp_cijena']          = wc_price( (float) $varijacija->get_price() );
	$podaci['farmaceut_pdp_akcija']          = $varijacija->is_on_sale();
	$podaci['farmaceut_pdp_dan']             = farmaceut_pdp_cijena_dana( $varijacija );
	$podaci['farmaceut_pdp_zaliha']          = $zaliha;
	$podaci['farmaceut_pdp_dostava']         = farmaceut_pdp_dostava( $varijacija );
	$podaci['farmaceut_pdp_jedinicna']       = farmaceut_pdp_jedinicna_tekst( $varijacija );
	$podaci['farmaceut_pdp_max']             = farmaceut_pdp_max_kolicina( $varijacija );
	$podaci['farmaceut_pdp_zaliha_kolicina'] = $varijacija->managing_stock() ? (int) $varijacija->get_stock_quantity() : 0;

	return $podaci;
}
add_filter( 'woocommerce_available_variation', 'farmaceut_pdp_podaci_varijacije', 20, 3 );

/**
 * Najveća količina za picker. Kad zaliha nije ograničena, gornja granica je 10.
 *
 * @param WC_Product $proizvod Product.
 * @return int
 */
function farmaceut_pdp_max_kolicina( WC_Product $proizvod ): int {
	$max = (int) $proizvod->get_max_purchase_quantity();
	if ( $max < 1 ) {
		return 10;
	}

	return $max;
}

/**
 * Najmanja količina za kupnju.
 *
 * @param WC_Product $proizvod Product.
 * @return int
 */
function farmaceut_pdp_min_kolicina( WC_Product $proizvod ): int {
	$min = (int) $proizvod->get_min_purchase_quantity();
	return max( 1, $min );
}

/**
 * Kratki tekst jedinične cijene, npr. 0,27 € / kom.
 *
 * @param WC_Product $proizvod Product.
 * @return string
 */
function farmaceut_pdp_jedinicna_tekst( WC_Product $proizvod ): string {
	if ( ! class_exists( 'Farmaceut_Cjenik_Jedinicna_Cijena' ) ) {
		return '';
	}

	$neto = Farmaceut_Cjenik_Jedinicna_Cijena::dohvati( $proizvod );
	if ( ! $neto || Farmaceut_Cjenik_Jedinicna_Cijena::je_izuzeto( (float) $neto['kolicina'], $neto['jedinica'] ) ) {
		return '';
	}

	$izracun = Farmaceut_Cjenik_Jedinicna_Cijena::izracunaj( (float) $proizvod->get_price(), (float) $neto['kolicina'], $neto['jedinica'] );
	if ( ! $izracun ) {
		return '';
	}

	$iznos = html_entity_decode( wp_strip_all_tags( wc_price( $izracun['iznos'] ) ), ENT_QUOTES, 'UTF-8' );

	return $iznos . ' / ' . $izracun['oznaka'];
}

/**
 * Je li atribut okus, pa chip dobiva sliku.
 *
 * @param string $naziv Attribute name or label.
 * @return bool
 */
function farmaceut_pdp_je_okus( string $naziv ): bool {
	$kljuc = strtolower( remove_accents( $naziv ) );
	return str_contains( $kljuc, 'okus' ) || str_contains( $kljuc, 'flavor' ) || str_contains( $kljuc, 'flavour' );
}

/**
 * Opcije varijacija za chipove.
 *
 * @param WC_Product_Variable $proizvod Variable product.
 * @return array<int, array{naziv:string,oznaka:string,okus:bool,opcije:array<int, array<string, string>>}>
 */
function farmaceut_pdp_opcije_varijacija( WC_Product_Variable $proizvod ): array {
	$grupe      = array();
	$varijacije = $proizvod->get_available_variations();

	foreach ( $proizvod->get_variation_attributes() as $naziv => $vrijednosti ) {
		$oznaka = wc_attribute_label( $naziv, $proizvod );
		$okus   = farmaceut_pdp_je_okus( $naziv ) || farmaceut_pdp_je_okus( $oznaka );
		$opcije = array();

		foreach ( $vrijednosti as $vrijednost ) {
			$vrijednost   = (string) $vrijednost;
			$naziv_opcije = $vrijednost;
			if ( taxonomy_exists( $naziv ) ) {
				$pojam = get_term_by( 'slug', $vrijednost, $naziv );
				if ( $pojam && ! is_wp_error( $pojam ) ) {
					$naziv_opcije = $pojam->name;
				}
			}

			$cijena     = '';
			$jedinicna  = '';
			$slika      = '';
			$ima_zalihu = false;
			$kljuc      = 'attribute_' . sanitize_title( $naziv );

			foreach ( $varijacije as $varijacija ) {
				$atributi = isset( $varijacija['attributes'] ) && is_array( $varijacija['attributes'] ) ? $varijacija['attributes'] : array();
				$odabrano = isset( $atributi[ $kljuc ] ) ? (string) $atributi[ $kljuc ] : '';
				if ( '' !== $odabrano && $odabrano !== $vrijednost ) {
					continue;
				}
				if ( ! empty( $varijacija['is_in_stock'] ) ) {
					$ima_zalihu = true;
				}
				if ( '' === $cijena && ! empty( $varijacija['display_price'] ) ) {
					$cijena = wc_price( (float) $varijacija['display_price'] );
				}
				if ( '' === $jedinicna && ! empty( $varijacija['farmaceut_pdp_jedinicna'] ) ) {
					$jedinicna = (string) $varijacija['farmaceut_pdp_jedinicna'];
				}
				if ( '' === $slika && ! empty( $varijacija['image']['thumb_src'] ) ) {
					$slika = (string) $varijacija['image']['thumb_src'];
				} elseif ( '' === $slika && ! empty( $varijacija['image']['src'] ) ) {
					$slika = (string) $varijacija['image']['src'];
				}
			}

			$opcije[] = array(
				'vrijednost' => $vrijednost,
				'naziv'      => $naziv_opcije,
				'cijena'     => $cijena,
				'jedinicna'  => $jedinicna,
				'slika'      => $slika,
				'nedostupno' => $ima_zalihu ? '' : '1',
			);
		}

		$grupe[] = array(
			'naziv'  => $naziv,
			'oznaka' => $oznaka,
			'okus'   => $okus,
			'opcije' => $opcije,
		);
	}

	return $grupe;
}
