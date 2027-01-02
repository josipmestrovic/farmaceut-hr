<?php
/**
 * Zajednička polja filtera popisa proizvoda.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! farmaceut_filteri_aktivni() ) {
	return;
}

$farmaceut_filteri                    = farmaceut_filteri_trenutni();
$farmaceut_faceti                     = farmaceut_filteri_faceti();
$farmaceut_kat                        = farmaceut_filteri_stablo( $farmaceut_faceti['kategorije'] ?? array() );
$farmaceut_brend                      = $farmaceut_faceti['brendovi'] ?? array();
$farmaceut_min                        = (float) ( $farmaceut_faceti['cijena_min'] ?? 0 );
$farmaceut_max                        = (float) ( $farmaceut_faceti['cijena_max'] ?? 0 );
$farmaceut_od                         = null !== $farmaceut_filteri['cijena_od'] ? $farmaceut_filteri['cijena_od'] : $farmaceut_min;
$farmaceut_do                         = null !== $farmaceut_filteri['cijena_do'] ? $farmaceut_filteri['cijena_do'] : $farmaceut_max;
$farmaceut_hist                       = $farmaceut_faceti['histogram'] ?? array_fill( 0, 8, 0 );
$farmaceut_vrh                        = max( 1, max( $farmaceut_hist ) );
$farmaceut_odabrani_atributi          = $farmaceut_filteri['atribut'] ?? array();
$farmaceut_mobilni                    = isset( $args['prefiks'] ) && 'mobilni' === $args['prefiks'];
$GLOBALS['farmaceut_filteri_mobilni'] = $farmaceut_mobilni;
?>
<div class="filter-skupine" data-filter-skupine>
	<label class="filter-prekidac">
		<span><?php esc_html_e( 'Samo na zalihi', 'farmaceut' ); ?></span>
		<input type="checkbox" name="na_zalihi" value="1" <?php checked( ! empty( $farmaceut_filteri['na_zalihi'] ) ); ?>>
		<span class="filter-prekidac__trag" aria-hidden="true"></span>
	</label>
	<?php if ( farmaceut_filteri_sakrij_akciju() ) : ?>
		<input type="hidden" name="na_akciji" value="1">
	<?php else : ?>
		<label class="filter-prekidac">
			<span><?php esc_html_e( 'Samo na popustu', 'farmaceut' ); ?></span>
			<input type="checkbox" name="na_akciji" value="1" <?php checked( ! empty( $farmaceut_filteri['na_akciji'] ) ); ?>>
			<span class="filter-prekidac__trag" aria-hidden="true"></span>
		</label>
	<?php endif; ?>

	<details class="filter-skupina" <?php echo farmaceut_filteri_otvoreno( 'kategorija', $farmaceut_mobilni ) ? 'open' : ''; ?> data-filter-skupina>
		<summary class="filter-skupina__zaglavlje">
			<span class="filter-skupina__tekst">
				<span class="filter-skupina__naslov"><?php esc_html_e( 'Kategorija', 'farmaceut' ); ?></span>
				<?php farmaceut_filteri_sazetak_ispis( __( 'Vitamini, Minerali, Probiotici...', 'farmaceut' ), farmaceut_filteri_odabrani_nazivi_stabla( $farmaceut_kat, $farmaceut_filteri['kategorija'] ) ); ?>
			</span>
			<?php farmaceut_ikona( 'chevron-down.svg', 18, 18 ); ?>
		</summary>
		<?php farmaceut_filteri_trazi( count( $farmaceut_faceti['kategorije'] ?? array() ), 'kategorija', __( 'Traži kategoriju', 'farmaceut' ) ); ?>
		<div class="filter-skupina__opcije" data-filter-opcije>
			<?php
			$farmaceut_redni = 0;
			farmaceut_filteri_stablo_ispis( $farmaceut_kat, $farmaceut_filteri['kategorija'], 0, $farmaceut_redni );
			?>
		</div>
		<?php farmaceut_filteri_vise( count( $farmaceut_kat ) ); ?>
	</details>

	<?php
	$farmaceut_atributi       = $farmaceut_faceti['atributi'] ?? array();
	$farmaceut_spol           = $farmaceut_atributi['spol'] ?? null;
	$farmaceut_dob            = $farmaceut_atributi['dob'] ?? null;
	$farmaceut_prije_brenda   = array( 'zdravstveni-cilj', 'zdravstveni_cilj', 'cilj', 'aktivni-sastojak', 'sastojak' );
	$farmaceut_poslije_oblika = array( 'prehrana', 'certifikat', 'oblik' );
	foreach ( $farmaceut_prije_brenda as $farmaceut_slug ) {
		if ( isset( $farmaceut_atributi[ $farmaceut_slug ] ) ) {
			farmaceut_filteri_skupina_atributa( $farmaceut_slug, $farmaceut_atributi[ $farmaceut_slug ], $farmaceut_odabrani_atributi[ $farmaceut_slug ] ?? array() );
			unset( $farmaceut_atributi[ $farmaceut_slug ] );
		}
	}
	?>

	<?php if ( $farmaceut_brend && ! farmaceut_filteri_sakrij_brend() ) : ?>
		<details class="filter-skupina" data-filter-skupina>
			<summary class="filter-skupina__zaglavlje">
				<span class="filter-skupina__tekst">
					<span class="filter-skupina__naslov"><?php esc_html_e( 'Brend', 'farmaceut' ); ?></span>
					<?php farmaceut_filteri_sazetak_ispis( __( 'Solgar, Hug Your Life, Dietpharm...', 'farmaceut' ), farmaceut_filteri_odabrani_nazivi( $farmaceut_brend, $farmaceut_filteri['brend'] ) ); ?>
				</span>
				<?php farmaceut_ikona( 'chevron-down.svg', 18, 18 ); ?>
			</summary>
			<?php
			$farmaceut_brend_vidljiv = farmaceut_filteri_broj_vidljivih( $farmaceut_brend, $farmaceut_filteri['brend'] );
			farmaceut_filteri_trazi( $farmaceut_brend_vidljiv, 'brend', __( 'Traži brend', 'farmaceut' ) );
			?>
			<div class="filter-skupina__opcije" data-filter-opcije>
				<?php
				$farmaceut_brend_redni = 0;
				foreach ( $farmaceut_brend as $farmaceut_pojam ) :
					$farmaceut_brend_odabran = in_array( $farmaceut_pojam['slug'], $farmaceut_filteri['brend'], true );
					if ( 0 === (int) $farmaceut_pojam['broj'] && ! $farmaceut_brend_odabran ) {
						continue;
					}
					farmaceut_filteri_redak(
						'brend[]',
						$farmaceut_pojam['slug'],
						$farmaceut_pojam['naziv'],
						(int) $farmaceut_pojam['broj'],
						$farmaceut_brend_odabran,
						0,
						$farmaceut_brend_vidljiv >= 8 && $farmaceut_brend_redni >= 5 && ! $farmaceut_brend_odabran
					);
					++$farmaceut_brend_redni;
				endforeach;
				?>
			</div>
			<?php farmaceut_filteri_vise( $farmaceut_brend_vidljiv ); ?>
		</details>
	<?php endif; ?>

	<?php
	foreach ( $farmaceut_poslije_oblika as $farmaceut_slug ) {
		if ( isset( $farmaceut_atributi[ $farmaceut_slug ] ) ) {
			farmaceut_filteri_skupina_atributa( $farmaceut_slug, $farmaceut_atributi[ $farmaceut_slug ], $farmaceut_odabrani_atributi[ $farmaceut_slug ] ?? array() );
			unset( $farmaceut_atributi[ $farmaceut_slug ] );
		}
	}
	?>

	<?php if ( $farmaceut_spol && $farmaceut_dob ) : ?>
		<?php
		unset( $farmaceut_atributi['spol'], $farmaceut_atributi['dob'] );
		?>
		<details class="filter-skupina" data-filter-skupina>
			<summary class="filter-skupina__zaglavlje">
				<span class="filter-skupina__tekst">
					<span class="filter-skupina__naslov"><?php esc_html_e( 'Spol i dob', 'farmaceut' ); ?></span>
					<?php
					farmaceut_filteri_sazetak_ispis(
						__( 'Djeca, Žene, Muškarci...', 'farmaceut' ),
						array_merge(
							farmaceut_filteri_odabrani_nazivi( $farmaceut_spol['pojmovi'], $farmaceut_odabrani_atributi['spol'] ?? array() ),
							farmaceut_filteri_odabrani_nazivi( $farmaceut_dob['pojmovi'], $farmaceut_odabrani_atributi['dob'] ?? array() )
						)
					);
					?>
				</span>
				<?php farmaceut_ikona( 'chevron-down.svg', 18, 18 ); ?>
			</summary>
			<div class="filter-skupina__opcije" data-filter-opcije>
				<?php foreach ( $farmaceut_spol['pojmovi'] as $farmaceut_pojam ) : ?>
					<?php
					$farmaceut_odabran = in_array( $farmaceut_pojam['slug'], $farmaceut_odabrani_atributi['spol'] ?? array(), true );
					if ( 0 === (int) $farmaceut_pojam['broj'] && ! $farmaceut_odabran ) {
						continue;
					}
					farmaceut_filteri_redak( 'atribut[spol][]', $farmaceut_pojam['slug'], $farmaceut_pojam['naziv'], (int) $farmaceut_pojam['broj'], $farmaceut_odabran );
					?>
				<?php endforeach; ?>
				<div class="filter-razdjelnik" aria-hidden="true"></div>
				<?php foreach ( $farmaceut_dob['pojmovi'] as $farmaceut_pojam ) : ?>
					<?php
					$farmaceut_odabran = in_array( $farmaceut_pojam['slug'], $farmaceut_odabrani_atributi['dob'] ?? array(), true );
					if ( 0 === (int) $farmaceut_pojam['broj'] && ! $farmaceut_odabran ) {
						continue;
					}
					farmaceut_filteri_redak( 'atribut[dob][]', $farmaceut_pojam['slug'], $farmaceut_pojam['naziv'], (int) $farmaceut_pojam['broj'], $farmaceut_odabran );
					?>
				<?php endforeach; ?>
			</div>
		</details>
	<?php else : ?>
		<?php
		foreach ( array( 'spol', 'dob' ) as $farmaceut_slug ) {
			if ( isset( $farmaceut_atributi[ $farmaceut_slug ] ) ) {
				farmaceut_filteri_skupina_atributa( $farmaceut_slug, $farmaceut_atributi[ $farmaceut_slug ], $farmaceut_odabrani_atributi[ $farmaceut_slug ] ?? array() );
				unset( $farmaceut_atributi[ $farmaceut_slug ] );
			}
		}
		?>
	<?php endif; ?>

	<details class="filter-skupina" data-filter-skupina>
		<summary class="filter-skupina__zaglavlje">
			<span class="filter-skupina__tekst">
				<span class="filter-skupina__naslov"><?php esc_html_e( 'Cijena', 'farmaceut' ); ?></span>
				<?php
				$farmaceut_cijena_odabrano = array();
				if ( null !== $farmaceut_filteri['cijena_od'] && null !== $farmaceut_filteri['cijena_do'] ) {
					$farmaceut_cijena_odabrano[] = (string) $farmaceut_filteri['cijena_od'] . ' - ' . (string) $farmaceut_filteri['cijena_do'];
				} elseif ( null !== $farmaceut_filteri['cijena_od'] ) {
					$farmaceut_cijena_odabrano[] = sprintf(
						/* translators: %s: minimum price. */
						__( 'Od %s', 'farmaceut' ),
						(string) $farmaceut_filteri['cijena_od']
					);
				} elseif ( null !== $farmaceut_filteri['cijena_do'] ) {
					$farmaceut_cijena_odabrano[] = sprintf(
						/* translators: %s: maximum price. */
						__( 'Do %s', 'farmaceut' ),
						(string) $farmaceut_filteri['cijena_do']
					);
				}
				foreach ( $farmaceut_filteri['cijena_raspon'] as $farmaceut_kljuc_raspona ) {
					$farmaceut_raspon_opis       = Farmaceut_Shop_Filter_Upit::rasponi_cijene()[ $farmaceut_kljuc_raspona ]['oznaka'] ?? $farmaceut_kljuc_raspona;
					$farmaceut_cijena_odabrano[] = $farmaceut_raspon_opis;
				}
				farmaceut_filteri_sazetak_ispis( __( 'Odaberi raspon cijene', 'farmaceut' ), $farmaceut_cijena_odabrano );
				?>
			</span>
			<?php farmaceut_ikona( 'chevron-down.svg', 18, 18 ); ?>
		</summary>
		<div class="filter-cijena" data-filter-cijena data-min="<?php echo esc_attr( (string) $farmaceut_min ); ?>" data-max="<?php echo esc_attr( (string) $farmaceut_max ); ?>">
			<div class="filter-cijena__histogram" aria-hidden="true">
				<?php foreach ( $farmaceut_hist as $farmaceut_i => $farmaceut_stupac ) : ?>
					<span class="filter-cijena__stupac" data-filter-stupac="<?php echo esc_attr( (string) $farmaceut_i ); ?>" style="--filter-stupac: <?php echo esc_attr( (string) round( ( (int) $farmaceut_stupac / $farmaceut_vrh ) * 100 ) ); ?>"></span>
				<?php endforeach; ?>
			</div>
			<div class="filter-cijena__klizaci">
				<input type="range" min="<?php echo esc_attr( (string) $farmaceut_min ); ?>" max="<?php echo esc_attr( (string) $farmaceut_max ); ?>" step="0.01" value="<?php echo esc_attr( (string) $farmaceut_od ); ?>" data-filter-klizac-od aria-label="<?php esc_attr_e( 'Najniža cijena', 'farmaceut' ); ?>">
				<input type="range" min="<?php echo esc_attr( (string) $farmaceut_min ); ?>" max="<?php echo esc_attr( (string) $farmaceut_max ); ?>" step="0.01" value="<?php echo esc_attr( (string) $farmaceut_do ); ?>" data-filter-klizac-do aria-label="<?php esc_attr_e( 'Najviša cijena', 'farmaceut' ); ?>">
			</div>
			<div class="filter-cijena__polja">
				<label>
					<span><?php esc_html_e( 'Od', 'farmaceut' ); ?></span>
					<input type="number" name="cijena_od" min="0" step="0.01" value="<?php echo null !== $farmaceut_filteri['cijena_od'] ? esc_attr( (string) $farmaceut_filteri['cijena_od'] ) : ''; ?>" placeholder="<?php echo esc_attr( (string) $farmaceut_min ); ?>" data-filter-od inputmode="numeric">
					<span>€</span>
				</label>
				<label>
					<span><?php esc_html_e( 'Do', 'farmaceut' ); ?></span>
					<input type="number" name="cijena_do" min="0" step="0.01" value="<?php echo null !== $farmaceut_filteri['cijena_do'] ? esc_attr( (string) $farmaceut_filteri['cijena_do'] ) : ''; ?>" placeholder="<?php echo esc_attr( (string) $farmaceut_max ); ?>" data-filter-do inputmode="numeric">
					<span>€</span>
				</label>
			</div>
		</div>
		<p class="filter-cijena__brzi"><?php esc_html_e( 'Brzi izbor cijene', 'farmaceut' ); ?></p>
		<div class="filter-skupina__opcije">
			<?php foreach ( Farmaceut_Shop_Filter_Upit::rasponi_cijene() as $farmaceut_kljuc => $farmaceut_raspon ) : ?>
				<?php
				$farmaceut_raspon_broj    = (int) ( $farmaceut_faceti['rasponi'][ $farmaceut_kljuc ] ?? 0 );
				$farmaceut_raspon_odabran = in_array( $farmaceut_kljuc, $farmaceut_filteri['cijena_raspon'], true );
				if ( 0 === $farmaceut_raspon_broj && ! $farmaceut_raspon_odabran ) {
					continue;
				}
				farmaceut_filteri_redak(
					'cijena_raspon[]',
					$farmaceut_kljuc,
					$farmaceut_raspon['oznaka'],
					$farmaceut_raspon_broj,
					$farmaceut_raspon_odabran
				);
				?>
			<?php endforeach; ?>
		</div>
	</details>

	<?php
	$farmaceut_ocjene     = $farmaceut_faceti['ocjene'] ?? array();
	$farmaceut_ima_ocjene = array_sum( array_map( 'intval', $farmaceut_ocjene ) ) > 0;
	if ( $farmaceut_ima_ocjene ) :
		?>
		<details class="filter-skupina" data-filter-skupina>
			<summary class="filter-skupina__zaglavlje">
				<span class="filter-skupina__tekst">
					<span class="filter-skupina__naslov"><?php esc_html_e( 'Ocjena', 'farmaceut' ); ?></span>
					<?php
					$farmaceut_ocjena_odabrano = ! empty( $farmaceut_filteri['ocjena'] ) ? array( Farmaceut_Shop_Filter_Upit::oznaka_ocjene( (int) $farmaceut_filteri['ocjena'] ) ) : array();
					farmaceut_filteri_sazetak_ispis( __( '5 ★, 4 ★ i više, 3 ★ i više...', 'farmaceut' ), $farmaceut_ocjena_odabrano );
					?>
				</span>
				<?php farmaceut_ikona( 'chevron-down.svg', 18, 18 ); ?>
			</summary>
			<div class="filter-skupina__opcije" data-filter-opcije>
				<?php for ( $farmaceut_prag = 5; $farmaceut_prag >= 1; $farmaceut_prag-- ) : ?>
					<?php
					$farmaceut_ocjena_broj     = (int) ( $farmaceut_ocjene[ $farmaceut_prag ] ?? 0 );
					$farmaceut_ocjena_odabrana = (int) ( $farmaceut_filteri['ocjena'] ?? 0 ) === $farmaceut_prag;
					if ( 0 === $farmaceut_ocjena_broj && ! $farmaceut_ocjena_odabrana ) {
						continue;
					}
					?>
					<label class="filter-redak filter-redak--ocjena" data-filter-redak data-filter-naziv="<?php echo esc_attr( Farmaceut_Shop_Filter_Upit::oznaka_ocjene( $farmaceut_prag ) ); ?>">
						<input type="radio" name="ocjena" value="<?php echo esc_attr( (string) $farmaceut_prag ); ?>" <?php checked( $farmaceut_ocjena_odabrana ); ?>>
						<span class="filter-redak__okvir filter-redak__okvir--radio" aria-hidden="true"></span>
						<span class="filter-ocjena" aria-hidden="true">
							<?php for ( $farmaceut_zvijezda = 1; $farmaceut_zvijezda <= 5; $farmaceut_zvijezda++ ) : ?>
								<span class="filter-ocjena__zvijezda<?php echo $farmaceut_zvijezda <= $farmaceut_prag ? ' filter-ocjena__zvijezda--puna' : ''; ?>"><?php farmaceut_ikona( 'zvjezdica-ocjene.svg', 14, 14 ); ?></span>
							<?php endfor; ?>
						</span>
						<span class="filter-redak__natpis"><?php echo esc_html( Farmaceut_Shop_Filter_Upit::oznaka_ocjene( $farmaceut_prag ) ); ?></span>
						<span class="filter-redak__broj"><?php echo esc_html( number_format_i18n( $farmaceut_ocjena_broj ) ); ?></span>
					</label>
				<?php endfor; ?>
			</div>
		</details>
	<?php endif; ?>

	<?php
	foreach ( $farmaceut_atributi as $farmaceut_slug => $farmaceut_atribut ) {
		farmaceut_filteri_skupina_atributa( (string) $farmaceut_slug, $farmaceut_atribut, $farmaceut_odabrani_atributi[ $farmaceut_slug ] ?? array() );
	}
	unset( $GLOBALS['farmaceut_filteri_mobilni'] );
	?>
</div>
