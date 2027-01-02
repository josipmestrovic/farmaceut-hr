<?php
/**
 * Prikaz MVP filtera na popisu proizvoda.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Jesu li filteri dostupni.
 */
function farmaceut_filteri_aktivni(): bool {
	return class_exists( 'Farmaceut_Shop_Filter_Upit' );
}

/**
 * Kontekst trenutnog arhiva, kao taksonomija:slug.
 */
function farmaceut_filteri_kontekst(): string {
	if ( function_exists( 'is_product_taxonomy' ) && is_product_taxonomy() ) {
		$pojam = get_queried_object();
		if ( $pojam instanceof WP_Term ) {
			return $pojam->taxonomy . ':' . $pojam->slug;
		}
	}

	return '';
}

/**
 * Trenutni filteri.
 *
 * @return array<string, mixed>
 */
function farmaceut_filteri_trenutni(): array {
	if ( ! farmaceut_filteri_aktivni() ) {
		return array();
	}

	return Farmaceut_Shop_Filter_Upit::trenutni();
}

/**
 * Faceti za trenutni popis.
 *
 * @return array<string, mixed>
 */
function farmaceut_filteri_faceti(): array {
	if ( ! farmaceut_filteri_aktivni() ) {
		return array();
	}

	return Farmaceut_Shop_Filter_Upit::faceti( farmaceut_filteri_trenutni(), farmaceut_filteri_kontekst() );
}

/**
 * Query argumenti filtera za sortiranje i učitavanje.
 *
 * @return array<string, mixed>
 */
function farmaceut_filteri_query_args(): array {
	if ( ! farmaceut_filteri_aktivni() ) {
		$args = array();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- javni filtar kataloga.
		if ( isset( $_GET['na_akciji'] ) && '1' === sanitize_key( wp_unslash( (string) $_GET['na_akciji'] ) ) ) {
			$args['na_akciji'] = '1';
		}
		return $args;
	}

	$filteri = farmaceut_filteri_trenutni();
	unset( $filteri['orderby'] );

	return Farmaceut_Shop_Filter_Upit::query_args( $filteri );
}

/**
 * Slaže pojmove u stablo.
 *
 * @param array<int, array<string, mixed>> $pojmovi Terms.
 * @return array<int, array<string, mixed>>
 */
function farmaceut_filteri_stablo( array $pojmovi ): array {
	$po_id = array();
	foreach ( $pojmovi as $pojam ) {
		$pojam['djeca']        = array();
		$po_id[ $pojam['id'] ] = $pojam;
	}

	$korijen = array();
	foreach ( $po_id as $id => $pojam ) {
		$roditelj = (int) $pojam['roditelj'];
		if ( $roditelj && isset( $po_id[ $roditelj ] ) ) {
			$po_id[ $roditelj ]['djeca'][] = &$po_id[ $id ];
		} else {
			$korijen[] = &$po_id[ $id ];
		}
	}

	return $korijen;
}

/**
 * Ispisuje redak potvrdnog okvira.
 *
 * @param string $ime     Input name.
 * @param string $vrijednost Value.
 * @param string $natpis  Label.
 * @param int    $broj    Count.
 * @param bool   $odabrano Checked.
 * @param int    $razina  Depth.
 * @param bool   $skriveno Hidden behind show more.
 */
function farmaceut_filteri_redak( string $ime, string $vrijednost, string $natpis, int $broj, bool $odabrano, int $razina = 0, bool $skriveno = false ): void {
	?>
	<label class="filter-redak<?php echo $skriveno ? ' filter-redak--skriven' : ''; ?>" data-filter-redak data-filter-naziv="<?php echo esc_attr( $natpis ); ?>" style="--filter-razina: <?php echo esc_attr( (string) $razina ); ?>">
		<input type="checkbox" name="<?php echo esc_attr( $ime ); ?>" value="<?php echo esc_attr( $vrijednost ); ?>" <?php checked( $odabrano ); ?>>
		<span class="filter-redak__okvir" aria-hidden="true"></span>
		<span class="filter-redak__natpis"><?php echo esc_html( $natpis ); ?></span>
		<span class="filter-redak__broj"><?php echo esc_html( number_format_i18n( $broj ) ); ?></span>
	</label>
	<?php
}

/**
 * Ispisuje stablo kategorija.
 *
 * @param array<int, array<string, mixed>> $cvorovi Nodes.
 * @param string[]                         $odabrani Selected slugs.
 * @param int                              $razina Depth.
 * @param int                              $redni Visible index at this level.
 */
