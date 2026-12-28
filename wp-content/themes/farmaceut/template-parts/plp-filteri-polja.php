<?php
/**
 * Zajednička polja MVP filtera.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! farmaceut_filteri_aktivni() ) {
	return;
}

$farmaceut_filteri = farmaceut_filteri_trenutni();
$farmaceut_faceti  = farmaceut_filteri_faceti();
$farmaceut_prefiks = isset( $args['prefiks'] ) ? (string) $args['prefiks'] : 'desktop';
$farmaceut_kat     = farmaceut_filteri_stablo( $farmaceut_faceti['kategorije'] ?? array() );
$farmaceut_brend   = $farmaceut_faceti['brendovi'] ?? array();
$farmaceut_min     = (float) ( $farmaceut_faceti['cijena_min'] ?? 0 );
$farmaceut_max     = (float) ( $farmaceut_faceti['cijena_max'] ?? 0 );
$farmaceut_od      = null !== $farmaceut_filteri['cijena_od'] ? $farmaceut_filteri['cijena_od'] : $farmaceut_min;
$farmaceut_do      = null !== $farmaceut_filteri['cijena_do'] ? $farmaceut_filteri['cijena_do'] : $farmaceut_max;
$farmaceut_hist    = $farmaceut_faceti['histogram'] ?? array_fill( 0, 8, 0 );
$farmaceut_vrh     = max( 1, max( $farmaceut_hist ) );
?>
<div class="filter-skupine" data-filter-skupine>
	<label class="filter-prekidac">
		<span><?php esc_html_e( 'Samo na zalihi', 'farmaceut' ); ?></span>
		<input type="checkbox" name="na_zalihi" value="1" <?php checked( ! empty( $farmaceut_filteri['na_zalihi'] ) ); ?>>
		<span class="filter-prekidac__trag" aria-hidden="true"></span>
	</label>
	<label class="filter-prekidac">
		<span><?php esc_html_e( 'Samo na popustu', 'farmaceut' ); ?></span>
		<input type="checkbox" name="na_akciji" value="1" <?php checked( ! empty( $farmaceut_filteri['na_akciji'] ) ); ?>>
		<span class="filter-prekidac__trag" aria-hidden="true"></span>
	</label>

	<details class="filter-skupina" <?php echo 'desktop' === $farmaceut_prefiks ? 'open' : ''; ?> data-filter-skupina>
		<summary class="filter-skupina__zaglavlje">
			<span class="filter-skupina__naslov"><?php esc_html_e( 'Kategorija', 'farmaceut' ); ?></span>
			<span class="filter-skupina__sazetak"><?php esc_html_e( 'Vitamini, Minerali, Probiotici...', 'farmaceut' ); ?></span>
			<?php farmaceut_ikona( 'chevron-down.svg', 18, 18 ); ?>
		</summary>
		<?php if ( count( $farmaceut_faceti['kategorije'] ?? array() ) >= 20 ) : ?>
			<label class="filter-trazi">
				<span class="screen-reader-text"><?php esc_html_e( 'Traži kategoriju', 'farmaceut' ); ?></span>
				<input type="search" data-filter-trazi placeholder="<?php esc_attr_e( 'Traži', 'farmaceut' ); ?>">
			</label>
		<?php endif; ?>
		<div class="filter-skupina__opcije" data-filter-opcije>
			<?php
			$farmaceut_redni = 0;
			farmaceut_filteri_stablo_ispis( $farmaceut_kat, $farmaceut_filteri['kategorija'], 0, $farmaceut_redni );
			?>
		</div>
		<?php if ( count( $farmaceut_kat ) > 5 ) : ?>
			<button type="button" class="filter-vise" data-filter-vise><?php esc_html_e( 'Prikaži sve', 'farmaceut' ); ?></button>
		<?php endif; ?>
	</details>

	<?php if ( $farmaceut_brend ) : ?>
		<details class="filter-skupina" data-filter-skupina>
			<summary class="filter-skupina__zaglavlje">
				<span class="filter-skupina__naslov"><?php esc_html_e( 'Brend', 'farmaceut' ); ?></span>
				<span class="filter-skupina__sazetak"><?php esc_html_e( 'Solgar, Dietpharm...', 'farmaceut' ); ?></span>
				<?php farmaceut_ikona( 'chevron-down.svg', 18, 18 ); ?>
			</summary>
			<?php if ( count( $farmaceut_brend ) >= 20 ) : ?>
				<label class="filter-trazi">
					<span class="screen-reader-text"><?php esc_html_e( 'Traži brend', 'farmaceut' ); ?></span>
					<input type="search" data-filter-trazi placeholder="<?php esc_attr_e( 'Traži', 'farmaceut' ); ?>">
				</label>
			<?php endif; ?>
			<div class="filter-skupina__opcije" data-filter-opcije>
				<?php foreach ( $farmaceut_brend as $farmaceut_i => $farmaceut_pojam ) : ?>
					<?php
					$farmaceut_brend_odabran = in_array( $farmaceut_pojam['slug'], $farmaceut_filteri['brend'], true );
					farmaceut_filteri_redak(
						'brend[]',
						$farmaceut_pojam['slug'],
						$farmaceut_pojam['naziv'],
						(int) $farmaceut_pojam['broj'],
						$farmaceut_brend_odabran,
						0,
						$farmaceut_i >= 5 && ! $farmaceut_brend_odabran
					);
					?>
				<?php endforeach; ?>
			</div>
			<?php if ( count( $farmaceut_brend ) > 5 ) : ?>
				<button type="button" class="filter-vise" data-filter-vise><?php esc_html_e( 'Prikaži sve', 'farmaceut' ); ?></button>
			<?php endif; ?>
		</details>
	<?php endif; ?>

	<details class="filter-skupina" data-filter-skupina>
		<summary class="filter-skupina__zaglavlje">
			<span class="filter-skupina__naslov"><?php esc_html_e( 'Cijena', 'farmaceut' ); ?></span>
			<span class="filter-skupina__sazetak"><?php esc_html_e( 'Odaberi raspon cijene', 'farmaceut' ); ?></span>
			<?php farmaceut_ikona( 'chevron-down.svg', 18, 18 ); ?>
		</summary>
		<div class="filter-cijena" data-filter-cijena data-min="<?php echo esc_attr( (string) $farmaceut_min ); ?>" data-max="<?php echo esc_attr( (string) $farmaceut_max ); ?>">
			<div class="filter-cijena__histogram" aria-hidden="true">
				<?php foreach ( $farmaceut_hist as $farmaceut_stupac ) : ?>
					<span class="filter-cijena__stupac" style="--filter-stupac: <?php echo esc_attr( (string) round( ( (int) $farmaceut_stupac / $farmaceut_vrh ) * 100 ) ); ?>"></span>
				<?php endforeach; ?>
			</div>
			<div class="filter-cijena__klizaci">
				<input type="range" min="<?php echo esc_attr( (string) $farmaceut_min ); ?>" max="<?php echo esc_attr( (string) $farmaceut_max ); ?>" step="0.01" value="<?php echo esc_attr( (string) $farmaceut_od ); ?>" data-filter-klizac-od aria-label="<?php esc_attr_e( 'Najniža cijena', 'farmaceut' ); ?>">
				<input type="range" min="<?php echo esc_attr( (string) $farmaceut_min ); ?>" max="<?php echo esc_attr( (string) $farmaceut_max ); ?>" step="0.01" value="<?php echo esc_attr( (string) $farmaceut_do ); ?>" data-filter-klizac-do aria-label="<?php esc_attr_e( 'Najviša cijena', 'farmaceut' ); ?>">
			</div>
			<div class="filter-cijena__polja">
				<label>
					<span><?php esc_html_e( 'Od', 'farmaceut' ); ?></span>
					<input type="number" name="cijena_od" min="0" step="0.01" value="<?php echo null !== $farmaceut_filteri['cijena_od'] ? esc_attr( (string) $farmaceut_filteri['cijena_od'] ) : ''; ?>" data-filter-od inputmode="decimal">
					<span>€</span>
				</label>
				<label>
					<span><?php esc_html_e( 'Do', 'farmaceut' ); ?></span>
					<input type="number" name="cijena_do" min="0" step="0.01" value="<?php echo null !== $farmaceut_filteri['cijena_do'] ? esc_attr( (string) $farmaceut_filteri['cijena_do'] ) : ''; ?>" data-filter-do inputmode="decimal">
					<span>€</span>
				</label>
			</div>
		</div>
		<p class="filter-cijena__brzi"><?php esc_html_e( 'Brzi izbor cijene', 'farmaceut' ); ?></p>
		<div class="filter-skupina__opcije">
			<?php foreach ( Farmaceut_Shop_Filter_Upit::rasponi_cijene() as $farmaceut_kljuc => $farmaceut_raspon ) : ?>
				<?php
				farmaceut_filteri_redak(
					'cijena_raspon[]',
					$farmaceut_kljuc,
					$farmaceut_raspon['oznaka'],
					(int) ( $farmaceut_faceti['rasponi'][ $farmaceut_kljuc ] ?? 0 ),
					in_array( $farmaceut_kljuc, $farmaceut_filteri['cijena_raspon'], true )
				);
				?>
			<?php endforeach; ?>
		</div>
	</details>
</div>
