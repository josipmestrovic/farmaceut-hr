<?php
/**
 * Traka brendova na naslovnici.
 *
 * @package Farmaceut
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$farmaceut_brendovi = farmaceut_home_brendovi();
$farmaceut_uri      = get_template_directory_uri() . '/assets/slike/';
?>
<section class="naslovnica-sekcija naslovnica-brendovi" aria-labelledby="naslovnica-brendovi">
	<div class="naslovnica-sekcija__zaglavlje">
		<h2 class="naslovnica-sekcija__naslov" id="naslovnica-brendovi"><?php esc_html_e( 'Brendovi', 'farmaceut' ); ?></h2>
		<a class="naslovnica-sekcija__vise" href="<?php echo esc_url( farmaceut_url_trgovine() ); ?>">
			<span class="naslovnica-sekcija__vise-krug" aria-hidden="true"><?php farmaceut_ikona( 'arrow-narrow-right.svg', 18, 18 ); ?></span>
			<span class="screen-reader-text"><?php esc_html_e( 'Pogledaj sve brendove', 'farmaceut' ); ?></span>
		</a>
	</div>
	<div class="naslovnica-brendovi__traka" data-home-brendovi>
		<?php foreach ( array( 1, 2 ) as $farmaceut_kopija ) : ?>
			<div class="naslovnica-brendovi__skupina" <?php echo 2 === (int) $farmaceut_kopija ? 'aria-hidden="true"' : ''; ?>>
				<?php foreach ( $farmaceut_brendovi as $farmaceut_i => $farmaceut_brend ) : ?>
					<?php if ( $farmaceut_i > 0 ) : ?>
						<span class="naslovnica-brendovi__crta" aria-hidden="true"></span>
					<?php endif; ?>
					<a class="naslovnica-brendovi__logo naslovnica-brendovi__logo--<?php echo esc_attr( $farmaceut_brend['klasa'] ); ?>" href="<?php echo esc_url( $farmaceut_brend['url'] ); ?>" <?php echo 2 === (int) $farmaceut_kopija ? 'tabindex="-1"' : ''; ?>>
						<?php
						if ( str_ends_with( $farmaceut_brend['datoteka'], '.svg' ) ) {
							farmaceut_slika( $farmaceut_brend['datoteka'], 155, 61, 2 === (int) $farmaceut_kopija ? '' : $farmaceut_brend['naziv'] );
						} else {
							printf(
								'<img src="%1$s" alt="%2$s" width="105" height="59" loading="lazy" decoding="async">',
								esc_url( $farmaceut_uri . $farmaceut_brend['datoteka'] ),
								esc_attr( 2 === (int) $farmaceut_kopija ? '' : $farmaceut_brend['naziv'] )
							);
						}
						?>
					</a>
				<?php endforeach; ?>
			</div>
		<?php endforeach; ?>
	</div>
	<div class="naslovnica-brendovi__potvrda">
		<p><?php esc_html_e( 'Samo provjerena kvaliteta. Svaki brend u ponudi pažljivo bira i odobrava naša magistrica farmacije.', 'farmaceut' ); ?></p>
		<div class="naslovnica-strucnjak">
			<span class="naslovnica-strucnjak__avatar">
				<img src="<?php echo esc_url( $farmaceut_uri . 'strucnjak-ana.webp' ); ?>" alt="" width="79" height="79" loading="lazy" decoding="async">
			</span>
			<div class="naslovnica-strucnjak__tekst">
				<p><?php esc_html_e( 'Proizvode i brendove bira:', 'farmaceut' ); ?></p>
				<div class="naslovnica-strucnjak__ime">
					<p>
						<span class="naslovnica-strucnjak__naziv"><?php esc_html_e( 'Ana Meštrović,', 'farmaceut' ); ?></span>
						<span><?php esc_html_e( 'mag. pharm.', 'farmaceut' ); ?></span>
					</p>
					<span class="naslovnica-strucnjak__potpis">
						<img src="<?php echo esc_url( $farmaceut_uri . 'strucnjak-potpis.webp' ); ?>" alt="" width="40" height="44" loading="lazy" decoding="async">
					</span>
				</div>
			</div>
		</div>
	</div>
</section>