function farmaceut_filteri_stablo_ispis( array $cvorovi, array $odabrani, int $razina = 0, int &$redni = 0, bool $roditelj_skriven = false ): void {
	foreach ( $cvorovi as $cvor ) {
		$odabrano = farmaceut_filteri_cvor_odabran( $cvor, $odabrani );
		if ( 0 === (int) $cvor['broj'] && ! $odabrano ) {
			continue;
		}
		$skriveno = $roditelj_skriven || ( 0 === $razina && $redni >= 5 && count( $cvorovi ) >= 8 && ! $odabrano );
		if ( 0 === $razina ) {
			++$redni;
		}
		farmaceut_filteri_redak( 'kategorija[]', $cvor['slug'], $cvor['naziv'], (int) $cvor['broj'], in_array( $cvor['slug'], $odabrani, true ), $razina, $skriveno );
		if ( ! empty( $cvor['djeca'] ) ) {
			$dijete = 0;
			farmaceut_filteri_stablo_ispis( $cvor['djeca'], $odabrani, $razina + 1, $dijete, $skriveno );
		}
	}
}

/**
 * Je li čvor ili neko dijete odabrano.
 *
 * @param array<string, mixed> $cvor     Node.
 * @param string[]             $odabrani Selected slugs.
 */
function farmaceut_filteri_cvor_odabran( array $cvor, array $odabrani ): bool {
	if ( in_array( $cvor['slug'], $odabrani, true ) ) {
		return true;
	}

	foreach ( $cvor['djeca'] ?? array() as $dijete ) {
		if ( farmaceut_filteri_cvor_odabran( $dijete, $odabrani ) ) {
			return true;
		}
	}

	return false;
}

/**
 * Placeholder pretrage unutar skupine.
 *
 * @param string $slug Group slug.
 */
function farmaceut_filteri_placeholder( string $slug ): string {
	$tekstovi = array(
		'kategorija'       => __( 'Pretraži kategorije...', 'farmaceut' ),
		'zdravstveni-cilj' => __( 'Pretraži ciljeve i tegobe...', 'farmaceut' ),
		'zdravstveni_cilj' => __( 'Pretraži ciljeve i tegobe...', 'farmaceut' ),
		'cilj'             => __( 'Pretraži ciljeve i tegobe...', 'farmaceut' ),
		'aktivni-sastojak' => __( 'Pretraži aktivne sastojke...', 'farmaceut' ),
		'sastojak'         => __( 'Pretraži aktivne sastojke...', 'farmaceut' ),
		'brend'            => __( 'Pretraži brendove...', 'farmaceut' ),
		'prehrana'         => __( 'Pretraži prehranu i certifikate...', 'farmaceut' ),
		'certifikat'       => __( 'Pretraži prehranu i certifikate...', 'farmaceut' ),
		'oblik'            => __( 'Pretraži oblike proizvoda...', 'farmaceut' ),
		'okus'             => __( 'Pretraži okuse...', 'farmaceut' ),
	);

	return $tekstovi[ $slug ] ?? __( 'Traži', 'farmaceut' );
}

/**
 * Je li skupina otvorena po defaultu.
 *
 * @param string $slug Group slug.
 */
function farmaceut_filteri_otvoreno( string $slug, bool $mobilni = false ): bool {
	if ( $mobilni ) {
		return false;
	}

	return in_array( $slug, array( 'kategorija', 'zdravstveni-cilj', 'zdravstveni_cilj', 'cilj' ), true );
}

/**
 * Ispisuje sažetak skupine: placeholder ili odabrane vrijednosti.
 *
 * @param string   $placeholder Placeholder when nothing is selected.
 * @param string[] $odabrani    Selected labels.
 */
function farmaceut_filteri_sazetak_ispis( string $placeholder, array $odabrani ): void {
	$odabrani = array_values( array_filter( array_map( 'strval', $odabrani ) ) );
	// translators: %d: selected option count.
	$predlozak = esc_attr__( 'Odabrano (%d):', 'farmaceut' );
	if ( ! $odabrani ) {
		echo '<span class="filter-skupina__sazetak" data-filter-sazetak data-filter-placeholder="' . esc_attr( $placeholder ) . '" data-filter-odabrano="' . esc_attr( $predlozak ) . '">' . esc_html( $placeholder ) . '</span>';
		return;
	}
	?>
	<span class="filter-skupina__sazetak filter-skupina__sazetak--odabrano" data-filter-sazetak data-filter-placeholder="<?php echo esc_attr( $placeholder ); ?>" data-filter-odabrano="<?php echo esc_attr( $predlozak ); ?>">
		<span class="filter-skupina__odabrano">
			<?php
			echo esc_html(
				sprintf(
					/* translators: %d: selected option count. */
					__( 'Odabrano (%d):', 'farmaceut' ),
					count( $odabrani )
				)
			);
			?>
		</span>
		<span class="filter-skupina__vrijednosti"><?php echo esc_html( implode( ', ', $odabrani ) ); ?></span>
	</span>
	<?php
}

