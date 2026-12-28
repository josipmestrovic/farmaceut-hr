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
		if ( ! empty( $_GET['na_akciji'] ) ) {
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
		<span class="filter-redak__broj"><?php echo esc_html( (string) $broj ); ?></span>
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
		$skriveno = $roditelj_skriven || ( 0 === $razina && $redni >= 5 && ! $odabrano );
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
