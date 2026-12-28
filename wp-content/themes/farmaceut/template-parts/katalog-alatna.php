<?php
/**
 * Broj rezultata i sortiranje. Filteri dolaze u koraku 06.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $wp_query;

$farmaceut_ukupno  = isset( $wp_query->found_posts ) ? (int) $wp_query->found_posts : (int) wc_get_loop_prop( 'total' );
$farmaceut_poredak = farmaceut_katalog_trenutni_poredak();
$farmaceut_naziv   = farmaceut_katalog_naziv_poretka();
$farmaceut_opcije  = farmaceut_katalog_opcije_sorta();
?>
<div class="katalog-alatna">
	<p class="katalog-alatna__broj katalog-alatna__broj--desktop">
		<span class="katalog-alatna__iznos"><?php echo esc_html( (string) $farmaceut_ukupno ); ?></span>
		<span><?php echo esc_html( farmaceut_katalog_mnozina( $farmaceut_ukupno, __( 'rezultat', 'farmaceut' ), __( 'rezultata', 'farmaceut' ), __( 'rezultata', 'farmaceut' ) ) ); ?></span>
	</p>

	<?php
	$farmaceut_filter_broj = farmaceut_filteri_aktivni() ? Farmaceut_Shop_Filter_Upit::broj_aktivnih() : 0;
	?>
	<?php if ( farmaceut_filteri_aktivni() ) : ?>
		<button
			type="button"
			class="filter-gumb"
			data-filter-gumb
			aria-expanded="false"
			aria-controls="katalog-filteri"
		>
			<span>
				<?php
				echo esc_html(
					$farmaceut_filter_broj
						? sprintf(
							/* translators: %d: active filter count. */
							__( 'Filteri (%d)', 'farmaceut' ),
							$farmaceut_filter_broj
						)
						: __( 'Filteri', 'farmaceut' )
				);
				?>
			</span>
			<?php farmaceut_ikona( 'sliders-04.svg', 18, 18 ); ?>
		</button>
	<?php endif; ?>

	<div class="katalog-sort">
		<button
			type="button"
			class="katalog-sort__gumb"
			data-katalog-sort-gumb
			aria-expanded="false"
			aria-controls="katalog-sort-izbornik"
			aria-haspopup="dialog"
		>
			<span class="katalog-sort__natpis katalog-sort__natpis--mobilni"><?php echo esc_html( $farmaceut_naziv ); ?></span>
			<span class="katalog-sort__natpis katalog-sort__natpis--desktop">
				<?php
				echo esc_html(
					sprintf(
						/* translators: %s: current sort label. */
						__( 'Sortiranje - %s', 'farmaceut' ),
						$farmaceut_naziv
					)
				);
				?>
			</span>
			<?php farmaceut_ikona( 'switch-vertical-01.svg', 18, 18 ); ?>
		</button>

		<div class="katalog-sort__sloj" id="katalog-sort-izbornik" data-katalog-sort-sloj hidden>
			<div class="katalog-sort__preklop" data-katalog-sort-zatvori tabindex="-1"></div>
			<div class="katalog-sort__okvir" role="dialog" aria-modal="true" aria-labelledby="katalog-sort-naslov">
				<div class="katalog-sort__zaglavlje">
					<p class="katalog-sort__naslov" id="katalog-sort-naslov"><?php esc_html_e( 'Sortiraj po', 'farmaceut' ); ?></p>
					<button type="button" class="katalog-sort__zatvori" data-katalog-sort-zatvori aria-label="<?php esc_attr_e( 'Zatvori sortiranje', 'farmaceut' ); ?>">
						<span class="katalog-sort__zatvori-krug" aria-hidden="true"><?php farmaceut_ikona( 'x-close.svg', 18, 18 ); ?></span>
					</button>
				</div>
				<ul class="katalog-sort__popis">
					<?php foreach ( $farmaceut_opcije as $farmaceut_kljuc => $farmaceut_oznaka ) : ?>
						<?php $farmaceut_odabrano = $farmaceut_kljuc === $farmaceut_poredak; ?>
						<li>
							<a
								class="katalog-sort__opcija<?php echo $farmaceut_odabrano ? ' katalog-sort__opcija--odabrana' : ''; ?>"
								href="<?php echo esc_url( farmaceut_katalog_url_poretka( $farmaceut_kljuc ) ); ?>"
								<?php echo $farmaceut_odabrano ? ' aria-current="true"' : ''; ?>
							>
								<span class="katalog-sort__radio" aria-hidden="true">
									<?php if ( $farmaceut_odabrano ) : ?>
										<?php farmaceut_ikona( 'radio-odabrano.svg', 44, 44 ); ?>
									<?php endif; ?>
								</span>
								<span><?php echo esc_html( $farmaceut_oznaka ); ?></span>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		</div>
	</div>

	<noscript>
		<style>
			.katalog-sort__gumb { display: none; }
		</style>
		<ul class="katalog-sort__bez-skripte">
			<?php foreach ( $farmaceut_opcije as $farmaceut_kljuc => $farmaceut_oznaka ) : ?>
				<li><a href="<?php echo esc_url( farmaceut_katalog_url_poretka( $farmaceut_kljuc ) ); ?>"><?php echo esc_html( $farmaceut_oznaka ); ?></a></li>
			<?php endforeach; ?>
		</ul>
	</noscript>
</div>

<p class="katalog-rezultati">
	<span class="katalog-rezultati__iznos"><?php echo esc_html( (string) $farmaceut_ukupno ); ?></span>
	<span><?php echo esc_html( farmaceut_katalog_mnozina( $farmaceut_ukupno, __( 'rezultat', 'farmaceut' ), __( 'rezultata', 'farmaceut' ), __( 'rezultata', 'farmaceut' ) ) ); ?></span>
	<span class="katalog-rezultati__crta" aria-hidden="true"></span>
</p>