/**
 * Nazivi odabranih kategorija iz stabla.
 *
 * @param array<int, array<string, mixed>> $cvorovi  Category tree.
 * @param string[]                         $odabrani Selected slugs.
 * @return string[]
 */
function farmaceut_filteri_odabrani_nazivi_stabla( array $cvorovi, array $odabrani ): array {
	$nazivi = array();
	foreach ( $cvorovi as $cvor ) {
		if ( in_array( (string) $cvor['slug'], $odabrani, true ) ) {
			$nazivi[] = (string) $cvor['naziv'];
		}
		if ( ! empty( $cvor['djeca'] ) ) {
			$nazivi = array_merge( $nazivi, farmaceut_filteri_odabrani_nazivi_stabla( $cvor['djeca'], $odabrani ) );
		}
	}

	return $nazivi;
}

/**
 * Nazivi odabranih pojmova.
 *
 * @param array<int, array<string, mixed>> $pojmovi  Terms.
 * @param string[]                         $odabrani Selected slugs.
 * @return string[]
 */
function farmaceut_filteri_odabrani_nazivi( array $pojmovi, array $odabrani ): array {
	$nazivi = array();
	foreach ( $pojmovi as $pojam ) {
		if ( in_array( (string) ( $pojam['slug'] ?? '' ), $odabrani, true ) ) {
			$nazivi[] = (string) ( $pojam['naziv'] ?? $pojam['slug'] );
		}
	}

	return $nazivi;
}

/**
 * Sažetak zatvorene skupine prema Figmi.
 *
 * @param string $slug Group slug.
 */
function farmaceut_filteri_sazetak( string $slug ): string {
	$tekstovi = array(
		'kategorija'       => 'Vitamini, Minerali, Probiotici...',
		'zdravstveni-cilj' => 'Imunitet, Umor i energija, Probava...',
		'zdravstveni_cilj' => 'Imunitet, Umor i energija, Probava...',
		'cilj'             => 'Imunitet, Umor i energija, Probava...',
		'aktivni-sastojak' => 'Magnezij, Vitamin C, Kolagen...',
		'sastojak'         => 'Magnezij, Vitamin C, Kolagen...',
		'brend'            => 'Solgar, Hug Your Life, Dietpharm...',
		'prehrana'         => 'Veganski, Bez glutena',
		'certifikat'       => 'Veganski, Bez glutena',
		'oblik'            => 'Kapsule, Tablete, Prah...',
		'spol'             => 'Djeca, Žene, Muškarci...',
		'dob'              => 'Djeca, Žene, Muškarci...',
		'okus'             => 'Naranča, Limun, Bez okusa...',
	);

	return $tekstovi[ $slug ] ?? '';
}

/**
 * Sakrij prekidač akcije na popisu proizvoda na akciji.
 */
function farmaceut_filteri_sakrij_akciju(): bool {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- javni filtar kataloga.
	return isset( $_GET['na_akciji'] ) && '1' === sanitize_key( wp_unslash( (string) $_GET['na_akciji'] ) );
}

/**
 * URL za brisanje filtera. Popis akcije ostaje na akciji.
 */
function farmaceut_filteri_url_ciscenja(): string {
	$url = farmaceut_katalog_osnovni_url();
	if ( farmaceut_filteri_sakrij_akciju() ) {
		$url = add_query_arg( 'na_akciji', '1', $url );
	}
	if ( farmaceut_katalog_zadani_poredak() !== farmaceut_katalog_trenutni_poredak() ) {
		$url = add_query_arg( 'orderby', farmaceut_katalog_trenutni_poredak(), $url );
	}

	return $url;
}

/**
 * Broj pojmova koji se stvarno prikazuju u skupini.
 *
 * @param array<int, array<string, mixed>> $pojmovi Terms.
 * @param string[]                         $odabrani Selected slugs.
 */
function farmaceut_filteri_broj_vidljivih( array $pojmovi, array $odabrani ): int {
	$broj = 0;
	foreach ( $pojmovi as $pojam ) {
		if ( (int) ( $pojam['broj'] ?? 0 ) > 0 || in_array( (string) ( $pojam['slug'] ?? '' ), $odabrani, true ) ) {
			++$broj;
		}
	}

	return $broj;
}

/**
 * Sakrij filter brenda na stranici jednog brenda.
 */
function farmaceut_filteri_sakrij_brend(): bool {
	return function_exists( 'is_tax' ) && is_tax( 'product_brand' );
}

/**
 * Ispis polja za pretragu skupine kad ima 20 ili više opcija.
 *
 * @param int    $broj        Option count.
 * @param string $slug        Group slug.
 * @param string $natpis      Accessible label.
 */
function farmaceut_filteri_trazi( int $broj, string $slug, string $natpis ): void {
	if ( $broj < 20 ) {
		return;
	}
	?>
	<label class="filter-trazi">
		<span class="screen-reader-text"><?php echo esc_html( $natpis ); ?></span>
		<input type="search" data-filter-trazi placeholder="<?php echo esc_attr( farmaceut_filteri_placeholder( $slug ) ); ?>">
		<?php farmaceut_ikona( 'search-sm.svg', 24, 24 ); ?>
	</label>
	<?php
}

/**
 * Gumb Prikaži sve kad skupina ima 8 ili više opcija.
 *
 * @param int $broj Option count.
 */
function farmaceut_filteri_vise( int $broj ): void {
	if ( $broj < 8 ) {
		return;
	}
	?>
	<button type="button" class="filter-vise" data-filter-vise data-filter-vise-ukupno="<?php echo esc_attr( (string) $broj ); ?>">
		<?php farmaceut_ikona( 'chevron-down.svg', 18, 18 ); ?>
		<span>
			<?php
			echo esc_html(
				sprintf(
					/* translators: %d: option count. */
					__( 'Prikaži sve (%d)', 'farmaceut' ),
					$broj
				)
			);
			?>
		</span>
	</button>
	<?php
}

/**
 * Ispisuje jednu skupinu atributa.
 *
 * @param string               $slug     Attribute slug.
 * @param array<string, mixed> $atribut  Facet data.
 * @param string[]             $odabrani Selected slugs.
 */
function farmaceut_filteri_skupina_atributa( string $slug, array $atribut, array $odabrani ): void {
	$pojmovi = $atribut['pojmovi'] ?? array();
	?>
	<details class="filter-skupina" <?php echo farmaceut_filteri_otvoreno( $slug, ! empty( $GLOBALS['farmaceut_filteri_mobilni'] ) ) ? 'open' : ''; ?> data-filter-skupina>
		<summary class="filter-skupina__zaglavlje">
			<span class="filter-skupina__tekst">
				<span class="filter-skupina__naslov"><?php echo esc_html( (string) $atribut['naziv'] ); ?></span>
				<?php farmaceut_filteri_sazetak_ispis( farmaceut_filteri_sazetak( $slug ), farmaceut_filteri_odabrani_nazivi( $pojmovi, $odabrani ) ); ?>
			</span>
			<?php farmaceut_ikona( 'chevron-down.svg', 18, 18 ); ?>
		</summary>
		<?php
		$vidljivi = farmaceut_filteri_broj_vidljivih( $pojmovi, $odabrani );
		farmaceut_filteri_trazi(
			$vidljivi,
			$slug,
			sprintf(
				/* translators: %s: filter group name. */
				__( 'Traži %s', 'farmaceut' ),
				(string) $atribut['naziv']
			)
		);
		?>
		<div class="filter-skupina__opcije" data-filter-opcije>
			<?php
			$redni = 0;
			foreach ( $pojmovi as $pojam ) :
				$odabran = in_array( $pojam['slug'], $odabrani, true );
				if ( 0 === (int) $pojam['broj'] && ! $odabran ) {
					continue;
				}
				farmaceut_filteri_redak(
					'atribut[' . $slug . '][]',
					$pojam['slug'],
					$pojam['naziv'],
					(int) $pojam['broj'],
					$odabran,
					0,
					$vidljivi >= 8 && $redni >= 5 && ! $odabran
				);
				++$redni;
			endforeach;
			?>
		</div>
		<?php farmaceut_filteri_vise( $vidljivi ); ?>
	</details>
	<?php
}
